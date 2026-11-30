"""Registro de todos os experimentos (aprovados, reprovados, inconclusivos e interrompidos) e execução reproduzível.

Cada execução roda sobre uma cópia nova de uma fotografia conferida (snapshot.py), guarda o log e as saídas numa
pasta própria que não é reescrita, e acrescenta uma linha ao registro. Cada linha leva o resumo da anterior.
Aprovação em pesquisa NÃO autoriza operação nenhuma: promover uma versão é ato separado, feito por uma pessoa.

Uso:
  python3 registro.py executar  --foto DIR --registro DIR --hipotese TXT [--semente N] [--param k=v ...] -- comando {dados} {saida}
  python3 registro.py reproduzir --registro DIR --execucao ID
  python3 registro.py conferir  --registro DIR
"""
import argparse
import datetime as dt
import hashlib
import json
import os
import shutil
import subprocess
import sys
import tempfile
from pathlib import Path

import snapshot

ESTADOS = ("APROVADO_NA_PESQUISA", "REPROVADO", "INCONCLUSIVO", "INTERROMPIDO", "ADIADO")
# o período de 2023 a 27/11/2026 já foi usado como teste final; não pode voltar a servir de confirmação
PROIBIDOS = ("--abre-teste",)
# campos que mudam sozinhos entre duas execuções iguais
VOLATEIS = ("gerado", "dados_congelados_antes", "duracao", "tempo")


def agora():
    return dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds")


def sem_volateis(o):
    if isinstance(o, dict):
        return {k: sem_volateis(v) for k, v in o.items() if k not in VOLATEIS}
    if isinstance(o, list):
        return [sem_volateis(v) for v in o]
    return o


def resumo_saida(pasta):
    """Um resumo do que a execução produziu: JSON sem campos voláteis; os demais arquivos .json/.csv byte a byte."""
    partes = {}
    for a in sorted(Path(pasta).rglob("*")):
        if not a.is_file() or a.suffix not in (".json", ".csv"):
            continue
        if a.suffix == ".json":
            dado = snapshot.canonico(sem_volateis(json.loads(a.read_text(encoding="utf-8")))).encode()
        else:
            dado = a.read_bytes()
        partes[str(a.relative_to(pasta))] = hashlib.sha256(dado).hexdigest()
    return hashlib.sha256(snapshot.canonico(partes).encode()).hexdigest(), partes


class Registro:
    def __init__(self, pasta):
        self.pasta = Path(pasta)
        self.pasta.mkdir(parents=True, exist_ok=True)
        self.arquivo = self.pasta / "experimentos.jsonl"

    def linhas(self):
        if not self.arquivo.exists():
            return []
        return [json.loads(x) for x in self.arquivo.read_text(encoding="utf-8").splitlines() if x.strip()]

    def acrescenta(self, dados):
        ant = self.linhas()
        dados = {**dados, "anterior": ant[-1]["resumo"] if ant else ""}
        dados["resumo"] = hashlib.sha256(snapshot.canonico(dados).encode()).hexdigest()
        with open(self.arquivo, "a", encoding="utf-8") as f:
            f.write(snapshot.canonico(dados) + "\n")
            f.flush()
            os.fsync(f.fileno())
        return dados

    def conferir(self):
        """Número (a partir de 1) da primeira linha que não confere, ou None."""
        ant = ""
        for n, x in enumerate(self.linhas(), 1):
            sem = {k: v for k, v in x.items() if k != "resumo"}
            if x.get("anterior") != ant or hashlib.sha256(snapshot.canonico(sem).encode()).hexdigest() != x.get("resumo"):
                return n
            ant = x["resumo"]
        return None


def estado_do_resultado(saida):
    """Lê saida/estado.json: {"testes": {nome: true/false}, "amostra": n, "amostra_minima": m}. Sem isso, é inconclusivo."""
    a = Path(saida, "estado.json")
    if not a.exists():
        return "INCONCLUSIVO", "a execução não informou os testes"
    e = json.loads(a.read_text(encoding="utf-8"))
    testes, n, minimo = e.get("testes") or {}, e.get("amostra"), e.get("amostra_minima")
    if not testes or n is None or minimo is None:
        return "INCONCLUSIVO", "faltam testes ou o tamanho da amostra"
    if n < minimo:
        return "INCONCLUSIVO", f"amostra de {n}, mínimo registrado {minimo}"
    falhas = [k for k, v in testes.items() if v is not True]
    return ("REPROVADO", "falhou em: " + "; ".join(falhas)) if falhas else ("APROVADO_NA_PESQUISA", "passou em todos os testes registrados")


