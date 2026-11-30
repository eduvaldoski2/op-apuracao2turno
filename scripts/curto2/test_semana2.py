"""Contas do curto-2, com dados inventados."""
import json
import sys

import numpy as np
import pandas as pd

import semana2
from semana2 import semana

falhas = 0


def ok(c, nome):
    global falhas
    print(("ok    " if c else "FALHA ") + nome)
    falhas += not c


def mercado(semente, dias=1500, acoes=60):
    rng = np.random.default_rng(semente)
    datas = pd.bdate_range("2018-01-02", periods=dias)
    setores = ["petroleo e gas", "bancos", "construcao civil", "papel e celulose", "extracao mineral", "sem setor"]
    comum = {c: rng.normal(0, s, dias) for c, s in (("brent_r20", 0.06), ("minerio_r60", 0.08), ("dolar_r20", 0.03), ("juro3a_d20", 0.4),
                                                   ("vix_d5", 3), ("sp_r5", 0.02), ("selic_d63", 1))}
    partes = []
    for k in range(acoes):
        f = 100 * np.exp(np.cumsum(rng.normal(0, 0.025, dias)))
        a = np.r_[100, f[:-1]] * np.exp(rng.normal(0, 0.006, dias))
        x = pd.DataFrame({"ticker": f"T{k:03d}3", "di": np.arange(dias), "data": datas, "liq": 1e9, "aj_abertura": a, "aj_maxima": np.maximum(a, f) * 1.01,
                          "aj_minima": np.minimum(a, f) * 0.99, "aj_fechamento": f, "volume": rng.lognormal(18, 0.5, dias), "provento": 0.0,
                          "no_universo": True, "setor": setores[k % len(setores)]})
        x = pd.concat([x, semana.variaveis._por_papel(x)], axis=1)
        for c in ("lp", "bp", "ev", "lp_setor", "bp_hist", "lp_hist", "saude", "cresc_lucro", "ex_s_r5", "ex_s_r20", "beta_ibov"):
            x[c] = rng.random(dias) if c in ("bp_hist", "lp_hist", "saude") else rng.normal(0, 0.05, dias)
        x["dias_resultado"], x["fato5"] = rng.integers(0, 90, dias), rng.integers(0, 2, dias)
        for c, v in comum.items():
            x[c] = v
        partes.append(x)
    t = pd.concat(partes, ignore_index=True)
    cdi = pd.Series(0.0004, index=datas)
    ind = pd.Series(100 * np.exp(np.cumsum(rng.normal(0, 0.015, dias))), index=datas)
    return t, datas, cdi, ind


t, datas, cdi, ind = mercado(1)
c = semana.condicoes(t)
ok(len(c) == 31 and c["petróleo subiu 5% no mês: empresas de petróleo"][1].sum() > 0, "condições montadas e setores reconhecidos")
ok(not (c["petróleo subiu 5% no mês: empresas de petróleo"][1] & (t.setor != "petroleo e gas").to_numpy()).any(), "condição de setor só pega o setor")
r = semana.limpa(semana.analisa(t, datas, cdi, ind, ind))
ok(r["protocolo"] == "curto-2" and r["trios_testados"] == 900, "protocolo e número de trios")
ok(not r["aprovados"], "passeio aleatório: nenhuma condição aprovada")
ok("escolher pela janela recente" in semana.relatorio(r), "relatório")
json.dumps(r, allow_nan=False)

X = t[["lp", "bp", "saude", "r5", "r20"]].to_numpy(np.float32)
m = semana2.avalia_modelo(t, datas, cdi, X, minimo=1000, arvores=40)
ok(m["tentativas"] == 36 and not m["aprovados"], "passeio aleatório: modelo não aprova nada")

# padrão plantado: quem tem "lp" alto hoje sobe no segundo pregão seguinte
t2 = t.copy()
alto = (t2.lp > 0.06).to_numpy()
ix = np.flatnonzero(alto) + 2
ix = ix[ix < len(t2)]
for col in ("aj_maxima", "aj_fechamento", "aj_abertura", "aj_minima"):
    v = t2[col].to_numpy().copy()
    fator = np.ones(len(t2))
    np.multiply.at(fator, ix, 1.04)
    t2[col] = v * pd.Series(fator).groupby(t2.ticker.to_numpy()).cumprod().to_numpy()
m2 = semana2.avalia_modelo(t2, datas, cdi, t2[["lp", "bp", "saude", "r5", "r20"]].to_numpy(np.float32), minimo=1000, arvores=60)
ok(any(x["janela"] == 2 for x in m2["aprovados"]), "padrão plantado é achado pelo modelo")
ok("Modelo que cruza tudo" in semana2.texto_modelo(semana.limpa(m2)), "texto do modelo")

# o modelo não olha para a frente: mudar o futuro não muda a previsão do passado
di = t.di.to_numpy()
y = np.random.default_rng(5).random(len(t))
corte = 900
y2, X2 = y.copy(), X.copy()
y2[di > corte] = 1 - y2[di > corte]
X2[di > corte] *= 3
a, b = (semana2.preve(t, XX, yy, 5, minimo=1000, arvores=20) for XX, yy in ((X, y), (X2, y2)))
tri = (t.data.dt.year * 4 + (t.data.dt.month - 1) // 3).to_numpy()
antes = tri < tri[di == corte][0]
ok(all(np.allclose(a[k][antes], b[k][antes], equal_nan=True) for k in ("arvores", "linear")), "previsão do passado não muda com o futuro")

print(f"{falhas} falha(s)")
sys.exit(1 if falhas else 0)
