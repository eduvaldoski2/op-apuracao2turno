"""COTAHIST da B3: leitura do arquivo de largura fixa, ajuste por eventos e universo de ações líquidas."""
import io
import re
import zipfile

import numpy as np
import pandas as pd

from comum import P, aviso, log

CODIGO = re.compile(r"^[A-Z0-9]{4}(3|4|5|6|11)$")
BDI_SERIE = {"02", "05", "06", "07", "08", "09", "11"}   # lote padrão e empresas em situação especial
COLUNAS = ["data", "bdi", "ticker", "nome", "especie", "abertura", "maxima", "minima", "fechamento", "negocios", "quantidade", "volume", "dist"]
FRACOES = np.array([2, 3, 4, 5, 6, 8, 10, 20, 25, 50, 100], dtype=float)


def le_linhas(linhas):
    """Mercado à vista (010), ações e units."""
    out = []
    for l in linhas:
        if l[0:2] != b"01" or l[24:27] != b"010":
            continue
        bdi = l[10:12].decode("latin-1")
        if bdi not in BDI_SERIE:
            continue
        t = l[12:24].decode("latin-1").strip()
        if not CODIGO.match(t):
            continue
        especie = l[39:49].decode("latin-1").strip()
        if not especie.startswith(("ON", "PN", "UNT")):
            continue
        d = 100.0 * (int(l[210:217] or 1) or 1)
        out.append((l[2:10].decode(), bdi, t, l[27:39].decode("latin-1").strip(), especie[:3],
                    int(l[56:69]) / d, int(l[69:82]) / d, int(l[82:95]) / d, int(l[108:121]) / d,
                    int(l[147:152]), int(l[152:170]), int(l[170:188]) / 100.0, l[242:245].decode("latin-1")))
    df = pd.DataFrame(out, columns=COLUNAS)
    df["data"] = pd.to_datetime(df["data"], format="%Y%m%d")
    return df


def diarios(fontes, ultima):
    """Arquivos de um dia só, publicados no fim de cada pregão, para o que falta depois de `ultima`."""
    out = []
    for d in pd.bdate_range(ultima + pd.Timedelta(days=1), pd.Timestamp(fontes.hoje)):
        arq = fontes.cotahist_dia(d.date())
        if arq is None:
            continue                       # feriado ou ainda não publicado
        with zipfile.ZipFile(arq) as z:
            with z.open(z.namelist()[0]) as f:
                df = le_linhas(io.BufferedReader(f, 1 << 20))
        out.append(df)
        log(f"B3 {d:%d/%m/%Y} (arquivo do dia): {len(df)} linhas")
    return out


def carrega(fontes, ano_ini, ano_fim):
    partes = []
    for ano in range(ano_ini, ano_fim + 1):
        arq = fontes.cotahist(ano)
        if arq is None:
            aviso(f"sem arquivo da B3 de {ano}")
            continue
        pq = fontes.pasta / f"cot_{ano}.parquet"
        if pq.exists() and pq.stat().st_mtime >= arq.stat().st_mtime:
            partes.append(pd.read_parquet(pq))
            continue
        with zipfile.ZipFile(arq) as z:
            with z.open(z.namelist()[0]) as f:
                df = le_linhas(io.BufferedReader(f, 1 << 20))
        df.to_parquet(pq, index=False)
        partes.append(df)
        log(f"B3 {ano}: {len(df)} linhas")
    if not partes:
        raise SystemExit("nenhum arquivo da B3: " + "; ".join(fontes.falhas[:5]))
    df = pd.concat(partes, ignore_index=True)
    if getattr(fontes, "complementa", False):
        df = pd.concat([df] + diarios(fontes, df.data.max()), ignore_index=True)
    df = df[(df.fechamento > 0) & (df.abertura > 0) & (df.data <= pd.Timestamp(fontes.hoje))]
    return df.sort_values(["ticker", "data"]).drop_duplicates(["ticker", "data"], keep="last").reset_index(drop=True)


def salto_do_mercado(df, razao, mudou):
    """Mediana do salto de abertura, em cada pregão, dos papéis negociados sem evento (volume anterior >= R$ 1 milhão).

    Serve para separar o que é evento societário do que é o mercado inteiro abrindo em queda ou em alta."""
    if "volume" not in df:
        return np.ones(len(df))
    vale = razao.notna() & ~mudou & (df.groupby("ticker", sort=False).volume.shift(1) >= 1e6)
    x = razao.where(vale).groupby(df.data)
    mediana = x.median().where(x.count() >= 10, 1.0)
    return df.data.map(mediana).fillna(1.0).to_numpy()


