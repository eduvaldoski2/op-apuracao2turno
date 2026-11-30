"""Carteira por colocação: de tempos em tempos compra as N ações mais bem colocadas num critério.

A mesma função simula o passado, o teste sem dinheiro e as carteiras ao acaso."""
import numpy as np
import pandas as pd

from comum import P, P2
from rotulos import custo_por_lado


class Matrizes:
    """Preços por (dia, ação), montados uma vez a partir da tabela."""

    def __init__(self, t, datas, cdi_diario):
        self.datas = datas
        tk, tickers = pd.factorize(t.ticker, sort=True)
        self.tk, self.tickers = tk, np.asarray(tickers)
        forma = (len(datas), len(tickers))
        di = t.di.to_numpy()

        def quadro(v):
            q = np.full(forma, np.nan)
            q[di, tk] = v
            return q

        self.abre = quadro(t.aj_abertura.to_numpy())
        self.minima = quadro(t.aj_minima.to_numpy())
        fecha = quadro(t.aj_fechamento.to_numpy())
        self.ultimo = pd.DataFrame(fecha).ffill().to_numpy()       # papel que some sai pelo último preço
        liq = pd.DataFrame(quadro(t.liq.to_numpy())).ffill().to_numpy()
        self.liq = liq
        self.custo = custo_por_lado(liq)
        _, primeiro = np.unique(tk, return_index=True)
        self.raiz = pd.factorize(t.raiz.to_numpy()[primeiro])[0]
        self.setor = pd.factorize(t.setor.to_numpy()[primeiro])[0]
        self.log_cdi = np.log1p(cdi_diario * (1 - 0.175))
        self.acum = np.r_[0.0, np.cumsum(self.log_cdi)]


