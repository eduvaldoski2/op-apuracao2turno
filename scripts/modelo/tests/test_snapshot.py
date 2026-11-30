#!/usr/bin/env python3
"""Fotografia dos dados e registro de experimentos: mesma foto e semente repetem o resultado; qualquer divergência bloqueia."""
import json
import os
import shutil
import stat
import sys
import tempfile
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import registro   # noqa: E402
import snapshot   # noqa: E402

FEITOS = 0


def confere(c, o):
    global FEITOS
    FEITOS += 1
    assert c, o


def recusa(funcao, tipo, o):
    try:
        funcao()
    except tipo:
        confere(True, o)
        return
    confere(False, o)


def escreve(arq, texto):
    if arq.exists():
        arq.chmod(arq.stat().st_mode | stat.S_IWUSR)
    arq.write_text(texto)


# um "estudo" de mentira que lê os dados e usa a semente
ESTUDO = """
import json, os, random, sys
from pathlib import Path
dados, saida = Path(sys.argv[1]), Path(sys.argv[2])
nums = [float(x) for a in sorted((dados / "bruto").glob("*.csv")) for x in a.read_text().split()]
r = random.Random(int(os.environ["SEMENTE"]))
if len(sys.argv) > 3 and sys.argv[3] == "suja":
    next((dados / "bruto").glob("*.csv")).write_text("1")
if len(sys.argv) > 3 and sys.argv[3] == "quebra":
    sys.exit(3)
(saida / "resultado.json").write_text(json.dumps({"media": sum(r.choice(nums) for _ in range(200)) / 200, "gerado": str(os.getpid())}))
amostra = int(sys.argv[4]) if len(sys.argv) > 4 else 200
(saida / "estado.json").write_text(json.dumps({"testes": {"excesso": False, "queda": True}, "amostra": amostra, "amostra_minima": 100}))
print("pronto")
"""


def main():
    raiz = Path(tempfile.mkdtemp(prefix="t-foto-"))
    try:
        dados = raiz / "dados" / "bruto"
        dados.mkdir(parents=True)
        (dados / "cotahist_2020.csv").write_text("1 2 3 4 5")
        (dados / "sgs_cdi_0.csv").write_text("6 7 8")
        (raiz / "estudo.py").write_text(ESTUDO)
        cmd = [sys.executable, str(raiz / "estudo.py"), "{dados}", "{saida}"]

        foto = snapshot.criar(raiz / "dados", raiz / "fotos")
        m = snapshot.verificar(foto)
        confere(m["apto"] and len(m["arquivos"]) == 2, "foto apta com dois arquivos")
        confere(snapshot.criar(raiz / "dados", raiz / "fotos") == foto, "mesmo conteúdo, mesma foto")

        reg = raiz / "reg"
        a = registro.executar(foto, reg, "h1", cmd, semente=7)
        confere(a["estado"] == "REPROVADO" and "excesso" in a["motivo"], "estado reprovado e motivo")
        confere(registro.executar(foto, reg, "h1", cmd, semente=7)["execucao"] == a["execucao"], "experimento repetido não roda de novo")
        igual, b = registro.reproduzir(reg, a["execucao"])
        confere(igual and b["execucao"] != a["execucao"], "mesma foto e semente reproduzem a saída (ignorando o horário)")
        c = registro.executar(foto, reg, "h2", cmd, semente=8)
        confere(c["saida"] != a["saida"], "semente diferente dá outra saída")
        confere((reg / "execucoes" / a["execucao"] / "log.txt").read_text().strip() == "pronto", "log guardado por execução")
        confere(registro.executar(foto, reg, "h3", cmd + ["nada", "10"], semente=7)["estado"] == "INCONCLUSIVO", "amostra pequena é inconclusiva")
        confere(registro.executar(foto, reg, "h4", cmd + ["suja"], semente=7)["estado"] == "INTERROMPIDO", "dados alterados durante a execução")
        confere(registro.executar(foto, reg, "h5", cmd + ["quebra"], semente=7)["estado"] == "INTERROMPIDO", "falha também fica registrada")
        recusa(lambda: registro.executar(foto, reg, "h6", cmd + ["--abre-teste"]), ValueError, "teste final não é reaberto")
        confere(len(registro.Registro(reg).linhas()) == 6, "todas as tentativas registradas")
        confere(registro.Registro(reg).conferir() is None, "registro íntegro")

        # T09: a fonte muda depois do manifesto fechado
        outra = raiz / "foto-copia"
        shutil.copytree(foto, outra)
        escreve(outra / "bruto" / "cotahist_2020.csv", "1 2 3 4 6")
        recusa(lambda: snapshot.verificar(outra), snapshot.Divergente, "um byte mudado")
        recusa(lambda: registro.executar(outra, reg, "h7", cmd), snapshot.Divergente, "experimento não roda sobre foto divergente")
        escreve(outra / "bruto" / "cotahist_2020.csv", "1 2 3 4 5")
        (outra / "bruto" / "a_mais.csv").write_text("9")
        recusa(lambda: snapshot.verificar(outra), snapshot.Divergente, "arquivo a mais")
        (outra / "bruto" / "a_mais.csv").unlink()
        escreve(outra / "bruto" / "sgs_cdi_0.csv", "6 7 8")
        (outra / "bruto" / "sgs_cdi_0.csv").unlink()
        recusa(lambda: snapshot.verificar(outra), snapshot.Divergente, "arquivo sumido")
        escreve(outra / "manifesto.json", (outra / "manifesto.json").read_text().replace('"apto": true', '"apto": false'))
        recusa(lambda: snapshot.manifesto(outra), snapshot.Divergente, "manifesto alterado")

        # a mesma fonte com conteúdo novo gera outra foto, e a comparação mostra a diferença
        (dados / "sgs_cdi_0.csv").write_text("6 7 9")
        nova = snapshot.criar(raiz / "dados", raiz / "fotos")
        confere(nova != foto and snapshot.comparar(foto, nova) == ["conteúdo diferente: sgs_cdi_0.csv"], "comparação de manifestos")

        # falha de fonte obrigatória ou reserva não prevista: o experimento é adiado
        (dados / "origens.json").write_text(json.dumps({"reservas": ["fred:brent->yahoo"], "falhas": ["x"], "origens": {}}))
        (dados / "extra.csv").write_text("1")
        adiada = snapshot.criar(raiz / "dados", raiz / "fotos")
        confere(not snapshot.manifesto(adiada)["apto"], "reserva não registrada torna a foto não apta")
        confere(registro.executar(adiada, reg, "h8", cmd)["estado"] == "ADIADO", "experimento adiado")

        # adulteração do registro é percebida e impede novas linhas
        linhas = (reg / "experimentos.jsonl").read_text().splitlines()
        linhas[1] = linhas[1].replace("REPROVADO", "APROVADO_NA_PESQUISA")
        (reg / "experimentos.jsonl").write_text("\n".join(linhas) + "\n")
        confere(registro.Registro(reg).conferir() == 2, "linha adulterada")
        recusa(lambda: registro.executar(foto, reg, "h9", cmd, semente=1), RuntimeError, "registro adulterado bloqueia")
        print(f"{FEITOS} verificações, nenhuma falha")
    finally:
        for a in raiz.rglob("*"):
            if a.is_file():
                os.chmod(a, 0o600)
        shutil.rmtree(raiz, ignore_errors=True)


if __name__ == "__main__":
    main()
