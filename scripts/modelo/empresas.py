"""CVM no ponto do tempo: só vale o que já tinha sido entregue antes do dia do sinal."""
import datetime as dt
import io
import sys
import zipfile

import numpy as np
import pandas as pd

from comum import AQUI, aviso, log

sys.path.insert(0, str(AQUI.parent))
import fundamentos_cvm as fc  # noqa: E402  (extrator de contas já usado no painel)

fc.log = lambda msg: None
_bpa, _bpp = fc.contas_bpa, fc.contas_bpp


def _bpa_mais(alvo, sel):
    _bpa(alvo, sel)
    for l in sel:
        if l["CD_CONTA"] == "1.01":
            alvo["ativo_circ"] = fc.valor(l)


def _bpp_mais(alvo, sel):
    _bpp(alvo, sel)
    for l in sel:
        if l["CD_CONTA"] == "2.01":
            alvo["passivo_circ"] = fc.valor(l)


fc.contas_bpa, fc.contas_bpp = _bpa_mais, _bpp_mais

FINANCEIRAS = ("banco", "segur", "intermedia", "previd", "securitiza", "credito")


def setor_curto(s):
    s = fc.norm(s)
    s = s.replace("emp. adm. part. - ", "").replace("emp. adm. part.-", "").strip()
    return s or "sem setor"


def cadastro(fontes, anos):
    """Raiz do código (4 letras) -> CNPJ; CNPJ -> setor."""
    por_codigo, setor = {}, {}
    for a in anos:
        arq = fontes.cvm("FCA", a)
        if not arq:
            continue
        with zipfile.ZipFile(arq) as z:
            for l in fc.linhas(z, f"fca_cia_aberta_valor_mobiliario_{a}.csv"):
                c = (l.get("Codigo_Negociacao") or "").strip().upper()
                if len(c) >= 5 and l.get("CNPJ_Companhia"):
                    por_codigo[c] = l["CNPJ_Companhia"]
            for l in fc.linhas(z, f"fca_cia_aberta_geral_{a}.csv"):
                if l.get("CNPJ_Companhia") and (l.get("Setor_Atividade") or "").strip():
                    setor[l["CNPJ_Companhia"]] = setor_curto(l["Setor_Atividade"])
    for c, cnpj in fc.CNPJ_FIXO.items():
        por_codigo[c] = cnpj
    raiz = {}
    for c, cnpj in sorted(por_codigo.items()):
        raiz[c[:4]] = cnpj
    for c, cnpj in fc.CNPJ_FIXO.items():
        raiz[c[:4]] = cnpj
    return raiz, setor


def periodos(fontes, cnpjs, anos):
    todos = {}
    for tipo in ("DFP", "ITR"):
        for a in anos:
            if tipo == "ITR" and a < 2011:
                continue
            arq = fontes.cvm(tipo, a)
            if not arq:
                continue
            novos = fc.le_periodos(str(arq), tipo, a, cnpjs)
            for ch, p in novos.items():
                if tipo == "DFP" or ch not in todos:
                    todos[ch] = p
        log(f"CVM {tipo}: {len(todos)} períodos acumulados")
    return todos


def _div(a, b, teto=None):
    if a is None or b is None or not b:
        return np.nan
    x = a / b
    return float(np.clip(x, -teto, teto)) if teto else x


def acoes_pelo_lpa(lucro, lpa, anterior=None):
    """Número de ações implícito no balanço: lucro dividido pelo lucro por ação publicado.

    A CVM só publica o arquivo de composição do capital a partir de 2020; antes disso esta é a fonte oficial
    disponível. É a média ponderada do período. anterior (já conhecido) serve para corrigir erro de escala de 1.000."""
    if lucro is None or not lpa or abs(lpa) < 0.01 or lucro / lpa <= 0:
        return None
    n = lucro / lpa
    if anterior:
        if 300 < n / anterior < 3000:
            n /= 1000.0
        elif 1 / 3000 < n / anterior < 1 / 300:
            n *= 1000.0
    return n if 1e7 <= n <= 5e10 else None