def simula(M, decisoes, di_ini, di_fim, n, perda=None, custo_x=1.0, fora_raiz=None, sorteio=None, rng=None, estresse=None):
    """decisoes: lista de (dia do sinal, vetor de ações em ordem de preferência, ligado). Negocia na abertura seguinte.

    sorteio: lista de (vendidas, mantidas_depois) de uma execução anterior; então as trocas são ao acaso entre
    as ações do vetor, com o mesmo número de vendas e de posições.

    estresse (protocolo_robustez.json), tudo opcional; sem ele a conta é a de sempre:
    custo_extra por lado; salto=(fracao, tamanho) e sem_execucao=chance, sorteados com rng_estresse;
    capital e teto_do_volume (compra limitada a essa parte do volume diário mediano da véspera)."""
    cfg = P2["carteira"]
    es = estresse or {}
    rng_e = es.get("rng_estresse")
    custo_extra = es.get("custo_extra", 0.0)
    salto = es.get("salto")
    falha = es.get("sem_execucao", 0.0)
    teto = es.get("teto_do_volume")
    capital, reserva = float(es.get("capital", cfg["capital"])), cfg["reserva_min"]
    peso = min((1 - reserva) / n, cfg["max_empresa"])
    por_setor = max(1, int(cfg["max_setor"] / peso + 1e-9))
    manter = int(np.ceil(n * cfg["folga_para_manter"]))
    caixa = capital
    pos = {}                         # ação -> [quantidade, pago, preço de entrada, dia de entrada]
    curva = np.empty(di_fim - di_ini + 1)
    ops, trocas = [], []
    mensal_vendas, mensal_ganho = {}, {}
    prejuizo, pagos = 0.0, set()
    investido_soma = 0.0
    mes_de = M.datas.year * 12 + M.datas.month

    exec_dias = [(s + 1, lista, ligado) for s, lista, ligado in decisoes if di_ini <= s + 1 <= di_fim]
    limites = [d for d, _, _ in exec_dias] + [di_fim + 1]
    if not exec_dias or exec_dias[0][0] > di_ini:
        limites = [di_ini] + limites
        exec_dias = [(di_ini, None, None)] + exec_dias

    def vende(k, dia, preco, tipo):
        nonlocal caixa
        q, pago, _, entrou = pos.pop(k)
        c = M.custo[dia, k] * custo_x
        c = 0.005 if not np.isfinite(c) else c
        c += custo_extra
        if salto and rng_e.random() < salto[0]:
            preco = preco * (1 - salto[1])
        bruto = q * preco
        liquido = bruto * (1 - c)
        mes = mes_de[dia]
        mensal_vendas[mes] = mensal_vendas.get(mes, 0.0) + bruto
        mensal_ganho[mes] = mensal_ganho.get(mes, 0.0) + liquido - pago
        ops.append((k, liquido - pago, liquido / pago - 1, dia - entrou + 1, tipo))
        return liquido

    def impostos(ate_mes):
        nonlocal caixa, prejuizo
        for mes in sorted(m for m in mensal_ganho if m < ate_mes and m not in pagos):
            pagos.add(mes)
            ganho = mensal_ganho[mes]
            if ganho < 0:
                prejuizo += -ganho
            elif mensal_vendas[mes] > P["tributos"]["isencao_vendas_mes"]:
                usa = min(prejuizo, ganho)
                prejuizo -= usa
                caixa -= (ganho - usa) * P["tributos"]["ir_acoes"]

    for i, (e, lista, ligado) in enumerate(exec_dias):
        fim = limites[i + 1]
        caixa *= np.exp(M.log_cdi[e])
        impostos(mes_de[e])
        if lista is not None:
            if fora_raiz is not None:
                lista = lista[M.raiz[lista] != fora_raiz]
            vendidas = []

            def preco_venda(k):
                p = M.abre[e, k]
                return p if np.isfinite(p) else M.ultimo[max(e - 1, 0), k]

            if not ligado:
                vendidas = list(pos)
            elif sorteio is None:
                topo = set(lista[:manter].tolist())
                vendidas = [k for k in pos if k not in topo]
            else:
                quantas = min(sorteio[len(trocas)][0], len(pos))
                vendidas = list(rng.choice(list(pos), size=quantas, replace=False)) if quantas else []
            for k in vendidas:
                caixa += vende(k, e, preco_venda(k), 3)
            if ligado:
                alvo_n = n if sorteio is None else sorteio[len(trocas)][1]
                patr = caixa + sum(v[0] * M.ultimo[max(e - 1, 0), k] for k, v in pos.items())
                setores = {}
                for k in pos:
                    setores[M.setor[k]] = setores.get(M.setor[k], 0) + 1
                raizes = {M.raiz[k] for k in pos}
                candidatas = lista if sorteio is None else rng.permutation(lista)
                vend = set(vendidas)
                perdidas = 0                  # ordens que não executaram: a vaga fica vazia até a próxima troca
                for k in candidatas:
                    if len(pos) + perdidas >= alvo_n:
                        break
                    k = int(k)
                    p = M.abre[e, k]
                    if k in pos or k in vend or not np.isfinite(p) or M.raiz[k] in raizes or setores.get(M.setor[k], 0) >= por_setor:
                        continue
                    valor = min(peso * patr, caixa - reserva * patr)
                    if valor < 0.02 * patr:
                        break
                    c = M.custo[e, k] * custo_x
                    c = 0.005 if not np.isfinite(c) else c
                    c += custo_extra
                    if teto:
                        volume = M.liq[max(e - 1, 0), k]
                        valor = min(valor, teto * volume) if np.isfinite(volume) else 0.0
                        if valor <= 0:
                            continue
                    if falha and rng_e.random() < falha:
                        perdidas += 1
                        raizes.add(M.raiz[k])
                        continue
                    if salto and rng_e.random() < salto[0]:
                        p = p * (1 + salto[1])
                    pos[k] = [valor / (p * (1 + c)), valor, p, e]
                    caixa -= valor
                    raizes.add(M.raiz[k])
                    setores[M.setor[k]] = setores.get(M.setor[k], 0) + 1
            trocas.append((len(vendidas), len(pos) if ligado else 0))

        # trecho até a próxima troca, de uma vez
        dias = fim - e
        cresce = np.exp(M.acum[e + 1:fim + 1] - M.acum[e + 1])          # 1 no primeiro dia
        entrada_caixa = np.zeros(dias)
        ids = np.fromiter(pos, int, len(pos))
        valor_pos = np.zeros(dias)
        if len(ids):
            q = np.array([pos[k][0] for k in ids])
            marca = M.ultimo[e:fim, ids] * q
            if perda:
                nivel = np.array([pos[k][2] * (1 - perda) for k in ids])
                with np.errstate(invalid="ignore"):
                    toca = M.minima[e:fim, ids] <= nivel
                for j, k in enumerate(ids):                              # sem venda no dia da compra
                    if pos[k][3] >= e:
                        toca[:pos[k][3] - e + 1, j] = False
                for j in np.flatnonzero(toca.any(axis=0)):
                    r = int(toca[:, j].argmax())
                    k = int(ids[j])
                    p = M.abre[e + r, k]
                    preco = min(p, nivel[j]) if np.isfinite(p) else nivel[j]
                    entrada_caixa[r] += vende(k, e + r, preco, 2)
                    marca[r:, j] = 0.0
            valor_pos = marca.sum(axis=1)
        dinheiro = cresce * (caixa + np.cumsum(entrada_caixa / cresce))
        curva[e - di_ini:fim - di_ini] = dinheiro + valor_pos
        investido_soma += float(np.sum(valor_pos / np.maximum(curva[e - di_ini:fim - di_ini], 1e-9)))
        caixa = float(dinheiro[-1])
        impostos(mes_de[fim - 1])

    r = resume(M, curva, ops, investido_soma / len(curva), di_ini, di_fim, capital)
    r["abertas"] = list(pos)
    return r, trocas


