#!/usr/bin/env python3
"""Fundamentos das empresas a partir dos dados abertos da CVM (DFP, ITR e formulário cadastral).

Lê o universo de ações de investimentos/_modelo.php e grava investimentos/_fundamentos.json.
Só biblioteca padrão. Roda no GitHub Actions (.github/workflows/fundamentos.yml); não usa nenhum dado pessoal.

Uso: python3 scripts/fundamentos_cvm.py [--pasta DIR_DOS_ZIPS] [--saida ARQUIVO] [--ano AAAA]
"""
import argparse
import csv
import datetime as dt
import io
import json
import os
import re
import sys
import time
import unicodedata
import urllib.request
import zipfile

RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
BASE = "https://dados.cvm.gov.br/dados/CIA_ABERTA/DOC/{tipo}/DADOS/{pref}_cia_aberta_{ano}.zip"
csv.field_size_limit(10_000_000)
# o formulário cadastral não informa o código destas; o nome razão social é conferido no relatório
CNPJ_FIXO = {"BPAC11": "30.306.294/0001-45", "CMIN3": "08.902.291/0001-15", "CSNA3": "33.042.730/0001-04", "MBRF3": "03.853.896/0001-40"}
LOG = []
FALHAS = []   # downloads que falharam (arquivo que ainda não existe não conta)


def log(msg):
    LOG.append(msg)
    print(msg, flush=True)


def norm(s):
    s = unicodedata.normalize("NFKD", s or "").encode("ascii", "ignore").decode().lower()
    return re.sub(r"\s+", " ", s).strip()


def universo():
    """Mesma lista de pi_universo(): 'Setor' => 'TICK:Nome TICK:Nome'."""
    texto = open(os.path.join(RAIZ, "investimentos", "_modelo.php"), encoding="utf-8").read()
    bloco = texto[texto.index("function pi_universo"):]
    bloco = bloco[: bloco.index("];")]
    u = {}
    for setor, lista in re.findall(r"'([^']+)' => '((?:[^'\\]|\\.)*)'", bloco):
        for item in lista.replace("\\'", "'").split(" "):
            t, nome = item.split(":", 1)
            u[t] = (nome.replace("_", " "), setor)
    return u


def baixa(tipo, ano, pasta):
    pref = tipo.lower()
    destino = os.path.join(pasta, f"{pref}_cia_aberta_{ano}.zip")
    if os.path.exists(destino):
        return destino
    url = BASE.format(tipo=tipo, pref=pref, ano=ano)
    for tentativa in range(4):
        try:
            req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0 (painel pessoal)"})
            with urllib.request.urlopen(req, timeout=240) as r, open(destino + ".tmp", "wb") as f:
                while True:
                    bloco = r.read(1 << 20)
                    if not bloco:
                        break
                    f.write(bloco)
            if not zipfile.is_zipfile(destino + ".tmp"):
                raise ValueError("não é um zip")
            os.replace(destino + ".tmp", destino)
            return destino
        except urllib.error.HTTPError as e:
            if e.code == 404:
                log(f"  {tipo} {ano}: ainda não existe")
                return None
            erro = e
        except Exception as e:  # rede instável
            erro = e
        time.sleep(5 * (tentativa + 1))
    log(f"  FALHA ao baixar {url}: {erro}")
    FALHAS.append(url)
    return None


def linhas(zipf, nome, cnpjs=None, coluna="CNPJ_CIA"):
    """Linhas de um CSV do zip como dicionários; descarta cedo as empresas fora do universo."""
    if nome not in zipf.namelist():
        return
    with zipf.open(nome) as f:
        leitor = csv.reader(io.TextIOWrapper(f, encoding="latin-1", newline=""), delimiter=";", quoting=csv.QUOTE_NONE)
        cab = next(leitor, None)
        if not cab:
            return
        i = cab.index(coluna) if coluna in cab else None
        for l in leitor:
            if len(l) != len(cab) or (cnpjs is not None and i is not None and l[i] not in cnpjs):
                continue
            yield dict(zip(cab, l))


