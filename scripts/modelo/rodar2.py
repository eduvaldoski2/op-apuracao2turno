"""Rodada 2: muitas estratégias de colocação, com os testes contra a sorte do protocolo2.json.

Uso: python3 rodar2.py --dados DIR --saida DIR [--offline] [--rapido]"""
import argparse
import datetime as dt
import hashlib
import itertools
import json
from pathlib import Path

import numpy as np
import pandas as pd
from scipy.stats import kurtosis, norm, skew

import avaliacao
import carteira
import carteira_ranking as cr
import modelos
import ranking_ml
import robustez
import rodar
import rotulos
import sinais
from comum import AVISOS, P2, log
from fontes import Fontes

ML = ("ml_arvores", "ml_linear", "ml_media")


def sharpe_mensal(x):
    d = np.std(x, ddof=1)
    return float(np.mean(x) / d) if d > 1e-12 else 0.0


def sharpe_deflacionado(x, variancia_dos_sharpes, tentativas):
    """Probabilidade de o Sharpe superar o melhor que a sorte daria com tantas tentativas (Bailey e López de Prado)."""
    x = np.asarray(x, float)
    T = len(x)
    if T < 12:
        return 0.0
    sr = sharpe_mensal(x)
    g = 0.5772156649
    sr0 = np.sqrt(variancia_dos_sharpes) * ((1 - g) * norm.ppf(1 - 1 / tentativas) + g * norm.ppf(1 - 1 / (tentativas * np.e)))
    den = 1 - float(skew(x)) * sr + (float(kurtosis(x, fisher=False)) - 1) / 4 * sr ** 2
    if den <= 0:
        return 0.0
    return float(norm.cdf((sr - sr0) * np.sqrt(T - 1) / np.sqrt(den)))


