"""Conjuntura ação por ação: a que cada uma é sensível e como reagiu aos episódios recentes.

Estudo DESCRITIVO. Mede o que aconteceu; não gera indicação de compra e não muda nenhuma regra do modelo.
Uso: python3 conjuntura.py --dados DIR --saida DIR [--offline] [--hoje AAAA-MM-DD]"""
import argparse
import datetime as dt
import json
import re
from pathlib import Path

import numpy as np
import pandas as pd

import b3
from comum import AVISOS, P, aviso, log
from fontes import Fontes

AQUI = Path(__file__).resolve().parent
ANO_INICIAL = 2015
SEMANAS = 156                     # janela das sensibilidades: três anos
T_MINIMO, T_FORTE = 3.0, 5.0       # medido em dados sem relação: ~0,3% dos testes passam por acaso
# mesma empresa com código novo na bolsa (código antigo -> código atual)
TROCAS = {"ELET3": "AXIA3", "EMBR3": "EMBJ3", "MRFG3": "MBRF3", "CCRO3": "MOTV3", "TRPL4": "ISAE4", "ARZZ3": "AZZA3",
          "ALSO3": "ALOS3", "RRRP3": "BRAV3", "NTCO3": "NATU3", "BRDT3": "VBBR3", "TIMP3": "TIMS3", "KROT3": "COGN3", "ESTC3": "YDUQ3"}
# fator: (nome para leitura, tamanho do movimento usado na frase, texto do movimento)
FATORES = {"dolar": ("dólar", 0.03, "o dólar sobe 3% na semana"),
           "petroleo": ("petróleo", 0.10, "o petróleo sobe 10% na semana"),
           "minerio": ("minério de ferro", 0.05, "o minério de ferro sobe 5% na semana"),
           "acucar": ("açúcar", 0.08, "o açúcar sobe 8% na semana"),
           "juros": ("juro de 3 anos", 0.50, "o juro de 3 anos sobe 0,5 ponto na semana"),
           "exterior": ("bolsa americana", 0.03, "a bolsa americana sobe 3% na semana")}
# base = último fechamento antes da notícia; dia = primeiro pregão que reage a ela
EPISODIOS = [
    ("eleicao18_1", "Eleição 2018, 1º turno", "2018-10-05", "2018-10-08"),
    ("eleicao18_2", "Eleição 2018, 2º turno", "2018-10-26", "2018-10-29"),
    ("eleicao22_1", "Eleição 2022, 1º turno", "2022-09-30", "2022-10-03"),
    ("eleicao22_2", "Eleição 2022, 2º turno", "2022-10-28", "2022-10-31"),
    ("tarifa25", "Tarifa de 50% dos EUA (jul/2025)", "2025-07-09", "2025-07-10"),
    ("guerra", "Começo da guerra do Irã", "2026-02-27", "2026-03-02"),
    ("tregua", "Cessar-fogo no Irã", "2026-04-07", "2026-04-08"),
    ("tarifa26", "Tarifa de 25% dos EUA (jul/2026)", "2026-07-15", "2026-07-16"),
    ("ataques", "Novos ataques ao Irã", "2026-08-28", "2026-08-31"),
    ("turno1", "Eleição 2026, 1º turno", "2026-10-02", "2026-10-05"),
    ("turno2", "Eleição 2026, 2º turno", "2026-10-23", "2026-10-26"),
    ("avioes", "EUA propõem tarifa sobre aviões e açúcar", "2026-11-24", "2026-11-25"),
]
GUERRA_FASE = ("2026-02-27", "2026-04-07")          # do ataque até o cessar-fogo
GATILHOS = {  # nome: (série, tipo de variação, limite, sentido)
    "dólar sobe 2% ou mais no dia": ("dolar", "pct", 0.02, 1),
    "dólar cai 2% ou mais no dia": ("dolar", "pct", 0.02, -1),
    "petróleo sobe 5% ou mais no dia": ("petroleo", "pct", 0.05, 1),
    "petróleo cai 5% ou mais no dia": ("petroleo", "pct", 0.05, -1),
    "juro de 3 anos sobe 0,3 ponto ou mais no dia": ("juros", "pontos", 0.30, 1),
    "bolsa cai 4% ou mais no dia": ("ibov", "pct", 0.04, -1),
    "bolsa sobe 3% ou mais no dia": ("ibov", "pct", 0.03, 1),
}
CUSTO_IDA_VOLTA = 0.0025


