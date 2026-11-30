"""Curto prazo cruzando conjuntura, setor, fundamentos contra preço e eventos (curto-2).

Usa o motor de scripts/curto/semana.py com outras condições, mais um modelo que junta todas as variáveis.
Pesquisa com dados públicos (B3, CVM, Banco Central, FRED, Yahoo). Não indica compra e não muda nenhuma regra.
Uso: python3 semana2.py --dados DIR --saida DIR [--offline]"""
import argparse
import json
import sys
import unicodedata
import warnings
from pathlib import Path

import numpy as np
import pandas as pd
from sklearn.linear_model import Ridge

AQUI = Path(__file__).resolve().parent
sys.path[:0] = [str(AQUI.parent / "modelo"), str(AQUI.parent / "curto")]
import semana                               # noqa: E402
from comum import AVISOS, P, log            # noqa: E402

warnings.filterwarnings("ignore", message="X does not have valid feature names")
R = json.loads((AQUI / "protocolo_curto2.json").read_text(encoding="utf-8"))
M = R["modelo_que_cruza_tudo"]
semana.R, semana.JANELAS, semana.NIVEIS = R, R["janelas_pregoes"], R["niveis"]
semana.SAIDAS = [tuple(x) for x in R["saidas"]]
MEDIDAS = {"lp": "lucro sobre o preço (barata)", "bp": "patrimônio sobre o preço", "ev": "resultado operacional sobre o valor",
           "lp_setor": "lucro/preço contra o setor", "bp_hist": "barata contra o próprio histórico", "saude": "saúde financeira",
           "cresc_lucro": "crescimento do lucro", "dy252": "dividendos em um ano", "ex_s_r5": "semana contra o setor",
           "ex_s_r20": "mês contra o setor", "beta_ibov": "quanto acompanha a bolsa", "fato5": "fato relevante recente"}
semana.MEDIDAS = MEDIDAS


def sem_acento(s):
    return unicodedata.normalize("NFD", str(s)).encode("ascii", "ignore").decode().lower()