class Estudo:
    def __init__(self, t, M, X):
        self.t, self.M, self.X = t, M, X
        self.notas = sinais.notas(t)
        self.filtro = sinais.filtros(t, M)
        u = t.no_universo.to_numpy()
        di = t.di.to_numpy()[u]
        tk = M.tk[u]
        ordem = np.argsort(di, kind="stable")
        di, tk = di[ordem], tk[ordem]
        dias, ini = np.unique(di, return_index=True)
        self.elegiveis = dict(zip(dias.tolist(), np.split(tk, ini[1:])))
        self.cache = {}

    def listas(self, nome, passo, i0, f0, fase=0):
        k = (nome, passo, i0, f0, fase)
        if k not in self.cache:
            dias = np.arange(i0 - 1 + fase, f0, passo)
            self.cache[k] = (dias, sinais.listas(self.t, self.M, self.notas[nome], dias, 60))
        return self.cache[k]

    def decisoes(self, v, i0, f0, fase=0):
        dias, ls = self.listas(v["sinal"], v["passo"], i0, f0, fase)
        liga = self.filtro[v["filtro"]]
        return [(int(s), l, bool(liga[s])) for s, l in zip(dias, ls)]

    def roda(self, v, i0, f0, fase=0, **kw):
        return cr.simula(self.M, self.decisoes(v, i0, f0, fase), i0, f0, v["n"], v["perda"], **kw)

    def acaso(self, v, i0, f0, obs, trocas):
        """Carteiras ao acaso: mesmas datas, filtro, número de ações e de trocas; só a escolha muda."""
        dias, _ = self.listas(v["sinal"], v["passo"], i0, f0)
        liga = self.filtro[v["filtro"]]
        vazio = np.array([], int)
        dec = [(int(s), self.elegiveis.get(int(s), vazio), bool(liga[s])) for s in dias]
        rng = np.random.default_rng(P2["semente"])
        v_ = np.empty(P2["sorteios"])
        for i in range(len(v_)):
            r, _ = cr.simula(self.M, dec, i0, f0, v["n"], v["perda"], sorteio=trocas, rng=rng)
            v_[i] = r["excesso_anual"]
        return {"p": float(((v_ >= obs).sum() + 1) / (len(v_) + 1)), "mediana_do_acaso": float(np.median(v_)),
                "quantil_95": float(np.quantile(v_, 0.95))}

    def exame(self, v, i0, f0, ops_min, p_max):
        r, trocas = self.roda(v, i0, f0)
        ops, mensal = r.pop("ops"), r.pop("mensal")
        r.pop("abertas")
        curva = pd.Series(r.pop("curva"), index=self.M.datas[i0:f0 + 1])
        r["sharpe_ano"] = sharpe_mensal(mensal) * np.sqrt(12)
        r["intervalo_90"] = avaliacao.intervalo(mensal)
        r["acaso"] = self.acaso(v, i0, f0, r["excesso_anual"], trocas)
        r["custo_dobrado"] = self.roda(v, i0, f0, custo_x=2.0)[0]["excesso_anual"]
        r["sem_melhor_ano"] = avaliacao.sem_melhor_ano(r["por_ano"])
        r["sem_melhor_acao"] = float("nan")
        if ops:
            ganho = pd.Series([o[1] for o in ops]).groupby(self.M.raiz[[o[0] for o in ops]]).sum()
            melhor = int(ganho.idxmax())
            r["sem_melhor_acao"] = self.roda(v, i0, f0, fora_raiz=melhor)[0]["excesso_anual"]
            r["melhor_acao"] = str(self.M.tickers[np.flatnonzero(self.M.raiz == melhor)[0]])
        r["outras_fases"] = [self.roda(v, i0, f0, fase=f)[0]["excesso_anual"] for f in (v["passo"] // 3, 2 * v["passo"] // 3) if f]
        a = P2["aprovacao_na_barreira"]
        testes = {
            "excesso sobre o CDI de pelo menos 2 pontos ao ano": r["excesso_anual"] >= a["excesso_anual_min"],
            f"{ops_min} operações ou mais": r["operacoes"] >= ops_min,
            "queda máxima até 25%": r["queda_max"] <= a["queda_max"],
            f"melhor que carteiras ao acaso (p até {p_max:.4f})": r["acaso"]["p"] <= p_max,
            "positivo sem a melhor ação": r["sem_melhor_acao"] > 0,
            "positivo sem o melhor ano": r["sem_melhor_ano"] > 0,
            "positivo com custo dobrado": r["custo_dobrado"] > 0,
        }
        r["testes"] = {n: bool(x) for n, x in testes.items()}
        r["curva_mensal"] = {str(d.date()): round(float(x), 0) for d, x in curva.resample("ME").last().items()}
        return r


def nome_de(v):
    return f"{v['sinal']}|{v['n']} ações|a cada {v['passo']}|{v['filtro']}|{'sem limite' if not v['perda'] else 'limite 12%'}"


def grade(rapido):
    g = P2["grade"]
    familia = {s: f for f, ss in P2["familias"].items() for s in ss}
    nomes = list(familia)
    ns, passos, filtros, perdas = g["acoes"], g["rebalanceia_pregoes"], g["filtro_mercado"], g["limite_de_perda"]
    if rapido:                      # conferência com dados artificiais
        nomes = ["reversao_5", "momento_12_1", "baixa_volatilidade", "lucro_preco"]
        ns, passos, filtros, perdas = [5], [5], ["nenhum"], [None]
    return [{"sinal": s, "familia": familia[s], "n": n, "passo": p, "filtro": f, "perda": x}
            for s, n, p, f, x in itertools.product(nomes, ns, passos, filtros, perdas)]


def digitais(pasta):
    out = {}
    for a in sorted(Path(pasta, "bruto").iterdir()):
        if a.is_file() and a.suffix != ".tmp" and a.name != "origens.json" and not a.name.startswith("CONGELADO"):
            out[a.name] = hashlib.sha256(a.read_bytes()).hexdigest()
    return out


def candidata_rodada_1(t, X, M, datas, janelas):
    """logistica|atr|10|0.03, calculada pelo mesmo código da rodada 1."""
    R = rotulos.rotula(t, len(datas), ["atr"])
    Mc = carteira.Mercado(t, datas, janelas["cdi"])
    k = ("atr", 10)
    out = {}
    for periodo in ("desenvolvimento", "barreira"):
        i0, f0 = janelas[periodo]
        anos = list(range(datas[i0].year, datas[f0].year + 1))
        var = rodar._so_uma(t, X, R, Mc, "logistica|atr|10|0.03", k, anos)
        out[periodo] = rodar.exame(t, Mc, R, "logistica|atr|10|0.03", var, i0, f0)
        log(f"candidata da rodada 1, {periodo}: pronta")
    return out


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--dados", default="dados")
    ap.add_argument("--saida", default="saida")
    ap.add_argument("--offline", action="store_true")
    ap.add_argument("--rapido", action="store_true")
    ap.add_argument("--so-baixar", action="store_true", help="baixa os arquivos e para, para a fotografia dos dados")
    args = ap.parse_args()
    saida = Path(args.saida)
    saida.mkdir(parents=True, exist_ok=True)
    marca = Path(args.dados, "bruto", "CONGELADO_r2")
    congelado = marca.exists()
    ate = dt.date.fromisoformat(P2["dados"]["ate"])
    fontes = Fontes(args.dados, args.offline or congelado, ate)
    log("dados congelados: reutilizando os arquivos" if congelado else "primeira execução da rodada: baixando e congelando")
    t, m, datas = rodar.prepara(fontes)
    if args.so_baixar:
        fontes.relato()
        if not congelado:                      # o download é o congelamento: as próximas execuções não rebaixam
            marca.write_text(dt.datetime.now(dt.timezone.utc).isoformat())
        log("arquivos prontos; a fotografia é o próximo passo")
        return
    if not congelado and not args.rapido:
        marca.write_text(dt.datetime.now(dt.timezone.utc).isoformat())

    M = cr.Matrizes(t, datas, m.cdi.to_numpy())
    X = modelos.matriz(t)
    E = Estudo(t, M, X)
    ini_des, fim_des = P2["janelas"]["desenvolvimento"]
    i0, f0 = rodar.intervalo_di(datas, ini_des, fim_des)
    i1, f1 = rodar.intervalo_di(datas, P2["janelas"]["segunda_barreira_de"], datas[-1])
    anos_des = list(range(datas[i0].year, datas[f0].year + 1))
    vs = grade(args.rapido)
    if any(v["sinal"] in ML for v in vs):
        E.notas.update(ranking_ml.preve(t, M, X, anos_des))      # só os anos de desenvolvimento

    res, mensais = {}, {}
    for j, v in enumerate(vs):
        r, _ = E.roda(v, i0, f0)
        n = nome_de(v)
        mensais[n] = r["mensal"]
        res[n] = {c: r[c] for c in ("anual", "excesso_anual", "queda_max", "operacoes", "acerto", "media_op", "dur_media", "exposicao")}
        res[n]["sharpe_ano"] = sharpe_mensal(r["mensal"]) * np.sqrt(12)
        res[n]["v"] = v
        if (j + 1) % 200 == 0:
            log(f"desenvolvimento: {j + 1}/{len(vs)} versões")
    log(f"desenvolvimento: {len(res)} versões")

    tentativas = P2["tentativas_anteriores"] + len(res)
    variancia = float(np.var([sharpe_mensal(x) for x in mensais.values()], ddof=1))
    for n in res:
        res[n]["sharpe_deflacionado"] = sharpe_deflacionado(mensais[n], variancia, tentativas)
    pbo = avaliacao.pbo(np.array(list(mensais.values())).T)

    a = P2["aprovacao_na_barreira"]

    def apta(x):
        return x["operacoes"] >= 100 and x["queda_max"] <= a["queda_max"] and x["excesso_anual"] >= a["excesso_anual_min"]

    familias, selecionadas, melhores = {}, [], {}
    for n, x in res.items():
        familias.setdefault(x["v"]["familia"], []).append(n)
    for f, ns in familias.items():
        aptas = [n for n in ns if apta(res[n])]
        melhores[f] = {"versoes": len(ns), "aptas": len(aptas), "positivas": int(sum(res[n]["excesso_anual"] > 0 for n in ns)),
                       "melhor_sharpe": max(ns, key=lambda n: res[n]["sharpe_ano"])}
        if aptas:
            selecionadas.append(max(aptas, key=lambda n: res[n]["sharpe_ano"]))
    selecionadas.sort(key=lambda n: -res[n]["sharpe_ano"])
    log(f"selecionadas no desenvolvimento: {len(selecionadas)}: " + "; ".join(selecionadas))

    resultado = {"protocolo": P2["versao"], "gerado": dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds"),
                 "dados_ate": str(datas[-1].date()), "dados_congelados_antes": congelado, "versoes": len(res),
                 "tentativas_acumuladas": tentativas, "pbo": pbo, "referencias_desenvolvimento": rodar.referencias(M, m, i0, f0),
                 "referencias_barreira": rodar.referencias(M, m, i1, f1), "familias": melhores, "selecionadas": selecionadas,
                 "desenvolvimento": res}

    # exames: as selecionadas e a de maior Sharpe de cada família (para mostrar por que as outras ficaram de fora)
    p_dev = 0.05
    ex = {}
    for n in dict.fromkeys(selecionadas + [x["melhor_sharpe"] for x in melhores.values()]):
        ex[n] = E.exame(res[n]["v"], i0, f0, 100, p_dev)
        log(f"exame no desenvolvimento: {n}")
    resultado["exame_desenvolvimento"] = ex

    # segunda barreira: só as selecionadas, escolhidas pelo código acima sem olhar este período
    if any(res[n]["v"]["sinal"] in ML for n in selecionadas):
        anos_b = list(range(datas[i1].year, datas[f1].year + 1))
        novo = ranking_ml.preve(t, M, X, anos_b)
        for nome, s in novo.items():
            E.notas[nome] = s.fillna(E.notas[nome])
        E.cache.clear()
    p_max = 0.05 / max(len(selecionadas), 1)
    barreira = {}
    for n in selecionadas:
        x = E.exame(res[n]["v"], i1, f1, a["operacoes_min"], p_max)
        x["testes"]["sharpe deflacionado no desenvolvimento de pelo menos 0,95"] = bool(
            res[n]["sharpe_deflacionado"] >= a["sharpe_deflacionado_no_desenvolvimento_min"])
        x["candidata"] = all(x["testes"].values())
        barreira[n] = x
        log(f"segunda barreira: {n}: excesso {100 * x['excesso_anual']:+.2f}% candidata={x['candidata']}")
    resultado["barreira"] = barreira
    resultado["robustez"] = robustez.roda(E, selecionadas, {n: res[n]["v"] for n in selecionadas},
                                          {"desenvolvimento": (i0, f0), "barreira": (i1, f1)}, mensais,
                                          sorteios=5 if args.rapido else None)

    def grava():
        resultado["avisos"] = AVISOS + fontes.falhas[:30]
        (saida / "resultado2.json").write_text(json.dumps(rodar.limpa(resultado), ensure_ascii=False), encoding="utf-8")
        (saida / "relatorio2.md").write_text(relatorio(resultado), encoding="utf-8")

    grava()                       # o que já está pronto não se perde se o resto falhar
    exames = [*ex.values(), *barreira.values()]
    # resumo lido por registro.py: sem todos os portões, é reprovado; sem operações bastantes, inconclusivo
    (saida / "estado.json").write_text(json.dumps({
        "testes": {"alguma versão passou nos portões do desenvolvimento": bool(selecionadas),
                   "alguma versão passou na segunda barreira": any(x["candidata"] for x in barreira.values())},
        "amostra": max((x["operacoes"] for x in exames), default=0), "amostra_minima": a["operacoes_min"]}, ensure_ascii=False), encoding="utf-8")
    if not args.rapido:
        resultado["arquivos"] = digitais(args.dados)
        resultado["candidata_rodada_1"] = candidata_rodada_1(
            t, X, M, datas, {"cdi": m.cdi.to_numpy(), "desenvolvimento": (i0, f0), "barreira": (i1, f1)})
        grava()
    print(relatorio(resultado))


def relatorio(r):
    pct = rodar.pct
    d = r["desenvolvimento"]
    L = [f"# Rodada 2 — protocolo {r['protocolo']}", "",
         f"Dados até {r['dados_ate']}. Gerado em {r['gerado']}. Dados já congelados antes desta execução: "
         f"{'sim' if r['dados_congelados_antes'] else 'não (congelados agora)'}.",
         f"Versões: {r['versoes']}. Tentativas acumuladas: {r['tentativas_acumuladas']}. PBO: "
         f"{'-' if r['pbo'] is None else round(r['pbo'], 2)}.", ""]
    ref = r["referencias_desenvolvimento"]
    L += [f"## Desenvolvimento (2015–2022): CDI líquido {pct(ref['cdi_liquido_anual'])}, Ibovespa {pct(ref['ibovespa_anual'])} ao ano", "",
          "| Família | versões | acima do CDI | aptas | melhor Sharpe | excesso | queda máx. | Sharpe deflacionado |",
          "|---|---|---|---|---|---|---|---|"]
    for f, x in r["familias"].items():
        n = x["melhor_sharpe"]
        L.append(f"| {f} | {x['versoes']} | {x['positivas']} | {x['aptas']} | {n.replace('|', ' · ')} | {pct(d[n]['excesso_anual'])} | "
                 f"{pct(-d[n]['queda_max'])} | {d[n]['sharpe_deflacionado']:.2f} |")

    def bloco(n, x):
        L.extend(["", f"### {n.replace('|', ' · ')}",
                  f"Ao ano {pct(x['anual'])}; excesso sobre o CDI {pct(x['excesso_anual'])} (intervalo de 90%: {pct(x['intervalo_90'][0])} a "
                  f"{pct(x['intervalo_90'][1])}); queda máx. {pct(-x['queda_max'])}; {x['operacoes']} operações; acerto {100 * x['acerto']:.0f}%; "
                  f"investido {100 * x['exposicao']:.0f}%; Sharpe {x['sharpe_ano']:.2f}.",
                  f"Carteiras ao acaso: p = {x['acaso']['p']:.4f} (mediana do acaso {pct(x['acaso']['mediana_do_acaso'])}). Sem a melhor ação "
                  f"{pct(x['sem_melhor_acao'])}; sem o melhor ano {pct(x['sem_melhor_ano'])}; custo dobrado {pct(x['custo_dobrado'])}; "
                  f"outras fases: {', '.join(pct(v) for v in x['outras_fases']) or '-'}.",
                  "Por ano (carteira / CDI): " + "; ".join(f"{a}: {pct(v[0])} / {pct(v[1])}" for a, v in x["por_ano"].items()) + ".",
                  "Falhou: " + ("; ".join(c for c, ok in x["testes"].items() if not ok) or "nada") + "."])

    for n, x in r["exame_desenvolvimento"].items():
        bloco(n + ("" if n not in r["selecionadas"] else "|SELECIONADA"), x)
        L.append(f"Sharpe deflacionado: {d[n]['sharpe_deflacionado']:.3f}.")
    ref = r["referencias_barreira"]
    L += ["", f"## Segunda barreira (2023 em diante): CDI líquido {pct(ref['cdi_liquido_anual'])}, Ibovespa {pct(ref['ibovespa_anual'])} ao ano"]
    if not r["barreira"]:
        L.append("Nenhuma versão cumpriu os filtros de seleção no desenvolvimento.")
    for n, x in r["barreira"].items():
        bloco(n + ("|CANDIDATA" if x["candidata"] else "|reprovada"), x)
    c = r.get("candidata_rodada_1")
    if c:
        L += ["", "## Candidata da rodada 1: logistica · atr · 10 · 0.03"]
        for periodo, x in c.items():
            L.append(f"- {periodo}: ao ano {pct(x['anual'])}, excesso {pct(x['excesso_anual'])}, queda {pct(-x['queda_max'])}, "
                     f"{x['operacoes']} operações, investido {100 * x['exposicao']:.0f}%, p do acaso {x['acaso']['p']:.3f}; falhou: "
                     + ("; ".join(k for k, ok in x["testes"].items() if not ok) or "nada"))
    if r.get("robustez"):
        L += robustez.relatorio(r["robustez"], pct)
    L += ["", "## Avisos", ""] + [f"- {a}" for a in r["avisos"]]
    return "\n".join(L) + "\n"


if __name__ == "__main__":
    main()