# ---------- dados ----------
def universo_do_painel(arquivo):
    """Lê a lista de ações do painel (única fonte da lista, para não haver duas)."""
    texto = Path(arquivo).read_text(encoding="utf-8")
    bloco = texto[texto.index("function pi_universo"):]
    bloco = bloco[:bloco.index("\n}")]
    u = {}
    for setor, lista in re.findall(r"^\s*'([^']+)' => '((?:[^'\\]|\\.)*)',", bloco, re.M):
        for item in lista.split():
            tk, nome = item.split(":", 1)
            u[tk] = (nome.replace("_", " ").replace("\\'", "'"), setor)
    if len(u) < 20:
        raise SystemExit("lista de ações do painel não reconhecida")
    return u


def troca_codigos(df):
    """Junta o histórico do código antigo ao atual; no mesmo dia, vale o código atual."""
    antigo = df.ticker.isin(TROCAS)
    df = df.assign(_antigo=antigo, ticker=df.ticker.where(~antigo, df.ticker.map(TROCAS)))
    df = df.sort_values(["ticker", "data", "_antigo"]).drop_duplicates(["ticker", "data"], keep="first")
    return df.drop(columns="_antigo").reset_index(drop=True)


def carrega(fontes, u):
    fontes.complementa = True
    df = b3.ajusta(troca_codigos(b3.carrega(fontes, ANO_INICIAL, fontes.hoje.year)))
    df = df[df.ticker.isin(u)]
    # evento da empresa (provento, desdobramento) no próprio dia de um episódio: o salto de abertura é ajustado
    mudou = (df.dist != df.groupby("ticker").dist.shift(1)) & df.groupby("ticker").dist.shift(1).notna()
    for _, nome, _, dia in EPISODIOS:
        x = sorted(df.ticker[mudou & (df.data == pd.Timestamp(dia))])
        if x:
            aviso(f"{nome}: reação de {', '.join(x)} inclui ajuste de evento da empresa no mesmo dia (menos precisa)")
    quadro = lambda c: df.pivot(index="data", columns="ticker", values=c).sort_index()
    fech, abre = quadro("aj_fechamento"), quadro("aj_abertura")
    log(f"{fech.shape[1]} de {len(u)} ações com preço; {len(fech)} pregões até {fech.index[-1].date()}")

    def serie(nome, s, reserva=None):
        if len(s) < 100 and reserva is not None:
            s = reserva()
        if len(s) < 100:
            aviso(f"fator sem dados: {nome}")
        return s

    y = lambda c: fontes.yahoo(c, ANO_INICIAL)
    # o Banco Central é lido desde o mesmo ano do estudo principal: os arquivos guardados são nomeados por trecho
    fatores = {"dolar": serie("dólar", fontes.sgs("dolar", P["dados"]["ano_inicial"]), lambda: y("BRL=X")),
               "petroleo": serie("petróleo", y("BZ=F"), lambda: fontes.fred("brent")),
               "minerio": serie("minério", y("TIO=F")),
               "acucar": serie("açúcar", y("SB=F")),
               "juros": serie("juros", fontes.prefixado()),
               "exterior": serie("bolsa americana", y("^GSPC"), lambda: fontes.fred("sp500")),
               "ibov": serie("Ibovespa", y("^BVSP"))}
    return fech, abre, fatores


# ---------- contas ----------
def apara(x, q=0.025):
    """Limita os extremos para que uma única semana (como a do 2º turno) não decida o resultado."""
    return np.clip(x, np.nanquantile(x, q), np.nanquantile(x, 1 - q))