# ---------------------------------------------------------------- cadastro
def cadastro(pasta, ano, tickers):
    """Código de negociação -> CNPJ, e dados cadastrais de cada CNPJ (formulário cadastral)."""
    por_codigo, geral = {}, {}
    for a in range(ano - 4, ano + 1):
        arq = baixa("FCA", a, pasta)
        if not arq:
            continue
        with zipfile.ZipFile(arq) as z:
            for l in linhas(z, f"fca_cia_aberta_valor_mobiliario_{a}.csv"):
                c = (l.get("Codigo_Negociacao") or "").strip().upper()
                if c and l.get("CNPJ_Companhia"):
                    por_codigo[c] = l["CNPJ_Companhia"]
            for l in linhas(z, f"fca_cia_aberta_geral_{a}.csv"):
                c = l.get("CNPJ_Companhia")
                if not c:
                    continue
                g = geral.setdefault(c, {})
                for chave, col in (("razao", "Nome_Empresarial"), ("setor_cvm", "Setor_Atividade"),
                                   ("atividade", "Descricao_Atividade"), ("site", "Pagina_Web")):
                    v = (l.get(col) or "").strip()
                    if v:
                        g[chave] = v
    mapa = {}
    for t in tickers:
        c = CNPJ_FIXO.get(t) or por_codigo.get(t)
        if not c:  # outra classe da mesma empresa (ex.: unit registrada só com ON e PN)
            c = next((v for k, v in sorted(por_codigo.items()) if k[:4] == t[:4] and re.fullmatch(r"[A-Z0-9]{4}\d{1,2}", k)), None)
        if c:
            mapa[t] = c
    return mapa, geral


# ---------------------------------------------------------------- demonstrações
CAMPOS_LUCRO = ("lucro/prejuizo consolidado do periodo", "lucro ou prejuizo liquido consolidado do periodo",
                "lucro/prejuizo do periodo", "lucro ou prejuizo liquido do periodo", "lucro ou prejuizo do periodo",
                "lucro/prejuizo liquido do periodo", "lucro liquido do periodo", "lucro/prejuizo consolidado do exercicio",
                "lucro ou prejuizo liquido consolidado do exercicio", "lucro/prejuizo do exercicio", "lucro liquido do exercicio")


def valor(l):
    try:
        v = float(l["VL_CONTA"])
    except (ValueError, KeyError):
        return None
    return v * 1000.0 if norm(l.get("ESCALA_MOEDA")) == "mil" else v


def le_periodos(arq, tipo, ano, cnpjs):
    """{(cnpj, data_ref): {...}} com as contas de um arquivo anual (DFP) ou trimestral (ITR)."""
    pref = f"{tipo.lower()}_cia_aberta"
    saida = {}
    with zipfile.ZipFile(arq) as z:
        indice = {}
        for l in linhas(z, f"{pref}_{ano}.csv", cnpjs):
            ch = (l["CNPJ_CIA"], l["DT_REFER"])
            v = int(float(l.get("VERSAO") or 0))
            if v >= indice.get(ch, (0, ""))[0]:
                indice[ch] = (v, (l.get("DT_RECEB") or "")[:10])
        demos = {}
        for dem in ("DRE", "BPA", "BPP", "DFC_MI", "DFC_MD", "DVA"):
            for escopo in ("con", "ind"):
                for l in linhas(z, f"{pref}_{dem}_{escopo}_{ano}.csv", cnpjs):
                    ch = (l["CNPJ_CIA"], l["DT_REFER"])
                    if ch not in indice or int(float(l.get("VERSAO") or 0)) != indice[ch][0]:
                        continue
                    d = "DFC" if dem.startswith("DFC") else dem
                    demos.setdefault(ch, {}).setdefault(d, {}).setdefault(escopo, []).append(l)
        capital = {}
        for l in linhas(z, f"{pref}_composicao_capital_{ano}.csv", cnpjs):
            ch = (l["CNPJ_CIA"], l["DT_REFER"])
            if ch in indice and int(float(l.get("VERSAO") or 0)) == indice[ch][0]:
                capital[ch] = l
    for ch, (versao, entrega) in indice.items():
        d = demos.get(ch)
        if not d or "DRE" not in d:
            continue
        # há empresa que entrega o consolidado todo zerado (sem controladas): aí vale o individual
        preenchido = lambda e, o: any(valor(l) for l in d["DRE"].get(e) or [] if norm(l.get("ORDEM_EXERC")) == o)
        def de(ordem):
            return "con" if preenchido("con", ordem) or not preenchido("ind", ordem) else "ind"
        p = {"ref": ch[1], "tipo": tipo, "entrega": entrega, "escopo": de("ultimo"), "atual": {}, "ant": {}}
        pega = lambda dem, ordem: d.get(dem, {}).get(de(ordem)) or []
        for ordem, dest in (("ultimo", "atual"), ("penultimo", "ant")):
            alvo = p[dest]
            # resultado e fluxos: acumulado desde o início do exercício (a menor data inicial)
            for dem in ("DRE", "DFC", "DVA"):
                sel = [l for l in pega(dem, ordem) if norm(l.get("ORDEM_EXERC")) == ordem]
                if not sel:
                    continue
                inicio = min((l.get("DT_INI_EXERC") or "") for l in sel)
                sel = [l for l in sel if (l.get("DT_INI_EXERC") or "") == inicio]
                alvo.setdefault("inicio", inicio)
                alvo.setdefault("fim", sel[0].get("DT_FIM_EXERC") or "")
                (contas_dre if dem == "DRE" else contas_dfc if dem == "DFC" else contas_dva)(alvo, sel)
            for dem in ("BPA", "BPP"):
                sel = [l for l in pega(dem, ordem) if norm(l.get("ORDEM_EXERC")) == ordem]
                if sel:
                    (contas_bpa if dem == "BPA" else contas_bpp)(alvo, sel)
        if ch in capital:
            p["capital"] = capital[ch]
        saida[ch] = p
    return saida