def condicoes(t):
    """{nome: (por_acao, máscara)}. Tudo conhecido no fechamento do dia do sinal."""
    u = t.no_universo
    pct = lambda c: t[c].where(u).groupby(t.di).rank(pct=True)
    setor = t.setor.map(sem_acento)
    tem = setor != "sem setor"
    do = lambda padrao: setor.str.contains(padrao, regex=True)
    # semana e mês do setor: mediana das ações do setor no dia (precisa de 3 ou mais)
    def do_setor(col):
        base = t.loc[u & tem, ["di", "setor", col]].groupby(["di", "setor"])[col].agg(["median", "size"])
        med = base["median"].where(base["size"] >= 3)
        return pd.Series(med.reindex(pd.MultiIndex.from_arrays([t.di, t.setor])).to_numpy(), index=t.index)
    set5, set20 = do_setor("r5"), do_setor("r20")
    forte = set20.where(u).groupby(t.di).rank(pct=True) > 0.8
    barata, cara = t.lp_setor.where(u).groupby(t.di).rank(pct=True) > 0.8, t.lp_setor.where(u).groupby(t.di).rank(pct=True) <= 0.2
    saudavel, fraca = t.saude >= P["dados"]["saude_minima"], t.saude < P["dados"]["saude_minima"]
    caiu = t.r5 <= -0.05
    por_acao = {
        "barata contra o setor (lucro sobre o preço)": barata,
        "cara contra o setor": cara,
        "barata contra o próprio histórico": (t.bp_hist >= 0.9) | (t.lp_hist >= 0.9),
        "cara contra o próprio histórico": (t.bp_hist <= 0.1) | (t.lp_hist <= 0.1),
        "saudável e barata contra o setor": saudavel & barata,
        "saudável e caiu 5% na semana": saudavel & caiu,
        "fraca e caiu 5% na semana": fraca & caiu,
        "barata e caiu 5% na semana": barata & caiu,
        "lucro maior em balanço entregue há até 5 dias": (t.dias_resultado <= 5) & (t.cresc_lucro > 0),
        "lucro menor em balanço entregue há até 5 dias": (t.dias_resultado <= 5) & (t.cresc_lucro < 0),
        "setor subiu 3% na semana e a ação ficou 3% para trás": (set5 >= 0.03) & (t.ex_s_r5 <= -0.03),
        "setor caiu 3% na semana": set5 <= -0.03,
        "caiu 5% a mais que o setor na semana": tem & (t.ex_s_r5 <= -0.05),
        "subiu 5% a mais que o setor na semana": tem & (t.ex_s_r5 >= 0.05),
        "setor entre os 20% mais fortes do mês": forte,
        "caiu 5% na semana com fato relevante": caiu & (t.fato5 > 0),
        "caiu 5% na semana sem fato relevante": caiu & (t.fato5 == 0),
        "petróleo subiu 5% no mês: empresas de petróleo": (t.brent_r20 >= 0.05) & do("petrol"),
        "petróleo caiu 5% no mês: empresas de petróleo": (t.brent_r20 <= -0.05) & do("petrol"),
        "minério subiu 5% em três meses: mineração e siderurgia": (t.minerio_r60 >= 0.05) & do("mineral|minerac|siderurg"),
        "dólar subiu 3% no mês: papel, alimentos, agro e mineração": (t.dolar_r20 >= 0.03) & do("papel|aliment|agricultura|mineral|minerac"),
        "juro de 3 anos caiu 0,3 ponto no mês: construção e comércio": (t.juro3a_d20 <= -0.3) & do("constru|comercio"),
        "juro de 3 anos subiu 0,3 ponto no mês: construção e comércio": (t.juro3a_d20 >= 0.3) & do("constru|comercio"),
        "juro de 3 anos subiu 0,3 ponto no mês: bancos e seguros": (t.juro3a_d20 >= 0.3) & do("banco|segur"),
    }
    mercado = {
        "juro de 3 anos caiu 0,5 ponto no mês": t.juro3a_d20 <= -0.5,
        "juro de 3 anos subiu 0,5 ponto no mês": t.juro3a_d20 >= 0.5,
        "índice do medo (VIX) subiu 5 pontos na semana": t.vix_d5 >= 5,
        "bolsa americana caiu 3% na semana": t.sp_r5 <= -0.03,
        "Selic em queda nos últimos três meses": t.selic_d63 < 0,
        "Selic em alta nos últimos três meses": t.selic_d63 > 0,
    }
    out = {"todas as ações (referência)": (False, u.to_numpy())}
    for por, grupo in ((True, por_acao), (False, mercado)):
        for nome, m in grupo.items():
            out[nome] = (por, (m.fillna(False) & u).to_numpy(bool))
    return out


semana.condicoes = condicoes


