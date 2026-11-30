"""Executa o estudo. Sem --abre-teste, nada do período final (2023 em diante) é calculado.

Uso: python3 rodar.py --dados DIR --saida DIR [--abre-teste] [--offline]"""
import argparse
import datetime as dt
import json
from pathlib import Path

import numpy as np
import pandas as pd

import avaliacao
import b3
import carteira
import empresas
import modelos
import rotulos
import variaveis
from comum import AVISOS, P, log
from fontes import Fontes


def prepara(fontes, liquidez=None):
    ano0 = P["dados"]["ano_inicial"]
    fontes.antecipa(ano0)
    precos = b3.universo(b3.ajusta(b3.carrega(fontes, ano0, fontes.hoje.year)), liquidez)
    datas = pd.DatetimeIndex(sorted(precos.data.unique()))
    log(f"{len(datas)} pregões, de {datas[0].date()} a {datas[-1].date()}")
    anos = range(ano0, fontes.hoje.year + 1)
    raiz, setor = empresas.cadastro(fontes, anos)
    cnpjs = {raiz[r] for r in precos.loc[precos.no_universo, "raiz"].unique() if r in raiz}
    fund = empresas.tabela(empresas.periodos(fontes, cnpjs, anos), setor)
    log(f"fundamentos: {len(fund)} balanços de {fund.cnpj.nunique()} empresas")
    ev = empresas.eventos(fontes, anos, cnpjs)
    m = variaveis.macro(fontes, datas, ano0)
    t = variaveis.monta(precos, m, raiz, setor, fund, ev)
    return t, m, datas


def qualidade(t, m, fontes):
    u = t[t.no_universo]
    ano = u.data.dt.year
    q = {"acoes_por_dia": {int(a): round(float(v), 1) for a, v in (u.groupby(ano).size() / u.groupby(ano).di.nunique()).items()},
         "com_fundamentos": {int(a): round(float(v), 3) for a, v in u.saude.notna().groupby(ano).mean().items()},
         "com_valor_de_mercado": {int(a): round(float(v), 3) for a, v in u.bp.notna().groupby(ano).mean().items()},
         "sem_setor": round(float((u.setor == "sem setor").mean()), 3),
         "macro_preenchimento": {c: round(float(m[c].notna().mean()), 2) for c in m.columns},
         "lp_mediano": round(float(u.lp.median()), 3), "bp_mediano": round(float(u.bp.median()), 3),
         "saude_mediana": round(float(u.saude.median()), 3)}
    # conferência com outra fonte: retorno de 20 pregões ajustado por nós x ajustado pelo Yahoo
    difs = {}
    for tk in u[u.data == u.data.max()].nlargest(20, "liq").ticker:
        y = fontes.yahoo(tk + ".SA", P["dados"]["ano_inicial"], ajustado=True)
        if len(y) < 500:
            continue
        nosso = t[t.ticker == tk].set_index("data")
        comum = nosso.index.intersection(y.index)
        a = nosso.aj_fechamento.reindex(comum)
        b = y.reindex(comum)
        d = ((a / a.shift(20)) - (b / b.shift(20))).abs().dropna()
        difs[tk] = [round(float(d.median()), 4), round(float((d > 0.03).mean()), 4)]
    q["conferencia_yahoo"] = difs
    return q


