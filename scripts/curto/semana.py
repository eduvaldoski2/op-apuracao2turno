"""Prazos curtos: até onde o preço vai depois de cada condição, quanto sobra, e se vale escolher pela janela recente.

Pesquisa com dados públicos (B3, Banco Central, Yahoo). Não indica compra e não muda nenhuma regra.
Uso: python3 semana.py --dados DIR --saida DIR [--offline]"""
import argparse
import json
import sys
from pathlib import Path

import numpy as np
import pandas as pd
from scipy.stats import norm

AQUI = Path(__file__).resolve().parent
sys.path.insert(0, str(AQUI.parent / "modelo"))
import b3                                   # noqa: E402
import rotulos                              # noqa: E402
import variaveis                            # noqa: E402
from comum import AVISOS, P, log            # noqa: E402
from fontes import Fontes                   # noqa: E402

R = json.loads((AQUI / "protocolo_curto.json").read_text(encoding="utf-8"))
JANELAS, SAIDAS, NIVEIS = R["janelas_pregoes"], [tuple(x) for x in R["saidas"]], R["niveis"]
QUANTIS = (0.25, 0.5, 0.75)


def nome_saida(s):
    alvo, perda = s
    if alvo is None:
        return "sem alvo"
    return f"alvo {100 * alvo:.0f}%" + (f" e perda {100 * perda:.0f}%" if perda else "")


# ---------- o que aconteceu depois de cada fechamento ----------
def _sai(ent, ow, hw, lw, alvo, perda):
    """Preço de saída pelo alvo ou pela perda dentro da janela (NaN se não houve). No mesmo dia, a perda vale primeiro."""
    preco = np.full(len(ent), np.nan)
    for q in range(ow.shape[1]):
        if perda is not None:
            stp, livre = ent * (1 - perda), np.isnan(preco)
            preco = np.where(livre & (ow[:, q] <= stp), ow[:, q], np.where(livre & (lw[:, q] <= stp), stp, preco))
        if alvo is not None:
            tgt, livre = ent * (1 + alvo), np.isnan(preco)
            preco = np.where(livre & (ow[:, q] >= tgt), ow[:, q], np.where(livre & (hw[:, q] >= tgt), tgt, preco))
    return preco


def resultados(t, n_dias, H):
    """t ordenada por (ticker, data), com di e colunas aj_*. Compra na abertura de i+1; vende de i+2 a i+1+H.

    Devolve (ret [linhas x saídas], alto, baixo): ganho líquido por saída e o quanto o preço chegou a subir e a cair
    em relação à compra. NaN onde a janela não está completa."""
    n = len(t)
    ret = np.full((n, len(SAIDAS)), np.nan)
    alto, baixo = np.full(n, np.nan), np.full(n, np.nan)
    O, Hi, Lo, C = (t["aj_" + k].to_numpy(float) for k in ("abertura", "maxima", "minima", "fechamento"))
    di = t.di.to_numpy()
    custo = rotulos.custo_por_lado(t.liq.to_numpy(float))
    tk = t.ticker.to_numpy()
    ini = np.flatnonzero(np.r_[True, tk[1:] != tk[:-1]])
    for a, b in zip(ini, np.r_[ini[1:], n]):
        m = b - a
        sumiu = di[b - 1] < n_dias - 20
        enche = np.full(H + 1, C[b - 1] if sumiu else np.nan)
        o, h, l, c = (np.r_[x[a:b], enche] for x in (O, Hi, Lo, C))
        i = np.arange(m - 1)                                  # precisa existir o pregão da compra
        i = i[di[a + i + 1] == di[a + i] + 1]                 # sem negócio no dia seguinte: não compra
        if not len(i):
            continue
        ent = o[i + 1]
        quando = i[:, None] + np.arange(2, H + 2)[None, :]    # pregões em que pode vender
        ow, hw, lw = o[quando], h[quando], l[quando]
        fim = c[i + H + 1]
        completo = np.isfinite(fim) & (ent > 0)
        k = custo[a + i]
        linhas = a + i[completo]
        for j, (alvo, perda) in enumerate(SAIDAS):
            preco = _sai(ent, ow, hw, lw, alvo, perda)
            preco = np.where(np.isnan(preco), fim, preco)
            ret[linhas, j] = (preco * (1 - k) / (ent * (1 + k)) - 1)[completo]
        alto[linhas] = (hw.max(axis=1) / ent - 1)[completo]
        baixo[linhas] = (lw.min(axis=1) / ent - 1)[completo]
    return ret, alto, baixo