def contas_dre(alvo, sel):
    por = {l["CD_CONTA"]: l for l in sel}
    if "3.01" in por:
        alvo["receita"] = valor(por["3.01"]) or None   # holdings costumam ter receita zerada
    if "3.03" in por and norm(por["3.03"]["DS_CONTA"]) == "resultado bruto":
        alvo["bruto"] = valor(por["3.03"])
    if "3.05" in por and "antes do resultado financeiro" in norm(por["3.05"]["DS_CONTA"]):
        alvo["ebit"] = valor(por["3.05"])
    candidatas = [l for l in sel if l["CD_CONTA"].count(".") == 1 and norm(l["DS_CONTA"]) in CAMPOS_LUCRO]
    if candidatas:
        total = max(candidatas, key=lambda l: l["CD_CONTA"])
        alvo["lucro"] = valor(total)
        filhos = [l for l in sel if l["CD_CONTA"].startswith(total["CD_CONTA"] + ".")]
        ctrl = [l for l in filhos if "controlador" in norm(l["DS_CONTA"]) and "nao controlador" not in norm(l["DS_CONTA"])]
        alvo["lucro_ctrl"] = valor(ctrl[0]) if ctrl else alvo["lucro"]
        # alguns arquivos trazem a linha do controlador zerada
        if not alvo["lucro_ctrl"] and alvo["lucro"]:
            alvo["lucro_ctrl"] = alvo["lucro"]
    lpa = [l for l in sel if l["CD_CONTA"] == "3.99.01.01"]
    if lpa:
        try:
            alvo["lpa_on"] = float(lpa[0]["VL_CONTA"])  # lucro por ação vem em reais, sem escala
        except ValueError:
            pass


def contas_dfc(alvo, sel):
    for l in sel:
        if l["CD_CONTA"] == "6.01":
            alvo["fco"] = valor(l)


def contas_dva(alvo, sel):
    itens = [valor(l) for l in sel if l["CD_CONTA"].startswith("7.04.") and l["CD_CONTA"].count(".") == 2
             and re.search(r"deprecia|amortiza|exaust", norm(l["DS_CONTA"]))]
    itens = [abs(v) for v in itens if v is not None]
    if itens:
        alvo["da"] = sum(itens)


def contas_bpa(alvo, sel):
    for l in sel:
        c, d = l["CD_CONTA"], norm(l["DS_CONTA"])
        if c == "1":
            alvo["ativo"] = valor(l)
        elif c == "1.01":
            alvo["ativo_circ"] = valor(l)
        elif c in ("1.01.01", "1.01.02") and (d.startswith("caixa") or d.startswith("aplicacoes financeiras")):
            alvo["caixa"] = (alvo.get("caixa") or 0) + (valor(l) or 0)


