"""Contas do estudo de uma semana, com preços inventados."""
import json
import sys

import numpy as np
import pandas as pd

import semana

falhas = 0


def ok(c, nome):
    global falhas
    print(("ok    " if c else "FALHA ") + nome)
    falhas += not c


def tab(abre, maxi, mini, fech, tk="AAAA3"):
    n = len(fech)
    return pd.DataFrame({"ticker": tk, "di": np.arange(n), "liq": 1e9, "aj_abertura": np.array(abre, float),
                         "aj_maxima": np.array(maxi, float), "aj_minima": np.array(mini, float), "aj_fechamento": np.array(fech, float)})


c = float(semana.rotulos.custo_por_lado(np.array([1e9]))[0])
liq = lambda s, e=100: s * (1 - c) / (e * (1 + c)) - 1
j = lambda alvo, perda=None: semana.SAIDAS.index((alvo, perda))
base = [100] * 9

r, alto, baixo = semana.resultados(tab(base, [100, 100, 100, 100, 108, 100, 100, 100, 100], base, base), 9, 5)
ok(abs(r[0, j(0.07)] - liq(107)) < 1e-12 and abs(r[0, j(0.02)] - liq(102)) < 1e-12 and abs(r[0, j(None)] - liq(100)) < 1e-12, "cada saída vende no seu alvo")
ok(abs(alto[0] - 0.08) < 1e-12 and abs(baixo[0]) < 1e-12, "até onde subiu e caiu")
r, alto, _ = semana.resultados(tab(base, [100, 120, 100, 100, 100, 100, 100, 100, 100], base, base), 9, 5)
ok(abs(r[0, j(0.07)] - liq(100)) < 1e-12 and alto[0] == 0, "não vende no dia da compra")
t9 = tab(base, [100, 100, 100, 100, 103, 100, 100, 100, 100], base, base)
r2, r5 = semana.resultados(t9, 9, 2)[0], semana.resultados(t9, 9, 5)[0]
ok(abs(r2[0, j(0.02)] - liq(100)) < 1e-12 and abs(r5[0, j(0.02)] - liq(102)) < 1e-12 and abs(r2[1, j(0.02)] - liq(102)) < 1e-12, "a janela termina no prazo")
r, _, _ = semana.resultados(tab([100, 100, 112, 100, 100, 100, 100, 100, 100], [100, 100, 113, 100, 100, 100, 100, 100, 100], base, base), 9, 5)
ok(abs(r[0, j(0.07)] - liq(112)) < 1e-12, "salto acima do alvo sai na abertura")
r, _, _ = semana.resultados(tab(base, [100, 100, 110, 100, 100, 100, 100, 100, 100], [100, 100, 90, 100, 100, 100, 100, 100, 100], base), 9, 5)
ok(abs(r[0, j(0.05, 0.05)] - liq(95)) < 1e-12 and abs(r[0, j(0.05)] - liq(105)) < 1e-12, "no mesmo dia a perda vale primeiro")
r, _, _ = semana.resultados(tab(base, base, base, base), 9, 5)
ok(np.isnan(r[3, 0]) and np.isfinite(r[2, 0]), "janela incompleta fica sem resultado")


def mercado(semente, dias=900, acoes=40):
    rng = np.random.default_rng(semente)
    datas = pd.bdate_range("2021-01-04", periods=dias)
    partes = []
    for k in range(acoes):
        f = 100 * np.exp(np.cumsum(rng.normal(0, 0.025, dias)))
        a = np.r_[100, f[:-1]] * np.exp(rng.normal(0, 0.006, dias))
        x = tab(a, np.maximum(a, f) * 1.01, np.minimum(a, f) * 0.99, f, f"T{k:03d}3")
        x["data"], x["volume"], x["provento"], x["no_universo"] = datas, rng.lognormal(18, 0.5, dias), 0.0, True
        x = pd.concat([x, semana.variaveis._por_papel(x)], axis=1)
        partes.append(x)
    t = pd.concat(partes, ignore_index=True)
    cdi = pd.Series(0.0004, index=datas)
    ind = pd.Series(100 * np.exp(np.cumsum(rng.normal(0, 0.015, dias))), index=datas)
    return t, datas, cdi, ind, ind