# ---------- condições, todas conhecidas no fechamento ----------
def condicoes(t):
    """Devolve {nome: (por_acao, máscara)}. As percentuais do dia são entre as ações do universo naquele dia."""
    u = t.no_universo
    pct = lambda c: t[c].where(u).groupby(t.di).rank(pct=True)
    vol, sem = pct("vol20"), pct("r5")
    topo20 = t.aj_fechamento >= t.groupby("ticker").aj_fechamento.transform(lambda s: s.rolling(20).max())
    fundo20 = t.aj_fechamento <= t.groupby("ticker").aj_fechamento.transform(lambda s: s.rolling(20).min())
    por_acao = {
        "caiu 10% ou mais na semana": t.r5 <= -0.10,
        "caiu 15% ou mais na semana": t.r5 <= -0.15,
        "subiu 10% ou mais na semana": t.r5 >= 0.10,
        "caiu 5% ou mais no dia": t.r1 <= -0.05,
        "subiu 5% ou mais no dia": t.r1 >= 0.05,
        "volume em dobro e alta no dia": (t.vol_fin >= 2) & (t.r1 > 0),
        "volume em dobro e queda no dia": (t.vol_fin >= 2) & (t.r1 < 0),
        "maior fechamento em 20 pregões": topo20,
        "menor fechamento em 20 pregões": fundo20,
        "perto da máxima de um ano": t.queda252 >= -0.02,
        "índice de força abaixo de 30": t.rsi < 30,
        "índice de força acima de 70": t.rsi > 70,
        "entre as 10% que mais oscilam": vol > 0.9,
        "entre as 10% que menos oscilam": vol <= 0.1,
        "entre as 10% melhores da semana": sem > 0.9,
        "entre as 10% piores da semana": sem <= 0.1,
        "abriu 3% ou mais acima": t.gap >= 0.03,
        "abriu 3% ou mais abaixo": t.gap <= -0.03,
        "em alta de longo prazo e caiu 5% na semana": (t.d_m200 > 0) & (t.r5 <= -0.05),
        "oscila muito e subiu na semana": (vol > 0.9) & (t.r5 > 0),
    }
    mercado = {
        "Ibovespa caiu 5% ou mais na semana": t.ibov_r5 <= -0.05,
        "Ibovespa subiu 5% ou mais na semana": t.ibov_r5 >= 0.05,
        "dólar caiu 3% ou mais na semana": t.dolar_r5 <= -0.03,
        "dólar subiu 3% ou mais na semana": t.dolar_r5 >= 0.03,
        "menos de 30% das ações acima da média de 50": t.largura < 0.3,
        "mais de 70% das ações acima da média de 50": t.largura > 0.7,
    }
    out = {"todas as ações (referência)": (False, u.to_numpy())}
    for por, grupo in ((True, por_acao), (False, mercado)):
        for nome, m in grupo.items():
            out[nome] = (por, (m.fillna(False) & u).to_numpy(bool))
    return out


# ---------- incerteza ----------
def limite_inferior(por_sem, alfa):
    """Limite inferior unilateral da média semanal, agrupando as semanas em blocos de 4."""
    x = np.asarray(por_sem, float)
    nb = len(x) // 4
    if nb < 8:
        return None
    b = np.array([p.mean() for p in np.array_split(x, nb)])
    return float(x.mean() - norm.ppf(1 - alfa) * b.std(ddof=1) / np.sqrt(nb))