def mqo(y, X):
    """Mínimos quadrados com erro-padrão robusto (White). Devolve coeficientes e t."""
    A = np.column_stack([np.ones(len(y)), X])
    inv = np.linalg.pinv(A.T @ A)
    b = inv @ A.T @ y
    e = y - A @ b
    V = inv @ (A.T * e ** 2) @ A @ inv * len(y) / max(1, len(y) - A.shape[1])
    ep = np.sqrt(np.clip(np.diag(V), 1e-18, None))
    return b, b / ep


def semanais(fech, fatores, fim):
    semana = lambda s: s.resample("W-FRI").last()
    wr = semana(fech).pct_change(fill_method=None)
    mercado = wr.mean(axis=1)
    f = {}
    for nome, s in fatores.items():
        if len(s) < 100:
            continue
        w = semana(s[s.index <= fim]).reindex(wr.index)
        f[nome] = w.diff() if nome == "juros" else w.pct_change(fill_method=None)
    corte = wr.index[-SEMANAS:]
    return wr.loc[corte], mercado.loc[corte], {k: v.loc[corte] for k, v in f.items()}


def sensibilidades(y, mercado, f):
    """Para cada fator: quanto a ação anda ALÉM da média das ações quando o fator se move.

    Só entra o que tem |t| >= T_MINIMO e o mesmo sinal nas duas metades da janela."""
    out, testes = [], 0
    for nome, (rotulo, choque, texto) in FATORES.items():
        if nome not in f:
            continue
        d = pd.concat([y, mercado, f[nome]], axis=1).dropna()
        if len(d) < 100:
            continue
        testes += 1
        v = np.column_stack([apara(d.iloc[:, i].to_numpy()) for i in range(3)])
        b, t = mqo(v[:, 0], v[:, 1:])
        m = len(v) // 2
        metades = [mqo(p[:, 0], p[:, 1:])[0][2] for p in (v[:m], v[m:])]
        if abs(t[2]) >= T_MINIMO and np.sign(metades[0]) == np.sign(metades[1]) == np.sign(b[2]):
            efeito = b[2] * choque * 100       # em pontos percentuais (o juro já está em pontos)
            out.append({"fator": nome, "nome": rotulo, "quando": texto, "efeito_pct": round(float(efeito), 2),
                        "t": round(float(t[2]), 1), "forca": "forte" if abs(t[2]) >= T_FORTE else "moderada"})
    out.sort(key=lambda s: -abs(s["t"]))
    return out, testes


def posicao(indice, data):
    i = indice.searchsorted(pd.Timestamp(data))
    return int(i) if i < len(indice) and indice[i] == pd.Timestamp(data) else None


def episodios(cheio, datas_ep=EPISODIOS):
    """cheio: fechamentos com os buracos curtos preenchidos. Retorno da ação, média das ações e tamanho relativo."""
    idx = cheio.index
    r = cheio.pct_change(fill_method=None)
    excesso_diario = r.sub(r.mean(axis=1), axis=0)
    out, medias = {}, {}
    for chave, nome, base, dia in datas_ep:
        b, d = posicao(idx, base), posicao(idx, dia)
        if b is None or d is None:
            aviso(f"episódio sem pregão nos dados: {nome} ({base} / {dia})")
            continue
        r1 = cheio.iloc[d] / cheio.iloc[b] - 1
        r5 = cheio.iloc[b + 5] / cheio.iloc[b] - 1 if b + 5 < len(idx) else r1 * np.nan
        normal = excesso_diario.iloc[max(0, b - 59):b + 1].std()
        medias[chave] = {"nome": nome, "dia": dia, "media_d1": float(r1.mean()), "media_d5": float(r5.mean())}
        out[chave] = pd.DataFrame({"d1": r1, "exc1": r1 - r1.mean(), "vezes": (r1 - r1.mean()) / (d - b) ** 0.5 / normal,
                                   "d5": r5, "exc5": r5 - r5.mean()})
    return out, medias


def trecho(cheio, ini, fim):
    """Variação entre dois fechamentos (None se os dados não cobrem)."""
    i, f = posicao(cheio.index, ini), posicao(cheio.index, fim)
    return cheio.iloc[f] / cheio.iloc[i] - 1 if i is not None and f is not None else None