DIVIDA_FORA = re.compile(r"emprestimo|financiamento|debenture|certificados? de recebiveis|notas comerciais")


def contas_bpp(alvo, sel):
    pl = [l for l in sel if l["CD_CONTA"].count(".") == 1 and norm(l["DS_CONTA"]) in ("patrimonio liquido consolidado", "patrimonio liquido")]
    if pl:
        alvo["pl"] = valor(pl[0])
        minor = [l for l in sel if l["CD_CONTA"].startswith(pl[0]["CD_CONTA"] + ".") and "nao controladores" in norm(l["DS_CONTA"])]
        alvo["minoritarios"] = valor(minor[0]) if minor else 0.0
    for l in sel:
        c, d = l["CD_CONTA"], norm(l["DS_CONTA"])
        if c == "2.01":
            alvo["passivo_circ"] = valor(l)
        if c in ("2.01.04", "2.02.01") and d.startswith("emprestimos e financiamentos"):
            alvo["divida"] = (alvo.get("divida") or 0) + (valor(l) or 0)
    if not alvo.get("divida"):
        # algumas empresas lançam debêntures em "outras obrigações": soma as subcontas de dívida, sem contar pai e filha
        achadas = sorted((l["CD_CONTA"] for l in sel if l["CD_CONTA"].startswith(("2.01.", "2.02.")) and l["CD_CONTA"].count(".") >= 2
                          and DIVIDA_FORA.search(norm(l["DS_CONTA"]))), key=len)
        usadas = []
        for c in achadas:
            if not any(c.startswith(u + ".") for u in usadas):
                usadas.append(c)
        total = sum(valor(l) or 0 for l in sel if l["CD_CONTA"] in usadas)
        if total:
            alvo["divida"] = total


# ---------------------------------------------------------------- montagem
def soma(a, b, c, chave):
    """Últimos 12 meses = ano fechado + acumulado atual - mesmo acumulado do ano anterior."""
    x, y, z = a.get(chave), b.get(chave), c.get(chave)
    if x is None or y is None or z is None or (z == 0 and y != 0):
        return None
    return x + y - z


FLUXOS = ("receita", "bruto", "ebit", "da", "lucro", "lucro_ctrl", "fco")


def data(s):
    return dt.date.fromisoformat(s)


def numero_acoes(ultimo, flux):
    cap = ultimo.get("capital")
    if not cap:
        return None

    def n(col):
        try:
            return float(cap.get(col) or 0)
        except ValueError:
            return 0.0

    total, tes = n("QT_ACAO_TOTAL_CAP_INTEGR"), n("QT_ACAO_TOTAL_TESOURO")
    on, pn = n("QT_ACAO_ORDIN_CAP_INTEGR"), n("QT_ACAO_PREF_CAP_INTEGR")
    if total <= 0:
        total = on + pn
    if total <= 0:
        return None
    # algumas empresas informam as quantidades em milhares: confere pelo lucro por ação publicado
    fator = 1.0
    for f in flux:
        lpa, lucro = f.get("lpa_on"), f.get("lucro_ctrl")
        if lpa and lucro and abs(lpa) > 0.01 and lucro / lpa > 0:
            r = (lucro / lpa) / max(total - tes, 1)
            if 300 < r < 3000:
                fator = 1000.0
            elif 0.0003 < r < 0.003:
                fator = 0.001
            break
    if fator == 1.0 and total < 2e7:   # nenhuma empresa da lista tem tão poucas ações
        fator = 1000.0
    implicitas = None
    for f in flux:
        if f.get("lpa_on") and f.get("lucro_ctrl") and f["lucro_ctrl"] / f["lpa_on"] > 0:
            implicitas = round(f["lucro_ctrl"] / f["lpa_on"])
            break
    return {"pelo_lpa": implicitas, "total": round(total * fator), "on": round(on * fator), "pn": round(pn * fator),
            "tesouro": round(tes * fator), "ajuste_escala": fator}