# ---------- o que aconteceu em cada condição ----------
def mede(x):
    """x: dicionário com ret [casos x saídas], alto, baixo, cdi, media_dia [casos x saídas], semana."""
    n = len(x["alto"])
    if n < 30:
        return None
    return {"casos": int(n), "semanas": int(len(np.unique(x["semana"]))),
            "alcancou": {f"{q:.2f}": float(np.quantile(x["alto"], 1 - q)) for q in QUANTIS},   # nível alcançado em q das vezes
            "caiu_ate": {f"{q:.2f}": float(np.quantile(x["baixo"], q)) for q in QUANTIS},
            "chegou": [float((x["alto"] >= v).mean()) for v in NIVEIS],
            "caiu": [float((x["baixo"] <= -v).mean()) for v in NIVEIS],
            "cdi": float(x["cdi"].mean()),
            "ganho": [float(v) for v in x["ret"].mean(axis=0)],
            "positivas": [float(v) for v in (x["ret"] > 0).mean(axis=0)],
            "acima_do_dia": [float(v) for v in (x["ret"] - x["media_dia"]).mean(axis=0)]}


# ---------- quanto é custo (descritivo, acrescentado depois do primeiro resultado; não entra no critério) ----------
def sem_custo(ret, k):
    """Desfaz o custo por lado k de um ganho líquido."""
    return (1 + ret) * (1 + k[:, None]) / (1 - k[:, None]) - 1


def custos(ret, k, grupos):
    out = {}
    for nome, m in grupos.items():
        if m.sum() < 30:
            continue
        out[nome] = {"casos": int(m.sum()), "custo_ida_e_volta": float(2 * k[m].mean()),
                     "antes_dos_custos": [float(v) for v in sem_custo(ret[m], k[m]).mean(axis=0)],
                     "liquido": [float(v) for v in ret[m].mean(axis=0)]}
    return out


# ---------- escolher pela janela recente ----------
def janela_recente(di, ret, cdi_dia_h, masc, H, di0, di1):
    """A cada H pregões escolhe o par (condição, saída) melhor no passado recente, só com resultados já encerrados."""
    J = R["janela_curta"]
    dias = int(di.max()) + 1
    nc, ns = len(masc), ret.shape[1]
    soma, pos = (np.zeros((nc, ns, dias)) for _ in range(2))
    cont = np.zeros((nc, dias))
    for c, m in enumerate(masc):
        d = di[m]
        cont[c] = np.bincount(d, minlength=dias)
        for j in range(ns):
            soma[c, j] = np.bincount(d, weights=ret[m, j], minlength=dias)
            pos[c, j] = np.bincount(d, weights=(ret[m, j] > 0).astype(float), minlength=dias)
    zero = lambda x: np.concatenate([np.zeros(x.shape[:-1] + (1,)), np.cumsum(x, axis=-1)], axis=-1)
    acs, acp, acc = zero(soma), zero(pos), zero(cont)
    todos = np.bincount(di, minlength=dias)
    media_todas = np.stack([np.bincount(di, weights=ret[:, j], minlength=dias) for j in range(ns)]) / np.maximum(todos, 1)
    out = []
    for criterio in J["escolha_por"]:
        ac = acs if criterio == "ganho" else acp
        for janela in J["janelas_passado_pregoes"]:
            fases = []
            for fase in range(H):
                linhas = []
                for hoje in range(di0 + fase, di1 + 1, H):
                    fim = hoje - H - 1                       # último sinal cujo resultado já se conhece hoje
                    if fim < 1 or not todos[hoje]:
                        continue
                    ini = 0 if janela is None else max(0, fim - janela + 1)
                    n = acc[:, fim + 1] - acc[:, ini]
                    nota = np.where(n[:, None] >= J["minimo_de_casos"], (ac[:, :, fim + 1] - ac[:, :, ini]) / np.maximum(n[:, None], 1), -np.inf)
                    if not np.isfinite(nota.max()):
                        continue
                    c, j = np.unravel_index(int(np.argmax(nota)), nota.shape)
                    cdi = float(cdi_dia_h[hoje])
                    m = masc[c] & (di == hoje)
                    if m.any():
                        linhas.append((ret[m, j].mean(), cdi, media_todas[j, hoje], (ret[m, j] > 0).mean(), 1))
                    else:                                    # nenhuma ação na condição: o dinheiro rende CDI
                        linhas.append((cdi, cdi, media_todas[j, hoje], np.nan, 0))
                a = np.array(linhas, float)
                anos = H * len(a) / 252
                fases.append({"rodadas": len(a), "ganho": a[:, 0].mean(), "cdi": a[:, 1].mean(), "todas": a[:, 2].mean(),
                              "positivas": np.nanmean(a[:, 3]), "comprou": a[:, 4].mean(),
                              "ao_ano": np.prod(1 + a[:, 0]) ** (1 / anos) - 1, "cdi_ao_ano": np.prod(1 + a[:, 1]) ** (1 / anos) - 1,
                              "pior": a[:, 0].min()})
            f = pd.DataFrame(fases)
            out.append({"escolha_por": criterio, "passado": janela, **{k: float(f[k].mean()) for k in f},
                        "ao_ano_min": float(f.ao_ano.min()), "ao_ano_max": float(f.ao_ano.max())})
    return out