def resume(M, curva, ops, exposicao, di_ini, di_fim, capital=None):
    capital = capital or P2["carteira"]["capital"]
    datas = M.datas[di_ini:di_fim + 1]
    cdi = np.exp(M.acum[di_ini + 1:di_fim + 2] - M.acum[di_ini]) * capital
    anos = max(len(curva) / 252, 1 / 252)

    def ao_ano(fim):
        return float(max(fim / capital, 0.01) ** (1 / anos) - 1)

    pico = np.maximum(np.maximum.accumulate(curva), capital)
    # fim de cada mês
    mes = datas.year * 12 + datas.month
    ult = np.flatnonzero(np.r_[mes[1:] != mes[:-1], True])
    s, c = curva[ult], cdi[ult]
    mensal = (s / np.r_[capital, s[:-1]] - 1) - (c / np.r_[capital, c[:-1]] - 1)
    ano = datas.year[ult]
    por_ano = {}
    for y in sorted(set(ano)):
        i = np.flatnonzero(ano == y)
        a, b = i[0], i[-1]
        por_ano[int(y)] = (float(s[b] / (s[a - 1] if a else capital) - 1), float(c[b] / (c[a - 1] if a else capital) - 1))
    return {"anual": ao_ano(curva[-1]), "cdi_anual": ao_ano(cdi[-1]), "excesso_anual": ao_ano(curva[-1]) - ao_ano(cdi[-1]),
            "queda_max": float((1 - curva / pico).max()), "operacoes": len(ops),
            "acerto": float(np.mean([o[2] > 0 for o in ops])) if ops else 0.0,
            "media_op": float(np.mean([o[2] for o in ops])) if ops else 0.0,
            "dur_media": float(np.mean([o[3] for o in ops])) if ops else 0.0,
            "exposicao": float(exposicao), "por_ano": por_ano, "mensal": mensal, "ops": ops, "curva": curva}
