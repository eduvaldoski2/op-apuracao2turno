"""Downloads de fontes públicas com cache em disco (sem chave, sem contorno de bloqueio)."""
import datetime as dt
import io
import json
import time
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path

import pandas as pd
import requests

from comum import aviso, log

UA = {"User-Agent": "Mozilla/5.0 (pesquisa pessoal)"}
B3 = "https://bvmf.bmfbovespa.com.br/InstDados/SerHist/COTAHIST_A{ano}.ZIP"
CVM = "https://dados.cvm.gov.br/dados/CIA_ABERTA/DOC/{tipo}/DADOS/{pref}_cia_aberta_{ano}.zip"
SGS = {"cdi": 12, "selic": 432, "dolar": 1, "ipca": 433, "ibcbr": 24364, "inad": 21082}
FOCUS = {"selic": "Selic", "ipca": "IPCA", "pib": "PIB Total", "cambio": "Câmbio"}
OLINDA = "https://olinda.bcb.gov.br/olinda/servico/Expectativas/versao/v1/odata/ExpectativasMercadoAnuais"
TESOURO = ("https://www.tesourotransparente.gov.br/ckan/dataset/df56aa42-484a-4a59-8184-7676580c81e3/"
           "resource/796d2059-14e9-44e3-80c9-2d9e30b405c1/download/PrecoTaxaTesouroDireto.csv")
FRED = {"brent": "DCOILBRENTEU", "vix": "VIXCLS", "sp500": "SP500", "us10": "DGS10", "minerio": "PIORECRUSDM"}
RESERVA = {"brent": "BZ=F", "vix": "^VIX", "sp500": "^GSPC", "us10": "^TNX", "minerio": "TIO=F"}


