#!/usr/bin/env python3
"""Rodada 2: cortar os dados numa data não pode mudar nenhum critério nem previsão anterior a ela.

Uso: python3 vazamento2.py DIR_DE_DADOS (offline) [data_do_corte]"""
import datetime as dt
import sys
from pathlib import Path

import numpy as np

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import carteira_ranking as cr  # noqa: E402
import modelos  # noqa: E402
import ranking_ml  # noqa: E402
import rodar  # noqa: E402
import sinais  # noqa: E402
from fontes import Fontes  # noqa: E402

pasta = sys.argv[1]
corte = dt.date.fromisoformat(sys.argv[2] if len(sys.argv) > 2 else "2016-08-15")


def calcula(hoje):
    t, m, datas = rodar.prepara(Fontes(pasta, offline=True, hoje=hoje))
    M = cr.Matrizes(t, datas, m.cdi.to_numpy())
    n = sinais.notas(t)
    n.update(ranking_ml.preve(t, M, modelos.matriz(t), [2015, 2016]))
    q = t[["ticker", "data", "no_universo"]].copy()
    for nome, v in n.items():
        q[nome] = v
    return q, list(n)


cheio, nomes = calcula(dt.date(2026, 11, 27))
cortado, _ = calcula(corte)
a = cortado[cortado.no_universo].set_index(["ticker", "data"])
b = cheio.set_index(["ticker", "data"]).reindex(a.index)
ruins = {}
for c in nomes:
    x, y = a[c].to_numpy(float), b[c].to_numpy(float)
    dif = ~np.isclose(x, y, rtol=1e-4, atol=1e-6, equal_nan=True)
    if dif.any():
        ruins[c] = int(dif.sum())
print(f"linhas comparadas: {len(a)}; critérios e previsões: {len(nomes)}")
print("critérios que mudaram com dados futuros:", ruins or "nenhum")
sys.exit(1 if ruins else 0)