r = semana.analisa(*mercado(1))
ok(not r["aprovados"], "passeio aleatório: nada aprovado")
ref = r["janelas"]["5"]["condicoes"][0]["depois"]
ok(max(ref["ganho"]) < ref["cdi"], "passeio aleatório com custos: toda saída média perde do CDI")
ok(ref["alcancou"]["0.75"] <= ref["alcancou"]["0.50"] <= ref["alcancou"]["0.25"], "níveis alcançados em ordem")
md = semana.relatorio(semana.limpa(r))
ok("escolher pela janela recente" in md and "correlação" in md and "até onde o preço vai" in md, "relatório completo")
json.dumps(semana.limpa(r), allow_nan=False)

# um padrão plantado precisa ser achado: depois de cair 10% na semana, o preço sobe
t, datas, cdi, ind, dol = mercado(3, dias=2600, acoes=60)
t.loc[:, "data"] = np.tile(pd.bdate_range("2017-01-02", periods=2600), 60)
datas = pd.bdate_range("2017-01-02", periods=2600)
cdi, ind = pd.Series(0.0004, index=datas), pd.Series(ind.to_numpy(), index=datas)
for k in ("abertura", "maxima", "minima", "fechamento"):
    t["aj_" + k] = t["aj_" + k]
alvo = (t.r5 <= -0.10).to_numpy()
idx = np.flatnonzero(alvo)
for d_ in (2, 3):
    ix = idx + d_
    ix = ix[(ix < len(t))]
    t.loc[ix, "aj_maxima"] = t.loc[ix, "aj_maxima"] * 1.08
r = semana.analisa(t, datas, cdi, ind, ind)
achou = [x for x in r["aprovados"] if x["condicao"] == "caiu 10% ou mais na semana"]
ok(bool(achou), "padrão plantado é achado")

k = np.array([0.001, 0.004])
bruto = np.array([[0.02], [0.02]])
ok(np.allclose(semana.sem_custo(bruto * 0 + (1.02 * (1 - k) / (1 + k) - 1)[:, None], k), bruto), "ganho antes dos custos desfaz o custo")

# nada olha para a frente: mudar o futuro não muda o passado
t, datas, cdi, ind, dol = mercado(2)
corte = 700
cols = ["ticker", "di", "data", "liq", "volume", "provento", "no_universo", "aj_abertura", "aj_maxima", "aj_minima", "aj_fechamento"]
t2 = t[cols].copy()
for col in ("aj_abertura", "aj_maxima", "aj_minima", "aj_fechamento"):
    t2.loc[t2.di > corte, col] *= 1.5
t2 = pd.concat([t2, pd.concat([semana.variaveis._por_papel(x) for _, x in t2.groupby("ticker", sort=False)]).sort_index()], axis=1)
a, b = (semana.condicoes(x.assign(ibov_r5=0.0, dolar_r5=0.0, largura=0.5)) for x in (t, t2))
antes = (t.di <= corte).to_numpy()
ok(all((a[k][1][antes] == b[k][1][antes]).all() for k in a), "condições não olham para a frente")
ra, rb = semana.resultados(t, len(datas), 5)[0], semana.resultados(t2, len(datas), 5)[0]
fechado = (t.di <= corte - 6).to_numpy()
ok(np.allclose(ra[fechado], rb[fechado], equal_nan=True), "resultado encerrado não muda com o futuro")

# a escolha pelo passado recente não usa o que ainda não aconteceu
di = t.di.to_numpy()
ret = np.where(np.isfinite(ra), ra, 0.0)
ret2 = ret.copy()
ret2[di > corte] += 0.3
m = [np.ones(len(t), bool), (t.r5 < 0).to_numpy()]
cdi_h = np.full(len(datas), 0.002)
x = semana.janela_recente(di, ret, cdi_h, m, 5, 300, corte - 6)
y = semana.janela_recente(di, ret2, cdi_h, m, 5, 300, corte - 6)
ok(x == y, "escolha pela janela recente só usa resultados encerrados")

print(f"{falhas} falha(s)")
sys.exit(1 if falhas else 0)
