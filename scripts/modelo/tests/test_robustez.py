#!/usr/bin/env python3
"""Estresses de execução e conta do tempo de prova, com preços montados à mão."""
import sys
from pathlib import Path

import numpy as np
import pandas as pd
from scipy.stats import norm

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import carteira_ranking as cr  # noqa: E402
import comparar_resultados as cmp  # noqa: E402
import robustez  # noqa: E402


def mercado(abre, liq=1e9):
    M = cr.Matrizes.__new__(cr.Matrizes)
    abre = np.array(abre, float)
    D, K = abre.shape
    M.datas = pd.bdate_range("2020-01-06", periods=D)
    M.abre = abre
    M.ultimo = abre.copy()
    M.minima = abre.copy()
    M.liq = np.full((D, K), liq, float)
    M.custo = np.full((D, K), 0.001)
    M.raiz = np.arange(K)
    M.setor = np.arange(K)
    M.tickers = np.array([f"X{k}" for k in range(K)])
    M.log_cdi = np.zeros(D)
    M.acum = np.zeros(D + 1)
    return M


def lista(*k):
    return np.array(k, int)


def quase(a, b, tol=1e-9):
    assert abs(a - b) <= tol * max(1, abs(b)), (a, b)


D = 10
M = mercado(np.full((D, 3), 10.0))
dec = [(0, lista(0), True), (3, lista(1), True)]      # compra X0, depois troca por X1


def roda(M=M, dec=dec, **es):
    return cr.simula(M, dec, 0, D - 1, n=1, estresse=es or None)


base, trocas = roda()
vazio, _ = cr.simula(M, dec, 0, D - 1, n=1, estresse={})
assert np.array_equal(base["curva"], vazio["curva"])           # sem estresse, a conta é a de sempre
quase(base["ops"][0][2], 0.999 / 1.001 - 1)

# spread: o custo extra pesa nos dois lados
r, _ = roda(custo_extra=0.003)
quase(r["ops"][0][2], (1 - 0.004) / (1 + 0.004) - 1)

# salto: compra 2% mais caro e vende 2% mais barato
r, _ = roda(salto=(1.0, 0.02), rng_estresse=np.random.default_rng(1))
quase(r["ops"][0][2], 0.98 * 0.999 / (1.02 * 1.001) - 1)
r, _ = roda(salto=(0.0, 0.02), rng_estresse=np.random.default_rng(1))
assert np.array_equal(r["curva"], base["curva"])

# ordem que não executa: a vaga fica vazia, sem comprar a próxima da lista
r, t = cr.simula(M, [(0, lista(0, 1, 2), True)], 0, D - 1, n=1,
                 estresse={"sem_execucao": 1.0, "rng_estresse": np.random.default_rng(1)})
assert t == [(0, 0)] and r["operacoes"] == 0 and np.allclose(r["curva"], 10000), t
r, t = roda(sem_execucao=1e-12, rng_estresse=np.random.default_rng(1))
assert t == trocas and np.array_equal(r["curva"], base["curva"])

# liquidez: compra no máximo 1% do volume diário da véspera
fino = mercado(np.full((D, 3), 10.0), liq=100_000.0)       # 1% = 1.000
r, _ = cr.simula(fino, [(0, lista(0), True)], 0, D - 1, n=1, estresse={"capital": 1_000_000, "teto_do_volume": 0.01})
quase(r["exposicao"], 0.001, 0.15)
quase(r["curva"][-1], 1_000_000 - 1000 + 1000 / 1.001)
quase(r["anual"], (r["curva"][-1] / 1_000_000) ** (252 / D) - 1)      # o retorno usa o capital do estresse
semvolume = mercado(np.full((D, 3), 10.0), liq=np.nan)
_, t = cr.simula(semvolume, [(0, lista(0), True)], 0, D - 1, n=1, estresse={"capital": 1_000_000, "teto_do_volume": 0.01})
assert t == [(0, 0)]


# atraso: a mesma decisão executa um pregão depois, e sem estresse não muda
class Estudo:
    def __init__(self, M, dec):
        self.M, self.d = M, dec

    def decisoes(self, v, i0, f0):
        return self.d


p = np.full((D, 3), 10.0)
p[2:] = 12.0                                              # o preço salta no segundo pregão
E = Estudo(mercado(p), [(0, lista(0), True)])
v = {"n": 1, "perda": None}
normal = cr.simula(E.M, E.d, 0, D - 1, n=1)[0]["excesso_anual"]
atrasado = robustez.um_estresse(E.M, E.d, v, 0, D - 1, "atraso", 3, 7)
assert normal > 0 > atrasado["excesso_anual"] and atrasado["passou"] is False and "pior_5_por_cento" not in atrasado

# sorteios com a mesma semente dão o mesmo resultado
rng = np.random.default_rng(2)
precos = 10 * np.exp(np.cumsum(rng.normal(0.001, 0.02, (80, 4)), axis=0))
Mr = mercado(precos)
dr = [(s, lista(*np.argsort(precos[s])), True) for s in range(0, 75, 5)]
a = robustez.um_estresse(Mr, dr, {"n": 2, "perda": None}, 0, 79, "sem_execucao", 30, 7)
b = robustez.um_estresse(Mr, dr, {"n": 2, "perda": None}, 0, 79, "sem_execucao", 30, 7)
assert a == b and a["pior_5_por_cento"] <= a["excesso_anual"], a
for nome in robustez.P3["estresses"]:
    x = robustez.um_estresse(Mr, dr, {"n": 2, "perda": 0.12}, 0, 79, nome, 3, 7)
    assert np.isfinite(x["excesso_anual"]) and x["passou"] == (x["excesso_anual"] > 0), (nome, x)

# tempo de prova: meses = ((z de alfa/concorrentes + z do poder) * desvio / vantagem mensal)²
mensal = np.array([0.04, -0.04] * 24)
p_ = robustez.potencia(mensal)
desvio = np.std(mensal, ddof=1)
z = norm.ppf(1 - 0.05 / 9) + norm.ppf(0.8)
assert p_["meses_necessarios"]["0.05"] == int(np.ceil((z * desvio / (1.05 ** (1 / 12) - 1)) ** 2))
assert p_["meses_necessarios"]["0.02"] > p_["meses_necessarios"]["0.05"] > p_["meses_necessarios"]["0.1"]
quase(p_["menor_vantagem_visivel_no_prazo_atual"], (1 + z * desvio / np.sqrt(6)) ** 12 - 1)

# comparação entre execuções
assert cmp.diferencas({"a": [1.0, 2.0], "gerado": "x"}, {"a": [1.0, 2.0 + 1e-9], "gerado": "y"}, 1e-6) == []
assert cmp.diferencas({"a": 1.0}, {"a": 1.1}, 1e-6) and cmp.diferencas({"a": True}, {"a": 1}, 1e-6) == []
assert cmp.diferencas({"a": 1}, {"b": 1}, 1e-6) and cmp.diferencas({"a": [1]}, {"a": [1, 2]}, 1e-6)
print("robustez: casos conferidos")
