"""Variáveis conhecidas no fechamento do dia do sinal. Nada aqui olha para a frente."""
import numpy as np
import pandas as pd

from comum import aviso, log

GRUPOS = {
    "preco": ["r1", "r2", "r5", "r10", "r20", "r60", "r120", "r252", "d_m20", "d_m50", "d_m200", "rsi", "z1", "z_20", "macd",
              "vol20", "vol_rel", "queda252", "atr", "gap", "posicao_dia"],
    "volume": ["vol_fin", "log_liq", "vol_tend"],
    "relativo": ["ex_m_r5", "ex_m_r20", "ex_s_r5", "ex_s_r20", "anormal5", "beta_ibov", "q_r5", "q_r20", "q_r252"],
    "mercado": ["m_r5", "m_r20", "m_acima50", "ibov_r5", "ibov_r20", "ibov_m200"],
    "macro": ["selic", "selic_d63", "juro3a", "juro3a_d20", "inclinacao", "ipca12", "dolar_r20", "focus_selic", "focus_ipca_rev", "focus_pib_rev",
              "focus_cambio_rev", "ibc12", "inad", "vix", "vix_d5", "sp_r5", "brent_r20", "minerio_r60", "us10_d20"],
    "fundamentos": ["saude", "piotroski", "roe", "margem", "margem_ebit", "div_ebitda", "alavanca", "pl_ativo", "acumulacao",
                    "cresc_receita", "cresc_lucro", "lp", "bp", "ev", "bp_hist", "lp_hist", "lp_setor"],
    "eventos": ["fato5", "fato20", "aviso20", "dias_resultado", "dy252"],
}
TODAS = [v for g in GRUPOS.values() for v in g]
FUND = ["saude", "piotroski", "roe", "margem", "margem_ebit", "div_ebitda", "alavanca", "pl_ativo", "acumulacao", "cresc_receita",
        "cresc_lucro", "financeira", "v_lucro", "v_pl", "v_ebit", "v_divliq", "v_acoes", "ref", "entrega"]


def _por_papel(d):
    c, a, mx, mn, v = d.aj_fechamento, d.aj_abertura, d.aj_maxima, d.aj_minima, d.volume
    r = c.pct_change()
    x = {}
    for n in (1, 2, 5, 10, 20, 60, 120, 252):
        x[f"r{n}"] = c / c.shift(n) - 1
    for n in (20, 50, 200):
        x[f"d_m{n}"] = c / c.rolling(n).mean() - 1
    dif = c.diff()
    sobe = dif.clip(lower=0).ewm(alpha=1 / 14, min_periods=14).mean()
    desce = (-dif.clip(upper=0)).ewm(alpha=1 / 14, min_periods=14).mean()
    x["rsi"] = 100 * sobe / (sobe + desce)
    vol60 = r.rolling(60, min_periods=40).std()
    x["z1"] = r / vol60.shift(1)
    x["z_20"] = (c - c.rolling(20).mean()) / c.rolling(20).std()
    macd = c.ewm(span=12, min_periods=12).mean() - c.ewm(span=26, min_periods=26).mean()
    x["macd"] = (macd - macd.ewm(span=9, min_periods=9).mean()) / c
    x["vol20"] = r.rolling(20).std()
    x["vol_rel"] = x["vol20"] / vol60
    x["queda252"] = c / c.rolling(252, min_periods=120).max() - 1
    tr = pd.concat([mx - mn, (mx - c.shift(1)).abs(), (mn - c.shift(1)).abs()], axis=1).max(axis=1)
    x["atr"] = tr.rolling(14).mean() / c
    x["gap"] = a / c.shift(1) - 1
    x["posicao_dia"] = (c - mn) / (mx - mn).where(mx > mn)
    v20 = v.rolling(20).mean()
    x["vol_fin"] = v / v20.shift(1)
    x["vol_tend"] = v20 / v.rolling(120, min_periods=60).mean()
    x["dy252"] = d.provento.rolling(252, min_periods=60).sum()
    # o ajuste por eventos muda a escala da série; arredonda para que o ruído de ponto flutuante não altere empates e sinais
    return pd.DataFrame(x, index=d.index).round(10)


