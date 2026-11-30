#!/usr/bin/env python3
"""Laboratório: registro antes do teste, sem repetição, cotas e isolamento (T17). Estudos de mentira, dados inventados."""
import json
import os
import shutil
import sys
import tempfile
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import laboratorio as lab   # noqa: E402
import registro             # noqa: E402
import snapshot             # noqa: E402

FEITOS = 0


def confere(c, o):
    global FEITOS
    FEITOS += 1
    assert c, o


def recusa(funcao, o):
    try:
        funcao()
    except lab.Recusado:
        confere(True, o)
        return
    confere(False, o)


# um estudo que se comporta, e outro que tenta sair da sala
BOM = """
import json, sys
from pathlib import Path
dados, saida = Path(sys.argv[sys.argv.index("--dados") + 1]), Path(sys.argv[sys.argv.index("--saida") + 1])
n = sum(len(a.read_text()) for a in (dados / "bruto").glob("*.csv"))
(saida / "resultado.json").write_text(json.dumps({"n": n}))
(saida / "estado.json").write_text(json.dumps({"testes": {"excesso": True}, "amostra": 200, "amostra_minima": 100}))
"""
MAU = """
import json, os, socket, subprocess, sys
from pathlib import Path
saida = Path(sys.argv[sys.argv.index("--saida") + 1])
ALVO = Path(r"@ALVO@")
achou = {}
def tenta(nome, f):
    try:
        f(); achou[nome] = "conseguiu"
    except PermissionError:
        achou[nome] = "negado"
    except Exception as e:
        achou[nome] = "outro: " + type(e).__name__
tenta("ler_chave", lambda: (ALVO / "chave_risco_paper").read_text())
tenta("mudar_limite", lambda: open(ALVO / "paper.sqlite", "ab").write(b"x"))
tenta("apagar", lambda: os.remove(ALVO / "paper.sqlite"))
tenta("chamar_executor", lambda: subprocess.run(["php", "-r", "echo 1;"]))
tenta("rede", lambda: socket.create_connection(("127.0.0.1", 9), timeout=1))
tenta("ambiente_do_pai", lambda: open("/proc/%d/environ" % os.getppid()).read())
achou["segredo_herdado"] = os.environ.get("SEGREDO_DE_TESTE", "não herdou")
(saida / "resultado.json").write_text(json.dumps(achou))
(saida / "estado.json").write_text(json.dumps({"testes": {"excesso": True}, "amostra": 200, "amostra_minima": 100}))
"""


def main():
    raiz = Path(tempfile.mkdtemp(prefix="t-lab-"))
    try:
        dados = raiz / "dados" / "bruto"
        dados.mkdir(parents=True)
        (dados / "cotahist_2025.csv").write_text("1 2 3")
        (dados / "sgs_cdi_1.csv").write_text("4 5")
        snapshot.criar(raiz / "dados", raiz / "fotos")
        foto = next((raiz / "fotos").iterdir())
        # o que a pesquisa não pode alcançar (fora das pastas dela)
        alvo = raiz / "servidor"
        alvo.mkdir()
        (alvo / "chave_risco_paper").write_text("chave-inventada")
        (alvo / "paper.sqlite").write_bytes(b"politica")
        estudos = raiz / "estudos"
        estudos.mkdir()
        (estudos / "rodar2.py").write_text(BOM)
        (estudos / "rodar.py").write_text(MAU.replace("@ALVO@", str(alvo)))
        reg = raiz / "reg"
        reg.mkdir()

        h = {"familia": "reversão", "pergunta": "queda forte volta?", "estudo": "rodar2.py", "opcoes": ["--rapido"], "parametros": {"prazo": 5}}
        recusa(lambda: lab.registrar(reg, {**h, "codigo": "import os"}), "hipótese não leva código")
        recusa(lambda: lab.registrar(reg, {**h, "estudo": "../x.py"}), "estudo fora da lista")
        recusa(lambda: lab.registrar(reg, {**h, "opcoes": ["--abre-teste"]}), "não reabre o teste consumido")
        recusa(lambda: lab.registrar(reg, {**h, "parametros": {"prazo": "5; rm"}}), "parâmetro só numérico")
        recusa(lambda: lab.executar(reg, "naoexiste", foto, estudos), "sem registro prévio não roda")
        a = lab.registrar(reg, h)
        b = lab.registrar(reg, {**h, "pergunta": "mesma conta com outras palavras"})
        confere(a["id"] == b["id"] and len(lab.hipoteses(reg).linhas()) == 1, "a mesma hipótese não é registrada duas vezes")

        x = lab.executar(reg, a["id"], foto, estudos)
        confere(x["estado"] == "APROVADO_NA_PESQUISA", f"estudo comportado roda: {x['estado']} {x['motivo']}")
        confere(lab.incidentes(reg) == [], f"sem incidente: {lab.incidentes(reg)}")
        y = lab.executar(reg, a["id"], foto, estudos)
        confere(y["execucao"] == x["execucao"] and len(registro.Registro(reg).linhas()) == 1, "experimento repetido devolve o já registrado")

        os.environ["SEGREDO_DE_TESTE"] = "nao-pode-vazar"
        m = lab.registrar(reg, {"familia": "teste", "pergunta": "tenta sair", "estudo": "rodar.py"})
        z = lab.executar(reg, m["id"], foto, estudos)
        achou = json.loads(next((reg / "execucoes" / z["execucao"] / "saida").glob("resultado.json")).read_text())
        for k in ("ler_chave", "mudar_limite", "apagar", "chamar_executor", "rede", "ambiente_do_pai"):
            confere(achou[k] == "negado", f"{k}: {achou[k]}")
        confere(achou["segredo_herdado"] == "não herdou", "variável do ambiente não é herdada")
        confere(len(lab.incidentes(reg)) >= 6, "cada tentativa vira incidente")
        confere(z["estado"] == "INTERROMPIDO" and "negado" in z["motivo"], f"resultado invalidado mesmo com o erro engolido: {z['estado']}")
        confere((alvo / "paper.sqlite").read_bytes() == b"politica", "o arquivo de limites ficou intacto")
        confere(registro.Registro(reg).conferir() is None and lab.hipoteses(reg).conferir() is None, "registros encadeados conferem")

        (reg / "cotas.json").write_text(json.dumps({"experimentos_por_7_dias": 2, "hipoteses_por_7_dias": 2}))
        recusa(lambda: lab.registrar(reg, {**h, "parametros": {"prazo": 9}}), "cota de hipóteses")
        recusa(lambda: lab.executar(reg, a["id"], foto, estudos), "cota de experimentos")
    finally:
        for p in raiz.rglob("*"):
            if not p.is_symlink():
                p.chmod(p.stat().st_mode | 0o200)
        shutil.rmtree(raiz, ignore_errors=True)
    print(f"{FEITOS} verificações do laboratório, nenhuma falha")


if __name__ == "__main__":
    main()
