"""Colocação aprendida: prevê quem vai render mais que as outras nos 21 pregões seguintes.

Reaprende a cada trimestre usando só resultados já encerrados antes do trimestre."""
import warnings

import numpy as np
import pandas as pd
from sklearn.linear_model import Ridge

from comum import P, log

PRAZO = 21
warnings.filterwarnings("ignore", message="X does not have valid feature names")   # aviso inofensivo que enchia o registro


def alvo(t, M):
    """Posição relativa, no dia, do retorno da abertura de s+1 à abertura de s+1+PRAZO. NaN se ainda não encerrou."""
    n = len(M.datas)
    di, tk = t.di.to_numpy(), M.tk
    ini, fim = di + 1, di + 1 + PRAZO
    ok = fim < n
    preco = np.where(np.isfinite(M.abre), M.abre, M.ultimo)
    r = np.full(len(t), np.nan)
    r[ok] = preco[fim[ok], tk[ok]] / M.abre[ini[ok], tk[ok]] - 1
    r = pd.Series(r, index=t.index).where(t.no_universo)
    return r.groupby(t.di).rank(pct=True)


def preve(t, M, X, anos):
    """Devolve {ml_arvores, ml_linear, ml_media}: Series alinhadas a t, só nos anos pedidos."""
    import lightgbm as lgb
    y = alvo(t, M).to_numpy()
    di = t.di.to_numpy()
    universo = t.no_universo.to_numpy()
    # para a regressão, cada variável vira posição relativa no dia (ausente = meio)
    R = np.empty_like(X)
    grupos = pd.Series(di[universo])
    for j in range(X.shape[1]):
        col = np.full(len(t), np.nan, np.float32)
        col[universo] = pd.Series(X[universo, j]).groupby(grupos).rank(pct=True).to_numpy()
        R[:, j] = np.nan_to_num(col - 0.5)
    trimestre = (t.data.dt.year * 4 + (t.data.dt.month - 1) // 3).to_numpy()
    ano = t.data.dt.year.to_numpy()
    saida = {n: np.full(len(t), np.nan) for n in ("ml_arvores", "ml_linear")}
    quais = np.unique(trimestre[universo & np.isin(ano, list(anos))])
    feitos = 0
    for q in quais:
        te = np.flatnonzero(universo & (trimestre == q))
        comeco = di[te].min()
        tr = np.flatnonzero(universo & (di % 5 == 0) & (di + 1 + PRAZO < comeco) & np.isfinite(y))
        if len(tr) < 5000:
            continue
        m = lgb.LGBMRegressor(n_estimators=200, learning_rate=0.02, num_leaves=15, min_child_samples=1000, subsample=0.8,
                              subsample_freq=1, colsample_bytree=0.7, reg_lambda=10.0, random_state=P["semente"], n_jobs=-1,
                              verbose=-1, deterministic=True, force_row_wise=True).fit(X[tr], y[tr] - 0.5)
        saida["ml_arvores"][te] = m.predict(X[te])
        saida["ml_linear"][te] = Ridge(alpha=100.0).fit(R[tr], y[tr] - 0.5).predict(R[te])
        feitos += 1
        if feitos % 8 == 0:
            log(f"colocação aprendida: {feitos}/{len(quais)} trimestres")
    s = {n: pd.Series(v, index=t.index) for n, v in saida.items()}
    s["ml_media"] = (s["ml_arvores"].groupby(t.di).rank(pct=True) + s["ml_linear"].groupby(t.di).rank(pct=True)) / 2
    log(f"colocação aprendida: {feitos} trimestres")
    return s