# ---------- modelo que cruza tudo ----------
def preve(t, X, y, H, minimo=5000, arvores=200):
    """Previsão fora da amostra: para cada trimestre, aprende com resultados encerrados antes dele.
    y: posição relativa no dia do ganho nos H pregões (NaN se não encerrou)."""
    import lightgbm as lgb
    di, u = t.di.to_numpy(), t.no_universo.to_numpy()
    Q = np.empty_like(X)
    g = pd.Series(di[u])
    for j in range(X.shape[1]):
        col = np.full(len(t), np.nan, np.float32)
        col[u] = pd.Series(X[u, j]).groupby(g).rank(pct=True).to_numpy()
        Q[:, j] = np.nan_to_num(col - 0.5)
    tri = (t.data.dt.year * 4 + (t.data.dt.month - 1) // 3).to_numpy()
    sai = {n: np.full(len(t), np.nan) for n in ("arvores", "linear")}
    quais = np.unique(tri[u & (t.data >= R["periodos"]["antes"][0]).to_numpy()])
    for k, q in enumerate(quais):
        te = np.flatnonzero(u & (tri == q))
        comeco = di[te].min()
        tr = np.flatnonzero(u & (di % 5 == 0) & (di + 1 + H < comeco) & np.isfinite(y))
        if len(tr) < minimo:
            continue
        m = lgb.LGBMRegressor(n_estimators=arvores, learning_rate=0.02, num_leaves=15, min_child_samples=min(1000, len(tr) // 20),
                              subsample=0.8, subsample_freq=1, colsample_bytree=0.7, reg_lambda=10.0, random_state=P["semente"],
                              n_jobs=-1, verbose=-1, deterministic=True, force_row_wise=True).fit(X[tr], y[tr] - 0.5)
        sai["arvores"][te] = m.predict(X[te])
        sai["linear"][te] = Ridge(alpha=100.0).fit(Q[tr], y[tr] - 0.5).predict(Q[te])
        if (k + 1) % 12 == 0:
            log(f"{H} pregões: {k + 1}/{len(quais)} trimestres aprendidos")
    sai["media"] = (pd.Series(sai["arvores"]).groupby(di).rank(pct=True) + pd.Series(sai["linear"]).groupby(di).rank(pct=True)).to_numpy() / 2
    return sai


def avalia_modelo(t, datas, cdi_dia, X, **ajustes):
    n = len(datas)
    di = t.di.to_numpy()
    acum = np.r_[1.0, np.cumprod(1 + cdi_dia.to_numpy(float))]
    semana_de = datas.to_period("W").asi8
    custo = semana.rotulos.custo_por_lado(t.liq.to_numpy(float))
    saidas = [tuple(x) for x in M["saidas"]]
    colunas = [semana.SAIDAS.index(s) for s in saidas]
    alfa = 0.05 / M["tentativas"]
    out, aprovados = [], []
    for H in semana.JANELAS:
        ret, alto, _ = semana.resultados(t, n, H)
        vale = t.no_universo.to_numpy() & np.isfinite(alto)
        bruto = semana.sem_custo(ret, custo)
        y = pd.Series(bruto[:, semana.SAIDAS.index((None, None))]).where(vale).groupby(di).rank(pct=True).to_numpy()
        prev = preve(t, X, y, H, **ajustes)
        cdi_h = acum[np.minimum(np.arange(n) + 1 + H, n)] / acum[np.minimum(np.arange(n) + 1, n)] - 1
        for nome in M["modelos"]:
            p = prev[nome]
            ok = vale & np.isfinite(p)
            ordem = pd.DataFrame({"di": di[ok], "p": p[ok], "i": np.flatnonzero(ok)}).sort_values(["di", "p"], ascending=[True, False])
            for quantas in M["quantas_compra_por_dia"]:
                ix = ordem.groupby("di").head(quantas).i.to_numpy()
                for s, j in zip(saidas, colunas):
                    dia = pd.DataFrame({"di": di[ix], "liq": ret[ix, j], "bruto": bruto[ix, j]}).groupby("di").mean()
                    todas = pd.DataFrame({"di": di[ok], "r": ret[ok, j]}).groupby("di").r.mean()
                    dia["todas"] = todas.reindex(dia.index)
                    dia["cdi"] = cdi_h[dia.index]
                    linha = {"janela": H, "modelo": nome, "compra_por_dia": quantas, "saida": semana.nome_saida(s), "periodos": {}}
                    for per, (a, b) in (("antes", R["periodos"]["antes"]), ("depois", (R["periodos"]["depois"][0], None)), ("12 meses", (None, None))):
                        q = dia[(datas[dia.index] >= pd.Timestamp(a)) & (datas[dia.index] <= pd.Timestamp(b or datas[-1]))] if a else \
                            dia.iloc[-R["periodos"]["ultimos_12_meses_pregoes"]:]
                        if len(q) < 60:
                            linha["periodos"][per] = None
                            continue
                        sem = pd.Series((q.liq - q.cdi).to_numpy()).groupby(semana_de[q.index]).mean().to_numpy()
                        fases = [q.liq[q.index % H == f].to_numpy() for f in range(H)]
                        linha["periodos"][per] = {"dias": int(len(q)), "liquido": float(q.liq.mean()), "antes_dos_custos": float(q.bruto.mean()),
                                                  "todas": float(q.todas.mean()), "cdi": float(q.cdi.mean()),
                                                  "ao_ano": float(np.mean([np.prod(1 + f) ** (252 / (H * len(f))) - 1 for f in fases if len(f)])),
                                                  "cdi_ao_ano": float(np.prod(1 + cdi_dia.to_numpy(float)[q.index]) ** (252 / len(q)) - 1),
                                                  "limite_inferior": semana.limite_inferior(sem, alfa)}
                    ok_per = [linha["periodos"][k] for k in ("antes", "depois")]
                    if all(x and x["limite_inferior"] is not None and x["limite_inferior"] > 0 and x["liquido"] > x["todas"] for x in ok_per):
                        aprovados.append({k: linha[k] for k in ("janela", "modelo", "compra_por_dia", "saida")})
                    out.append(linha)
        log(f"modelo, {H} pregões: pronto")
    return {"linhas": out, "aprovados": aprovados, "tentativas": len(out)}


def texto_modelo(m):
    pc = semana.pc
    s = ["", "# Modelo que cruza tudo", "", f"Tentativas: {m['tentativas']}. Aprovadas: {len(m['aprovados'])}.", "",
         "| Prazo | Modelo | Compra por dia | Saída | Período | antes dos custos | líquido | todas as ações | CDI no prazo | ao ano | CDI ao ano |",
         "|---" * 11 + "|"]
    for x in m["linhas"]:
        for per, v in x["periodos"].items():
            if v:
                s.append(f"| {x['janela']} | {x['modelo']} | {x['compra_por_dia']} | {x['saida']} | {per} | {pc(v['antes_dos_custos'])} | {pc(v['liquido'])} | "
                         f"{pc(v['todas'])} | {pc(v['cdi'])} | {pc(v['ao_ano'], 1)} | {pc(v['cdi_ao_ano'], 1)} |")
    return "\n".join(s) + "\n"


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--dados", required=True)
    ap.add_argument("--saida", required=True)
    ap.add_argument("--offline", action="store_true")
    a = ap.parse_args()
    import modelos
    import rodar
    from fontes import Fontes
    fontes = Fontes(a.dados, a.offline)
    fontes.complementa = True
    t, m, datas = rodar.prepara(fontes)
    t = t.reset_index(drop=True)
    t["dolar_r20"] = m["dolar_r20"].to_numpy()[t.di]
    t["lp_hist"] = t.lp_hist.astype(float)
    cdi = m["cdi"]
    cheio = {c: round(float(t.loc[t.no_universo, c].notna().mean()), 3) for c in ["saude", "lp", "lp_setor", "bp_hist", "juro3a_d20", "brent_r20", "minerio_r60", "vix_d5", "fato5"]}
    log(f"preenchimento: {cheio}")
    ibov = m["ibov"]
    dolar = semana.variaveis._alinha(fontes.sgs("dolar", P["dados"]["ano_inicial"]), datas)
    r = semana.limpa(semana.analisa(t, datas, cdi, ibov, dolar))
    log(f"condições prontas; aprovadas: {len(r['aprovados'])}")
    r["preenchimento"] = cheio
    r["setores"] = {k: int(v) for k, v in t.loc[t.no_universo & (t.data == t.data.max()), "setor"].value_counts().items()}
    saida = Path(a.saida)
    saida.mkdir(parents=True, exist_ok=True)

    def grava(extra=""):
        (saida / "curto2.json").write_text(json.dumps(r, ensure_ascii=False, indent=1, allow_nan=False), encoding="utf-8")
        (saida / "curto2.md").write_text(semana.relatorio(r) + extra, encoding="utf-8")

    grava()                                    # as condições já ficam salvas se o modelo falhar
    r["modelo"] = semana.limpa(avalia_modelo(t, datas, cdi, modelos.matriz(t)))
    grava(texto_modelo(r["modelo"]))
    log(f"modelo aprovadas: {len(r['modelo']['aprovados'])}")


if __name__ == "__main__":
    main()
