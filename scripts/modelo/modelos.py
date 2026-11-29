"""Regras, modelos estatísticos (andando no tempo) e a pontuação de 0 a 100."""
import warnings

import numpy as np
import pandas as pd
from sklearn.impute import SimpleImputer
from sklearn.isotonic import IsotonicRegression
from sklearn.linear_model import LogisticRegression
from sklearn.pipeline import make_pipeline
from sklearn.preprocessing import FunctionTransformer, StandardScaler

from comum import P
from rotulos import ABERTA, ALVO, PERDA, PRAZO
from variaveis import TODAS


warnings.filterwarnings("ignore", message="Unknown solver options")   # aviso inofensivo entre versões, poluía o registro


def _novo(nome):
    if nome == "logistica":
        return make_pipeline(SimpleImputer(strategy="median", add_indicator=True, keep_empty_features=True), StandardScaler(),
                             FunctionTransformer(np.clip, kw_args={"a_min": -5, "a_max": 5}),
                             LogisticRegression(C=P["experimentos"]["logistica"]["C"], max_iter=200))
    import lightgbm as lgb
    return lgb.LGBMClassifier(n_estimators=150, learning_rate=0.02, num_leaves=15, min_child_samples=1000, subsample=0.8,
                              subsample_freq=1, colsample_bytree=0.7, reg_lambda=10.0, random_state=P["semente"], n_jobs=-1,
                              verbose=-1, deterministic=True, force_row_wise=True)


def matriz(t, colunas=None):
    x = t[colunas or TODAS].to_numpy(dtype=np.float32, na_value=np.nan)
    x[~np.isfinite(x)] = np.nan
    return np.clip(x, -1e6, 1e6)


def anda_no_tempo(t, X, R, k, nome, anos, cdi_liq):
    """Previsões fora da amostra para os anos pedidos.

    Para o ano Y: treina com sinais anteriores a Y-1 cujo resultado terminou antes de Y-1 (limpeza),
    calibra as probabilidades em Y-1 (só resultados terminados antes de Y) e prevê Y."""
    s = R["saidas"][k]
    tipo, ret, saida = s["tipo"], s["ret"], s["saida"]
    ano = t.data.dt.year.to_numpy()
    di = t.di.to_numpy()
    universo = t.no_universo.to_numpy()
    anos_di = pd.Series(ano, index=di).groupby(level=0).first()
    resolvido = universo & np.isin(tipo, (ALVO, PERDA, PRAZO))
    n = len(t)
    prob = np.full((n, 3), np.nan, np.float32)
    exc_esp = np.full(n, np.nan, np.float32)
    base_alvo = np.full(n, np.nan, np.float32)
    amostra = di % 3 == 0     # resultados sobrepostos são redundantes: um pregão a cada três no treino
    custo = R["custo"]
    dur = np.where(saida >= 0, saida - di, 0)
    for y in anos:
        ini_cal = int(anos_di[anos_di >= y - 1].index.min())
        ini_teste = int(anos_di[anos_di >= y].index.min()) if (anos_di >= y).any() else None
        if ini_teste is None:
            continue
        tr = np.flatnonzero(resolvido & amostra & (di < ini_cal) & (saida < ini_cal))
        ca = np.flatnonzero(resolvido & (ano == y - 1) & (saida < ini_teste))
        te = np.flatnonzero(universo & (ano == y) & np.isfinite(s["alvo"]))
        if len(tr) < 3000 or len(ca) < 1000 or not len(te):
            continue
        y_tr = tipo[tr] - 1
        if len(np.unique(y_tr)) < 3:
            continue
        m = _novo(nome).fit(X[tr], y_tr)
        p_ca, p_te = m.predict_proba(X[ca]), m.predict_proba(X[te])
        cal = np.empty_like(p_te)
        for c in range(3):
            iso = IsotonicRegression(out_of_bounds="clip", y_min=0.001, y_max=0.999).fit(p_ca[:, c], tipo[ca] - 1 == c)
            cal[:, c] = iso.predict(p_te[:, c])
        cal /= cal.sum(axis=1, keepdims=True)
        # valor esperado: tamanho médio de cada desfecho no passado
        def media(v, filtro, padrao):
            return float(np.mean(v[filtro])) if filtro.any() else padrao
        rt = media(ret[tr] / s["alvo"][tr], tipo[tr] == ALVO, 1.0)
        rp = media(-ret[tr] / s["perda"][tr], tipo[tr] == PERDA, 1.0)
        mh = media(ret[tr], tipo[tr] == PRAZO, 0.0)
        durs = np.array([media(dur[tr], tipo[tr] == c, 20.0) for c in (ALVO, PERDA, PRAZO)])
        bruto = cal[:, 0] * rt * s["alvo"][te] - cal[:, 1] * rp * s["perda"][te] + cal[:, 2] * mh
        liq = (1 + bruto) * (1 - custo[te]) / (1 + custo[te]) - 1
        exc_esp[te] = liq - np.expm1(cdi_liq[di[te]] * (cal @ durs))
        prob[te] = cal
        base_alvo[te] = np.mean(tipo[tr] == ALVO)
    return {"prob": prob, "excesso": exc_esp, "base_alvo": base_alvo}