# ---------------------------------------------------------------- saúde financeira
# Mesma conta do estudo (scripts/modelo/empresas.py): metade são testes de melhora em um ano (no espírito do
# F-Score de Piotroski), metade são níveis mínimos. Vai de 0 a 1. O teste test_saude confere que as duas batem.
FINANCEIRAS = ("banco", "segur", "intermedia", "previd", "securitiza", "credito")


def eh_financeira(setor_cvm):
    s = norm(setor_cvm).replace("emp. adm. part. - ", "").replace("emp. adm. part.-", "").strip()
    return any(x in s for x in FINANCEIRAS)


def _razao(a, b, teto=None):
    if a is None or b is None or not b:
        return None
    x = a / b
    return max(-teto, min(teto, x)) if teto else x


def _teste(x, y=0.0, maior=True):
    if x is None or y is None:
        return None
    return x > y if maior else x < y


def _resumo_periodo(ref, meus, dfps):
    p = meus[ref]
    atual = p["atual"]
    if p["tipo"] == "DFP":
        ttm = {k: atual.get(k) for k in FLUXOS}
    else:
        ini = atual.get("inicio") or ""
        antes = [r for r in dfps if ini and r < ini and (data(ini) - data(r)).days <= 45]
        ttm = {k: soma(dfps[max(antes)]["atual"], atual, p["ant"], k) for k in FLUXOS} if antes else {}
    acoes = numero_acoes(p, [atual])
    em_circ = acoes["total"] - acoes["tesouro"] if acoes else None
    return {**{k: atual.get(k) for k in ("ativo", "pl", "minoritarios", "divida", "caixa", "ativo_circ", "passivo_circ")},
            **{k: ttm.get(k) for k in FLUXOS}, "acoes": em_circ if em_circ and em_circ > 0 else None}


def saude(meus, ref, financeira):
    """(nota de 0 a 1, {nome do teste: passou ou não}) do período ref; nota None quando faltam números."""
    dfps = {r: p for r, p in meus.items() if p["tipo"] == "DFP"}
    a = _resumo_periodo(ref, meus, dfps)
    antes = f"{data(ref).year - 1}-{data(ref).month:02d}"
    ant = next((_resumo_periodo(r, meus, dfps) for r in sorted(meus) if r[:7] == antes), {})
    lucro = a["lucro_ctrl"] if a["lucro_ctrl"] is not None else a["lucro"]
    lucro_a = ant.get("lucro_ctrl") if ant.get("lucro_ctrl") is not None else ant.get("lucro")
    pl = a["pl"] - (a["minoritarios"] or 0) if a["pl"] is not None else None
    pl_a = ant["pl"] - (ant.get("minoritarios") or 0) if ant.get("pl") is not None else None
    divida, caixa = a["divida"] or 0, a["caixa"] or 0
    ebitda = a["ebit"] + a["da"] if a["ebit"] is not None and a["da"] is not None else a["ebit"]
    roa, roa_a = _razao(lucro, a["ativo"]), _razao(lucro_a, ant.get("ativo"))
    roe = _razao(lucro, pl if pl and pl > 0 else None, 2)
    roe_a = _razao(lucro_a, pl_a if pl_a and pl_a > 0 else None, 2)
    cap, cap_a = _razao(pl, a["ativo"]), _razao(pl_a, ant.get("ativo"))
    novas = _teste(_razao(a["acoes"], ant.get("acoes")), 1.02, maior=False)
    fco = a["fco"]
    if financeira:   # bancos e seguradoras: caixa operacional e dívida não têm o mesmo sentido
        melhora = {"dá lucro": _teste(lucro), "rentabilidade melhorou": _teste(roe, roe_a), "lucro cresceu": _teste(lucro, lucro_a),
                   "capital próprio reforçado": _teste(cap, cap_a), "sem emissão relevante de ações": novas,
                   "retorno sobre o ativo melhorou": _teste(roa, roa_a)}
        niveis = {"lucro positivo": _teste(lucro), "rentabilidade acima de 10%": _teste(roe, 0.10),
                  "capital acima de 6% do ativo": _teste(cap, 0.06), "patrimônio positivo": _teste(pl)}
    else:
        liq, liq_a = _razao(a["ativo_circ"], a["passivo_circ"]), _razao(ant.get("ativo_circ"), ant.get("passivo_circ"))
        alav, alav_a = _razao(divida, a["ativo"]), _razao(ant.get("divida") or 0, ant.get("ativo"))
        mb, mb_a = _razao(a["bruto"], a["receita"]), _razao(ant.get("bruto"), ant.get("receita"))
        giro, giro_a = _razao(a["receita"], a["ativo"]), _razao(ant.get("receita"), ant.get("ativo"))
        melhora = {"dá lucro": _teste(roa), "caixa operacional positivo": _teste(fco), "retorno sobre o ativo melhorou": _teste(roa, roa_a),
                   "caixa acompanha o lucro": _teste(fco, lucro) if fco is not None else None,
                   "dívida em relação ao ativo caiu": _teste(alav, alav_a, maior=False), "folga de curto prazo melhorou": _teste(liq, liq_a),
                   "sem emissão relevante de ações": novas, "margem bruta melhorou": _teste(mb, mb_a), "ativo gerando mais receita": _teste(giro, giro_a)}
        niveis = {"lucro positivo": _teste(lucro), "rentabilidade acima de 8%": _teste(roe, 0.08),
                  "dívida líquida abaixo de 3,5 anos de caixa": _teste(_razao(divida - caixa, ebitda if ebitda and ebitda > 0 else None), 3.5, maior=False),
                  "caixa operacional positivo": _teste(fco), "patrimônio positivo": _teste(pl)}
    pv = [x for x in melhora.values() if x is not None]
    nv = [x for x in niveis.values() if x is not None]
    nota = 0.5 * sum(pv) / len(pv) + 0.5 * sum(nv) / len(nv) if len(nv) >= 3 and len(pv) >= 4 else None
    lc = None if lucro is None or not lucro_a else max(-3.0, min(3.0, (lucro - lucro_a) / abs(lucro_a)))
    return {"nota": None if nota is None else round(nota, 4), "melhora": melhora, "niveis": niveis,
            "cresc_lucro": None if lc is None else round(lc, 4), "patrimonio": pl, "financeira": financeira}


