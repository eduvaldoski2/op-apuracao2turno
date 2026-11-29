"""Etapa 0: confere, a partir do GitHub Actions, quais fontes públicas respondem. Só leitura, sem dados pessoais."""
import datetime as dt
import io
import time
import urllib.request
import zipfile

UA = {"User-Agent": "Mozilla/5.0 (pesquisa pessoal)"}
CVM = "https://dados.cvm.gov.br/dados/CIA_ABERTA"
SGS = "https://api.bcb.gov.br/dados/serie/bcdata.sgs.{}/dados/ultimos/3?formato=json"
FRED = "https://fred.stlouisfed.org/graph/fredgraph.csv?id={}&cosd=2026-10-01"
FONTES = {
    "b3_cotahist_2010": "https://bvmf.bmfbovespa.com.br/InstDados/SerHist/COTAHIST_A2010.ZIP",
    "b3_cotahist_2026": "https://bvmf.bmfbovespa.com.br/InstDados/SerHist/COTAHIST_A2026.ZIP",
    "cvm_cad": CVM + "/CAD/DADOS/cad_cia_aberta.csv",
    "cvm_dfp_2025": CVM + "/DOC/DFP/DADOS/dfp_cia_aberta_2025.zip",
    "cvm_itr_2026": CVM + "/DOC/ITR/DADOS/itr_cia_aberta_2026.zip",
    "cvm_ipe_2026": CVM + "/DOC/IPE/DADOS/ipe_cia_aberta_2026.zip",
    "cvm_fre_2026": CVM + "/DOC/FRE/DADOS/fre_cia_aberta_2026.zip",
    "sgs_cdi_12": SGS.format(12), "sgs_selic_432": SGS.format(432), "sgs_ipca_433": SGS.format(433),
    "sgs_cambio_1": SGS.format(1), "sgs_ibcbr_24364": SGS.format(24364), "sgs_desocupacao_24369": SGS.format(24369),
    "sgs_inadimplencia_21082": SGS.format(21082), "sgs_dbgg_13762": SGS.format(13762),
    "focus": "https://olinda.bcb.gov.br/olinda/servico/Expectativas/versao/v1/odata/ExpectativasMercadoAnuais?$top=2&$format=json&$filter=Indicador%20eq%20'IPCA'&$orderby=Data%20desc",
    "tesouro_direto": "https://www.tesourotransparente.gov.br/ckan/dataset/df56aa42-484a-4a59-8184-7676580c81e3/resource/796d2059-14e9-44e3-80c9-2d9e30b405c1/download/PrecoTaxaTesouroDireto.csv",
    "fred_brent": FRED.format("DCOILBRENTEU"), "fred_vix": FRED.format("VIXCLS"), "fred_sp500": FRED.format("SP500"),
    "fred_juro10_eua": FRED.format("DGS10"), "fred_minerio_mensal": "https://fred.stlouisfed.org/graph/fredgraph.csv?id=PIORECRUSDM&cosd=2026-01-01",
    "ibge_agregados": "https://servicodados.ibge.gov.br/api/v3/agregados/1737/periodos/-2/variaveis/2266?localidades=N1[all]",
    "yahoo_ibov": "https://query1.finance.yahoo.com/v8/finance/chart/%5EBVSP?range=5d&interval=1d",
    "yahoo_petr4": "https://query1.finance.yahoo.com/v8/finance/chart/PETR4.SA?range=5d&interval=1d&events=div,split",
}
print("sondagem em", dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds"), flush=True)
for nome, url in FONTES.items():
    t0 = time.time()
    try:
        with urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=180) as r:
            corpo = r.read()
            status, tipo = r.status, r.headers.get("Content-Type", "")
        if corpo[:2] == b"PK":
            with zipfile.ZipFile(io.BytesIO(corpo)) as z:
                extra = "arquivos: " + " ".join(z.namelist()[:4])
        else:
            linhas = corpo[:600].decode("latin-1").splitlines()
            extra = " | ".join(linhas[:3])[:260]
        print(f"OK   {nome}: HTTP {status}, {len(corpo)} bytes, {tipo}, {time.time()-t0:.0f}s :: {extra}", flush=True)
    except Exception as e:
        print(f"ERRO {nome}: {e}", flush=True)