def pontua(t, prev, k):
    """Pontuação de 0 a 100 do documento. prev: saída de anda_no_tempo (logística) para a mesma saída."""
    w = P["pesos_documento"]
    nome_saida = k[0]
    alvo, perda = (float(x) / 100 for x in nome_saida.split("_"))

    def lim(v):
        return np.clip(v, 0, 1)

    partes = np.vstack([lim(-t.queda252.to_numpy() / 0.35), t.bp_hist.to_numpy(float), lim(-t.ex_s_r20.to_numpy() / 0.10)])
    with np.errstate(invalid="ignore"):
        cont = np.isfinite(partes).sum(axis=0)
        desconto = np.where(cont > 0, np.nansum(partes, axis=0) / np.maximum(cont, 1), 0.0)
    desconto = np.where(t.cresc_lucro.to_numpy(float) < -0.3, 0.3 * desconto, desconto)  # queda com piora de resultado
    prob = np.nan_to_num(lim(0.5 + (prev["prob"][:, 0] - prev["base_alvo"]) / 0.2))
    rr = np.nan_to_num(0.7 * lim(prev["excesso"] / 0.03)) + 0.3 * min(1.0, alvo / perda / 2)
    confirma = (t.r2.to_numpy() > 0).astype(float)
    noticia = ((t.fato20.to_numpy(float) > 0) | (t.dias_resultado.to_numpy(float) <= 20)).astype(float)
    comp = {"saude": np.nan_to_num(t.saude.to_numpy(float)), "desconto": desconto, "probabilidade": prob, "retorno_risco": rr,
            "catalisadores": 0.5 * confirma + 0.5 * noticia, "dividendos": np.nan_to_num(lim(t.dy252.to_numpy() / 0.08)),
            "liquidez": np.nan_to_num(lim((t.log_liq.to_numpy() - 6.7) / 1.3))}
    total = sum(w[n] * v for n, v in comp.items())
    elegivel = ((t.saude.to_numpy(float) >= P["dados"]["saude_minima"]) & (t.v_pl.to_numpy(float) > 0)
                & t.no_universo.to_numpy() & np.isfinite(prev["excesso"]))
    return total, elegivel, comp


def regra(t, nome):
    """Regras simples. Devolve (sinal, ordem de preferência)."""
    cfg = P["experimentos"][nome]
    s = t.no_universo.to_numpy() & (t.r5.to_numpy() <= cfg["retorno_5_max"])
    if nome == "queda_com_fundamentos":
        s &= t.saude.to_numpy(float) >= P["dados"]["saude_minima"]
    return s, -t.r5.to_numpy()
