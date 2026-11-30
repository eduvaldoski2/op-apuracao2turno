"""Casos obrigatórios: regras de entrada e saída, ponto no tempo, eventos societários e universo.

Uso: python3 -m pytest -q scripts/modelo/tests  (ou python3 tests/test_casos.py)"""
import sys
from pathlib import Path

import numpy as np
import pandas as pd

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import b3  # noqa: E402
import carteira  # noqa: E402
import empresas  # noqa: E402
import rotulos  # noqa: E402
from comum import P  # noqa: E402


def tabela(precos, atr=0.02, liq=1e8):
    """precos: lista de (abertura, máxima, mínima, fechamento) de um papel."""
    o, h, l, c = (np.array(x, float) for x in zip(*precos))
    n = len(o)
    return pd.DataFrame({"ticker": "AAAA3", "di": np.arange(n), "aj_abertura": o, "aj_maxima": h, "aj_minima": l,
                         "aj_fechamento": c, "atr": atr, "liq": liq, "raiz": "AAAA", "setor": "x"})


PARADO = (10.0, 10.05, 9.95, 10.0)


def resultado(precos, saida="10_5", prazo=10, i=0):
    t = tabela(precos + [PARADO] * 80)
    R = rotulos.rotula(t, len(t), [saida])
    x = R["saidas"][(saida, prazo)]
    return R["entrada"][i], x["tipo"][i], float(x["ret"][i]), int(x["saida"][i])


def perto(a, b):
    assert abs(a - b) < 1e-6, (a, b)


def test_entra_na_abertura_seguinte_e_sai_no_alvo():
    ent, tipo, ret, sai = resultado([PARADO, (10.0, 10.2, 9.9, 10.1), (10.2, 11.2, 10.1, 11.0)])
    assert (ent, tipo, sai) == (1, rotulos.ALVO, 2)
    perto(ret, 0.10)


def test_nao_compra_se_abrir_muito_acima():
    ent, tipo, _, _ = resultado([PARADO, (10.3, 10.4, 10.2, 10.3)])
    assert ent == -1 and tipo == 0


def test_alvo_e_limite_no_mesmo_dia_conta_o_limite():
    _, tipo, ret, _ = resultado([PARADO, PARADO, (10.0, 11.5, 9.0, 10.0)])
    assert tipo == rotulos.PERDA
    perto(ret, -0.05)


def test_abertura_abaixo_do_limite_sai_no_preco_de_abertura():
    _, tipo, ret, _ = resultado([PARADO, PARADO, (8.0, 8.2, 7.9, 8.1)])
    assert tipo == rotulos.PERDA
    perto(ret, -0.20)


def test_sem_venda_no_dia_da_compra():
    _, tipo, _, sai = resultado([PARADO, (10.0, 12.0, 8.0, 10.0)])
    assert tipo == rotulos.PRAZO and sai > 1


def test_prazo_sai_no_fechamento_do_ultimo_dia():
    _, tipo, ret, sai = resultado([PARADO] * 10 + [(10.0, 10.3, 9.9, 10.2)], prazo=10)
    assert tipo == rotulos.PRAZO and sai == 10
    perto(ret, 0.02)


def test_acao_que_some_da_bolsa_nao_e_descartada():
    t = tabela([PARADO, PARADO, (10.0, 10.1, 9.6, 9.6)])
    R = rotulos.rotula(t, 200, ["10_5"])
    x = R["saidas"][("10_5", 10)]
    assert x["tipo"][0] == rotulos.PRAZO
    perto(float(x["ret"][0]), -0.04)


def test_operacao_ainda_aberta_no_fim_dos_dados():
    t = tabela([PARADO, PARADO, (10.0, 10.1, 9.9, 10.1)])
    R = rotulos.rotula(t, len(t), ["10_5"])
    assert R["saidas"][("10_5", 10)]["tipo"][0] == rotulos.ABERTA
    assert R["entrada"][2] == -1          # sem pregão seguinte não há compra


def test_custo_maior_para_papel_menos_liquido():
    c = rotulos.custo_por_lado(np.array([1e8, 2e7, 6e6]))
    assert c[0] < c[1] < c[2]