# ---------- correlação na janela curta ----------
MEDIDAS = {"r1": "retorno do dia", "r5": "retorno da semana", "r20": "retorno do mês", "vol_fin": "volume do dia sobre a média",
           "vol20": "quanto oscila", "rsi": "índice de força", "d_m50": "distância da média de 50", "queda252": "distância da máxima de um ano",
           "gap": "salto na abertura", "posicao_dia": "onde fechou dentro do dia"}


def correlacoes(t, seguinte, periodos, H):
    """Correlação de postos entre ações, dia a dia, com o retorno dos pregões seguintes. t com dias sem sobreposição."""
    u = (t.no_universo.to_numpy() & np.isfinite(seguinte))
    di = t.di.to_numpy()[u]
    y = pd.Series(seguinte[u]).groupby(di).rank()
    out = []
    for col, nome in MEDIDAS.items():
        x = pd.Series(t[col].to_numpy(float)[u]).groupby(di).rank()
        q = pd.DataFrame({"x": x, "y": y, "di": di}).dropna()
        for c in ("x", "y"):
            q[c] -= q.groupby("di")[c].transform("mean")
        g = q.assign(xy=q.x * q.y, xx=q.x ** 2, yy=q.y ** 2).groupby("di")[["xy", "xx", "yy"]].sum()
        ic = (g.xy / np.sqrt(g.xx * g.yy)).replace([np.inf, -np.inf], np.nan).dropna()
        linha = {"medida": nome}
        for p, (a, b) in periodos.items():
            s = ic[(ic.index >= a) & (ic.index <= b)]
            v = s.iloc[::H]
            linha[p] = None if len(v) < 10 else {"media": float(s.mean()), "t": float(v.mean() / v.std(ddof=1) * np.sqrt(len(v)))}
        out.append(linha)
    return out


