#!/usr/bin/env python3
"""Arquivos artificiais no MESMO formato das fontes reais, para conferir o programa de ponta a ponta.

vantagem > 0 planta um padrão (queda forte seguida de recuperação) que o estudo tem de encontrar;
vantagem = 0 é passeio aleatório, que o estudo tem de REPROVAR."""
import datetime as dt
import io
import json
import sys
import zipfile
from pathlib import Path

import numpy as np
import pandas as pd

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from fontes import FOCUS, FRED, SGS  # noqa: E402

HOJE = dt.date(2026, 11, 27)


def linha(data, ticker, o, h, l, c, neg, qtd, vol, dist, bdi="02", especie="ON"):
    def n(v, t):
        return str(int(round(v))).rjust(t, "0")[-t:]
    s = ("01" + data.strftime("%Y%m%d") + bdi + ticker.ljust(12) + "010" + ("EMP " + ticker[:4]).ljust(12) + especie.ljust(10) + "   " + "R$  "
         + n(o * 100, 13) + n(h * 100, 13) + n(l * 100, 13) + n(c * 100, 13) + n(c * 100, 13) + n(0, 13) + n(0, 13)
         + n(neg, 5) + n(qtd, 18) + n(vol * 100, 18) + n(0, 13) + "0" + "99991231" + n(1, 7) + n(0, 13)
         + ("BR" + ticker[:4] + "ACNOR0")[:12].ljust(12) + n(dist, 3))
    assert len(s) == 245, len(s)
    return s


