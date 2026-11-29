#!/usr/bin/env python3
"""Casos da carteira por colocação, com preços montados à mão."""
import sys
from pathlib import Path

import numpy as np
import pandas as pd

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import carteira_ranking as cr  # noqa: E402
from comum import P2  # noqa: E402


def mercado(abre, fecha=None, minima=None, cdi=0.0, setor=None):
    M = cr.Matrizes.__new__(cr.Matrizes)
    abre = np.array(abre, float)
    D, K = abre.shape
    M.datas = pd.bdate_range("2020-01-06", periods=D)
    M.abre = abre
    M.ultimo = np.array(fecha if fecha is not None else abre, float)
    M.minima = np.array(minima if minima is not None else np.minimum(abre, M.ultimo), float)
    M.custo = np.full((D, K), 0.001)
    M.raiz = np.arange(K)
    M.setor = np.array(setor if setor is not None else range(K))
    M.tickers = np.array([f"X{k}" for k in range(K)])
    M.log_cdi = np.full(D, np.log1p(cdi))
    M.acum = np.r_[0.0, np.cumsum(M.log_cdi)]
    return M


def lista(*k):
    return np.array(k, int)


def quase(a, b, tol=1e-6):
    assert abs(a - b) <= tol * max(1, abs(b)), (a, b)


D = 10
base = np.full((D, 3), 10.0)

# 1) compra na abertura seguinte ao sinal, com custo e reserva; o resto fica em dinheiro
M = mercado(base)
r, trocas = cr.simula(M, [(0, lista(0, 1), True)], 0, D - 1, n=5)
peso = min(0.75 / 5, P2["carteira"]["max_empresa"])
investido = 2 * peso * 10000                     # só há duas candidatas
quase(r["curva"][1], 10000 - investido + investido / 1.001)
quase(r["curva"][0], 10000)
assert trocas == [(0, 2)]

# 2) sai quando deixa de estar entre as N x 1,5 primeiras; fica enquanto estiver
sobe = base.copy()
sobe[5:, 0] = 11.0
M = mercado(sobe)
r, trocas = cr.simula(M, [(0, lista(0), True), (3, lista(1, 0), True), (6, lista(1, 2), True)], 0, D - 1, n=1)
assert trocas == [(0, 1), (0, 1), (1, 1)], trocas          # mantida na 2ª troca (2ª colocada), vendida na 3ª
assert r["operacoes"] == 1
op = r["ops"][0]
quase(op[2], 11 * 0.999 / (10 * 1.001) - 1, 1e-5)

# 3) filtro desligado vende tudo e o dinheiro rende CDI
M = mercado(base, cdi=0.001)
r, _ = cr.simula(M, [(0, lista(0), True), (2, lista(0), False)], 0, D - 1, n=1)
quase(r["curva"][-1] / r["curva"][-2], 1.001)
assert r["operacoes"] == 1

# 4) limite de perda não vale no dia da compra e sai no nível (ou na abertura, se abrir abaixo)
mini = base.copy()
mini[1, 0] = 5.0                                  # dia da compra: ignorado
mini[4, 0] = 8.5
M = mercado(base, minima=mini)
r, _ = cr.simula(M, [(0, lista(0), True)], 0, D - 1, n=1, perda=0.12)
assert r["operacoes"] == 1 and r["ops"][0][4] == 2 and r["ops"][0][3] == 4, r["ops"]
quase(r["ops"][0][2], 8.8 * 0.999 / (10 * 1.001) - 1, 1e-5)
abre = base.copy()
abre[4, 0] = 8.0
r, _ = cr.simula(mercado(abre, fecha=base, minima=mini), [(0, lista(0), True)], 0, D - 1, n=1, perda=0.12)
quase(r["ops"][0][2], 8.0 * 0.999 / (10 * 1.001) - 1, 1e-5)

# 5) limite por setor
M = mercado(base, setor=[0, 0, 1])
r, trocas = cr.simula(M, [(0, lista(0, 1, 2), True)], 0, D - 1, n=3)
peso = min(0.75 / 3, 0.2)
assert int(0.4 / peso) == 2 and trocas == [(0, 3)]
M = mercado(np.full((D, 4), 10.0), setor=[0, 0, 0, 1])
_, trocas = cr.simula(M, [(0, lista(0, 1, 2, 3), True)], 0, D - 1, n=4)
assert trocas == [(0, 3)], trocas                  # terceira do mesmo setor fica de fora

# 6) o que acontece depois não muda o que veio antes
rng = np.random.default_rng(1)
p = 10 * np.exp(np.cumsum(rng.normal(0, 0.02, (60, 3)), axis=0))
dec = [(s, lista(*np.argsort(p[s])), True) for s in range(0, 55, 5)]
a, _ = cr.simula(mercado(p), dec, 0, 59, n=2)
q = p.copy()
q[40:] *= 3
b, _ = cr.simula(mercado(q), dec, 0, 59, n=2)
assert np.allclose(a["curva"][:40], b["curva"][:40])

# 7) carteira ao acaso mantém o número de trocas e de posições
a, trocas = cr.simula(mercado(p), dec, 0, 59, n=2)
todos = [(s, lista(0, 1, 2), True) for s, _, _ in dec]
_, outras = cr.simula(mercado(p), todos, 0, 59, n=2, sorteio=trocas, rng=np.random.default_rng(3))
assert outras == trocas, (outras, trocas)
print("carteira por colocação: 7 casos conferidos")