# ---------- estudo ----------
def analisa(t, datas, cdi_dia, ibov, dolar):
    """t: tabela por (ticker, data) com no_universo e variáveis; datas: pregões."""
    t = t.reset_index(drop=True)
    n = len(datas)
    di = t.di.to_numpy()
    t["ibov_r5"] = ibov.pct_change(5, fill_method=None).to_numpy()[di]
    t["dolar_r5"] = dolar.pct_change(5, fill_method=None).to_numpy()[di]
    t["largura"] = t.di.map((t.d_m50 > 0)[t.no_universo].groupby(t.di[t.no_universo]).mean())
    conds = condicoes(t)
    semana = datas[di].to_period("W").asi8
    acum = np.r_[1.0, np.cumprod(1 + cdi_dia.to_numpy(float))]
    faixa = lambda a, b: (int(datas.searchsorted(pd.Timestamp(a))), int(datas.searchsorted(pd.Timestamp(b), side="right")) - 1)
    trios = len(JANELAS) * (len(conds) - 1) * len(SAIDAS)
    saida = {"protocolo": R["versao"], "dados_ate": str(datas[-1].date()), "trios_testados": trios, "saidas": [nome_saida(s) for s in SAIDAS],
             "niveis": NIVEIS, "janelas": {}}
    passou = []
    for H in JANELAS:
        ret, alto, baixo = resultados(t, n, H)
        vale = t.no_universo.to_numpy() & np.isfinite(alto)
        dv = di[vale]
        rv, av, bv, sv = ret[vale], alto[vale], baixo[vale], semana[vale]
        ate = np.arange(n)
        cdi_h = acum[np.minimum(ate + 1 + H, n)] / acum[np.minimum(ate + 1, n)] - 1       # do dia da compra até a venda
        cv = cdi_h[dv]
        cont = np.maximum(np.bincount(dv, minlength=n), 1)
        media_dia = np.stack([np.bincount(dv, weights=rv[:, j], minlength=n) / cont for j in range(len(SAIDAS))], axis=1)[dv]
        ultimo = int(dv.max())
        periodos = {"antes": faixa(*R["periodos"]["antes"]), "depois": (faixa(R["periodos"]["depois"][0], datas[-1])[0], ultimo),
                    "12 meses": (ultimo - R["periodos"]["ultimos_12_meses_pregoes"] + 1, ultimo)}
        em = {p: (dv >= a) & (dv <= b) for p, (a, b) in periodos.items()}
        masc = {k: m[vale] for k, (_, m) in conds.items()}
        pega = lambda m: {"ret": rv[m], "alto": av[m], "baixo": bv[m], "cdi": cv[m], "media_dia": media_dia[m], "semana": sv[m]}
        linhas = []
        for nome, (por_acao, _) in conds.items():
            linhas.append({"condicao": nome, "por_acao": por_acao, **{p: mede(pega(masc[nome] & em[p])) for p in periodos}})
        for x in linhas[1:]:
            m = masc[x["condicao"]] & em["antes"]
            a = x["antes"]
            if not a:
                continue
            acima = pd.DataFrame(rv[m] - cv[m][:, None]).groupby(sv[m]).mean().to_numpy()
            for j in range(len(SAIDAS)):
                if a["ganho"][j] - a["cdi"] <= 0 or (x["por_acao"] and a["acima_do_dia"][j] <= 0):
                    continue
                lim = limite_inferior(acima[:, j], 0.05 / trios)
                if lim is not None and lim > 0:
                    passou.append({"janela": H, "condicao": x["condicao"], "saida": nome_saida(SAIDAS[j]), "j": j, "por_acao": x["por_acao"],
                                   "depois": x["depois"], "acima_depois": None if not x["depois"] else
                                   pd.Series(rv[masc[x["condicao"]] & em["depois"], j] - cv[masc[x["condicao"]] & em["depois"]]
                                             ).groupby(sv[masc[x["condicao"]] & em["depois"]]).mean().to_numpy()})
        nomes = [k for k in conds if k != next(iter(conds))]
        recente = {p: janela_recente(dv, rv, cdi_h, [masc[k] for k in nomes], H, a, b) for p, (a, b) in periodos.items() if p != "12 meses"}
        fim = np.full(len(t), np.nan)
        fim[vale] = rv[:, SAIDAS.index((None, None))]
        k = rotulos.custo_por_lado(t.liq.to_numpy(float))[vale]
        grandes = t.liq.to_numpy(float)[vale] >= 50e6
        quanto_custa = {p: custos(rv, k, {"todas": em[p], "mais negociadas (R$ 50 milhões ou mais por dia)": em[p] & grandes}) for p in periodos}
        saida["janelas"][str(H)] = {"custos": quanto_custa, "periodos": {p: [str(datas[a].date()), str(datas[b].date())] for p, (a, b) in periodos.items()},
                                    "condicoes": linhas, "janela_recente": recente, "correlacoes": correlacoes(t, fim, periodos, H)}
        log(f"janela de {H} pregões: pronta")
    aprovados = []
    for x in passou:
        d, j = x["depois"], x["j"]
        if not d:
            continue
        lim = limite_inferior(x["acima_depois"], 0.05 / len(passou))
        if lim is not None and lim > 0 and (not x["por_acao"] or d["acima_do_dia"][j] > 0):
            aprovados.append({k: x[k] for k in ("janela", "condicao", "saida")})
    saida["passaram_antes"] = [{k: x[k] for k in ("janela", "condicao", "saida")} for x in passou]
    saida["aprovados"] = aprovados
    saida["avisos"] = AVISOS
    return saida


