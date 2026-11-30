"""Carteira simulada com as regras de tamanho, reserva, setor, custos e imposto. Dinheiro parado rende CDI líquido."""
import numpy as np
import pandas as pd

from comum import P


class Mercado:
    """Matrizes compartilhadas por todas as simulações."""

    def __init__(self, t, datas, cdi):
        self.datas = datas
        self.cdi_liq = np.log1p(cdi * (1 - P["tributos"]["ir_renda_fixa"]))      # log da taxa líquida de cada dia
        self.acum = np.r_[0.0, np.cumsum(self.cdi_liq)]
        tk, self.tickers = pd.factorize(t.ticker)
        self.tk = tk
        fech = np.full((len(datas), len(self.tickers)), np.nan)
        fech[t.di.to_numpy(), tk] = t.aj_fechamento.to_numpy()
        self.fech = pd.DataFrame(fech).ffill().to_numpy()
        self.raiz = pd.factorize(t.raiz)[0]
        self.setor = pd.factorize(t.setor)[0]


def simula(M, R, k, linhas, ordem, di_ini, di_fim, custo_x=1.0, detalhe=False):
    """linhas: sinais (índices da tabela); ordem: preferência quando há mais sinais que dinheiro."""
    regras = P["carteira"]
    s = R["saidas"][k]
    ent, preco = R["entrada"], R["preco"]
    val = linhas[(ent[linhas] >= di_ini) & (ent[linhas] <= di_fim) & (s["tipo"][linhas] > 0)]
    pref = {l: o for l, o in zip(linhas, ordem)}
    por_dia = {}
    for l in val:
        por_dia.setdefault(int(ent[l]), []).append(int(l))
    for v in por_dia.values():
        v.sort(key=lambda l: -pref[l])
    caixa = patr = float(regras["capital"])
    abertas, curva, ops, expo = [], np.empty(di_fim - di_ini + 1), [], 0.0
    vendas = ganho = prejuizo = 0.0
    mes = (M.datas[di_ini].year, M.datas[di_ini].month)
    taxa = np.expm1(M.cdi_liq)
    fech = M.fech
    for i, d in enumerate(range(di_ini, di_fim + 1)):
        data = M.datas[d]
        if (data.year, data.month) != mes:
            if ganho < 0:
                prejuizo += -ganho
            elif vendas > P["tributos"]["isencao_vendas_mes"]:
                usa = min(prejuizo, ganho)
                prejuizo -= usa
                caixa -= (ganho - usa) * P["tributos"]["ir_acoes"]
            mes, vendas, ganho = (data.year, data.month), 0.0, 0.0
        caixa *= 1 + taxa[d]
        for l in por_dia.get(d, ()):       # compras na abertura, antes das vendas do dia
            if len(abertas) >= regras["max_posicoes"]:
                break
            if any(M.raiz[a["l"]] == M.raiz[l] for a in abertas):
                continue
            no_setor = sum(a["valor"] for a in abertas if M.setor[a["l"]] == M.setor[l])
            valor = min(regras["max_empresa"] * patr, regras["risco_por_operacao"] * patr / float(s["perda"][l]),
                        caixa - regras["reserva_min"] * patr, regras["max_setor"] * patr - no_setor)
            if valor < 0.03 * patr:
                continue
            c = float(R["custo"][l]) * custo_x
            qtd = valor / (preco[l] * (1 + c))
            caixa -= valor
            abertas.append({"l": l, "qtd": qtd, "pago": valor, "valor": valor, "c": c, "saida": int(s["saida"][l]), "tipo": int(s["tipo"][l])})
        fica = []
        for a in abertas:
            l = a["l"]
            if a["tipo"] != 4 and a["saida"] <= d:
                bruto = a["qtd"] * preco[l] * (1 + float(s["ret"][l]))
                liq = bruto * (1 - a["c"])
                caixa += liq
                vendas += bruto
                ganho += liq - a["pago"]
                ops.append((l, liq - a["pago"], liq / a["pago"] - 1, d - int(ent[l]) + 1, a["tipo"]))
            else:
                a["valor"] = a["qtd"] * fech[d, M.tk[l]]
                fica.append(a)
        abertas = fica
        investido = sum(a["valor"] for a in abertas)
        patr = caixa + investido
        expo += investido / patr if patr > 0 else 0
        curva[i] = patr
    out = _resume(M, curva, ops, expo / len(curva), di_ini, di_fim, detalhe)
    if detalhe:
        out["abertas"] = [a["l"] for a in abertas]
    return out


def _resume(M, curva, ops, expo, di_ini, di_fim, detalhe):
    capital = P["carteira"]["capital"]
    datas = M.datas[di_ini:di_fim + 1]
    cdi = np.exp(M.acum[di_ini + 1:di_fim + 2] - M.acum[di_ini]) * capital
    anos = max(len(curva) / 252, 1 / 252)

    def ao_ano(fim):
        return float(max(fim / capital, 0.01) ** (1 / anos) - 1)

    s = pd.Series(curva, index=datas)
    c = pd.Series(cdi, index=datas)
    queda = float((1 - s / np.maximum(s.cummax(), capital)).max())
    por_ano = {}
    for y in sorted(set(datas.year)):
        def ret(x):
            antes = x[x.index.year < y]
            return float(x[x.index.year == y].iloc[-1] / (antes.iloc[-1] if len(antes) else capital) - 1)
        por_ano[int(y)] = (ret(s), ret(c))
    out = {"anual": ao_ano(curva[-1]), "cdi_anual": ao_ano(cdi[-1]), "excesso_anual": ao_ano(curva[-1]) - ao_ano(cdi[-1]),
           "queda_max": queda, "operacoes": len(ops), "acerto": float(np.mean([o[2] > 0 for o in ops])) if ops else 0.0,
           "media_op": float(np.mean([o[2] for o in ops])) if ops else 0.0,
           "dur_media": float(np.mean([o[3] for o in ops])) if ops else 0.0, "exposicao": float(expo), "por_ano": por_ano}
    if detalhe:
        out["curva"] = s
        out["cdi_curva"] = c
        out["ops"] = ops
    # retorno mensal acima do CDI, para os testes de sorte
    fim_s = s.resample("ME").last()
    fim_c = c.resample("ME").last()
    out["mensal"] = (fim_s / fim_s.shift(1).fillna(capital) - 1) - (fim_c / fim_c.shift(1).fillna(capital) - 1)
    return out
