"""Critérios de colocação (maior = melhor), calculados só com o que se sabia no fechamento do dia."""
import numpy as np
import pandas as pd

from comum import P, log


def notas(t):
    """t: tabela de variaveis.monta. Devolve {nome: Series alinhada a t, NaN onde a ação não é elegível}."""
    u = t[t.no_universo]
    dia = u.di

    def pos(v):                       # posição relativa no dia, de 0 a 1
        return v.groupby(dia).rank(pct=True)

    vol60 = (u.vol20 / u.vol_rel).where(u.vol_rel > 0)
    mom12 = (1 + u.r252) / (1 + u.r20) - 1
    mom6 = (1 + u.r120) / (1 + u.r20) - 1
    saudavel = u.saude >= P["dados"]["saude_minima"]
    n = {
        "momento_12_1": mom12,
        "momento_6_1": mom6,
        "momento_3m": u.r60,
        "momento_por_risco": mom12 / vol60.where(vol60 > 0.002),
        "perto_da_maxima": u.queda252,
        "rompimento": u.vol_tend.where((u.queda252 >= -0.03) & (u.vol_tend > 1.2)),
        "baixa_volatilidade": -vol60,
        "baixo_beta": -u.beta_ibov,
        "reversao_5": -u.r5,
        "reversao_20": -u.r20,
        "reversao_5_saudavel": (-u.r5).where(saudavel),
        "lucro_preco": u.lp,
        "patrimonio_preco": u.bp,
        "ebit_valor": u.ev,
        "dividendos": u.dy252.where(u.dy252 > 0),
        "rentabilidade": u.roe,
        "saude": u.saude + u.piotroski.fillna(0) / 1000,
    }
    momento, valor, volb = pos(mom12), pos(u.lp), pos(-vol60)
    n["formula_magica"] = pos(u.ev) + pos(u.roe)
    n["valor_momento"] = valor + momento
    n["qualidade_momento"] = pos(u.saude) + momento
    n["qualidade_valor"] = 2 * pos(u.saude) + valor + pos(u.bp)
    n["qualidade_baixa_vol"] = pos(u.saude) + volb
    n["multifator"] = valor + pos(u.roe) + momento + volb
    n["pos_resultado"] = u.ex_s_r20.where((u.dias_resultado <= 20) & (u.cresc_lucro > 0))
    forca = u.r120.groupby([dia, u.setor]).transform("median").where(u.setor != "sem setor")
    n["setor_momento"] = pos(forca) * 10 + pos(u.r120)
    log(f"{len(n)} critérios de colocação calculados")
    return {nome: v.replace([np.inf, -np.inf], np.nan).reindex(t.index) for nome, v in n.items()}


def listas(t, M, nota, dias, quantas):
    """Para cada dia de sinal, as ações elegíveis em ordem de preferência (até `quantas`)."""
    v = nota.to_numpy(float)
    vale = np.flatnonzero(np.isfinite(v))
    di = t.di.to_numpy()[vale]
    ordem = np.lexsort((M.tk[vale], -v[vale], di))
    vale, di = vale[ordem], di[ordem]
    ini = np.searchsorted(di, dias, side="left")
    fim = np.searchsorted(di, dias, side="right")
    return [M.tk[vale[a:min(b, a + quantas)]] for a, b in zip(ini, fim)]


def filtros(t, M, mercado_ibov_m200=None):
    """Ligado/desligado por dia, para cada filtro de mercado do protocolo."""
    n = len(M.datas)
    um = t.drop_duplicates("di").set_index("di")

    def serie(col):
        return um[col].reindex(range(n)).to_numpy(float)

    ib, am = serie("ibov_m200"), serie("m_acima50")
    return {"nenhum": np.ones(n, bool),
            "ibov_acima_da_media_200": np.nan_to_num(ib, nan=-1.0) > 0,
            "maioria_acima_da_media_50": np.nan_to_num(am, nan=0.0) > 0.5}