def executar(foto, registro, hipotese, comando, semente=0, parametros=None, repetir=False, tempo_max=6 * 3600):
    reg = Registro(registro)
    if reg.conferir() is not None:
        raise RuntimeError("o registro de experimentos não confere; nada será acrescentado antes de investigar")
    if any(p in comando for p in PROIBIDOS):
        raise ValueError("este comando reabriria o teste final já consumido; registre um novo período prospectivo")
    m = snapshot.verificar(foto)
    parametros = parametros or {}
    chave = hashlib.sha256(snapshot.canonico({"foto": m["identidade"], "comando": comando, "semente": semente, "parametros": parametros,
                                              "commit": snapshot._commit()}).encode()).hexdigest()
    if not repetir:
        for x in reg.linhas():
            if x["chave"] == chave and x["estado"] != "INTERROMPIDO":
                return x                      # experimento repetido: devolve o que já foi registrado
    base = {"chave": chave, "inicio": agora(), "hipotese": hipotese, "foto": m["identidade"], "foto_pasta": str(Path(foto).resolve()),
            "commit": snapshot._commit(), "ambiente": m["ambiente"], "comando": comando, "semente": semente, "parametros": parametros}
    execucao = f"{dt.datetime.now(dt.timezone.utc):%Y%m%dT%H%M%S%f}-{chave[:8]}"
    base["execucao"] = execucao
    if not m["apto"]:
        return reg.acrescenta({**base, "estado": "ADIADO", "motivo": "; ".join(m["motivos"]), "saida": None, "fim": agora()})
    pasta = reg.pasta / "execucoes" / execucao
    saida = pasta / "saida"
    saida.mkdir(parents=True)
    trabalho = Path(tempfile.mkdtemp(prefix="exp-"))
    try:
        snapshot.montar(foto, trabalho / "dados")
        argv = [c.replace("{dados}", str(trabalho / "dados")).replace("{saida}", str(saida)) for c in comando]
        ambiente = {**os.environ, "PYTHONHASHSEED": str(semente), "SEMENTE": str(semente), "PARAMETROS": snapshot.canonico(parametros)}
        with open(pasta / "log.txt", "w", encoding="utf-8") as log:
            try:
                codigo = subprocess.run(argv, stdout=log, stderr=subprocess.STDOUT, env=ambiente, timeout=tempo_max, check=False).returncode
            except subprocess.TimeoutExpired:
                codigo = -1
                log.write("\ninterrompido: tempo máximo\n")
        # os dados de entrada não podem ter mudado durante a execução
        # (CONGELADO* é só um marcador que o estudo cria, não é dado de entrada)
        mudou = snapshot.diferencas(m["arquivos"], trabalho / "dados" / "bruto", ignorar=("CONGELADO",))
        snapshot.verificar(foto)
        if codigo != 0:
            estado, motivo, soma, partes = "INTERROMPIDO", f"o comando terminou com código {codigo}", None, {}
        elif mudou:
            estado, motivo, soma, partes = "INTERROMPIDO", "os dados de entrada mudaram durante a execução: " + "; ".join(mudou[:5]), None, {}
        else:
            estado, motivo = estado_do_resultado(saida)
            soma, partes = resumo_saida(saida)
        for a in pasta.rglob("*"):
            if a.is_file():
                a.chmod(0o444)
        return reg.acrescenta({**base, "estado": estado, "motivo": motivo, "saida": soma, "arquivos_saida": partes, "fim": agora()})
    finally:
        shutil.rmtree(trabalho, ignore_errors=True)


def reproduzir(registro, execucao):
    """Roda de novo com a mesma fotografia, comando, semente e parâmetros. Devolve (igual?, linha nova)."""
    reg = Registro(registro)
    antiga = next((x for x in reg.linhas() if x["execucao"] == execucao), None)
    if antiga is None or not antiga.get("saida"):
        raise ValueError("execução inexistente ou sem saída para comparar")
    nova = executar(antiga["foto_pasta"], registro, "reprodução de " + execucao, antiga["comando"], antiga["semente"], antiga["parametros"], repetir=True)
    return nova.get("saida") == antiga["saida"], nova


def main(argv=None):
    argv = list(sys.argv[1:] if argv is None else argv)
    comando = []
    if "--" in argv:
        i = argv.index("--")
        argv, comando = argv[:i], argv[i + 1:]
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = ap.add_subparsers(dest="cmd", required=True)
    e = sub.add_parser("executar")
    e.add_argument("--foto", required=True)
    e.add_argument("--registro", required=True)
    e.add_argument("--hipotese", required=True)
    e.add_argument("--semente", type=int, default=0)
    e.add_argument("--param", action="append", default=[])
    r = sub.add_parser("reproduzir")
    r.add_argument("--registro", required=True)
    r.add_argument("--execucao", required=True)
    sub.add_parser("conferir").add_argument("--registro", required=True)
    a = ap.parse_args(argv)
    if a.cmd == "executar":
        x = executar(a.foto, a.registro, a.hipotese, comando, a.semente, dict(p.split("=", 1) for p in a.param))
        print(x["execucao"], x["estado"], x["motivo"])
        return 0 if x["estado"] not in ("INTERROMPIDO", "ADIADO") else 1
    if a.cmd == "reproduzir":
        igual, x = reproduzir(a.registro, a.execucao)
        print("igual" if igual else "DIVERGENTE", x["execucao"])
        return 0 if igual else 2
    ruim = Registro(a.registro).conferir()
    print("confere" if ruim is None else f"NÃO confere a partir da linha {ruim}")
    return 0 if ruim is None else 2


if __name__ == "__main__":
    sys.exit(main())