def serie_gatilho(fatores, nome, tipo, datas):
    s = fatores.get(nome, pd.Series(dtype=float))
    if len(s) < 100:
        return pd.Series(np.nan, index=datas)
    a = s.reindex(s.index.union(datas)).ffill(limit=3).reindex(datas)
    return a.diff() if tipo == "pontos" else a.pct_change(fill_method=None)


def espacados(posicoes, distancia=5):
    """Episódios colados contam como um só."""
    out = []
    for p in posicoes:
        if not out or p - out[-1] >= distancia:
            out.append(p)
    return out


def situacoes(fech, abre, fatores, setor):
    """Depois do choque, quem compra na ABERTURA do pregão seguinte e sai no fechamento 1 ou 5 pregões depois."""
    cheio = fech.ffill(limit=3)
    datas = fech.index
    ret = {h: (cheio.shift(-h) / abre.shift(-1) - 1) for h in (1, 5)}
    setores = {s: [t for t in fech.columns if setor.get(t) == s] for s in sorted(set(setor.values()))}
    geral, por_setor, testes = [], [], 0
    for rotulo, (serie, tipo, limite, sentido) in GATILHOS.items():
        v = serie_gatilho(fatores, serie, tipo, datas)
        pos = espacados(np.flatnonzero((v * sentido >= limite).to_numpy()))
        pos = [p for p in pos if p + 5 < len(datas)]
        for h in (1, 5):
            R = ret[h].iloc[pos]
            media = R.mean(axis=1)
            geral.append({"gatilho": rotulo, "prazo": h, **resumo(media, datas[pos])})
            for nome, cols in setores.items():
                if not cols:
                    continue
                exc = (R[cols].mean(axis=1) - media).dropna()
                testes += 1
                r = resumo(exc, exc.index)
                if r["casos"] >= 15 and abs(r["t"]) >= 3 and r["metades_concordam"]:
                    por_setor.append({"gatilho": rotulo, "prazo": h, "setor": nome, **r,
                                      "bruto": round(float(R[cols].mean(axis=1).mean()), 4)})
    return geral, por_setor, testes


def resumo(x, quando):
    x = pd.Series(np.asarray(x, dtype=float), index=quando).dropna()
    n = len(x)
    if n < 2:
        return {"casos": n, "media": None, "acertos": None, "t": 0.0, "metades_concordam": False}
    antes, depois = x[x.index < "2021-01-01"], x[x.index >= "2021-01-01"]
    return {"casos": n, "media": round(float(x.mean()), 4), "acertos": round(float((x > 0).mean()), 2),
            "t": round(float(x.mean() / (x.std() / n ** 0.5 + 1e-12)), 1),
            "metades_concordam": bool(len(antes) >= 5 and len(depois) >= 5 and np.sign(antes.mean()) == np.sign(depois.mean()))}


# ---------- texto ----------
def pct(v, sinal=True):
    if v is None or not np.isfinite(v):
        return "—"
    s = f"{abs(v) * 100:.1f}".replace(".", ",") + "%"
    return ("+" if v > 0.0005 else "−" if v < -0.0005 else "") + s if sinal else s


def virgula(v):
    return f"{v:.1f}".replace(".", ",")


def frase(a):
    """Resumo em linguagem simples, só com o que foi medido."""
    partes = []
    if a["beta"] is not None:
        b = a["beta"]
        jeito = "bem mais que a bolsa" if b >= 1.3 else "um pouco mais que a bolsa" if b >= 1.1 else \
            "junto com a bolsa" if b > 0.9 else "menos que a bolsa" if b > 0.5 else "pouco ligada à bolsa"
        partes.append(f"Anda {jeito}: para cada 1% da bolsa, costuma andar {virgula(b)}%.")
    if a["sensibilidades"]:
        for s in a["sensibilidades"][:3]:
            ef = s["efeito_pct"]
            lado = "mais" if ef > 0 else "menos"
            partes.append(f"Quando {s['quando']}, costuma render {virgula(abs(ef))} ponto(s) {lado} que a média das ações (relação {s['forca']}).")
    elif a["semanas"] >= 100:
        partes.append("Não apareceu relação firme com dólar, juros, matérias-primas ou bolsa americana além do que acontece com todas.")
    else:
        partes.append("Histórico curto demais para medir sensibilidades.")
    return " ".join(partes)