def variantes(t, X, R, M, anos):
    """Gera os sinais de todos os experimentos registrados. {id: (saida_prazo, linhas, ordem)}"""
    out, previsoes = {}, {}
    prazos = P["saidas"]["horizontes_pregoes"]
    ano = t.data.dt.year.to_numpy()
    nos_anos = np.isin(ano, list(anos))

    def poe(nome, k, sinal, ordem):
        l = np.flatnonzero(sinal & nos_anos & (R["saidas"][k]["tipo"] > 0))
        out[nome] = (k, l, np.nan_to_num(ordem[l].astype(float)))

    for nome in ("queda_simples", "queda_com_fundamentos"):
        s, o = modelos.regra(t, nome)
        for k in [(a, h) for a in rotulos.saidas() for h in prazos]:
            poe(f"{nome}|{k[0]}|{k[1]}", k, s, o)
    log("regras simples prontas")

    cortes = P["experimentos"]["logistica"]["cortes_excesso"]
    ks = [(a, h) for a in rotulos.saidas() for h in prazos]
    for j, k in enumerate(ks):
        prev = modelos.anda_no_tempo(t, X, R, k, "logistica", anos, M.cdi_liq)
        previsoes[("logistica", k)] = prev
        for c in cortes:
            poe(f"logistica|{k[0]}|{k[1]}|{c}", k, prev["excesso"] >= c, prev["excesso"])
        if j % 7 == 6:
            log(f"logística: {j + 1}/{len(ks)} saídas")

    cfg = P["experimentos"]["pontuacao_documento"]
    for a, h in cfg["saidas"]:
        total, elegivel, _ = modelos.pontua(t, previsoes[("logistica", (a, h))], (a, h))
        for c in cfg["cortes"]:
            poe(f"pontuacao|{a}|{h}|{c}", (a, h), elegivel & (total >= c), total)
    log("pontuação do documento pronta")

    cfg = P["experimentos"]["arvores"]
    for a, h in cfg["saidas"]:
        prev = modelos.anda_no_tempo(t, X, R, (a, h), "arvores", anos, M.cdi_liq)
        previsoes[("arvores", (a, h))] = prev
        for c in cfg["cortes_excesso"]:
            poe(f"arvores|{a}|{h}|{c}", (a, h), prev["excesso"] >= c, prev["excesso"])
        log(f"árvores {a} {h} pronta")
    return out, previsoes


def intervalo_di(datas, ini, fim):
    i = int(np.searchsorted(datas, pd.Timestamp(ini)))
    f = int(np.searchsorted(datas, pd.Timestamp(fim), side="right")) - 1
    return i, min(f, len(datas) - 1)


def referencias(M, m, di_ini, di_fim):
    n = (di_fim - di_ini + 1) / 252
    cdi = float(np.exp((M.acum[di_fim + 1] - M.acum[di_ini]) / n) - 1)
    ib = m.ibov.iloc[di_ini:di_fim + 1].dropna()
    return {"cdi_liquido_anual": cdi, "ibovespa_anual": float((ib.iloc[-1] / ib.iloc[0]) ** (1 / n) - 1) if len(ib) > 200 else None,
            "ibovespa_queda_max": float((1 - ib / ib.cummax()).max()) if len(ib) > 200 else None}


def escolhe(res):
    a = P["aprovacao"]
    ok = {n: r for n, r in res.items() if r["operacoes"] >= a["operacoes_min"] and r["queda_max"] <= a["queda_max"]}
    fonte = ok or {n: r for n, r in res.items() if r["operacoes"] >= 30} or res
    return max(fonte, key=lambda n: fonte[n]["excesso_anual"]), bool(ok)


def exame(t, M, R, nome, var, di_ini, di_fim):
    """Todos os testes de uma versão em um período."""
    k, linhas, ordem = var
    r = carteira.simula(M, R, k, linhas, ordem, di_ini, di_fim, detalhe=True)
    ops = r.pop("ops")
    r.pop("abertas", None)
    curva, cdi_curva = r.pop("curva"), r.pop("cdi_curva")
    # só entram nas estatísticas por operação as que terminam dentro do período
    no_periodo = (t.di.to_numpy() >= di_ini) & (R["saidas"][k]["saida"] <= di_fim)
    exc = rotulos.excesso(R, k, M.acum)
    r["acaso"] = avaliacao.contra_acaso(t, R, k, exc, linhas[no_periodo[linhas]], t.no_universo.to_numpy() & no_periodo)
    r["intervalo_90"] = avaliacao.intervalo(r["mensal"])
    r["custo_dobrado"] = carteira.simula(M, R, k, linhas, ordem, di_ini, di_fim, custo_x=2.0)["excesso_anual"]
    r["sem_melhor_ano"] = avaliacao.sem_melhor_ano(r["por_ano"])
    if ops:
        ganho = pd.Series([o[1] for o in ops]).groupby(M.raiz[[o[0] for o in ops]]).sum()
        melhor = ganho.idxmax()
        fica = M.raiz[linhas] != melhor
        r["sem_melhor_acao"] = carteira.simula(M, R, k, linhas[fica], ordem[fica], di_ini, di_fim)["excesso_anual"]
        r["melhor_acao"] = str(t.raiz.iloc[ops[[M.raiz[o[0]] for o in ops].index(melhor)][0]])
        r["saidas_por_tipo"] = {n: int(sum(1 for o in ops if o[4] == c)) for c, n in ((1, "alvo"), (2, "perda"), (3, "prazo"))}
    else:
        r["sem_melhor_acao"] = float("nan")
    a = P["aprovacao"]
    r["testes"] = {
        "excesso sobre o CDI de pelo menos 2 pontos ao ano": r["excesso_anual"] >= a["excesso_anual_min"],
        "100 operações ou mais": r["operacoes"] >= a["operacoes_min"],
        "queda máxima até 25%": r["queda_max"] <= a["queda_max"],
        "melhor que compras ao acaso (p até 0,05)": r["acaso"]["p"] <= a["p_acaso_max"],
        "positivo sem a melhor ação": r["sem_melhor_acao"] > 0,
        "positivo sem o melhor ano": r["sem_melhor_ano"] > 0,
        "positivo com custo dobrado": r["custo_dobrado"] > 0,
    }
    r["testes"] = {n: bool(v) for n, v in r["testes"].items()}
    r["aprovado"] = all(r["testes"].values())
    r["curva_mensal"] = {str(d.date()): [round(float(v), 0), round(float(c), 0)] for d, v, c in
                         zip(curva.resample("ME").last().index, curva.resample("ME").last(), cdi_curva.resample("ME").last())}
    r.pop("mensal")
    return r