class Fontes:
    def __init__(self, pasta="dados", offline=False, hoje=None):
        self.pasta = Path(pasta)
        self.offline = offline
        self.hoje = hoje or dt.date.today()
        self.falhas = []
        self.origens, self.reservas = {}, []          # para o manifesto da fotografia dos dados
        (self.pasta / "bruto").mkdir(parents=True, exist_ok=True)

    def relato(self):
        """Grava de onde veio cada arquivo baixado, as falhas e as reservas usadas (lido por snapshot.py)."""
        a = self.pasta / "bruto" / "origens.json"
        antes = json.loads(a.read_text()) if a.exists() else {}
        a.write_text(json.dumps({"origens": {**antes.get("origens", {}), **self.origens},
                                 "falhas": sorted(set(antes.get("falhas", []) + self.falhas)),
                                 "reservas": sorted(set(antes.get("reservas", []) + self.reservas))}, ensure_ascii=False, indent=1))

    @property
    def bruto(self):
        return self.pasta / "bruto"

    def baixa(self, url, nome, validade_dias=None, params=None, zipado=False, tentativas=4, espera=300):
        destino = self.bruto / nome
        if destino.exists() and (self.offline or validade_dias is None or time.time() - destino.stat().st_mtime < validade_dias * 86400):
            return destino
        if self.offline:
            return None
        erro = ""
        for i in range(tentativas):
            try:
                cab = UA if i == 0 else {**UA, "Cache-Control": "no-cache"}
                with requests.get(url, headers=cab, params=params, timeout=(30, espera), stream=True) as r:
                    if r.status_code == 404:
                        erro = "404"
                        break
                    if r.status_code != 200:
                        raise ValueError(f"HTTP {r.status_code}")
                    tmp = destino.with_name(destino.name + ".tmp")
                    with open(tmp, "wb") as f:
                        for bloco in r.iter_content(1 << 20):
                            f.write(bloco)
                if zipado and tmp.read_bytes()[:2] != b"PK":
                    raise ValueError("não é um zip")
                tmp.replace(destino)
                self.origens[nome] = {"url": r.url if params else url, "baixado_em": dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds")}
                self.relato()
                return destino
            except Exception as e:  # rede instável: tenta de novo
                erro = str(e)[:200]
                time.sleep(5 * (i + 1))
        self.falhas.append(f"{url}: {erro}")
        self.relato()
        log(f"falha: {nome}: {erro}")
        return destino if destino.exists() else None

    def cotahist(self, ano):
        # em janeiro o ano anterior ainda é revisto: senão os últimos pregões de dezembro podem faltar
        aberto = ano >= self.hoje.year - (1 if self.hoje.month == 1 else 0)
        return self.baixa(B3.format(ano=ano), f"cotahist_{ano}.zip", 1 if aberto else None, zipado=True)

    def cotahist_dia(self, dia):
        url = f"https://bvmf.bmfbovespa.com.br/InstDados/SerHist/COTAHIST_D{dia:%d%m%Y}.ZIP"
        return self.baixa(url, f"cotahist_d{dia:%Y%m%d}.zip", None, zipado=True, tentativas=2, espera=60)

    def cvm(self, tipo, ano):
        pref = tipo.lower()
        return self.baixa(CVM.format(tipo=tipo.upper(), pref=pref, ano=ano), f"{pref}_cia_aberta_{ano}.zip",
                          5 if ano >= self.hoje.year - 1 else None, zipado=True)

    def antecipa(self, ano_ini):
        """Baixa em paralelo os arquivos grandes."""
        tarefas = [(self.cotahist, (a,)) for a in range(ano_ini, self.hoje.year + 1)]
        for tipo in ("DFP", "ITR", "IPE", "FCA"):
            tarefas += [(self.cvm, (tipo, a)) for a in range(max(ano_ini, 2011 if tipo == "ITR" else 2010), self.hoje.year + 1)]
        with ThreadPoolExecutor(4) as ex:
            list(ex.map(lambda t: t[0](*t[1]), tarefas))
        log(f"downloads concluídos; falhas: {len(self.falhas)}")

    def sgs(self, nome, ano_ini):
        """Série do Banco Central como pandas.Series indexada por data."""
        partes, ini, n = [], dt.date(ano_ini, 1, 1), 0
        while ini <= self.hoje:
            fim = min(self.hoje, dt.date(ini.year + 7, 12, 31))
            url = (f"https://api.bcb.gov.br/dados/serie/bcdata.sgs.{SGS[nome]}/dados?formato=json"
                   f"&dataInicial={ini:%d/%m/%Y}&dataFinal={fim:%d/%m/%Y}")
            arq = self.baixa(url, f"sgs_{nome}_{n}.json", 1 if fim >= self.hoje else None, tentativas=3, espera=90)
            if arq:
                try:
                    partes += json.loads(arq.read_text())
                except ValueError:
                    arq.unlink()
                    self.falhas.append(f"sgs {nome}: resposta inválida")
                    self.relato()
            ini, n = fim + dt.timedelta(days=1), n + 1
        if not partes:
            aviso(f"série do Banco Central indisponível: {nome}")
            return pd.Series(dtype=float)
        s = pd.Series({pd.to_datetime(x["data"], dayfirst=True): float(x["valor"]) for x in partes if x.get("valor") not in ("", None)})
        return s[~s.index.duplicated()].sort_index()

    def focus(self, nome):
        """Mediana das expectativas anuais: DataFrame (data, ano de referência, mediana)."""
        q = (f"?$filter=Indicador%20eq%20'{requests.utils.quote(FOCUS[nome])}'%20and%20baseCalculo%20eq%200"
             "&$select=Data,DataReferencia,Mediana&$format=json&$top=200000")
        arq = self.baixa(OLINDA + q, f"focus_{nome}.json", 1, tentativas=3, espera=120)
        try:
            v = json.loads(arq.read_text(encoding="utf-8"))["value"]
            d = pd.DataFrame(v)
            return pd.DataFrame({"data": pd.to_datetime(d.Data), "ano": d.DataReferencia.astype(int), "mediana": d.Mediana.astype(float)})
        except Exception as e:
            aviso(f"Focus {nome} indisponível: {str(e)[:100]}")
            return pd.DataFrame(columns=["data", "ano", "mediana"])

    def prefixado(self, anos_alvo=3):
        """Taxa do Tesouro Prefixado com vencimento mais próximo de anos_alvo: aproximação da curva de juros."""
        arq = self.baixa(TESOURO, "tesouro.csv", 1, tentativas=3, espera=90)
        if not arq:
            aviso("Tesouro Direto indisponível")
            return pd.Series(dtype=float)
        d = pd.read_csv(arq, sep=";", decimal=",", encoding="latin-1")
        d = d[d["Tipo Titulo"] == "Tesouro Prefixado"]
        base = pd.to_datetime(d["Data Base"], dayfirst=True)
        venc = pd.to_datetime(d["Data Vencimento"], dayfirst=True)
        x = pd.DataFrame({"data": base, "dist": ((venc - base).dt.days / 365 - anos_alvo).abs(), "taxa": d["Taxa Compra Manha"].astype(float),
                          "prazo": (venc - base).dt.days})
        x = x[(x.prazo > 180) & (x.taxa > 0)].sort_values(["data", "dist"]).drop_duplicates("data")
        return pd.Series(x.taxa.values, index=x.data.values).sort_index()

    def fred(self, nome):
        url = f"https://fred.stlouisfed.org/graph/fredgraph.csv?id={FRED[nome]}&cosd=2009-01-01"
        arq = self.baixa(url, f"fred_{nome}.csv", 1, tentativas=1, espera=30)
        if arq:
            d = pd.read_csv(arq)
            s = pd.Series(pd.to_numeric(d.iloc[:, 1], errors="coerce").values, index=pd.to_datetime(d.iloc[:, 0]))
            return s.dropna().sort_index()
        s = self.yahoo(RESERVA[nome], 2009)
        if len(s):
            self.reservas.append(f"fred:{nome}->yahoo")
            self.relato()
        aviso(f"FRED indisponível para {nome}; " + ("usado o Yahoo como reserva" if len(s) else "sem reserva"))
        if nome == "minerio" and len(s):
            s = s.resample("MS").mean()
        return s

    def yahoo(self, simbolo, ano_ini, ajustado=False):
        p1 = int(dt.datetime(ano_ini, 1, 1).timestamp())
        p2 = int(dt.datetime.combine(self.hoje, dt.time(23, 59)).timestamp())
        url = f"https://query1.finance.yahoo.com/v8/finance/chart/{requests.utils.quote(simbolo)}?period1={p1}&period2={p2}&interval=1d"
        arq = self.baixa(url, f"yahoo_{simbolo.replace('^', '_')}.json", 1, tentativas=2, espera=60)
        if not arq:
            return pd.Series(dtype=float)
        try:
            r = json.loads(arq.read_text())["chart"]["result"][0]
            v = r["indicators"]["adjclose"][0]["adjclose"] if ajustado else r["indicators"]["quote"][0]["close"]
            datas = pd.to_datetime([t + r["meta"].get("gmtoffset", 0) for t in r["timestamp"]], unit="s").normalize()
            s = pd.Series(v, index=datas, dtype=float).dropna()
            return s[~s.index.duplicated()].sort_index()
        except Exception as e:
            self.falhas.append(f"yahoo {simbolo}: {str(e)[:100]}")
            self.relato()
            return pd.Series(dtype=float)