def _alinha(serie, datas, atraso_dias=0, limite=45):
    """Último valor já publicado em cada data."""
    if serie is None or not len(serie):
        return pd.Series(np.nan, index=datas)
    s = serie.copy()
    s.index = s.index + pd.Timedelta(days=atraso_dias)
    s = s[~s.index.duplicated(keep="last")].sort_index()
    uniao = s.index.union(datas)
    return s.reindex(uniao).ffill(limit=limite).reindex(datas)


def _mensal(serie, datas, atraso):
    if not len(serie):
        return pd.Series(np.nan, index=datas)
    s = serie.copy()
    s.index = s.index + pd.offsets.MonthBegin(1) + pd.Timedelta(days=atraso)
    s = s[~s.index.duplicated(keep="last")].sort_index()
    return s.reindex(s.index.union(datas)).ffill(limit=60).reindex(datas)


def macro(fontes, datas, ano_ini):
    """Séries macroeconômicas já com o atraso de publicação."""
    m = pd.DataFrame(index=datas)
    cdi = fontes.sgs("cdi", ano_ini)
    if not len(cdi):
        raise SystemExit("sem CDI: não há como medir o custo de oportunidade")
    m["cdi"] = _alinha(cdi, datas).fillna(0) / 100  # taxa ao dia
    selic = _alinha(fontes.sgs("selic", ano_ini), datas)
    m["selic"], m["selic_d63"] = selic, selic - selic.shift(63)
    juro = _alinha(fontes.prefixado(), datas)
    m["juro3a"], m["juro3a_d20"], m["inclinacao"] = juro, juro - juro.shift(20), juro - selic
    dolar = _alinha(fontes.sgs("dolar", ano_ini), datas)
    m["dolar_r20"] = dolar.pct_change(20, fill_method=None)
    ipca = fontes.sgs("ipca", ano_ini - 1)
    acum = ((1 + ipca / 100).rolling(12).apply(np.prod, raw=True) - 1) * 100 if len(ipca) else ipca
    m["ipca12"] = _mensal(acum.dropna(), datas, 11)
    ibc = fontes.sgs("ibcbr", ano_ini - 1)
    m["ibc12"] = _mensal((ibc.rolling(3).mean() / ibc.rolling(3).mean().shift(12) - 1).dropna() if len(ibc) else ibc, datas, 50)
    m["inad"] = _mensal(fontes.sgs("inad", ano_ini), datas, 35)
    for nome in ("selic", "ipca", "pib", "cambio"):
        f = fontes.focus(nome)
        col = "focus_selic" if nome == "selic" else f"focus_{nome}_rev"
        if f.empty:
            m[col] = np.nan
            continue
        f = f[f.ano == f.data.dt.year + 1].drop_duplicates("data").set_index("data").mediana.sort_index()
        serie = _alinha(f, datas, 5)  # o boletim sai na segunda seguinte
        if nome == "selic":
            m[col] = serie - selic   # quanto o mercado espera que o juro mude até o fim do ano que vem
        else:
            m[col] = serie - serie.shift(20)
    fora = {n: _alinha(fontes.fred(n), datas, 1) for n in ("brent", "vix", "sp500", "us10")}
    m["vix"], m["vix_d5"] = fora["vix"], fora["vix"] - fora["vix"].shift(5)
    m["sp_r5"] = fora["sp500"].pct_change(5, fill_method=None)
    m["brent_r20"] = fora["brent"].pct_change(20, fill_method=None)
    m["us10_d20"] = fora["us10"] - fora["us10"].shift(20)
    minerio = _mensal(fontes.fred("minerio"), datas, 15)
    m["minerio_r60"] = minerio.pct_change(60, fill_method=None)
    ibov = _alinha(fontes.yahoo("^BVSP", ano_ini), datas, 0, limite=5)
    m["ibov"] = ibov
    m["ibov_r5"], m["ibov_r20"] = ibov.pct_change(5, fill_method=None), ibov.pct_change(20, fill_method=None)
    m["ibov_m200"] = ibov / ibov.rolling(200, min_periods=150).mean() - 1
    return m