def limpa(o):
    if isinstance(o, dict):
        return {str(k): limpa(v) for k, v in o.items()}
    if isinstance(o, (list, tuple)):
        return [limpa(v) for v in o]
    if isinstance(o, (np.floating, float)):
        return None if not np.isfinite(o) else round(float(o), 5)
    if isinstance(o, (np.integer,)):
        return int(o)
    if isinstance(o, np.bool_):
        return bool(o)
    return o


def pct(x):
    return "-" if x is None or not np.isfinite(x) else f"{100 * x:+.2f}%"


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--dados", default="dados")
    ap.add_argument("--saida", default="saida")
    ap.add_argument("--offline", action="store_true")
    ap.add_argument("--abre-teste", action="store_true")
    ap.add_argument("--hoje")
    args = ap.parse_args()
    saida = Path(args.saida)
    saida.mkdir(parents=True, exist_ok=True)
    fontes = Fontes(args.dados, args.offline, dt.date.fromisoformat(args.hoje) if args.hoje else None)
    t, m, datas = prepara(fontes)
    resultado = {"protocolo": P["versao"], "gerado": dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds"),
                 "dados_ate": str(datas[-1].date()), "qualidade": qualidade(t, m, fontes)}
    log("qualidade: " + json.dumps(limpa(resultado["qualidade"]), ensure_ascii=False))

    M = carteira.Mercado(t, datas, m.cdi.to_numpy())
    R = rotulos.rotula(t, len(datas))
    log("resultados de cada compra possível calculados")
    X = modelos.matriz(t)
    ano0, fim_des = P["periodos"]["primeiro_ano_testado"], pd.Timestamp(P["periodos"]["desenvolvimento_ate"])
    anos_des = list(range(ano0, min(fim_des.year, datas[-1].year) + 1))
    var, prev = variantes(t, X, R, M, anos_des)
    i0, f0 = intervalo_di(datas, f"{ano0}-01-01", fim_des)

    # desenvolvimento: operações que terminariam depois do fim do período ficam marcadas a mercado
    des = {}
    for n, (k, linhas, ordem) in var.items():
        des[n] = carteira.simula(M, R, k, linhas, ordem, i0, f0)
    log(f"{len(des)} versões simuladas no desenvolvimento")
    mensal = pd.DataFrame({n: r["mensal"] for n, r in des.items()})
    resultado["pbo"] = avaliacao.pbo(mensal.to_numpy())
    escolhida, cumpre = escolhe(des)
    resultado["referencias_desenvolvimento"] = referencias(M, m, i0, f0)
    resultado["desenvolvimento"] = {n: {c: r[c] for c in ("anual", "excesso_anual", "queda_max", "operacoes", "acerto", "media_op",
                                                          "dur_media", "exposicao")} for n, r in des.items()}
    resultado["escolhida"] = {"nome": escolhida, "cumpria_filtros": cumpre}
    familias = {}
    for n in des:
        familias.setdefault(n.split("|")[0], []).append(n)
    melhores = {f: escolhe({n: des[n] for n in ns})[0] for f, ns in familias.items()}
    resultado["exame_desenvolvimento"] = {n: exame(t, M, R, n, var[n], i0, f0) for n in dict.fromkeys([escolhida] + list(melhores.values()))}
    for n in resultado["exame_desenvolvimento"]:
        k = var[n][0]
        fam = n.split("|")[0]
        if (fam, k) in prev:
            dentro = t.no_universo.to_numpy() & (R["saidas"][k]["saida"] <= f0)
            resultado["exame_desenvolvimento"][n]["calibragem"] = avaliacao.calibragem(R, k, prev[(fam, k)], dentro)
    log(f"escolhida no desenvolvimento: {escolhida}")
    resultado["ablacao"] = ablacao(t, X, R, M, var, prev, melhores, anos_des, i0, f0)

    if args.abre_teste:
        anos_teste = list(range(fim_des.year + 1, datas[-1].year + 1))
        fam, k = escolhida.split("|")[0], var[escolhida][0]
        var_t = _so_uma(t, X, R, M, escolhida, k, anos_teste)
        i1, f1 = intervalo_di(datas, P["periodos"]["teste_final_de"], datas[-1])
        final = exame(t, M, R, escolhida, var_t, i1, f1)
        resultado["teste_final"] = final
        resultado["referencias_teste"] = referencias(M, m, i1, f1)
        log("teste final: " + json.dumps(limpa({c: final[c] for c in ("anual", "excesso_anual", "queda_max", "operacoes", "aprovado")})))

    resultado["avisos"] = AVISOS + fontes.falhas[:30]
    (saida / "resultado.json").write_text(json.dumps(limpa(resultado), ensure_ascii=False), encoding="utf-8")
    (saida / "relatorio.md").write_text(relatorio(resultado), encoding="utf-8")
    print(relatorio(resultado))