def monta(cnpj, periodos):
    meus = {ref: p for (c, ref), p in periodos.items() if c == cnpj}
    if not meus:
        return None
    refs = sorted(meus)
    ultimo = meus[refs[-1]]
    dfps = {r: p for r, p in meus.items() if p["tipo"] == "DFP"}
    atual = ultimo["atual"]
    # --- últimos 12 meses e comparação com o mesmo período do ano anterior
    ttm, comp = {}, {}
    if ultimo["tipo"] == "DFP":
        ttm = {k: atual.get(k) for k in FLUXOS}
        comp = {"rotulo": "ano", "atual": {k: atual.get(k) for k in ("receita", "lucro_ctrl")},
                "anterior": {k: ultimo["ant"].get(k) for k in ("receita", "lucro_ctrl")}}
    else:
        inicio = atual.get("inicio") or ""
        base = None
        if inicio:
            antes = [r for r in dfps if r < inicio and (data(inicio) - data(r)).days <= 45]
            base = dfps[max(antes)] if antes else None
        if base:
            ttm = {k: soma(base["atual"], atual, ultimo["ant"], k) for k in FLUXOS}
        comp = {"rotulo": "acumulado", "atual": {k: atual.get(k) for k in ("receita", "lucro_ctrl")},
                "anterior": {k: ultimo["ant"].get(k) for k in ("receita", "lucro_ctrl")}}
    # --- anos fechados
    anos = []
    for r in sorted(dfps)[-6:]:
        a = dfps[r]["atual"]
        anos.append({"ref": r, "receita": a.get("receita"), "lucro": a.get("lucro_ctrl"),
                     "ebitda": a["ebit"] + a["da"] if a.get("ebit") is not None and a.get("da") is not None else None,
                     "pl": a.get("pl")})
    # --- trimestres isolados (diferença entre acumulados)
    tris = []
    for r in refs:
        p = meus[r]
        a = p["atual"]
        ini = a.get("inicio")
        if not ini:
            continue
        meses = (data(r).year - data(ini).year) * 12 + data(r).month - data(ini).month + 1
        anterior = None
        if meses > 3:
            ant = [x for x in refs if x < r and meus[x]["atual"].get("inicio") == ini]
            if not ant:
                continue
            anterior = meus[max(ant)]["atual"]
            if (data(r) - data(max(ant))).days > 100:
                continue
        q = {"ref": r}
        for chave, nome in (("receita", "receita"), ("lucro_ctrl", "lucro")):
            v = a.get(chave)
            if anterior is not None:
                v = None if v is None or anterior.get(chave) is None else v - anterior[chave]
            q[nome] = v
        tris.append(q)
    balanco = {k: atual.get(k) for k in ("ativo", "pl", "minoritarios", "divida", "caixa")}
    acoes = numero_acoes(ultimo, [atual] + [dfps[r]["atual"] for r in sorted(dfps, reverse=True)])
    return {"ref": ultimo["ref"], "entrega": ultimo["entrega"], "tipo": ultimo["tipo"], "consolidado": ultimo["escopo"] == "con",
            "ttm": ttm, "comparacao": comp, "balanco": balanco, "acoes": acoes, "anos": anos, "trimestres": tris[-8:]}


