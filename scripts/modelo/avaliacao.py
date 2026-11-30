"""Testes contra a sorte e de robustez."""
from itertools import combinations

import numpy as np
import pandas as pd

from comum import P


def contra_acaso(t, R, k, exc, linhas, universo_ok):
    """Fração de sorteios que iguala ou supera a média dos sinais (excesso sobre o CDI por operação).

    datas: mesmas quantidades, em dias sorteados do mesmo ano (testa o momento e a escolha);
    acoes: mesmos dias, ações sorteadas (testa só a escolha). Vale o pior dos dois."""
    tipo = R["saidas"][k]["tipo"]
    valido = universo_ok & np.isin(tipo, (1, 2, 3)) & np.isfinite(exc)
    sin = linhas[valido[linhas]]
    if len(sin) < 20:
        return {"datas": 1.0, "acoes": 1.0, "p": 1.0, "n": int(len(sin))}
    base = np.flatnonzero(valido)
    di = t.di.to_numpy()
    base = base[np.argsort(di[base], kind="stable")]
    dias, inicio, quantos = np.unique(di[base], return_index=True, return_counts=True)
    valores = exc[base]
    ano = t.data.dt.year.to_numpy()
    anos_dias = ano[base][inicio]
    dias_sin, k_dia = np.unique(di[sin], return_counts=True)
    pos = np.searchsorted(dias, dias_sin)
    rng = np.random.default_rng(P["semente"])
    n_s = P["sorteios"]
    soma_d, soma_a = np.zeros(n_s), np.zeros(n_s)
    for g in range(len(dias_sin)):
        cand = np.flatnonzero(anos_dias == anos_dias[pos[g]])
        d = rng.choice(cand, size=n_s)
        u = rng.random((n_s, k_dia[g]))
        soma_d += valores[inicio[d][:, None] + (u * quantos[d][:, None]).astype(int)].sum(axis=1)
        u = rng.random((n_s, k_dia[g]))
        soma_a += valores[inicio[pos[g]] + (u * quantos[pos[g]]).astype(int)].sum(axis=1)
    obs = exc[sin].mean()
    p = {nome: float(((s / len(sin) >= obs).sum() + 1) / (n_s + 1)) for nome, s in (("datas", soma_d), ("acoes", soma_a))}
    p["p"] = max(p["datas"], p["acoes"])
    p["n"] = int(len(sin))
    p["media_sinais"] = float(obs)
    p["media_qualquer_compra"] = float(valores.mean())
    return p


def intervalo(mensal, bloco=6, reps=4000):
    """Intervalo de 90% do excesso anual médio, por blocos de meses (preserva a dependência no tempo)."""
    x = np.asarray(mensal, float)
    if len(x) < 2 * bloco:
        return (float("nan"), float("nan"))
    rng = np.random.default_rng(P["semente"])
    nb = int(np.ceil(len(x) / bloco))
    ini = rng.integers(0, len(x), size=(reps, nb))
    idx = (ini[:, :, None] + np.arange(bloco)[None, None, :]).reshape(reps, -1)[:, :len(x)] % len(x)
    medias = np.expm1(np.log1p(np.clip(x[idx], -0.9, None)).mean(axis=1) * 12)   # composto, como o retorno ao ano
    return (float(np.quantile(medias, 0.05)), float(np.quantile(medias, 0.95)))


def pbo(matriz, blocos=10):
    """Probabilidade de a melhor versão no treino ficar abaixo da mediana fora dele (Bailey et al.)."""
    x = np.asarray(matriz, float)           # meses x versões
    if x.shape[1] < 4 or x.shape[0] < blocos * 3:
        return None
    partes = np.array_split(np.arange(x.shape[0]), blocos)
    ruins = []
    for escolha in combinations(range(blocos), blocos // 2):
        dentro = np.concatenate([partes[i] for i in escolha])
        fora = np.concatenate([partes[i] for i in range(blocos) if i not in escolha])

        def sharpe(ix):
            return x[ix].mean(axis=0) / (x[ix].std(axis=0) + 1e-9)

        melhor = int(np.argmax(sharpe(dentro)))
        sf = sharpe(fora)
        posicao = (sf < sf[melhor]).mean()
        ruins.append(posicao < 0.5)
    return float(np.mean(ruins))


def calibragem(R, k, prev, linhas_universo):
    s = R["saidas"][k]
    m = linhas_universo & np.isin(s["tipo"], (1, 2, 3)) & np.isfinite(prev["prob"][:, 0])
    p, y = prev["prob"][m, 0], (s["tipo"][m] == 1).astype(float)
    if not len(p):
        return {}
    ref = float(((prev["base_alvo"][m] - y) ** 2).mean())
    faixas = pd.cut(p, [0, .1, .2, .3, .4, .5, .6, .8, 1.0], include_lowest=True)
    tab = pd.DataFrame({"f": faixas, "p": p, "y": y}).groupby("f", observed=True).agg(n=("y", "size"), previsto=("p", "mean"), observado=("y", "mean"))
    return {"brier": float(((p - y) ** 2).mean()), "brier_referencia": ref,
            "faixas": [{"n": int(r.n), "previsto": round(float(r.previsto), 3), "observado": round(float(r.observado), 3)} for r in tab.itertuples()]}


def sem_melhor_ano(por_ano):
    if len(por_ano) < 2:
        return float("nan")
    melhor = max(por_ano, key=lambda y: por_ano[y][0] - por_ano[y][1])
    resto = [v for y, v in por_ano.items() if y != melhor]
    n = len(resto)
    return float(np.prod([1 + a for a, _ in resto]) ** (1 / n) - np.prod([1 + c for _, c in resto]) ** (1 / n))