def ablacao(t, X, R, M, var, prev, melhores, anos, di_ini, di_fim):
    """Quanto o resultado muda ao retirar cada grupo de variáveis (ou componente da pontuação). Só no desenvolvimento."""
    out = {}
    for fam, nome in melhores.items():
        partes = nome.split("|")
        k = var[nome][0]
        nos = np.isin(t.data.dt.year.to_numpy(), anos)

        def mede(sinal, ordem):
            l = np.flatnonzero(sinal & nos & (R["saidas"][k]["tipo"] > 0))
            r = carteira.simula(M, R, k, l, np.nan_to_num(ordem[l].astype(float)), di_ini, di_fim)
            return {"excesso_anual": r["excesso_anual"], "operacoes": r["operacoes"], "queda_max": r["queda_max"]}

        if fam in ("logistica", "arvores"):
            corte = float(partes[3])
            res = {}
            for grupo, cols in variaveis.GRUPOS.items():
                fica = [i for i, c in enumerate(variaveis.TODAS) if c not in cols]
                p = modelos.anda_no_tempo(t, X[:, fica], R, k, fam, anos, M.cdi_liq)
                res["sem " + grupo] = mede(p["excesso"] >= corte, p["excesso"])
            out[nome] = res
        elif fam == "pontuacao":
            total, elegivel, comp = modelos.pontua(t, prev[("logistica", k)], k)
            corte = float(partes[3])
            pesos = P["pesos_documento"]
            res = {}
            for c, v in comp.items():
                novo = (total - pesos[c] * v) * 100 / (100 - pesos[c])
                res["sem " + c] = mede(elegivel & (novo >= corte), novo)
            out[nome] = res
        log(f"ablação de {fam} pronta")
    return out


def _so_uma(t, X, R, M, nome, k, anos):
    """Sinais, no período final, apenas da versão escolhida."""
    partes = nome.split("|")
    fam = partes[0]
    nos = np.isin(t.data.dt.year.to_numpy(), anos)
    if fam.startswith("queda"):
        s, o = modelos.regra(t, fam)
    elif fam == "pontuacao":
        prev = modelos.anda_no_tempo(t, X, R, k, "logistica", anos, M.cdi_liq)
        o, elegivel, _ = modelos.pontua(t, prev, k)
        s = elegivel & (o >= float(partes[3]))
    else:
        prev = modelos.anda_no_tempo(t, X, R, k, fam, anos, M.cdi_liq)
        o = prev["excesso"]
        s = o >= float(partes[3])
    l = np.flatnonzero(s & nos & (R["saidas"][k]["tipo"] > 0))
    return (k, l, np.nan_to_num(o[l].astype(float)))