def limpa_nan(o):
    if isinstance(o, dict):
        return {k: limpa_nan(v) for k, v in o.items()}
    if isinstance(o, list):
        return [limpa_nan(v) for v in o]
    return None if isinstance(o, float) and not np.isfinite(o) else o


# ---------- estudo ----------
def estuda(fech, abre, fatores, u):
    fim = fech.index[-1]
    cheio = fech.ffill(limit=3)
    setor = {t: u[t][1] for t in fech.columns}
    wr, mercado, f = semanais(cheio, fatores, fim)
    ib = f.get("ibov")
    ep, medias = episodios(cheio)
    fase_guerra = trecho(cheio, *GUERRA_FASE)
    expectativa = trecho(cheio, "2026-10-02", "2026-10-23")
    queda = trecho(cheio, "2026-10-23", "2026-10-26")
    depois = trecho(cheio, "2026-10-26", str(fim.date()))
    liquido = trecho(cheio, "2026-10-02", str(fim.date()))
    pega = lambda s, t: None if s is None or not np.isfinite(s.get(t, np.nan)) else round(float(s[t]), 4)
    acoes, testes = [], 0
    for t in fech.columns:
        y = wr[t]
        n = int(y.notna().sum())
        beta = None
        if ib is not None:
            d = pd.concat([y, ib], axis=1).dropna()
            if len(d) >= 100:
                beta = round(float(mqo(apara(d.iloc[:, 0].to_numpy()), apara(d.iloc[:, 1].to_numpy()))[0][1]), 2)
        sens, k = sensibilidades(y, mercado, f)
        testes += k
        r = cheio[t].pct_change(fill_method=None).tail(250)
        a = {"t": t, "nome": u[t][0], "setor": u[t][1], "semanas": n, "beta": beta, "sensibilidades": sens,
             "oscilacao_dia": None if r.notna().sum() < 60 else round(float(r.std()), 4),
             "ultimo_pregao": str(cheio[t].last_valid_index().date()),
             "episodios": {c: {k2: (None if not np.isfinite(v) else round(float(v), 4)) for k2, v in q.loc[t].items()}
                           for c, q in ep.items() if t in q.index and np.isfinite(q.loc[t, "d1"])},
             "guerra_fase": pega(fase_guerra, t),
             "eleicao": {"ate_o_2turno": pega(expectativa, t), "dia_seguinte": pega(queda, t),
                         "desde_entao": pega(depois, t), "saldo": pega(liquido, t)}}
        a["resumo"] = frase(a)
        acoes.append(a)
    geral, por_setor, testes_sit = situacoes(fech, abre, fatores, setor)
    fases = {n: (None if s is None else round(float(s.mean()), 4)) for n, s in
             (("guerra_fase", fase_guerra), ("ate_o_2turno", expectativa), ("dia_seguinte", queda), ("desde_entao", depois), ("saldo", liquido))}
    return {"dados_ate": str(fim.date()), "sem_dados": sorted(set(u) - set(fech.columns)), "acoes": acoes,
            "episodios": medias, "medias_fases": fases,
            "situacoes": {"geral": geral, "por_setor": por_setor, "testes": testes_sit},
            "testes_sensibilidade": testes, "falsos_esperados": round(testes * 0.0033, 1)}


