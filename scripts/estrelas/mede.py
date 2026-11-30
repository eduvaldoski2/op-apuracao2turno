"""Uma nota de 1 a 5 estrelas separa a chance de a ação subir? (estrelas-1)

Pesquisa com dados públicos. Não indica compra e não muda nenhuma regra.
Uso: python3 mede.py --dados DIR --saida DIR [--offline]"""
import argparse
import json
import sys
from pathlib import Path

import numpy as np
import pandas as pd

AQUI = Path(__file__).resolve().parent
sys.path[:0] = [str(AQUI.parent / n) for n in ("modelo", "curto", "curto2")]
import semana                               # noqa: E402
import semana2                              # noqa: E402  (ajusta janelas e saídas do motor)
from comum import P, log                    # noqa: E402

R = json.loads((AQUI / "protocolo_estrelas.json").read_text(encoding="utf-8"))
PRAZOS = {int(k): v for k, v in R["prazos_pregoes"].items()}
NOMES = {"metodo": "nota que está na página", "empresa": "empresa (saúde, preço sobre lucro, dividendos, lucro)",
         "modelo": "modelo com todas as variáveis", "oscilacao": "só quanto oscila"}


def universo_painel(t, quantas=100):
    posicao = t.liq.where(t.no_universo).groupby(t.di).rank(ascending=False, method="first")
    return (posicao <= quantas).to_numpy()


def nota_metodo(t, c_r2):
    """Mesma conta de pi_nota_monta (investimentos/_ficha.php), com as variáveis do estudo."""
    lim = lambda s: s.clip(0, 1)
    a, b = lim(-t.queda252 / 0.35), lim(-t.ex_s_r20 / 0.10)
    desconto = pd.concat([a, b], axis=1).mean(axis=1)
    desconto = desconto.where(~(t.cresc_lucro < -0.3), desconto * 0.3)
    novidade = (t.fato20 > 0) | ((t.dias_resultado >= 0) & (t.dias_resultado <= 20))
    pontos = (25 * t.saude + 20 * desconto + 5 * (c_r2 > 0).astype(float) + 5 * novidade.astype(float)
              + 5 * lim(t.dy252.fillna(0) * 100 / 8) + 5 * lim((np.log10(t.liq.where(t.liq > 0)) - 6.7) / 1.3))
    return pontos.where(t.saude.notna() & t.queda252.notna())


def nota_empresa(t, u):
    partes = pd.DataFrame({c: t[c].where(u).groupby(t.di).rank(pct=True) for c in ("saude", "lp_setor", "dy252", "cresc_lucro")})
    return partes.mean(axis=1).where(partes.notna().sum(axis=1) >= 3)


def estrelas(nota, di, u):
    """1 a 5 pela posição da nota no dia, só entre as ações da lista."""
    s = pd.Series(np.where(u, nota, np.nan))
    pct = s.groupby(di).rank(pct=True, method="average")
    return np.ceil(pct.to_numpy() * 5).clip(1, 5)


def mede(e, medidas, di, datas, vale, periodos):
    """Para cada período e estrela: média, entre os dias, de cada medida."""
    saida = {}
    base = pd.DataFrame({"di": di, "e": e, **medidas})[vale & np.isfinite(e)]
    por_dia = base.groupby(["di", "e"]).mean()
    for nome, (a, b) in periodos.items():
        d = por_dia[(por_dia.index.get_level_values(0) >= a) & (por_dia.index.get_level_values(0) <= b)]
        if not len(d):
            continue
        m = d.groupby(level=1).mean()
        casos = base[(base.di >= a) & (base.di <= b)].groupby("e").size()
        saida[nome] = {str(int(k)): {**{c: float(v) for c, v in m.loc[k].items()}, "casos": int(casos.get(k, 0))} for k in m.index}
    return saida


def separa(res):
    """Critério registrado: nos períodos antes e depois."""
    for per in ("antes", "depois"):
        x = res.get(per) or {}
        if not all(k in x for k in ("1", "3", "5")):
            return False
        um, tres, cinco = (x[k]["sobe"] for k in ("1", "3", "5"))
        if not (cinco - um >= 0.05 and cinco > tres > um):
            return False
    return True


def periodos_de(datas):
    ix = lambda d: int(datas.searchsorted(pd.Timestamp(d)))
    p = R["periodos"]
    return {"antes": (ix(p["antes"][0]), ix(p["antes"][1]) - 1), "depois": (ix(p["depois"][0]), len(datas) - 1),
            "12 meses": (len(datas) - p["ultimos_12_meses_pregoes"], len(datas) - 1)}


