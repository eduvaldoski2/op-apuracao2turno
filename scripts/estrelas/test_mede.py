"""Confere a medição das estrelas com dados inventados."""
import numpy as np
import pandas as pd

import mede

feitos = 0


def confere(cond, nome):
    global feitos
    feitos += 1
    assert cond, nome


rng = np.random.default_rng(7)
datas = pd.bdate_range("2014-01-01", "2026-06-30")
dias, acoes = len(datas), 130
di = np.repeat(np.arange(dias), acoes)
liq = np.tile(np.arange(acoes, 0, -1) * 1e6, dias)
t = pd.DataFrame({"di": di, "liq": liq, "no_universo": True})
u = mede.universo_painel(t)
confere(u.sum() == 100 * dias and u[:100].all() and not u[100:acoes].any(), "as 100 mais negociadas de cada dia")

nota = rng.random(len(t))
e = mede.estrelas(nota, di, u)
confere(set(np.unique(e[u])) == {1, 2, 3, 4, 5} and np.isnan(e[~u]).all(), "cinco grupos só na lista")
confere(all(abs((e[:acoes] == k).sum() - 20) <= 1 for k in range(1, 6)), "grupos do mesmo tamanho")
confere(nota[:acoes][e[:acoes] == 5].min() > nota[:acoes][e[:acoes] == 1].max(), "5 é a nota mais alta")

periodos = mede.periodos_de(datas)
confere(datas[periodos["antes"][1]] <= pd.Timestamp("2022-12-31") < datas[periodos["depois"][0]], "períodos sem sobreposição")

# padrão plantado: quem tem nota maior sobe mais vezes
sobe = (rng.random(len(t)) < 0.45 + 0.12 * nota).astype(float)
res = mede.mede(e, {"sobe": sobe}, di, datas, u, periodos)
confere(res["antes"]["5"]["sobe"] - res["antes"]["1"]["sobe"] > 0.08 and mede.separa(res), "acha o padrão plantado")
ruido = mede.mede(e, {"sobe": (rng.random(len(t)) < 0.5).astype(float)}, di, datas, u, periodos)
confere(not mede.separa(ruido), "sem padrão, não separa")
confere(abs(ruido["antes"]["5"]["sobe"] - 0.5) < 0.02, "fração certa no ruído")

# a nota da página: exemplo calculado à mão
x = pd.DataFrame({"saude": [0.8], "queda252": [-0.35], "ex_s_r20": [-0.05], "cresc_lucro": [0.1], "fato20": [0.0],
                  "dias_resultado": [10.0], "dy252": [0.04], "liq": [10 ** 8.0]})
v = float(mede.nota_metodo(x, pd.Series([0.01]))[0])
confere(abs(v - (25 * 0.8 + 20 * 0.75 + 5 + 5 + 2.5 + 5)) < 1e-9, f"nota da página ({v})")
x["cresc_lucro"] = -0.5
confere(abs(float(mede.nota_metodo(x, pd.Series([-0.01]))[0]) - (20 + 4.5 + 0 + 5 + 2.5 + 5)) < 1e-9, "lucro caindo reduz o desconto")
print(f"{feitos} verificações, nenhuma falha")