def _linhas(ticker, precos, dist):
    return pd.DataFrame({"ticker": ticker, "data": pd.bdate_range("2020-01-02", periods=len(precos)),
                         "abertura": precos, "maxima": precos, "minima": precos, "fechamento": precos, "dist": dist})


def test_desdobramento_e_provento_nao_viram_queda():
    d = b3.ajusta(_linhas("AAAA3", [100.0, 100.0, 50.0, 50.0, 48.5], ["1", "1", "2", "2", "3"]))
    perto(d.aj_fechamento.iloc[1], d.aj_fechamento.iloc[2])
    perto(d.aj_fechamento.iloc[3], d.aj_fechamento.iloc[4])
    perto(d.provento.iloc[4], 0.03)
    perto(d.desdobro.iloc[-1], 2.0)


def test_queda_real_permanece():
    d = b3.ajusta(_linhas("AAAA3", [100.0, 80.0, 80.0], ["1", "1", "1"]))
    perto(d.aj_fechamento.iloc[1] / d.aj_fechamento.iloc[0], 0.8)


def _mercado(abertura_dia2, dist_primeiro=("1", "1", "1")):
    partes = []
    for k, preco in enumerate(abertura_dia2):
        d = _linhas(f"B{k:02d}3", [100.0, preco, preco], list(dist_primeiro) if k == 0 else ["1", "1", "1"])
        d["volume"] = 5e6
        partes.append(d)
    return b3.ajusta(pd.concat(partes, ignore_index=True))


def test_tombo_do_mercado_nao_vira_desdobramento():
    d = _mercado([50.0] * 4 + [85.0] * 11)          # dia de queda geral: quatro papéis perdem metade
    p = d[d.ticker == "B003"]
    perto(p.aj_fechamento.iloc[1] / p.aj_fechamento.iloc[0], 0.5)
    perto(p.desdobro.iloc[-1], 1.0)


def test_evento_em_dia_de_queda_geral_preserva_a_queda_do_mercado():
    d = _mercado([83.3] + [85.0] * 14, dist_primeiro=("1", "2", "2"))     # abre "ex" em 2% e o mercado cai 15%
    p = d[d.ticker == "B003"]
    perto(p.aj_fechamento.iloc[1] / p.aj_fechamento.iloc[0], 0.85)
    perto(p.provento.iloc[1], 1 - 0.833 / 0.85)


def test_reserva_risco_e_limite_por_empresa():
    datas = pd.bdate_range("2020-01-02", periods=60)
    partes = []
    for k in range(10):
        p = tabela([PARADO] * 60)
        p["ticker"] = p["raiz"] = f"A{k:03d}"
        p["setor"] = f"s{k}"
        partes.append(p)
    t = pd.concat(partes, ignore_index=True)
    R = rotulos.rotula(t, 60, ["10_5"])
    M = carteira.Mercado(t, datas, np.zeros(60))
    linhas = np.flatnonzero(t.di == 0)
    r = carteira.simula(M, R, ("10_5", 20), linhas, np.arange(len(linhas)), 0, 59, detalhe=True)
    c = P["carteira"]
    # risco de 1% com limite de perda de 5% = 20% por compra; com 25% de reserva cabem 3 inteiras e um resto
    assert r["operacoes"] == 4
    assert max(r["exposicao"], 0) <= 1 - c["reserva_min"] + 0.01
    assert r["excesso_anual"] < 0          # preço parado: só custos


def test_acoes_pelo_lucro_por_acao():
    f = empresas.acoes_pelo_lpa
    assert f(500e6, 2.0) == 250e6
    assert f(-500e6, -2.0) == 250e6                      # prejuízo
    assert f(500e6, -2.0) is None and f(500e6, 0.0) is None and f(None, 2.0) is None
    assert f(500e6, 0.002, anterior=250e6) is None       # lucro por ação pequeno demais para confiar
    assert f(500e6, 2000.0, anterior=250e6) == 250e6     # lucro por mil ações
    assert f(500e6, 1000.0) is None                      # sem referência, escala absurda é descartada


if __name__ == "__main__":
    falhas = 0
    for nome, f in list(globals().items()):
        if nome.startswith("test_"):
            try:
                f()
                print("ok ", nome)
            except Exception as e:
                falhas += 1
                print("FALHOU", nome, repr(e))
    sys.exit(1 if falhas else 0)
