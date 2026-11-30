"""Laboratório de hipóteses: registra antes de testar, não repete, respeita cotas, roda isolado e guarda o motivo de cada parada.

Uma hipótese é uma descrição em dados (qual estudo, com quais números): não leva código. O laboratório não aprova nada
para operar: o máximo que sai daqui é "aprovado na pesquisa". Admitir na carteira C e promover para a B são atos do dono,
feitos no painel.

Uso:
  python3 laboratorio.py registrar --registro DIR --hipotese ARQ.json
  python3 laboratorio.py executar  --registro DIR --id H --foto DIR
  python3 laboratorio.py listar    --registro DIR
"""
import argparse
import datetime as dt
import hashlib
import json
import sys
import tempfile
from pathlib import Path

import registro
import snapshot

AQUI = Path(__file__).resolve().parent
# estudos que podem ser rodados e as opções aceitas em cada um
ESTUDOS = {"rodar2.py": ("--rapido",), "rodar.py": ("--rapido",), "conjuntura.py": ()}
CAMPOS = ("familia", "pergunta", "estudo", "opcoes", "parametros", "semente")
# limites de uso da pesquisa. Ficam na pasta do registro, fora do alcance do programa que está sendo testado.
COTAS_PADRAO = {"experimentos_por_7_dias": 20, "hipoteses_por_7_dias": 10, "tempo_max_s": 3 * 3600, "cpu_s": 4 * 3600, "disco_mb": 2000}


class Recusado(RuntimeError):
    pass


def cotas(pasta):
    a = Path(pasta, "cotas.json")
    return {**COTAS_PADRAO, **(json.loads(a.read_text()) if a.exists() else {})}


def hipoteses(pasta):
    return registro.Registro(Path(pasta) / "hipoteses")


def valida(h):
    extra = sorted(set(h) - set(CAMPOS))
    if extra:
        raise Recusado("campos não permitidos na hipótese: " + ", ".join(extra))
    if not str(h.get("familia", "")).strip() or not str(h.get("pergunta", "")).strip():
        raise Recusado("a hipótese precisa de família e pergunta")
    if h.get("estudo") not in ESTUDOS:
        raise Recusado("estudo desconhecido")
    if set(h.get("opcoes", [])) - set(ESTUDOS[h["estudo"]]):
        raise Recusado("opção não permitida para este estudo")
    if any(not isinstance(v, (int, float)) or isinstance(v, bool) for v in h.get("parametros", {}).values()):
        raise Recusado("parâmetros precisam ser números")
    return {k: h.get(k, [] if k == "opcoes" else {} if k == "parametros" else 0) for k in CAMPOS}


def identidade(h):
    # o texto da pergunta não conta: a mesma conta escrita de outro jeito é a mesma hipótese
    return hashlib.sha256(snapshot.canonico({k: h[k] for k in ("familia", "estudo", "opcoes", "parametros", "semente")}).encode()).hexdigest()[:16]


def _recentes(linhas, campo, dias=7):
    corte = (dt.datetime.now(dt.timezone.utc) - dt.timedelta(days=dias)).isoformat()
    return sum(1 for x in linhas if x.get(campo, "") >= corte)


def registrar(pasta, h):
    h = valida(h)
    reg = hipoteses(pasta)
    if reg.conferir() is not None:
        raise Recusado("o registro de hipóteses não confere")
    i = identidade(h)
    ja = next((x for x in reg.linhas() if x["id"] == i), None)
    if ja:
        return ja
    if _recentes(reg.linhas(), "registrada") >= cotas(pasta)["hipoteses_por_7_dias"]:
        raise Recusado("cota de hipóteses da semana esgotada")
    return reg.acrescenta({**h, "id": i, "registrada": registro.agora()})


def incidentes(pasta):
    a = Path(pasta, "incidentes.jsonl")
    return [json.loads(x) for x in a.read_text(encoding="utf-8").splitlines()] if a.exists() else []


def executar(pasta, ident, foto, estudos=AQUI):
    h = next((x for x in hipoteses(pasta).linhas() if x["id"] == ident), None)
    if h is None:
        raise Recusado("hipótese não registrada: registre antes de testar")
    c = cotas(pasta)
    if _recentes(registro.Registro(pasta).linhas(), "inicio") >= c["experimentos_por_7_dias"]:
        raise Recusado("cota de experimentos da semana esgotada")
    antes = len(incidentes(pasta))
    # a pasta de trabalho de cada execução é criada pelo registro; o isolamento recebe os dois lugares como únicos acessíveis
    comando = [sys.executable, str(AQUI / "isolamento.py"), "--incidentes", str(Path(pasta).resolve() / "incidentes.jsonl"),
               "--cpu", str(c["cpu_s"]), "--disco-mb", str(c["disco_mb"]), "--gravar", "{dados}", "--gravar", "{saida}", "--",
               str(Path(estudos) / h["estudo"]), "--dados", "{dados}", "--saida", "{saida}", "--offline", *h["opcoes"]]
    x = registro.executar(foto, pasta, f"{ident}: {h['pergunta']}", comando, h["semente"], {k: str(v) for k, v in h["parametros"].items()}, tempo_max=c["tempo_max_s"])
    novos = incidentes(pasta)[antes:]
    if novos and x["estado"] != "INTERROMPIDO":
        # o estudo pode ter engolido o erro: qualquer incidente invalida o resultado
        x = registro.Registro(pasta).acrescenta({**{k: v for k, v in x.items() if k not in ("resumo", "anterior")}, "estado": "INTERROMPIDO",
                                                 "motivo": f"{len(novos)} tentativa(s) de acesso negado", "fim": registro.agora()})
    return x


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = ap.add_subparsers(dest="cmd", required=True)
    for nome in ("registrar", "executar", "listar"):
        s = sub.add_parser(nome)
        s.add_argument("--registro", required=True)
        if nome == "registrar":
            s.add_argument("--hipotese", required=True)
        if nome == "executar":
            s.add_argument("--id", required=True)
            s.add_argument("--foto", required=True)
    a = ap.parse_args(argv)
    try:
        if a.cmd == "registrar":
            x = registrar(a.registro, json.loads(Path(a.hipotese).read_text(encoding="utf-8")))
            print(x["id"], x["registrada"])
        elif a.cmd == "executar":
            x = executar(a.registro, a.id, a.foto)
            print(x["execucao"], x["estado"], x["motivo"])
            return 0 if x["estado"] not in ("INTERROMPIDO", "ADIADO") else 1
        else:
            runs = registro.Registro(a.registro).linhas()
            for h in hipoteses(a.registro).linhas():
                u = [x for x in runs if x["hipotese"].startswith(h["id"] + ":")]
                print(h["id"], h["familia"], u[-1]["estado"] if u else "sem execução", h["pergunta"])
            print(len(incidentes(a.registro)), "incidente(s)")
    except Recusado as e:
        print("recusado:", e)
        return 2
    return 0


if __name__ == "__main__":
    sys.exit(main())