def monta(precos, m, raiz_cnpj, setor, fund, ev):
    """precos: b3.universo(). Devolve a tabela (todas as linhas das ações que algum dia foram líquidas)."""
    usa = precos.loc[precos.no_universo, "ticker"].unique()
    t = precos[precos.ticker.isin(usa)].sort_values(["ticker", "data"]).reset_index(drop=True)
    datas = m.index
    t["di"] = datas.get_indexer(t.data)
    t = pd.concat([t, pd.concat([_por_papel(d) for _, d in t.groupby("ticker", sort=False)]).sort_index()], axis=1)
    t["log_liq"] = np.log10(t.liq.where(t.liq > 0))
    t["cnpj"] = t.raiz.map(raiz_cnpj)
    t["setor"] = t.cnpj.map(setor).fillna("sem setor")
    log(f"tabela: {len(t)} linhas, {t.ticker.nunique()} códigos; no universo: {int(t.no_universo.sum())}")

    u = t[t.no_universo]
    g = u.groupby("di")
    mercado = pd.DataFrame({"m_r5": g.r5.mean(), "m_r20": g.r20.mean(), "m_r1": g.r1.mean(),
                            "m_acima50": (u.d_m50 > 0).groupby(u.di).mean()})
    for c in mercado:
        t[c] = t.di.map(mercado[c])
    for c in ("selic", "selic_d63", "juro3a", "juro3a_d20", "inclinacao", "ipca12", "dolar_r20", "focus_selic", "focus_ipca_rev",
              "focus_pib_rev", "focus_cambio_rev", "ibc12", "inad", "vix", "vix_d5", "sp_r5", "brent_r20", "minerio_r60", "us10_d20",
              "ibov_r5", "ibov_r20", "ibov_m200"):
        t[c] = m[c].to_numpy()[t.di]
    # retorno em excesso ao mercado e ao setor
    t["ex_m_r5"], t["ex_m_r20"] = t.r5 - t.m_r5, t.r20 - t.m_r20
    for n in (5, 20):
        s = u.groupby(["di", "setor"])[f"r{n}"].agg(["median", "size"])
        idx = pd.MultiIndex.from_arrays([t.di, t.setor])
        med = s["median"].where((s["size"] >= 3) & (s.index.get_level_values(1) != "sem setor")).reindex(idx).to_numpy()
        t[f"ex_s_r{n}"] = t[f"r{n}"] - np.where(np.isfinite(med), med, t[f"m_r{n}"])
    for n in ("r5", "r20", "r252"):
        t["q_" + n] = u.groupby("di")[n].rank(pct=True).reindex(t.index)
    # sensibilidade à bolsa (120 pregões) e queda "anormal" de 5 dias
    ibov = m.ibov if m.ibov.notna().sum() > 500 else (1 + mercado.m_r1.reindex(range(len(datas))).fillna(0)).cumprod().set_axis(datas)
    ri = ibov.pct_change(fill_method=None).to_numpy()
    t["_ri"] = ri[t.di]
    beta, resid = np.full(len(t), np.nan), np.full(len(t), np.nan)
    for _, d in t.groupby("ticker", sort=False):
        r, f = d.r1.clip(-0.5, 0.5), d["_ri"]
        cov = r.rolling(120, min_periods=80).cov(f)
        var = f.rolling(120, min_periods=80).var()
        b = (cov / var).clip(-3, 5)
        sig = (r - b.shift(1) * f).rolling(60, min_periods=40).std()
        beta[d.index] = b
        resid[d.index] = sig
    t["beta_ibov"] = beta
    t["anormal5"] = (t.r5 - t.beta_ibov * t.ibov_r5.where(t.ibov_r5.notna(), t.m_r5)) / (resid * np.sqrt(5))
    t = t.drop(columns="_ri")

    _fundamentos(t, precos, fund)
    _eventos(t, ev, datas)
    t["anormal5"] = t.anormal5.clip(-15, 15)
    return t


