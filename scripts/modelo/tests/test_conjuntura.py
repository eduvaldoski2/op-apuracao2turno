"""Confere o estudo de conjuntura em dados inventados com a resposta conhecida.
Uso: python3 tests/test_conjuntura.py"""
import sys
from pathlib import Path

import numpy as np
import pandas as pd

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import conjuntura as c  # noqa: E402

rng = np.random.default_rng(7)
datas = pd.bdate_range("2015-01-05", "2026-11-27")
n = len(datas)
mercado = rng.normal(0.0003, 0.011, n)
d_pet = rng.normal(0, 0.02, n)
d_dol = rng.normal(0, 0.007, n)
d_jur = rng.normal(0, 0.08, n)
# dólar dispara em dias conhecidos; o setor "Exportadoras" sobe no pregão SEGUINTE (da abertura em diante)
choques = np.arange(100, n - 20, 37)
d_dol[choques] = 0.03
d_pet = np.clip(d_pet, -0.045, 0.045)      # sem choques de petróleo
ruido = lambda: rng.normal(0, 0.012, n)
nomes, setor, ret = [], {}, {}


def poe(t, s, r):
    nomes.append(t)
    setor[t] = s
    ret[t] = r


poe("PETA3", "Petróleo", mercado + 0.6 * d_pet + ruido())
poe("JURA3", "Construção", mercado - 0.04 * d_jur + ruido())      # -4% por ponto de juro
for i in range(3):
    r = mercado + ruido()
    r[choques + 1] += 0.015
    poe(f"EXP{chr(65 + i)}3", "Exportadoras", r)
for i in range(40):
    poe(f"R{chr(65 + i // 26)}{chr(65 + i % 26)}A3", f"Ruído{i % 5}", mercado + ruido())
ret = pd.DataFrame(ret, index=datas)
ep_i = c.posicao(datas, "2026-10-26")
ret.iloc[ep_i, ret.columns.get_loc("PETA3")] = -0.25
fech = 20 * (1 + ret).cumprod()
abre = fech.shift(1).fillna(20)            # abre no fechamento da véspera: o efeito plantado é todo do dia seguinte
serie = lambda r: pd.Series(100 * np.cumprod(1 + r), index=datas)
fatores = {"dolar": serie(d_dol), "petroleo": serie(d_pet), "juros": pd.Series(10 + np.cumsum(d_jur), index=datas),
           "ibov": serie(mercado), "minerio": serie(rng.normal(0, 0.015, n)), "acucar": serie(rng.normal(0, 0.012, n)),
           "exterior": serie(rng.normal(0, 0.009, n))}
u = {t: (t, setor[t]) for t in nomes}
R = c.estuda(fech, abre, fatores, u)
A = {a["t"]: a for a in R["acoes"]}
sens = lambda t: {s["fator"]: s for s in A[t]["sensibilidades"]}

# 1) acha o que foi plantado, no tamanho certo
p = sens("PETA3")["petroleo"]
assert 4 < p["efeito_pct"] < 8, p                      # 0,6 x 10% = 6 pontos
j = sens("JURA3")["juros"]
assert -3 < j["efeito_pct"] < -1, j                    # -4% x 0,5 ponto = -2 pontos
assert "petróleo" in A["PETA3"]["resumo"] and "menos que a média" in A["JURA3"]["resumo"]
# 2) quase não inventa relação onde não há
falsas = sum(len(A[t]["sensibilidades"]) for t in nomes if t.startswith("R"))
assert falsas <= 3, falsas                             # 40 ações x 6 fatores = 240 testes
# 3) reação ao episódio
e = A["PETA3"]["episodios"]["turno2"]
assert abs(e["d1"] + 0.25) < 1e-3 and e["exc1"] < -0.2 and e["vezes"] < -8, e
assert abs(A["PETA3"]["eleicao"]["dia_seguinte"] + 0.25) < 1e-3
# 4) situação: depois do salto do dólar, as exportadoras sobem; compra na abertura seguinte
achou = [s for s in R["situacoes"]["por_setor"] if s["setor"] == "Exportadoras" and "dólar sobe" in s["gatilho"] and s["prazo"] == 1]
assert achou and 0.010 < achou[0]["media"] < 0.018, R["situacoes"]["por_setor"]
outras = [s for s in R["situacoes"]["por_setor"] if s["setor"] != "Exportadoras"]
assert len(outras) <= 2, outras
# 5) sem olhar o futuro: o que acontece no próprio dia do choque não conta
fech2 = fech.copy()
r2 = ret.copy()
r2.iloc[choques, r2.columns.get_loc("RAAA3")] += 0.05
fech2 = 20 * (1 + r2).cumprod()
R2 = c.estuda(fech2, fech2.shift(1).fillna(20), fatores, u)
assert not [s for s in R2["situacoes"]["por_setor"] if s["setor"] == setor["RAAA3"] and "dólar sobe" in s["gatilho"]]
# 6) código antigo da bolsa entra no atual; no mesmo dia vale o atual
x = pd.DataFrame({"data": pd.to_datetime(["2025-01-02", "2025-01-03", "2025-01-03"]), "ticker": ["EMBR3", "EMBR3", "EMBJ3"],
                  "fechamento": [10.0, 11.0, 99.0]})
y = c.troca_codigos(x)
assert list(y.ticker) == ["EMBJ3", "EMBJ3"] and list(y.fechamento) == [10.0, 99.0], y
# 7) lista do painel
lista = c.universo_do_painel(Path(__file__).resolve().parents[3] / "investimentos" / "_modelo.php")
assert len(lista) > 90 and lista["VALE3"][1] == "Mineração e siderurgia"
texto = c.relatorio(R)
assert "Ação por ação" in texto and "PETA3" in texto
print("conjuntura: tudo certo;", falsas, "relações falsas em 240 testes;", len(outras), "situações falsas")