# ---------- texto ----------
def pc(v, casas=2):
    return "—" if v is None or not np.isfinite(v) else f"{100 * v:+.{casas}f}%".replace(".", ",")


def relatorio(r):
    s = [f"# Prazos curtos ({r['protocolo']})", "", f"Dados da B3 até {r['dados_ate']}.", "", f"Operação: {R['operacao']}", "",
         f"**Trios (janela, condição, saída) testados: {r['trios_testados']}. Passaram em 2015–2022: {len(r['passaram_antes'])}. "
         f"Aprovados nos dois períodos: {len(r['aprovados'])}.**", ""]
    for x in r["aprovados"]:
        s.append(f"- {x['janela']} pregões · {x['condicao']} · {x['saida']}")
    for H, j in r["janelas"].items():
        s += ["", f"# Janela de {H} pregões", ""]
        for p in ("antes", "depois", "12 meses"):
            a, b = j["periodos"][p]
            s += [f"## {H} pregões, {p} ({a} a {b}): até onde o preço vai", "",
                  "| Condição | casos | alta alcançada em 3 de 4 | em metade | em 1 de 4 | queda em metade | "
                  + " | ".join(f"chegou a +{100 * v:.0f}% / caiu {100 * v:.0f}%" for v in r["niveis"]) + " |",
                  "|---" * (6 + len(r["niveis"])) + "|"]
            for x in j["condicoes"]:
                m = x[p]
                if not m:
                    s.append(f"| {x['condicao']} | poucos |" + " |" * (4 + len(r["niveis"])))
                    continue
                s.append(f"| {x['condicao']} | {m['casos']} | {pc(m['alcancou']['0.75'])} | {pc(m['alcancou']['0.50'])} | {pc(m['alcancou']['0.25'])} | "
                         f"{pc(m['caiu_ate']['0.50'])} | " + " | ".join(f"{100 * a_:.0f}% / {100 * b_:.0f}%" for a_, b_ in zip(m["chegou"], m["caiu"])) + " |")
            s += ["", f"## {H} pregões, {p}: ganho líquido médio por operação, por saída", "",
                  "| Condição | CDI no prazo | " + " | ".join(r["saidas"]) + " |", "|---" * (2 + len(r["saidas"])) + "|"]
            for x in j["condicoes"]:
                m = x[p]
                s.append(f"| {x['condicao']} | " + ("poucos" + " |" * (1 + len(r["saidas"])) if not m else
                         f"{pc(m['cdi'])} | " + " | ".join(pc(v) for v in m["ganho"]) + " |"))
            s.append("")
        for p, linhas in j["janela_recente"].items():
            s += [f"## {H} pregões: escolher pela janela recente, {p}", "",
                  "| Escolha por | passado usado (pregões) | ganho médio por rodada | CDI | todas as ações | vezes com lucro | ao ano | CDI ao ano | ao ano nas fases | pior rodada |",
                  "|---" * 10 + "|"]
            for x in linhas:
                s.append(f"| {x['escolha_por']} | {int(x['passado']) if x['passado'] else 'tudo'} | {pc(x['ganho'])} | {pc(x['cdi'])} | {pc(x['todas'])} | "
                         f"{100 * x['positivas']:.0f}% | {pc(x['ao_ano'], 1)} | {pc(x['cdi_ao_ano'], 1)} | {pc(x['ao_ano_min'], 1)} a {pc(x['ao_ano_max'], 1)} | {pc(x['pior'], 1)} |")
            s.append("")
        s += [f"## {H} pregões: quanto é custo", "", "| Período e grupo | custo de ida e volta | " + " | ".join(r["saidas"]) + " |",
              "|---" * (2 + len(r["saidas"])) + "|"]
        for p, grupos in j["custos"].items():
            for nome, g in grupos.items():
                s.append(f"| {p}, {nome}, antes dos custos | {pc(g['custo_ida_e_volta'])} | " + " | ".join(pc(v) for v in g["antes_dos_custos"]) + " |")
                s.append(f"| {p}, {nome}, depois dos custos | {pc(g['custo_ida_e_volta'])} | " + " | ".join(pc(v) for v in g["liquido"]) + " |")
        s.append("")
        s += [f"## {H} pregões: correlação com o retorno seguinte", "", "| Medida | 2015–2022 (t) | 2023 em diante (t) | últimos 12 meses (t) |", "|---|---|---|---|"]
        for x in j["correlacoes"]:
            f = lambda m: "—" if not m else f"{m['media']:+.3f} ({m['t']:+.1f})".replace(".", ",")
            s.append(f"| {x['medida']} | {f(x['antes'])} | {f(x['depois'])} | {f(x['12 meses'])} |")
    s += ["", "## Avisos", ""] + [f"- {a}" for a in r["avisos"]]
    return "\n".join(s) + "\n"