def motivo_para_manter(antigo, novo, falhas):
    """Razão para não trocar o arquivo publicado, ou None. A atualização é automática: na dúvida, fica o anterior."""
    if falhas:
        return f"{len(falhas)} arquivo(s) da CVM não baixaram"
    velhas = (antigo or {}).get("empresas") or {}
    sumiram = sorted(set(velhas) - set(novo))
    if len(sumiram) > 3:
        return f"{len(sumiram)} empresas sumiriam: {' '.join(sumiram[:12])}"
    voltaram = sorted(t for t in set(velhas) & set(novo) if novo[t].get("ref", "") < velhas[t].get("ref", ""))
    if voltaram:
        return f"balanço ficaria mais antigo em: {' '.join(voltaram[:12])}"
    sem = sorted(t for t in set(velhas) & set(novo)
                 if (velhas[t].get("ttm") or {}).get("lucro_ctrl") is not None and (novo[t].get("ttm") or {}).get("lucro_ctrl") is None)
    if len(sem) > 5:
        return f"{len(sem)} empresas perderiam o lucro de 12 meses: {' '.join(sem[:12])}"
    return None


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--pasta", default="/tmp/cvm")
    ap.add_argument("--saida", default=os.path.join(RAIZ, "investimentos", "_fundamentos.json"))
    ap.add_argument("--ano", type=int, default=dt.date.today().year)
    ap.add_argument("--minimo", type=int, default=80, help="abaixo disso não substitui o arquivo")
    args = ap.parse_args()
    os.makedirs(args.pasta, exist_ok=True)
    u = universo()
    log(f"universo: {len(u)} códigos")
    mapa, geral = cadastro(args.pasta, args.ano, list(u))
    log(f"códigos com CNPJ: {len(mapa)}; sem: {' '.join(sorted(set(u) - set(mapa))) or '-'}")
    cnpjs = set(mapa.values())
    periodos = {}
    for tipo, anos in (("DFP", range(args.ano - 7, args.ano + 1)), ("ITR", range(args.ano - 3, args.ano + 1))):
        for a in anos:
            arq = baixa(tipo, a, args.pasta)
            if not arq:
                continue
            novos = le_periodos(arq, tipo, a, cnpjs)
            log(f"{tipo} {a}: {len(novos)} entregas")
            for ch, p in novos.items():
                if tipo == "DFP" or ch not in periodos:
                    periodos[ch] = p
    empresas = {}
    for t, cnpj in sorted(mapa.items()):
        m = monta(cnpj, periodos)
        if not m or m["ref"] < f"{args.ano - 2}-01-01":
            log(f"sem balanço recente: {t}")
            continue
        g = geral.get(cnpj, {})
        meus = {ref: p for (c, ref), p in periodos.items() if c == cnpj}
        m["saude"] = saude(meus, m["ref"], eh_financeira(g.get("setor_cvm")))
        m.update({"cnpj": cnpj, "razao": g.get("razao"), "setor_cvm": g.get("setor_cvm"),
                  "atividade": (g.get("atividade") or "")[:600] or None, "site": g.get("site")})
        empresas[t] = m
    log(f"empresas com fundamentos: {len(empresas)}")
    log("sem nota de saúde: " + (" ".join(t for t, e in empresas.items() if e["saude"]["nota"] is None) or "-"))
    log("sem 12 meses de receita: " + (" ".join(t for t, e in empresas.items() if e["ttm"].get("receita") is None) or "-"))
    log("12 meses de receita muito fora do último ano: " + (" ".join(
        f"{t}:{e['ttm']['receita'] / e['anos'][-1]['receita']:.2f}" for t, e in empresas.items()
        if e["anos"] and e["ttm"].get("receita") and e["anos"][-1].get("receita") and not 0.7 < e["ttm"]["receita"] / e["anos"][-1]["receita"] < 1.5) or "-"))
    log("CNPJ fixo: " + "; ".join(f"{t}={empresas[t]['razao']} / {empresas[t]['ref']}" for t in CNPJ_FIXO if t in empresas))
    log("ações x lucro por ação (razão fora de 0,7-1,4): " + (" ".join(
        f"{t}:{(e['acoes']['total'] - e['acoes']['tesouro']) / e['acoes']['pelo_lpa']:.2f}" for t, e in empresas.items()
        if e["acoes"] and e["acoes"]["pelo_lpa"] and not 0.7 < (e["acoes"]["total"] - e["acoes"]["tesouro"]) / e["acoes"]["pelo_lpa"] < 1.4) or "-"))
    log("dívida zerada ou ausente (com EBIT): " + (" ".join(t for t, e in empresas.items() if e["ttm"].get("ebit") is not None and not e["balanco"].get("divida")) or "-"))
    log("anos zerados: " + (" ".join(t for t, e in empresas.items() if any(a["lucro"] == 0 for a in e["anos"])) or "-"))
    faltas = {k: sum(1 for e in empresas.values() if e["ttm"].get(k) is None) for k in FLUXOS}
    log(f"sem valor em 12 meses, por conta: {faltas}")
    log("sem patrimônio: " + (" ".join(t for t, e in empresas.items() if e["balanco"].get("pl") is None) or "-"))
    log("sem número de ações: " + (" ".join(t for t, e in empresas.items() if not e["acoes"]) or "-"))
    log("ações ajustadas por escala: " + (" ".join(f"{t}x{e['acoes']['ajuste_escala']:g}" for t, e in empresas.items() if e["acoes"] and e["acoes"]["ajuste_escala"] != 1) or "-"))
    for t in ("PETR4", "VALE3", "ITUB4", "BBAS3", "WEGE3", "TIMS3", "EGIE3", "RADL3", "CYRE3", "ALOS3", "LOGG3", "BBSE3", "BBDC4", "RENT3"):
        e = empresas.get(t)
        if e:
            b = lambda v: "-" if v is None else f"{v / 1e9:.2f}bi"
            n = e["acoes"]["total"] - e["acoes"]["tesouro"] if e["acoes"] else None
            log(f"{t} ref {e['ref']} receita12m {b(e['ttm'].get('receita'))} lucro12m {b(e['ttm'].get('lucro_ctrl'))} ebit {b(e['ttm'].get('ebit'))} da {b(e['ttm'].get('da'))} "
                f"pl {b(e['balanco'].get('pl'))} divida {b(e['balanco'].get('divida'))} caixa {b(e['balanco'].get('caixa'))} acoes {b(n)}")
    if len(empresas) < args.minimo:
        log(f"ABORTADO: só {len(empresas)} empresas (mínimo {args.minimo}); o arquivo anterior foi mantido")
        return 1
    antigo = None
    if os.path.exists(args.saida):
        try:
            antigo = json.load(open(args.saida, encoding="utf-8"))
        except ValueError:
            pass
    motivo = motivo_para_manter(antigo, empresas, FALHAS)
    if motivo:
        log(f"ABORTADO: {motivo}; o arquivo anterior foi mantido")
        return 1
    if antigo and antigo.get("empresas") == json.loads(json.dumps(empresas)):
        log("sem novidade desde a última geração")
        return 0
    with open(args.saida, "w", encoding="utf-8") as f:
        json.dump({"gerado": dt.date.today().isoformat(), "fonte": "CVM, dados abertos (DFP, ITR, formulário cadastral)",
                   "empresas": empresas}, f, ensure_ascii=False, separators=(",", ":"))
    log(f"gravado {args.saida} ({os.path.getsize(args.saida) // 1024} KB)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
