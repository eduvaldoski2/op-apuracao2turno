"""Resultado de cada compra possível: entra na abertura seguinte, sai no alvo, no limite de perda ou no prazo."""
import numpy as np

from comum import P

ALVO, PERDA, PRAZO, ABERTA = 1, 2, 3, 4


def chave(alvo, perda):
    return f"{int(round(alvo * 100))}_{int(round(perda * 100))}"


def saidas():
    return [chave(a, p) for a, p in P["saidas"]["pares_alvo_perda"]] + ["atr"]


def _alvos(t, nome):
    if nome == "atr":
        c = P["saidas"]["atr"]
        atr = t.atr.to_numpy()
        return (np.clip(c["alvo_x"] * atr, *c["alvo_lim"]), np.clip(c["perda_x"] * atr, *c["perda_lim"]))
    a, p = (float(x) / 100 for x in nome.split("_"))
    return np.full(len(t), a), np.full(len(t), p)


def custo_por_lado(liq):
    c = P["custos"]
    desliza = np.full(np.shape(liq), c["escorregamento"][-1][1])
    for minimo, taxa in reversed(c["escorregamento"]):
        desliza = np.where(liq >= minimo, taxa, desliza)
    return c["taxas_b3"] + c["corretagem"] + desliza


def rotula(t, n_dias, nomes=None):
    """t ordenada por (ticker, data). Devolve {(saida, prazo): dict de vetores alinhados às linhas de t}.

    Regras: não compra se abrir acima de fechamento x (1+gap); sem venda no dia da compra; abertura além
    do alvo ou do limite sai no preço de abertura; alvo e limite no mesmo dia = limite primeiro; ação que
    some da bolsa sai pelo último preço."""
    nomes = nomes or saidas()
    prazos = P["saidas"]["horizontes_pregoes"]
    hmax = max(prazos)
    n = len(t)
    cdi_dim = n_dias
    base = {k: _alvos(t, k) for k in nomes}
    out = {(k, h): {"ret": np.full(n, np.nan, np.float32), "tipo": np.zeros(n, np.int8), "saida": np.full(n, -1, np.int32),
                    "alvo": base[k][0].astype(np.float32), "perda": base[k][1].astype(np.float32)} for k in nomes for h in prazos}
    entrada_di = np.full(n, -1, np.int32)
    preco_entrada = np.full(n, np.nan)
    tickers = t.ticker.to_numpy()
    inicios = np.flatnonzero(np.r_[True, tickers[1:] != tickers[:-1]])
    fins = np.r_[inicios[1:], n]
    O, H, L, C = (t["aj_" + k].to_numpy() for k in ("abertura", "maxima", "minima", "fechamento"))
    di = t.di.to_numpy()
    gap = P["carteira"]["gap_max"]
    for a, b in zip(inicios, fins):
        m = b - a
        sumiu = di[b - 1] < cdi_dim - 20
        extra = hmax + 1
        falta = np.full(extra, C[b - 1] if sumiu else np.nan)
        o, h, l, c = (np.concatenate([v[a:b], falta]) for v in (O, H, L, C))
        d = np.concatenate([di[a:b], np.full(extra, di[b - 1])])
        J = np.arange(m)[:, None] + 1 + np.arange(hmax)[None, :]       # linhas dos dias após o sinal
        mo, mh, ml, mc = o[J], h[J], l[J], c[J]
        pc = mo[:, 0].copy()
        ok = (pc > 0) & (pc <= C[a:b] * (1 + gap))
        ok[-1] = False                                                  # ainda não há pregão seguinte
        entrada_di[a:b] = np.where(ok, d[J[:, 0]], -1)
        preco_entrada[a:b] = np.where(ok, pc, np.nan)
        disponivel = np.isfinite(mc)
        n_disp = disponivel.sum(axis=1)
        for k in nomes:
            alvo, perda = base[k][0][a:b], base[k][1][a:b]
            pa, pp = pc * (1 + alvo), pc * (1 - perda)
            with np.errstate(invalid="ignore"):
                gp = mo <= pp[:, None]
                ga = (mo >= pa[:, None]) & ~gp
                sp = gp | (~ga & (ml <= pp[:, None]))
                al = ~sp & (ga | (mh >= pa[:, None]))
            sp[:, 0] = al[:, 0] = False                                 # sem venda no dia da compra
            toca = sp | al
            primeiro = np.where(toca.any(axis=1), toca.argmax(axis=1), hmax)
            lin = np.arange(m)
            pk = np.minimum(primeiro, hmax - 1)
            foi_perda = sp[lin, pk]
            r_toque = np.where(foi_perda, np.where(gp[lin, pk], mo[lin, pk] / pc - 1, -perda),
                               np.where(ga[lin, pk], mo[lin, pk] / pc - 1, alvo))
            tipo_toque = np.where(foi_perda, PERDA, ALVO)
            for prazo in prazos:
                bateu = primeiro < prazo
                cheio = n_disp >= prazo
                ult = np.clip(np.where(cheio, prazo, n_disp) - 1, 0, hmax - 1)
                r_prazo = mc[lin, ult] / pc - 1
                ret = np.where(bateu, r_toque, r_prazo)
                tipo = np.where(bateu, tipo_toque, np.where(cheio, PRAZO, ABERTA))
                fim = np.where(bateu, pk, ult)
                vale = ok & np.isfinite(ret) & (n_disp >= 1) & np.isfinite(alvo)
                o_ = out[(k, prazo)]
                o_["ret"][a:b] = np.where(vale, ret, np.nan)
                o_["tipo"][a:b] = np.where(vale, tipo, 0)
                o_["saida"][a:b] = np.where(vale, d[J[lin, fim]], -1)
    return {"entrada": entrada_di, "preco": preco_entrada, "custo": custo_por_lado(t.liq.to_numpy()), "saidas": out}


def liquido(R, k):
    """Retorno líquido de custos (sem imposto)."""
    x = R["saidas"][k]
    c = R["custo"]
    return (1 + x["ret"]) * (1 - c) / (1 + c) - 1


def excesso(R, k, acum_cdi):
    """Retorno líquido menos o CDI líquido do mesmo período. acum_cdi[i] = soma dos log(1+taxa) dos i primeiros dias."""
    x = R["saidas"][k]
    ent, sai = R["entrada"], x["saida"]
    ok = (ent >= 0) & (sai >= 0)
    cdi = np.where(ok, np.expm1(acum_cdi[np.where(ok, sai + 1, 0)] - acum_cdi[np.where(ok, np.minimum(ent + 1, sai + 1), 0)]), np.nan)
    return liquido(R, k) - cdi