def tabela(todos, setor):
    """Uma linha por (empresa, período), com os 12 meses acumulados e os indicadores de qualidade."""
    por_empresa = {}
    for (cnpj, ref), p in todos.items():
        por_empresa.setdefault(cnpj, {})[ref] = p
    linhas = []
    conferencia = []   # ações pelo lucro por ação ÷ composição do capital, onde há as duas
    sem_capital = [0, 0]
    for cnpj, meus in por_empresa.items():
        ultima = None
        dfps = {r: p for r, p in meus.items() if p["tipo"] == "DFP"}
        base = {}
        for ref in sorted(meus):
            p = meus[ref]
            atual = p["atual"]
            if p["tipo"] == "DFP":
                ttm = {k: atual.get(k) for k in fc.FLUXOS}
            else:
                ini = atual.get("inicio") or ""
                antes = [r for r in dfps if ini and r < ini and (fc.data(ini) - fc.data(r)).days <= 45]
                ttm = {k: fc.soma(dfps[max(antes)]["atual"], atual, p["ant"], k) for k in fc.FLUXOS} if antes else {}
            acoes = fc.numero_acoes(p, [atual])
            em_circ = (acoes["total"] - acoes["tesouro"]) if acoes else None
            em_circ = em_circ if em_circ and em_circ > 0 else None
            lucro_p = atual.get("lucro_ctrl") if atual.get("lucro_ctrl") is not None else atual.get("lucro")
            implicitas = acoes_pelo_lpa(lucro_p, atual.get("lpa_on"), em_circ or ultima)
            if em_circ and implicitas:
                conferencia.append(implicitas / em_circ)
            if not em_circ:
                sem_capital[0] += 1
                sem_capital[1] += bool(implicitas)
            ultima = em_circ or implicitas or ultima
            # "acoes" (só composição do capital) entra na nota de saúde; "acoes_mercado" só no valor de mercado
            base[ref] = {"acoes_mercado": em_circ or implicitas, **{k: atual.get(k) for k in ("ativo", "pl", "minoritarios", "divida", "caixa", "ativo_circ", "passivo_circ")},
                         **{k: ttm.get(k) for k in fc.FLUXOS}, "acoes": em_circ}
        financeira = any(x in setor.get(cnpj, "") for x in FINANCEIRAS)
        for ref, a in base.items():
            d = fc.data(ref)
            prox = dt.date(d.year - 1, d.month, 28)
            ant = next((base[r] for r in base if r[:7] == prox.isoformat()[:7]), {})
            lucro = a["lucro_ctrl"] if a["lucro_ctrl"] is not None else a["lucro"]
            lucro_a = ant.get("lucro_ctrl") if ant.get("lucro_ctrl") is not None else ant.get("lucro")
            pl = a["pl"] - (a["minoritarios"] or 0) if a["pl"] is not None else None
            pl_a = ant["pl"] - (ant.get("minoritarios") or 0) if ant.get("pl") is not None else None
            divida, caixa = a["divida"] or 0, a["caixa"] or 0
            ebitda = a["ebit"] + a["da"] if a["ebit"] is not None and a["da"] is not None else a["ebit"]
            roa, roa_a = _div(lucro, a["ativo"]), _div(lucro_a, ant.get("ativo"))
            roe = _div(lucro, pl if pl and pl > 0 else None, 2)
            roe_a = _div(lucro_a, pl_a if pl_a and pl_a > 0 else None, 2)
            liq, liq_a = _div(a["ativo_circ"], a["passivo_circ"]), _div(ant.get("ativo_circ"), ant.get("passivo_circ"))
            alav, alav_a = _div(divida, a["ativo"]), _div(ant.get("divida") or 0, ant.get("ativo"))
            mb, mb_a = _div(a["bruto"], a["receita"]), _div(ant.get("bruto"), ant.get("receita"))
            giro, giro_a = _div(a["receita"], a["ativo"]), _div(ant.get("receita"), ant.get("ativo"))
            cap, cap_a = _div(pl, a["ativo"]), _div(pl_a, ant.get("ativo"))

            def teste(x, y=0.0, maior=True):
                if x is None or y is None or not np.isfinite(x) or not np.isfinite(y):
                    return None
                return bool(x > y) if maior else bool(x < y)

            novas = teste(_div(a["acoes"], ant.get("acoes")), 1.02, maior=False)
            fco = a["fco"]
            if financeira:  # bancos e seguradoras: caixa operacional e dívida não têm o mesmo sentido
                piotroski = [teste(lucro), teste(roe, roe_a), teste(lucro, lucro_a), teste(cap, cap_a), novas, teste(roa, roa_a)]
                niveis = [teste(lucro), teste(roe, 0.10), teste(cap, 0.06), teste(pl)]
            else:
                piotroski = [teste(roa), teste(fco), teste(roa, roa_a), teste(fco, lucro) if fco is not None else None,
                             teste(alav, alav_a, maior=False), teste(liq, liq_a), novas, teste(mb, mb_a), teste(giro, giro_a)]
                niveis = [teste(lucro), teste(roe, 0.08), teste(_div(divida - caixa, ebitda if ebitda and ebitda > 0 else None), 3.5, maior=False),
                          teste(fco), teste(pl)]
            pv = [x for x in piotroski if x is not None]
            nv = [x for x in niveis if x is not None]
            f_pio = float(np.mean(pv)) if len(pv) >= 4 else np.nan
            saude = 0.5 * f_pio + 0.5 * float(np.mean(nv)) if len(nv) >= 3 and np.isfinite(f_pio) else np.nan
            linhas.append({
                "cnpj": cnpj, "ref": pd.Timestamp(ref), "entrega": pd.to_datetime(meus[ref]["entrega"], errors="coerce"),
                "financeira": financeira, "saude": saude, "piotroski": f_pio, "roe": roe,
                "margem": _div(lucro, a["receita"], 2), "margem_ebit": _div(a["ebit"], a["receita"], 2),
                "div_ebitda": np.nan if financeira else _div(divida - caixa, ebitda if ebitda and ebitda > 0 else None, 20),
                "alavanca": np.nan if financeira else _div(divida - caixa, pl if pl and pl > 0 else None, 20),
                "pl_ativo": cap, "acumulacao": np.nan if financeira or fco is None else _div(fco - (lucro or 0), a["ativo"], 1),
                "cresc_receita": _div((a["receita"] or np.nan) - (ant.get("receita") or np.nan), abs(ant.get("receita") or 0) or None, 3),
                "cresc_lucro": _div((np.nan if lucro is None else lucro) - (np.nan if lucro_a is None else lucro_a), abs(lucro_a) if lucro_a else None, 3),
                "v_lucro": np.nan if lucro is None else lucro, "v_pl": np.nan if pl is None else pl,
                "v_ebit": np.nan if a["ebit"] is None or financeira else a["ebit"],
                "v_divliq": np.nan if financeira else divida - caixa, "v_acoes": a["acoes_mercado"] or np.nan})
    if conferencia:
        r = np.array(conferencia)
        log(f"ações pelo lucro por ação ÷ composição do capital: {len(r)} balanços; mediana {np.median(r):.3f}; "
            f"diferença de até 15% em {100 * np.mean(np.abs(r - 1) <= 0.15):.1f}%")
    log(f"balanços sem composição do capital: {sem_capital[0]}; preenchidos pelo lucro por ação: {sem_capital[1]}")
    t = pd.DataFrame(linhas).dropna(subset=["entrega"]).sort_values(["cnpj", "entrega", "ref"])
    # uma reapresentação tardia de período antigo não pode substituir um período mais novo já conhecido
    t = t[t.ref >= t.groupby("cnpj").ref.cummax()]
    return t.sort_values("entrega").reset_index(drop=True)