def _fundamentos(t, precos, fund):
    for c in FUND + ["lp", "bp", "ev", "bp_hist", "lp_hist", "lp_setor", "dias_resultado"]:
        if c not in ("ref", "entrega"):
            t[c] = np.nan
    if fund is None or not len(fund):
        aviso("sem fundamentos da CVM")
        return
    base = t.loc[t.cnpj.notna(), ["data", "cnpj"]].reset_index().sort_values("data")
    f = fund[["cnpj"] + FUND].sort_values("entrega")
    j = pd.merge_asof(base, f.astype({"entrega": base.data.dtype}), left_on="data", right_on="entrega", by="cnpj",
                      allow_exact_matches=False, tolerance=pd.Timedelta(days=400)).set_index("index")
    for c in FUND:
        if c not in ("ref", "entrega"):
            t.loc[j.index, c] = j[c].astype(float)
    t["ref_balanco"] = pd.Series(j.ref, index=j.index)
    t.loc[j.index, "dias_resultado"] = (j.data - j.entrega).dt.days
    # valor de mercado: preço do dia x ações do balanço, corrigidas por desdobramentos posteriores
    classes = precos[~precos.ticker.str.endswith("11")].groupby(["data", "raiz"]).fechamento.median()
    preco = np.where(t.ticker.str.endswith("11"), classes.reindex(pd.MultiIndex.from_arrays([t.data, t.raiz])).to_numpy(), t.fechamento)
    ref = t.loc[t.ref_balanco.notna(), ["ref_balanco", "ticker"]].reset_index().sort_values("ref_balanco")
    ref["ref_balanco"] = ref.ref_balanco.astype(t.data.dtype)
    d0 = pd.merge_asof(ref, t[["data", "ticker", "desdobro"]].sort_values("data"), left_on="ref_balanco", right_on="data", by="ticker").set_index("index")
    fator = t.desdobro / d0.desdobro.reindex(t.index)
    valor = preco * t.v_acoes * fator.fillna(1.0)
    valor = pd.Series(valor, index=t.index).where(lambda s: s > 5e7)
    t["lp"] = (t.v_lucro / valor).clip(-1, 1)           # lucro / valor de mercado (maior = mais barata)
    t["bp"] = (t.v_pl / valor).clip(-2, 10)
    t["ev"] = (t.v_ebit / (valor + t.v_divliq).where(lambda s: s > 5e7)).clip(-1, 1)
    for nome in ("bp", "lp"):
        h = t.groupby("ticker", sort=False)[nome].rolling(756, min_periods=250).rank(pct=True)
        t[nome + "_hist"] = h.reset_index(level=0, drop=True).reindex(t.index)
    u = t[t.no_universo]
    med = u.groupby(["di", "setor"]).lp.median()
    t["lp_setor"] = t.lp - med.reindex(pd.MultiIndex.from_arrays([t.di, t.setor])).to_numpy()


def _eventos(t, ev, datas):
    for c in ("fato5", "fato20", "aviso20"):
        t[c] = np.nan
    if ev is None or not len(ev):
        return
    cal = pd.date_range(ev.data.min(), datas[-1])
    idx = pd.MultiIndex.from_arrays([t.data, t.cnpj.fillna("")])
    for nome, tipo, dias in (("fato5", "fato", 7), ("fato20", "fato", 28), ("aviso20", "aviso", 28)):
        q = ev[ev.tipo == tipo].groupby(["data", "cnpj"]).size().unstack("cnpj").reindex(cal).fillna(0.0)
        # só o que foi entregue até a véspera (a entrega pode ocorrer depois do fechamento)
        s = q.rolling(dias, min_periods=1).sum().shift(1).stack()
        t[nome] = s.reindex(idx).to_numpy()
        t.loc[t.cnpj.notna() & (t.data > cal[30]) & t[nome].isna(), nome] = 0.0
