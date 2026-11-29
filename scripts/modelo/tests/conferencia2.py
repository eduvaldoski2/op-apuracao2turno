#!/usr/bin/env python3
"""Ponta a ponta com dados artificiais: com padrão plantado o estudo tem de encontrá-lo; com ruído, nada passa.

Uso: python3 conferencia2.py resultado_com_padrao.json resultado_ruido.json"""
import json
import sys

com, sem = (json.load(open(a, encoding="utf-8")) for a in sys.argv[1:3])
achou = [n for n in com["selecionadas"] if n.startswith("reversao_5|")]
assert achou, ("o padrão plantado não foi selecionado", com["selecionadas"])
assert com["barreira"][achou[0]]["acaso"]["p"] < 0.05 and com["barreira"][achou[0]]["excesso_anual"] > 0.05
assert not any(x["candidata"] for x in sem["barreira"].values()), "ruído virou candidata"
assert all(x["acaso"]["p"] > 0.05 or x["excesso_anual"] < 0.02 for x in sem["exame_desenvolvimento"].values()), "ruído pareceu vantagem"
print("ponta a ponta: padrão plantado encontrado; ruído sem candidata")