def eventos(fontes, anos, cnpjs):
    """Datas de fatos relevantes e avisos aos acionistas."""
    partes = []
    for a in anos:
        arq = fontes.cvm("IPE", a)
        if not arq:
            continue
        with zipfile.ZipFile(arq) as z:
            nome = f"ipe_cia_aberta_{a}.csv"
            if nome not in z.namelist():
                continue
            with z.open(nome) as f:
                d = pd.read_csv(io.TextIOWrapper(f, encoding="latin-1"), sep=";", quoting=3, dtype=str, on_bad_lines="skip",
                                usecols=lambda c: c in ("CNPJ_Companhia", "Categoria", "Data_Entrega"))
        d = d[d.CNPJ_Companhia.isin(cnpjs) & d.Categoria.isin(["Fato Relevante", "Aviso aos Acionistas"])]
        partes.append(d)
    if not partes:
        aviso("sem arquivos de eventos (IPE)")
        return pd.DataFrame(columns=["cnpj", "data", "tipo"])
    d = pd.concat(partes)
    return pd.DataFrame({"cnpj": d.CNPJ_Companhia, "tipo": np.where(d.Categoria == "Fato Relevante", "fato", "aviso"),
                         "data": pd.to_datetime(d.Data_Entrega.str[:10], errors="coerce")}).dropna()
