#!/usr/bin/env python3
"""Teste sem dinheiro: decisão gravada depois da abertura em que valeria não conta."""
import sys
from pathlib import Path

import pandas as pd

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import papel  # noqa: E402


class C:
    datas = pd.DatetimeIndex(["2026-11-26", "2026-11-27", "2026-11-30"])
    dia = papel.Contexto.dia


def dec(sinal, gravada):
    return {"sinal_de": sinal, "gravada_em": gravada}


c = C()
assert papel.na_hora(c, dec("2026-11-27", "2026-11-29T18:00:00-03:00")) is True      # domingo, antes de segunda
assert papel.na_hora(c, dec("2026-11-27", "2026-11-30T09:59:00-03:00")) is True
assert papel.na_hora(c, dec("2026-11-27", "2026-11-30T10:00:00-03:00")) is False     # já abriu
assert papel.na_hora(c, dec("2026-11-27", "2026-11-30T12:59:00+00:00")) is True      # 9h59 em Brasília
assert papel.na_hora(c, dec("2026-11-26", "2026-11-27T11:00:00-03:00")) is False
assert papel.na_hora(c, dec("2026-11-30", "2026-11-30T20:00:00-03:00")) is None      # ainda sem pregão seguinte
assert papel.na_hora(c, dec("2026-11-28", "2026-11-28T20:00:00-03:00")) is False     # dia sem pregão
print("teste sem dinheiro: 7 casos de horário conferidos")