def relatorio(R):
    L = ["# Conjuntura ação por ação", "",
         f"Preços até {R['dados_ate']}. Estudo descritivo: mede o que aconteceu, não é indicação de compra.",
         f"{len(R['acoes'])} ações; sem dados: {', '.join(R['sem_dados']) or 'nenhuma'}.",
         f"Sensibilidades testadas: {R['testes_sensibilidade']}; cerca de {R['falsos_esperados']} podem aparecer só por acaso.", "",
         "## Episódios (média das ações acompanhadas)", "", "| episódio | no dia | em 5 pregões | quem mais subiu (além da média) | quem mais caiu |",
         "|---|---|---|---|---|"]
    for c, e in R["episodios"].items():
        x = sorted([(a["t"], a["episodios"][c]["exc1"]) for a in R["acoes"] if c in a["episodios"]], key=lambda p: -p[1])
        lista = lambda ps: ", ".join(f"{t} {pct(v)}" for t, v in ps)
        L.append(f"| {e['nome']} | {pct(e['media_d1'])} | {pct(e['media_d5'])} | {lista(x[:6])} | {lista(x[::-1][:6])} |")
    L += ["", "## O que veio depois de um choque (compra na abertura seguinte)", "",
          "| situação | prazo (pregões) | casos | retorno médio das ações | vezes em que subiu | t |", "|---|---|---|---|---|---|"]
    for g in R["situacoes"]["geral"]:
        L.append(f"| {g['gatilho']} | {g['prazo']} | {g['casos']} | {pct(g['media'])} | {pct(g['acertos'], False)} | {g['t']} |")
    L += ["", f"Custo estimado de entrar e sair: {pct(CUSTO_IDA_VOLTA, False)}. Setores testados: {R['situacoes']['testes']} combinações; "
          "abaixo só as que repetiram nas duas metades do período, com 15 casos ou mais e t de 3 ou mais.", ""]
    if R["situacoes"]["por_setor"]:
        L += ["| situação | setor | prazo | casos | além da média | retorno bruto | vezes acima da média | t |", "|---|---|---|---|---|---|---|---|"]
        for s in R["situacoes"]["por_setor"]:
            L.append(f"| {s['gatilho']} | {s['setor']} | {s['prazo']} | {s['casos']} | {pct(s['media'])} | {pct(s['bruto'])} | {pct(s['acertos'], False)} | {s['t']} |")
    else:
        L.append("Nenhuma combinação de situação e setor passou.")
    L += ["", "## Ação por ação", ""]
    for a in sorted(R["acoes"], key=lambda a: (a["setor"], a["t"])):
        e, g = a["eleicao"], a["episodios"]
        L += [f"### {a['t']} — {a['nome']} ({a['setor']})", "", a["resumo"], ""]
        itens = [f"{R['episodios'][c]['nome']}: {pct(g[c]['d1'])}" for c in R["episodios"] if c in g]
        L += ["No dia de cada episódio: " + "; ".join(itens) + ".",
              f"Guerra até o cessar-fogo: {pct(a['guerra_fase'])}. Eleição 2026: entre o 1º e o 2º turno {pct(e['ate_o_2turno'])}, "
              f"no dia seguinte ao 2º turno {pct(e['dia_seguinte'])}, desde então {pct(e['desde_entao'])}, saldo {pct(e['saldo'])}.", ""]
    return "\n".join(L)


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--dados", required=True)
    ap.add_argument("--saida", required=True)
    ap.add_argument("--painel", default=str(AQUI.parents[1] / "investimentos" / "_modelo.php"))
    ap.add_argument("--offline", action="store_true")
    ap.add_argument("--hoje")
    a = ap.parse_args()
    hoje = dt.date.fromisoformat(a.hoje) if a.hoje else None
    fontes = Fontes(a.dados, a.offline, hoje)
    u = universo_do_painel(a.painel)
    fech, abre, fatores = carrega(fontes, u)
    R = limpa_nan(estuda(fech, abre, fatores, u))
    R["avisos"] = AVISOS
    R["fontes_dos_fatores"] = {n: {"pontos": int(len(s)), "ate": str(s.index[-1].date()) if len(s) else None} for n, s in fatores.items()}
    saida = Path(a.saida)
    saida.mkdir(parents=True, exist_ok=True)
    (saida / "conjuntura.json").write_text(json.dumps(R, ensure_ascii=False, indent=1, allow_nan=False), encoding="utf-8")
    (saida / "conjuntura.md").write_text(relatorio(R), encoding="utf-8")
    log(f"gravado: {len(R['acoes'])} ações; {sum(len(x['sensibilidades']) for x in R['acoes'])} sensibilidades; "
        f"{len(R['situacoes']['por_setor'])} situações por setor")


if __name__ == "__main__":
    main()