def relatorio(r):
    L = [f"# Estudo do modelo de ações — protocolo {r['protocolo']}", "",
         f"Dados até {r['dados_ate']}. Gerado em {r['gerado']}.", "", "## Desenvolvimento (2015–2022)", ""]
    ref = r["referencias_desenvolvimento"]
    L.append(f"CDI líquido: {pct(ref['cdi_liquido_anual'])} ao ano. Ibovespa: {pct(ref['ibovespa_anual'])} ao ano.")
    if r.get("pbo") is not None:
        L.append(f"Probabilidade de sobreajuste na seleção (PBO): {r['pbo']:.2f}.")
    L += [f"Versões testadas: {len(r['desenvolvimento'])}.", "",
          "| Versão | ao ano | acima do CDI | queda máx. | operações | acerto | pregões |", "|---|---|---|---|---|---|---|"]
    fam = {}
    for n, x in sorted(r["desenvolvimento"].items(), key=lambda z: -z[1]["excesso_anual"]):
        f = n.split("|")[0]
        fam[f] = fam.get(f, 0) + 1
        if fam[f] <= 6:
            L.append(f"| {n.replace('|', ' · ')} | {pct(x['anual'])} | {pct(x['excesso_anual'])} | {pct(-x['queda_max'])} | {x['operacoes']} | {100 * x['acerto']:.0f}% | {x['dur_media']:.0f} |")
    L += ["", f"Escolhida: **{r['escolhida']['nome']}** (cumpria os filtros de seleção: {'sim' if r['escolhida']['cumpria_filtros'] else 'não'}).", ""]

    def bloco(nome, x):
        L.extend([f"### {nome}", "",
                  f"Ao ano {pct(x['anual'])}; CDI líquido {pct(x['cdi_anual'])}; diferença {pct(x['excesso_anual'])} "
                  f"(intervalo de 90%: {pct(x['intervalo_90'][0])} a {pct(x['intervalo_90'][1])}). Queda máxima {pct(-x['queda_max'])}. "
                  f"{x['operacoes']} operações, acerto {100 * x['acerto']:.0f}%, média por operação {pct(x['media_op'])}, "
                  f"duração média {x['dur_media']:.0f} pregões, dinheiro investido em média {100 * x['exposicao']:.0f}%.",
                  f"Compras ao acaso que igualam: {x['acaso']['p']:.3f}. Sem a melhor ação: {pct(x['sem_melhor_acao'])}. "
                  f"Sem o melhor ano: {pct(x['sem_melhor_ano'])}. Custo dobrado: {pct(x['custo_dobrado'])}.",
                  "Por ano (carteira / CDI): " + "; ".join(f"{a}: {pct(v[0])} / {pct(v[1])}" for a, v in x["por_ano"].items()) + ".", "",
                  *[f"- {'passou' if ok else 'FALHOU'}: {c}" for c, ok in x["testes"].items()], ""])

    for n, x in r["exame_desenvolvimento"].items():
        bloco(n.replace("|", " · "), x)
    if r.get("ablacao"):
        L += ["## O que acontece ao retirar cada parte (desenvolvimento)", ""]
        for n, res in r["ablacao"].items():
            base = r["desenvolvimento"][n]
            L.append(f"- {n.replace('|', ' · ')} (completa: {pct(base['excesso_anual'])}): " + "; ".join(
                f"{g}: {pct(x['excesso_anual'])}" for g, x in res.items()))
        L.append("")
    if "teste_final" in r:
        L += ["## Teste final (2023 em diante)", ""]
        ref = r["referencias_teste"]
        L.append(f"CDI líquido: {pct(ref['cdi_liquido_anual'])} ao ano. Ibovespa: {pct(ref['ibovespa_anual'])} ao ano.")
        L.append("")
        bloco(r["escolhida"]["nome"].replace("|", " · "), r["teste_final"])
        L.append(f"**Resultado: {'APROVADA' if r['teste_final']['aprovado'] else 'REPROVADA'}** pelos critérios registrados.")
    else:
        L += ["O período final (2023 em diante) não foi calculado nesta execução."]
    L += ["", "## Avisos", ""] + [f"- {a}" for a in r["avisos"]]
    return "\n".join(L) + "\n"


if __name__ == "__main__":
    main()