def limpa(o):
    if isinstance(o, dict):
        return {k: limpa(v) for k, v in o.items()}
    if isinstance(o, list):
        return [limpa(v) for v in o]
    if isinstance(o, (float, np.floating)):
        return None if not np.isfinite(o) else round(float(o), 6)
    if isinstance(o, np.integer):
        return int(o)
    return o


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--dados", required=True)
    ap.add_argument("--saida", required=True)
    ap.add_argument("--offline", action="store_true")
    a = ap.parse_args()
    fontes = Fontes(a.dados, a.offline)
    fontes.complementa = True
    ano0 = P["dados"]["ano_inicial"]
    precos = b3.universo(b3.ajusta(b3.carrega(fontes, ano0, fontes.hoje.year)))
    datas = pd.DatetimeIndex(sorted(precos.data.unique()))
    usa = precos.loc[precos.no_universo, "ticker"].unique()
    t = precos[precos.ticker.isin(usa)].sort_values(["ticker", "data"]).reset_index(drop=True)
    t["di"] = datas.get_indexer(t.data)
    t = pd.concat([t, pd.concat([variaveis._por_papel(x) for _, x in t.groupby("ticker", sort=False)]).sort_index()], axis=1)
    log(f"{len(datas)} pregões até {datas[-1].date()}; {t.ticker.nunique()} códigos")
    cdi = variaveis._alinha(fontes.sgs("cdi", ano0), datas).fillna(0) / 100
    if cdi.sum() == 0:
        raise SystemExit("sem CDI")
    ibov = variaveis._alinha(fontes.yahoo("^BVSP", ano0), datas, 0, limite=5)
    dolar = variaveis._alinha(fontes.sgs("dolar", ano0), datas)
    r = limpa(analisa(t, datas, cdi, ibov, dolar))
    saida = Path(a.saida)
    saida.mkdir(parents=True, exist_ok=True)
    (saida / "curto.json").write_text(json.dumps(r, ensure_ascii=False, indent=1, allow_nan=False), encoding="utf-8")
    (saida / "curto.md").write_text(relatorio(r), encoding="utf-8")
    log(f"aprovados: {len(r['aprovados'])}")


if __name__ == "__main__":
    main()