def ajusta(df):
    """Série de retorno total aproximada, só com o arquivo da B3.

    Quando o papel passa a negociar "ex" (muda o número de distribuição), o salto entre o fechamento anterior
    e a abertura, descontado o salto do mercado no mesmo dia, é efeito do evento e é anulado. Saltos muito
    próximos de uma fração de desdobramento, mesmo sem mudança de distribuição, recebem o mesmo tratamento,
    mas só em dia de abertura normal do mercado. Quedas reais permanecem."""
    df = df.reset_index(drop=True).copy()
    g = df.groupby("ticker", sort=False)
    ant = g.fechamento.shift(1)
    razao = (df.abertura / ant).where(ant > 0)
    mudou = (df.dist != g.dist.shift(1)) & ant.notna()
    mercado = salto_do_mercado(df, razao, mudou)
    r = razao.fillna(1.0).to_numpy()
    inv = np.where(r < 1, 1 / r, r)
    # para baixo a tolerância é curta: apagar um tombo verdadeiro embelezaria os resultados
    distancia = np.abs(inv[:, None] / FRACOES[None, :] - 1).min(axis=1)
    parecido = ((r < 0.55) & (distancia < 0.02)) | ((r > 1.8) & (distancia < 0.06))
    mercado_normal = np.abs(mercado - 1) < 0.03
    desdobro_sem_marca = parecido & mercado_normal & ~mudou.to_numpy() & ant.notna().to_numpy()
    evento = mudou.to_numpy() | desdobro_sem_marca
    do_evento = r / mercado
    passo = pd.Series(np.where(evento, np.log(do_evento), 0.0), index=df.index)
    fator = np.exp(passo.groupby(df.ticker).transform("sum") - passo.groupby(df.ticker).cumsum())
    for c in ("abertura", "maxima", "minima", "fechamento"):
        df["aj_" + c] = df[c] * fator
    df["provento"] = np.where(mudou.to_numpy() & (do_evento < 1) & (do_evento > 0.85), 1 - do_evento, 0.0)
    grande = evento & ((do_evento < 0.7) | (do_evento > 1.4))
    df["desdobro"] = np.exp(pd.Series(np.where(grande, -np.log(do_evento), 0.0), index=df.index).groupby(df.ticker).cumsum())
    df["sem_marca"] = np.where(desdobro_sem_marca, r, np.nan)
    amplo = ~mercado_normal
    log(f"eventos ajustados: {int(evento.sum())}; desdobramentos sem marca: {int(desdobro_sem_marca.sum())}")
    dias = sorted(set(df.data[amplo]))
    log(f"pregões com abertura geral fora do normal: {len(dias)}: " + "; ".join(f"{d:%Y-%m-%d}" for d in dias[:60]))
    log(f"  eventos marcados nesses pregões: {int((amplo & mudou.to_numpy()).sum())}; saltos parecidos com desdobramento mantidos como queda ou alta: {int((amplo & parecido & ~mudou.to_numpy()).sum())}")
    return df


def universo(df, liquidez=None):
    """Acrescenta liq (mediana de 60 pregões do volume), histórico e a marca de universo (uma classe por empresa)."""
    liquidez = liquidez or P["dados"]["liquidez_min_mediana_60"]
    vol = df.pivot(index="data", columns="ticker", values="volume")
    negociou = vol.notna()
    med = vol.fillna(0).rolling(60, min_periods=60).median()
    presenca = negociou.astype(float).rolling(60, min_periods=60).sum()
    hist = negociou.cumsum()
    idx = pd.MultiIndex.from_arrays([df.data, df.ticker])
    for nome, quadro in (("liq", med), ("presenca", presenca), ("historico", hist)):
        s = quadro.stack()
        df[nome] = s.reindex(idx).to_numpy()
    dentro = ((df.liq >= liquidez) & (df.presenca >= 54) & (df.historico >= P["dados"]["historico_min_pregoes"])
              & df.bdi.isin(P["dados"]["bdi_compravel"]))
    df["raiz"] = df.ticker.str[:4]
    melhor = df[dentro].sort_values("liq", ascending=False).drop_duplicates(["data", "raiz"]).index
    df["no_universo"] = False
    df.loc[melhor, "no_universo"] = True
    if "sem_marca" in df:   # conferência: ajustes sem marca da bolsa em papéis líquidos
        x = df[df.sem_marca.notna() & (df.liq >= liquidez)]
        log(f"desdobramentos sem marca em papéis líquidos: {len(x)}: " + "; ".join(
            f"{a.ticker} {a.data:%Y-%m-%d} {a.sem_marca:.3f}" for a in x.head(60).itertuples()))
    return df
