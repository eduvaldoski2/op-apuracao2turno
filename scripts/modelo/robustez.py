"""Testes de robustez do protocolo_robustez.json: estresses de execução e quanto tempo de prova seria preciso.

Só eliminam ou informam. Nada aqui aprova estratégia."""
import json
from pathlib import Path

import numpy as np
from scipy.stats import norm

import carteira_ranking as cr
from comum import log

P3 = json.loads((Path(__file__).resolve().parent / "protocolo_robustez.json").read_text(encoding="utf-8"))
ALEATORIOS = ("salto", "sem_execucao")


def opcoes(nome, cfg, rng):
    if nome == "spread":
        return {"custo_extra": cfg["custo_extra"]}
    if nome == "salto":
        return {"salto": (cfg["fracao"], cfg["tamanho"]), "rng_estresse": rng}
    if nome == "sem_execucao":
        return {"sem_execucao": cfg["chance"], "rng_estresse": rng}
    if nome == "liquidez":
        return {"capital": cfg["capital"], "teto_do_volume": cfg["teto_do_volume"]}
    if nome == "atraso":
        return {}
    raise ValueError(f"estresse desconhecido: {nome}")


def um_estresse(M, decisoes, v, i0, f0, nome, sorteios, semente):
    cfg = P3["estresses"][nome]
    if nome == "atraso":
        decisoes = [(s + cfg["pregoes"], l, ligado) for s, l, ligado in decisoes]
    rng = np.random.default_rng(semente)
    n = sorteios if nome in ALEATORIOS else 1
    x = np.array([cr.simula(M, decisoes, i0, f0, v["n"], v["perda"], estresse=opcoes(nome, cfg, rng))[0]["excesso_anual"]
                  for _ in range(n)])
    mediana = float(np.median(x))
    r = {"excesso_anual": mediana, "passou": bool(mediana > 0)}
    if n > 1:
        r["pior_5_por_cento"] = float(np.quantile(x, 0.05))
    return r


def potencia(mensal):
    """Meses para distinguir de zero uma vantagem anual, e a menor vantagem visível no prazo do protocolo atual."""
    c = P3["potencia"]
    desvio = float(np.std(np.asarray(mensal, float), ddof=1))
    z = norm.ppf(1 - c["alfa_total"] / c["concorrentes"]) + norm.ppf(c["poder"])
    meses = {}
    for a in c["vantagens_ao_ano"]:
        mu = (1 + a) ** (1 / 12) - 1
        meses[f"{a:g}"] = int(np.ceil((z * desvio / mu) ** 2))
    menor = (1 + z * desvio / np.sqrt(c["meses_do_protocolo_atual"])) ** 12 - 1
    return {"desvio_mensal": desvio, "meses_necessarios": meses, "menor_vantagem_visivel_no_prazo_atual": float(menor)}


def roda(E, selecionadas, versoes, periodos, mensais_dev, sorteios=None):
    """selecionadas: nomes; versoes: nome -> definição; periodos: nome -> (di_ini, di_fim)."""
    sorteios = sorteios or P3["sorteios_dos_estresses"]
    out = {"protocolo": P3["versao"], "sorteios": sorteios, "versoes": {}}
    for n in selecionadas:
        v = versoes[n]
        r = {"potencia": potencia(mensais_dev[n]), "normal": {}}
        for periodo, (i0, f0) in periodos.items():
            dec = E.decisoes(v, i0, f0)
            r["normal"][periodo] = cr.simula(E.M, dec, i0, f0, v["n"], v["perda"])[0]["excesso_anual"]
            r[periodo] = {nome: um_estresse(E.M, dec, v, i0, f0, nome, sorteios, P3["semente"]) for nome in P3["estresses"]}
        r["passou_em_todos"] = all(x["passou"] for p in periodos for x in r[p].values())
        out["versoes"][n] = r
        log(f"robustez: {n}: {'passou' if r['passou_em_todos'] else 'não passou'}")
    return out


def relatorio(r, pct):
    L = ["", f"## Robustez ({r['protocolo']}): só elimina", "",
         "Excesso ao ano sobre o CDI sem estresse e em cada um (mediana quando há sorteio). A coluna de liquidez usa "
         "R$ 1 milhão: nesse tamanho também incide o imposto de renda que a carteira pequena não paga.", "",
         "| Versão | período | sem estresse | " + " | ".join(P3["estresses"]) + " |", "|---|---|---|" + "---|" * len(P3["estresses"])]
    for n, x in r["versoes"].items():
        for periodo in P3["periodos"]:
            if periodo in x:
                L.append(f"| {n.replace('|', ' · ')} | {periodo} | {pct(x['normal'][periodo])} | " + " | ".join(pct(x[periodo][e]["excesso_anual"]) for e in P3["estresses"]) + " |")
    L += ["", "### Quanto tempo de teste sem dinheiro seria preciso", "",
          "| Versão | " + " | ".join(f"vantagem {float(a):.0%} ao ano" for a in map(str, P3["potencia"]["vantagens_ao_ano"]))
          + f" | menor vantagem visível em {P3['potencia']['meses_do_protocolo_atual']} meses |",
          "|---|" + "---|" * (len(P3["potencia"]["vantagens_ao_ano"]) + 1)]
    for n, x in r["versoes"].items():
        p = x["potencia"]
        L.append(f"| {n.replace('|', ' · ')} | " + " | ".join(f"{m} meses" for m in p["meses_necessarios"].values())
                 + f" | {pct(p['menor_vantagem_visivel_no_prazo_atual'])} |")
    return L
