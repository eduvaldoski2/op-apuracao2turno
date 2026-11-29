"""Teste sem dinheiro: grava a decisão de cada estratégia antes da abertura e depois confere o que aconteceu.

Uso: python3 papel.py --dados DIR --registro DIR [--offline] [--hoje AAAA-MM-DD] [--agora ISO] [--liga ARQUIVO]

O registro (decisoes.jsonl) só recebe linhas novas. O resultado é sempre recalculado a partir dele; decisão
gravada depois da abertura em que valeria é ignorada."""
import argparse
import datetime as dt
import json
from pathlib import Path
from zoneinfo import ZoneInfo

import numpy as np
import pandas as pd

import avaliacao
import carteira
import carteira_ranking as cr
import modelos
import ranking_ml
import rodar
import rodar2
import rotulos
import sinais
from comum import P, P2, log
from fontes import Fontes

AQUI = Path(__file__).resolve().parent
BRT = ZoneInfo("America/Sao_Paulo")
CAPITAL = P2["carteira"]["capital"]


class Contexto:
    def __init__(self, t, m, datas, precisa_ml):
        self.t, self.m, self.datas = t, m, datas
        self.M = cr.Matrizes(t, datas, m.cdi.to_numpy())
        self.X = modelos.matriz(t)
        self.E = rodar2.Estudo(t, self.M, self.X)
        if precisa_ml:
            self.E.notas.update(ranking_ml.preve(t, self.M, self.X, [datas[-1].year]))
        self.id_de = {tk: i for i, tk in enumerate(self.M.tickers)}
        self.R = rotulos.rotula(t, len(datas), ["atr", "15_8"])
        self.Mc = carteira.Mercado(t, datas, m.cdi.to_numpy())
        self.linha = {(tk, d): i for i, (tk, d) in enumerate(zip(t.ticker.to_numpy(), t.di.to_numpy()))}

    def dia(self, texto):
        i = int(np.searchsorted(self.datas, pd.Timestamp(texto)))
        return i if i < len(self.datas) and self.datas[i] == pd.Timestamp(texto) else None


def decide(c, est, d):
    """Decisão da estratégia com o fechamento do dia d."""
    if est["tipo"] == "colocacao":
        v = est["v"]
        ids = sinais.listas(c.t, c.M, c.E.notas[v["sinal"]], np.array([d]), 60)[0]
        return {"ligado": bool(c.E.filtro[v["filtro"]][d]), "lista": [str(c.M.tickers[i]) for i in ids]}
    fam, saida, prazo, corte = est["nome_modelo"].split("|")
    k = (saida, int(prazo))
    prev = modelos.anda_no_tempo(c.t, c.X, c.R, k, fam, [c.datas[d].year], c.Mc.cdi_liq)
    exc = prev["excesso"]
    l = np.flatnonzero((c.t.di.to_numpy() == d) & c.t.no_universo.to_numpy() & (exc >= float(corte)))
    l = l[np.argsort(-exc[l])]
    x = c.R["saidas"][k]
    return {"ligado": True, "lista": [str(c.t.ticker.iat[i]) for i in l], "ordem": [round(float(exc[i]), 5) for i in l],
            "alvo": [round(float(x["alvo"][i]), 4) for i in l], "perda": [round(float(x["perda"][i]), 4) for i in l]}


def na_hora(c, dec):
    """True/False se a decisão foi gravada antes da abertura seguinte; None se esse pregão ainda não aconteceu."""
    d = c.dia(dec["sinal_de"])
    if d is None:
        return False
    if d + 1 >= len(c.datas):
        return None
    abertura = dt.datetime.combine(c.datas[d + 1].date(), dt.time(10, 0), BRT)
    return dt.datetime.fromisoformat(dec["gravada_em"]) < abertura


