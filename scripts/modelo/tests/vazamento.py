#!/usr/bin/env python3
"""Vazamento de informação futura: cortar os dados numa data não pode mudar nenhuma variável anterior a ela.

Uso: python3 vazamento.py DIR_DE_DADOS (offline) [data_do_corte]"""
import datetime as dt
import sys
from pathlib import Path

import numpy as np
import pandas as pd

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import rodar  # noqa: E402
import variaveis  # noqa: E402
from fontes import Fontes  # noqa: E402

pasta = sys.argv[1]
corte = dt.date.fromisoformat(sys.argv[2] if len(sys.argv) > 2 else "2022-06-15")
cheio = rodar.prepara(Fontes(pasta, offline=True))[0]
cortado = rodar.prepara(Fontes(pasta, offline=True, hoje=corte))[0]
chave = ["ticker", "data"]
a = cortado[cortado.no_universo].set_index(chave)
b = cheio.set_index(chave).reindex(a.index)
ruins = {}
for c in variaveis.TODAS:
    x, y = a[c].to_numpy(float), b[c].to_numpy(float)
    dif = ~(np.isclose(x, y, rtol=1e-4, atol=1e-6, equal_nan=True))
    if dif.any():
        ruins[c] = int(dif.sum())
print(f"linhas comparadas: {len(a)}; variáveis: {len(variaveis.TODAS)}; no universo igual: {bool(b.no_universo.all())}")
print("variáveis que mudaram com dados futuros:", ruins or "nenhuma")
sys.exit(1 if ruins else 0)