def analisa(t, datas, notas_fixas, previsoes):
    n = len(datas)
    di = t.di.to_numpy()
    u = universo_painel(t)
    custo = semana.rotulos.custo_por_lado(t.liq.to_numpy(float))
    periodos = periodos_de(datas)
    out = []
    for H, X in PRAZOS.items():
        ret, alto, baixo = semana.resultados(t, n, H)
        bruto = semana.sem_custo(ret, custo)
        j0, jx = semana.SAIDAS.index((None, None)), semana.SAIDAS.index((X, X))
        vale = u & np.isfinite(alto)
        medidas = {"sobe": (bruto[:, j0] > 0).astype(float), "ganha": (ret[:, j0] > 0).astype(float),
                   "toca_alta": (alto >= X).astype(float), "toca_queda": (baixo <= -X).astype(float),
                   "ganha_com_alvo": (ret[:, jx] > 0).astype(float), "medio": np.nan_to_num(ret[:, j0]),
                   "medio_antes_custo": np.nan_to_num(bruto[:, j0])}
        notas = dict(notas_fixas)
        if previsoes.get(H) is not None:
            notas["modelo"] = previsoes[H]
        for nome, nota in notas.items():
            e = estrelas(np.asarray(nota, float), di, u)
            res = mede(e, medidas, di, datas, vale, periodos)
            out.append({"prazo": H, "nivel": X, "nota": nome, "separa": separa(res), "periodos": res})
    return out


def relatorio(linhas, ate):
    pc = lambda v: f"{100 * v:.1f}%".replace(".", ",")
    sg = lambda v: f"{100 * v:+.2f}%".replace(".", ",")
    s = ["# Estrelas: a nota separa a chance de subir?", "", f"Dados da B3 até {ate}.", "",
         f"Critério: {R['criterio']}.", ""]
    for x in linhas:
        s += [f"## {x['prazo']} pregões, {NOMES[x['nota']]}: {'SEPARA' if x['separa'] else 'não separa'}", "",
              f"| Período | Estrelas | casos | subiu | ganhou após custo | tocou +{100 * x['nivel']:.0f}% | tocou -{100 * x['nivel']:.0f}% | ganhou com alvo e perda | ganho médio antes do custo | ganho médio líquido |",
              "|---" * 10 + "|"]
        for per, v in x["periodos"].items():
            for k in sorted(v, reverse=True):
                m = v[k]
                s.append(f"| {per} | {k} | {m['casos']} | {pc(m['sobe'])} | {pc(m['ganha'])} | {pc(m['toca_alta'])} | {pc(m['toca_queda'])} | "
                         f"{pc(m['ganha_com_alvo'])} | {sg(m['medio_antes_custo'])} | {sg(m['medio'])} |")
        s.append("")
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
    u = universo_painel(t)
    r2 = t.groupby("ticker", sort=False).aj_fechamento.pct_change(2)
    notas = {"metodo": nota_metodo(t, r2), "empresa": nota_empresa(t, u), "oscilacao": t.vol20}
    log("cobertura na lista: " + str({k: round(float(np.isfinite(np.asarray(v, float))[u].mean()), 3) for k, v in notas.items()}))
    X = modelos.matriz(t)
    di = t.di.to_numpy()
    prev = {}
    for H in PRAZOS:
        ret, alto, _ = semana.resultados(t, len(datas), H)
        vale = t.no_universo.to_numpy() & np.isfinite(alto)
        custo = semana.rotulos.custo_por_lado(t.liq.to_numpy(float))
        bruto = semana.sem_custo(ret, custo)[:, semana.SAIDAS.index((None, None))]
        y = pd.Series(bruto).where(vale).groupby(di).rank(pct=True).to_numpy()
        prev[H] = semana2.preve(t, X, y, H)["arvores"]
        log(f"modelo de {H} pregões pronto")
    linhas = analisa(t, datas, notas, prev)
    saida = Path(a.saida)
    saida.mkdir(parents=True, exist_ok=True)
    ate = str(datas[-1].date())
    (saida / "estrelas.json").write_text(json.dumps({"dados_ate": ate, "linhas": semana.limpa(linhas)}, ensure_ascii=False, indent=1, allow_nan=False), encoding="utf-8")
    (saida / "estrelas.md").write_text(relatorio(linhas, ate), encoding="utf-8")
    log("separam: " + str([(x["prazo"], x["nota"]) for x in linhas if x["separa"]]))


if __name__ == "__main__":
    main()