def registra(c, liga, antigas, agora):
    d = len(c.datas) - 1
    dia = str(c.datas[d].date())
    novas = []
    for est in liga:
        minhas = [x for x in antigas if x["id"] == est["id"]]
        if any(x["sinal_de"] == dia for x in minhas):
            continue
        if est["tipo"] == "colocacao":
            validas = [c.dia(x["sinal_de"]) for x in minhas if na_hora(c, x) is not False]
            if validas and d - max(v for v in validas if v is not None) < est["v"]["passo"]:
                continue
        novas.append({"id": est["id"], "sinal_de": dia, "gravada_em": agora.isoformat(timespec="seconds"), **decide(c, est, d)})
        log(f"decisão: {est['id']}: {len(novas[-1]['lista'])} ações no fechamento de {dia}")
    return novas


def confere(c, est, decisoes, concorrentes=1):
    """O que a estratégia teria feito, só com as decisões gravadas a tempo."""
    minhas = [x for x in decisoes if x["id"] == est["id"]]
    boas = [x for x in minhas if na_hora(c, x) is True]
    espera = [x for x in minhas if na_hora(c, x) is None]
    out = {"id": est["id"], "nome": est["nome"], "origem": est.get("origem", ""), "decisoes": len(boas),
           "fora_de_hora": len(minhas) - len(boas) - len(espera), "pregoes": 0, "operacoes": 0, "retorno": 0.0, "cdi": 0.0,
           "ibovespa": None, "queda_max": 0.0, "posicoes": [], "proximas": [], "p_acaso": None, "estado": "aguardando o primeiro pregão"}
    if espera:
        u = espera[-1]
        n = est["v"]["n"] if est["tipo"] == "colocacao" else 6
        out["proximas"] = u["lista"][:n] if u["ligado"] else []
        out["proximas_fora_do_mercado"] = not u["ligado"]
        out["pendente"] = True
    if not boas:
        return out
    f = len(c.datas) - 1
    i = min(c.dia(x["sinal_de"]) for x in boas) + 1
    if est["tipo"] == "colocacao":
        v = est["v"]
        dec = [(c.dia(x["sinal_de"]), np.array([c.id_de[t] for t in x["lista"] if t in c.id_de], int), x["ligado"]) for x in boas]
        r, trocas = cr.simula(c.M, dec, i, f, v["n"], v["perda"])
        abertas = [str(c.M.tickers[k]) for k in r["abertas"]]
    else:
        _, saida, prazo, _ = est["nome_modelo"].split("|")
        linhas, ordem = [], []
        for x in boas:
            d = c.dia(x["sinal_de"])
            for tk, o in zip(x["lista"], x["ordem"]):
                if (tk, d) in c.linha:
                    linhas.append(c.linha[(tk, d)])
                    ordem.append(o)
        k = (saida, int(prazo))
        sinais_gravados = np.array(linhas, int)
        r = carteira.simula(c.Mc, c.R, k, sinais_gravados, np.array(ordem, float), i, f, detalhe=True)
        abertas = [str(c.t.ticker.iat[l]) for l in r["abertas"]]
    curva = np.asarray(r["curva"], float)
    pregoes = len(curva)
    cdi = float(np.expm1(c.M.acum[f + 1] - c.M.acum[i]))
    ib = c.m.ibov.iloc[i - 1:f + 1].dropna()
    pico = np.maximum(np.maximum.accumulate(curva), CAPITAL)
    out.update(desde=str(c.datas[i].date()), pregoes=pregoes, operacoes=int(r["operacoes"]), retorno=float(curva[-1] / CAPITAL - 1),
               cdi=cdi, ibovespa=float(ib.iloc[-1] / ib.iloc[0] - 1) if len(ib) > 1 else None,
               queda_max=float((1 - curva / pico).max()), posicoes=abertas)
    regra = P2["teste_sem_dinheiro"]
    if est["tipo"] == "colocacao" and r["operacoes"] >= 40:
        v = est["v"]
        dias = [c.dia(x["sinal_de"]) for x in boas]
        todos = [(s, c.E.elegiveis.get(s, np.array([], int)), x["ligado"]) for s, x in zip(dias, boas)]
        rng = np.random.default_rng(P2["semente"])
        a = np.array([cr.simula(c.M, todos, i, f, v["n"], v["perda"], sorteio=trocas, rng=rng)[0]["curva"][-1] for _ in range(P2["sorteios"])])
        out["p_acaso"] = float(((a >= curva[-1]).sum() + 1) / (len(a) + 1))
    elif est["tipo"] == "barreira" and r["operacoes"] >= 40:
        # compras com alvo: compara com compras ao acaso, só entre as que já terminaram
        periodo = (c.t.di.to_numpy() >= i - 1) & (c.R["saidas"][k]["saida"] <= f)
        exc = rotulos.excesso(c.R, k, c.Mc.acum)
        out["p_acaso"] = avaliacao.contra_acaso(c.t, c.R, k, exc, sinais_gravados[periodo[sinais_gravados]],
                                                c.t.no_universo.to_numpy() & periodo)["p"]
    if est.get("referencia"):
        out["estado"] = f"referência, não concorre: {pregoes} pregões; {out['operacoes']} operações"
    elif pregoes < 126 or out["operacoes"] < 40:
        out["estado"] = f"em teste: {pregoes} pregões (mínimo 126); {out['operacoes']} operações (mínimo 40)"
    elif out["retorno"] > cdi and out["queda_max"] <= 0.25 and out["p_acaso"] is not None and out["p_acaso"] <= 0.05 / concorrentes:
        out["estado"] = "cumpriu os critérios; só vale com a sua autorização"
    else:
        out["estado"] = "não cumpriu os critérios"
    return out


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--dados", default="dados")
    ap.add_argument("--registro", default="registro")
    ap.add_argument("--offline", action="store_true")
    ap.add_argument("--hoje")
    ap.add_argument("--agora")
    ap.add_argument("--liga", default=str(AQUI / "liga.json"))
    args = ap.parse_args()
    reg = Path(args.registro)
    reg.mkdir(parents=True, exist_ok=True)
    liga = json.loads(Path(args.liga).read_text(encoding="utf-8"))["estrategias"]
    agora = dt.datetime.fromisoformat(args.agora) if args.agora else dt.datetime.now(BRT)
    fontes = Fontes(args.dados, args.offline, dt.date.fromisoformat(args.hoje) if args.hoje else agora.date())
    fontes.complementa = True              # junta os arquivos diários da B3 que o anual ainda não traz
    t, m, datas = rodar.prepara(fontes)
    c = Contexto(t, m, datas, any(e["tipo"] == "colocacao" and e["v"]["sinal"] in rodar2.ML for e in liga))
    arq = reg / "decisoes.jsonl"
    antigas = [json.loads(l) for l in arq.read_text(encoding="utf-8").splitlines() if l.strip()] if arq.exists() else []
    novas = registra(c, liga, antigas, agora)
    if novas:
        with open(arq, "a", encoding="utf-8") as f:
            for x in novas:
                f.write(json.dumps(x, ensure_ascii=False) + "\n")
    todas = antigas + novas
    concorrentes = sum(not e.get("referencia") for e in liga)
    res = {"atualizado": agora.isoformat(timespec="seconds"), "dados_ate": str(datas[-1].date()), "capital": CAPITAL,
           "regra": P2["teste_sem_dinheiro"]["para_virar_aprovada"], "estrategias": [confere(c, e, todas, concorrentes) for e in liga]}
    (reg / "papel.json").write_text(json.dumps(rodar.limpa(res), ensure_ascii=False, indent=1), encoding="utf-8")
    log(f"registro: {len(novas)} decisões novas, {len(todas)} no total; dados até {res['dados_ate']}")
    for e in res["estrategias"]:
        log(f"  {e['id']}: {e['estado']}; {rodar.pct(e['retorno'])} contra CDI {rodar.pct(e['cdi'])}")


if __name__ == "__main__":
    main()