def papel(k):
    return "".join(chr(65 + x) for x in (k // 26, k % 26, 25, 25)) + "3"


def _zip(caminho, arquivos):
    with zipfile.ZipFile(caminho, "w", zipfile.ZIP_DEFLATED) as z:
        for nome, df in arquivos.items():
            buf = io.StringIO()
            df.to_csv(buf, sep=";", index=False)
            z.writestr(nome, buf.getvalue().encode("latin-1"))


def gera(pasta, vantagem=0.0, semente=1, n_papeis=60, ano_ini=2010):
    rng = np.random.default_rng(semente)
    bruto = Path(pasta) / "bruto"
    bruto.mkdir(parents=True, exist_ok=True)
    datas = pd.bdate_range(f"{ano_ini}-01-04", HOJE)
    n = len(datas)
    mercado = rng.normal(0.0003, 0.011, n)
    linhas = {a: [] for a in range(ano_ini, HOJE.year + 1)}
    for k in range(n_papeis):
        t = papel(k)
        fim = n if k % 10 else int(n * rng.uniform(0.3, 0.8))     # 1 em cada 10 some da bolsa
        beta = rng.uniform(0.6, 1.4)
        preco, dist, empurrao = rng.uniform(10, 60), 100, []
        for i in range(fim):
            r = beta * mercado[i] + rng.normal(0, 0.019)
            if rng.random() < 0.015:
                r -= rng.uniform(0.05, 0.10)
            if empurrao:
                r += empurrao.pop(0)
            if r < -0.055 and vantagem:
                empurrao = [vantagem] * 4
            abre = preco * (1 + rng.normal(0, 0.003))
            fecha = max(1.0, preco * (1 + r))
            if i and i % 126 == k % 126:      # provento: abre "ex" e muda o número de distribuição
                corte = 0.5 if (i // 126) % 7 == 0 else 0.97
                abre, fecha = abre * corte, fecha * corte
                dist += 1
            if fecha < 4:                      # grupamento 10:1
                abre, fecha = abre * 10, fecha * 10
                dist += 1
            alta = max(abre, fecha) * (1 + abs(rng.normal(0, 0.008)))
            baixa = min(abre, fecha) * (1 - abs(rng.normal(0, 0.008)))
            vol = rng.uniform(8e6, 6e7) * (1 + 15 * abs(r))
            linhas[datas[i].year].append(linha(datas[i], t, abre, alta, baixa, fecha, min(99999, vol / 20000), vol / fecha, vol, dist))
            preco = fecha
    for ano, ls in linhas.items():
        with zipfile.ZipFile(bruto / f"cotahist_{ano}.zip", "w", zipfile.ZIP_DEFLATED) as z:
            z.writestr(f"COTAHIST_A{ano}.TXT", "00COTAHIST\r\n" + "\r\n".join(ls) + "\r\n99COTAHIST\r\n")
    _macro(bruto, datas, mercado, rng, ano_ini)
    _cvm(bruto, n_papeis, ano_ini, rng)


def _macro(bruto, datas, mercado, rng, ano_ini):
    for nome in SGS:
        ini, i = dt.date(ano_ini - 1 if nome in ("ipca", "ibcbr") else ano_ini, 1, 1), 0
        while ini <= HOJE:
            fim = min(HOJE, dt.date(ini.year + 7, 12, 31))
            if nome in ("ipca", "ibcbr", "inad"):
                ds = pd.date_range(ini, fim, freq="MS")
                v = {"ipca": rng.normal(0.45, 0.2, len(ds)), "ibcbr": 100 + rng.normal(0, 1, len(ds)), "inad": 3 + rng.normal(0, 0.1, len(ds))}[nome]
            else:
                ds = pd.bdate_range(ini, fim)
                v = {"cdi": np.full(len(ds), 0.039), "selic": np.full(len(ds), 10.25),
                     "dolar": 3 * np.exp(np.cumsum(rng.normal(0, 0.006, len(ds))))}[nome]
            (bruto / f"sgs_{nome}_{i}.json").write_text(json.dumps([{"data": d.strftime("%d/%m/%Y"), "valor": f"{x:.6f}"} for d, x in zip(ds, v)]))
            ini, i = fim + dt.timedelta(days=1), i + 1
    semanas = datas[datas.weekday == 4]
    for nome in FOCUS:
        v = [{"Data": str(d.date()), "DataReferencia": str(d.year + a), "Mediana": float(10 + rng.normal(0, 0.3))} for d in semanas for a in (0, 1)]
        (bruto / f"focus_{nome}.json").write_text(json.dumps({"value": v}), encoding="utf-8")
    linhas = ["Tipo Titulo;Data Vencimento;Data Base;Taxa Compra Manha"]
    for d in datas:
        linhas.append(f"Tesouro Prefixado;01/01/{d.year + 3};{d:%d/%m/%Y};{11 + rng.normal(0, 0.1):.2f}".replace(".", ","))
    (bruto / "tesouro.csv").write_text("\n".join(linhas), encoding="latin-1")
    for nome in FRED:
        v = 20 + np.abs(np.cumsum(rng.normal(0, 0.3, len(datas))))
        pd.DataFrame({"observation_date": datas.strftime("%Y-%m-%d"), FRED[nome]: v}).to_csv(bruto / f"fred_{nome}.csv", index=False)
    v = 100 * np.exp(np.cumsum(mercado))
    (bruto / "yahoo__BVSP.json").write_text(json.dumps({"chart": {"result": [{"meta": {"gmtoffset": 0},
        "timestamp": [int(d.timestamp()) + 43200 for d in datas], "indicators": {"quote": [{"close": [float(x) for x in v]}]}}]}}))


def _cvm(bruto, n_papeis, ano_ini, rng):
    papeis = [papel(k) for k in range(n_papeis)]
    cnpj = {t: f"{i:02d}.000.000/0001-00" for i, t in enumerate(papeis)}
    setores = ["Energia Elétrica", "Comércio (Atacado e Varejo)", "Bancos", "Construção Civil, Mat. Constr. e Decoração"]
    setor = {c: setores[i % 4] for i, c in enumerate(cnpj.values())}
    cols = ["CNPJ_CIA", "DT_REFER", "VERSAO", "ESCALA_MOEDA", "ORDEM_EXERC", "DT_INI_EXERC", "DT_FIM_EXERC", "CD_CONTA", "DS_CONTA", "VL_CONTA"]
    nivel = {c: rng.uniform(0.6, 1.6) for c in cnpj.values()}
    for ano in range(ano_ini, HOJE.year + 1):
        _zip(bruto / f"fca_cia_aberta_{ano}.zip", {
            f"fca_cia_aberta_valor_mobiliario_{ano}.csv": pd.DataFrame({"CNPJ_Companhia": list(cnpj.values()), "Codigo_Negociacao": papeis}),
            f"fca_cia_aberta_geral_{ano}.csv": pd.DataFrame({"CNPJ_Companhia": list(cnpj.values()), "Setor_Atividade": [setor[c] for c in cnpj.values()]})})
        _zip(bruto / f"ipe_cia_aberta_{ano}.zip", {f"ipe_cia_aberta_{ano}.csv": pd.DataFrame(
            {"CNPJ_Companhia": [c for c in cnpj.values() for _ in range(3)], "Categoria": "Fato Relevante",
             "Data_Entrega": [f"{ano}-{m:02d}-10" for _ in cnpj for m in (3, 6, 9)]})})
        for tipo, refs in (("dfp", [f"{ano}-12-31"]), ("itr", [f"{ano}-03-31", f"{ano}-06-30", f"{ano}-09-30"])):
            if (tipo == "dfp" and ano >= HOJE.year) or (tipo == "itr" and ano < ano_ini + 1):
                continue
            idx, capital, dem = [], [], {"DRE": [], "BPA": [], "BPP": [], "DFC_MI": []}
            for c in cnpj.values():
                for ref in refs:
                    rec = pd.Timestamp(ref) + pd.Timedelta(days=45)
                    idx.append((c, ref, 1, rec.strftime("%Y-%m-%d")))
                    capital.append((c, ref, 1, 100_000_000, 0, 100_000_000, 0))
                    meses = int(ref[5:7])
                    for ordem, a in (("ÚLTIMO", int(ref[:4])), ("PENÚLTIMO", int(ref[:4]) - 1)):
                        def base(cod, desc, v):
                            return (c, ref, 1, "MIL", ordem, f"{a}-01-01", f"{a}{ref[4:]}", cod, desc, f"{v:.2f}")
                        f = nivel[c] * rng.uniform(0.8, 1.2) * meses / 12
                        dem["DRE"] += [base("3.01", "Receita de Venda de Bens e/ou Serviços", 800_000 * f),
                                       base("3.03", "Resultado Bruto", 300_000 * f * rng.uniform(0.8, 1.2)),
                                       base("3.05", "Resultado Antes do Resultado Financeiro e dos Tributos", 150_000 * f),
                                       base("3.11", "Lucro/Prejuízo Consolidado do Período", 90_000 * f * rng.uniform(0.5, 1.5))]
                        lucro = float(dem["DRE"][-1][-1]) * 1000      # reais; o lucro por ação vem sem a escala "MIL"
                        dem["DRE"].append((c, ref, 1, "UNIDADE", ordem, f"{a}-01-01", f"{a}{ref[4:]}", "3.99.01.01", "ON", f"{lucro / 1e8:.6f}"))
                        dem["DFC_MI"].append(base("6.01", "Caixa Líquido Atividades Operacionais", 120_000 * f * rng.uniform(0.5, 1.5)))
                        dem["BPA"] += [base("1", "Ativo Total", 2_000_000), base("1.01", "Ativo Circulante", 700_000 * rng.uniform(0.8, 1.2)),
                                       base("1.01.01", "Caixa e Equivalentes de Caixa", 200_000)]
                        dem["BPP"] += [base("2.01", "Passivo Circulante", 400_000 * rng.uniform(0.8, 1.2)), base("2.03", "Patrimônio Líquido Consolidado", 900_000),
                                       base("2.01.04", "Empréstimos e Financiamentos", 100_000), base("2.02.01", "Empréstimos e Financiamentos", 300_000)]
            pref = f"{tipo}_cia_aberta"
            arqs = {f"{pref}_{ano}.csv": pd.DataFrame(idx, columns=["CNPJ_CIA", "DT_REFER", "VERSAO", "DT_RECEB"]),
                    f"{pref}_composicao_capital_{ano}.csv": pd.DataFrame(capital, columns=[
                        "CNPJ_CIA", "DT_REFER", "VERSAO", "QT_ACAO_ORDIN_CAP_INTEGR", "QT_ACAO_PREF_CAP_INTEGR", "QT_ACAO_TOTAL_CAP_INTEGR", "QT_ACAO_TOTAL_TESOURO"])}
            for d, ls in dem.items():
                arqs[f"{pref}_{d}_con_{ano}.csv"] = pd.DataFrame(ls, columns=cols)
            if ano < 2020:      # como na CVM: a composição do capital só existe a partir de 2020
                del arqs[f"{pref}_composicao_capital_{ano}.csv"]
            _zip(bruto / f"{pref}_{ano}.zip", arqs)


if __name__ == "__main__":
    gera(sys.argv[1], float(sys.argv[2]), int(sys.argv[3]) if len(sys.argv) > 3 else 1)
