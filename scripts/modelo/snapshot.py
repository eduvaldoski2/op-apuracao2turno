"""Fotografia imutável dos dados de um experimento, com manifesto SHA-256.

Um experimento só roda sobre uma fotografia conferida. Se um arquivo mudar, sumir ou aparecer, nada roda.

Uso:
  python3 snapshot.py criar    --dados DIR --destino DIR [--politica ARQ.json]
  python3 snapshot.py verificar FOTO
  python3 snapshot.py comparar  FOTO_A FOTO_B
"""
import argparse
import datetime as dt
import hashlib
import json
import platform
import shutil
import subprocess
import sys
from pathlib import Path

AQUI = Path(__file__).resolve().parent
VERSAO = 1
# fontes sem as quais um experimento é adiado (nomes de arquivo por prefixo); reservas só valem se listadas
POLITICA_PADRAO = {"obrigatorias": ["cotahist_", "sgs_cdi_"], "reservas_permitidas": []}


class Divergente(RuntimeError):
    """O que está no disco não é o que o manifesto registrou."""


def resumo(caminho):
    h = hashlib.sha256()
    with open(caminho, "rb") as f:
        for bloco in iter(lambda: f.read(1 << 20), b""):
            h.update(bloco)
    return h.hexdigest()


def canonico(objeto):
    return json.dumps(objeto, ensure_ascii=False, sort_keys=True, separators=(",", ":"))


def identidade(arquivos):
    """Identifica o conteúdo: só nomes e resumos (não datas nem caminhos)."""
    return hashlib.sha256(canonico({n: a["sha256"] for n, a in arquivos.items()}).encode()).hexdigest()


def _brutos(pasta):
    return sorted(a for a in Path(pasta, "bruto").iterdir() if a.is_file() and a.suffix != ".tmp" and a.name != "origens.json"
                  and not a.name.startswith("CONGELADO"))


def _commit():
    try:
        return subprocess.run(["git", "-C", str(AQUI), "rev-parse", "HEAD"], capture_output=True, text=True, check=True).stdout.strip()
    except (OSError, subprocess.CalledProcessError):
        return None


def _ambiente():
    req = AQUI / "requirements.txt"
    return {"python": platform.python_version(), "dependencias_fixadas": req.read_text().split() if req.exists() else []}


def avalia_fontes(nomes, relato, politica):
    """Devolve os motivos que impedem usar a fotografia (lista vazia: pode)."""
    motivos = [f"fonte obrigatória ausente: {p}" for p in politica["obrigatorias"] if not any(n.startswith(p) for n in nomes)]
    for r in relato.get("reservas", []):
        if r not in politica["reservas_permitidas"]:
            motivos.append(f"usada fonte reserva não registrada na política: {r}")
    return motivos


def criar(dados, destino, politica=None):
    """Copia os arquivos brutos para destino/<identidade>/ e grava o manifesto. Nunca sobrescreve."""
    politica = politica or POLITICA_PADRAO
    brutos = _brutos(dados)
    if not brutos:
        raise ValueError("não há arquivos brutos para fotografar")
    arq_relato = Path(dados, "bruto", "origens.json")
    relato = json.loads(arq_relato.read_text()) if arq_relato.exists() else {}
    origens = relato.get("origens", {})
    arquivos = {}
    for a in brutos:
        o = origens.get(a.name, {})
        arquivos[a.name] = {"sha256": resumo(a), "bytes": a.stat().st_size, "url": o.get("url"),
                            "baixado_em": o.get("baixado_em") or dt.datetime.fromtimestamp(a.stat().st_mtime, dt.timezone.utc).isoformat(timespec="seconds")}
    ident = identidade(arquivos)
    foto = Path(destino, ident[:16])
    if foto.exists():
        verificar(foto)                      # mesma identidade: precisa continuar íntegra
        return foto
    tmp = foto.with_name(foto.name + ".parcial")
    shutil.rmtree(tmp, ignore_errors=True)
    (tmp / "bruto").mkdir(parents=True)
    for a in brutos:
        shutil.copyfile(a, tmp / "bruto" / a.name)
    motivos = avalia_fontes(list(arquivos), relato, politica)
    manifesto = {"versao": VERSAO, "identidade": ident, "criado_em": dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds"),
                 "commit": _commit(), "ambiente": _ambiente(), "politica": politica, "falhas": relato.get("falhas", []),
                 "reservas": relato.get("reservas", []), "apto": not motivos, "motivos": motivos, "arquivos": arquivos}
    (tmp / "manifesto.json").write_text(json.dumps(manifesto, ensure_ascii=False, indent=1), encoding="utf-8")
    (tmp / "manifesto.sha256").write_text(resumo(tmp / "manifesto.json") + "\n")
    for a in tmp.rglob("*"):
        if a.is_file():
            a.chmod(0o444)
    tmp.rename(foto)
    verificar(foto)
    return foto


def manifesto(foto):
    foto = Path(foto)
    arq, soma = foto / "manifesto.json", foto / "manifesto.sha256"
    if not arq.exists() or not soma.exists():
        raise Divergente(f"fotografia sem manifesto: {foto}")
    if resumo(arq) != soma.read_text().strip():
        raise Divergente("o manifesto foi alterado")
    return json.loads(arq.read_text(encoding="utf-8"))


def diferencas(arquivos, pasta_bruto, ignorar=()):
    """O que há de diferente entre a lista do manifesto e a pasta."""
    no_disco = {a.name: a for a in Path(pasta_bruto).iterdir() if a.is_file() and a.name != "origens.json" and not a.name.startswith(tuple(ignorar) or "\0")}
    d = [f"sumiu: {n}" for n in arquivos if n not in no_disco]
    d += [f"apareceu: {n}" for n in no_disco if n not in arquivos]
    d += [f"mudou: {n}" for n, a in arquivos.items() if n in no_disco and resumo(no_disco[n]) != a["sha256"]]
    return sorted(d)


def verificar(foto):
    m = manifesto(foto)
    d = diferencas(m["arquivos"], Path(foto, "bruto"))
    if identidade(m["arquivos"]) != m["identidade"]:
        d.append("a identidade não corresponde à lista de arquivos")
    if d:
        raise Divergente("; ".join(d[:10]))
    return m


def montar(foto, trabalho):
    """Copia a fotografia conferida para uma pasta de trabalho nova (sem nenhum arquivo derivado de antes)."""
    m = verificar(foto)
    trabalho = Path(trabalho)
    if trabalho.exists() and any(trabalho.iterdir()):
        raise ValueError("a pasta de trabalho precisa estar vazia")
    (trabalho / "bruto").mkdir(parents=True, exist_ok=True)
    for n in m["arquivos"]:
        shutil.copyfile(Path(foto, "bruto", n), trabalho / "bruto" / n)
    return m


def comparar(a, b):
    x, y = verificar(a)["arquivos"], verificar(b)["arquivos"]
    d = [f"só em A: {n}" for n in x if n not in y] + [f"só em B: {n}" for n in y if n not in x]
    d += [f"conteúdo diferente: {n}" for n in x if n in y and x[n]["sha256"] != y[n]["sha256"]]
    return sorted(d)


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = ap.add_subparsers(dest="cmd", required=True)
    c = sub.add_parser("criar")
    c.add_argument("--dados", required=True)
    c.add_argument("--destino", required=True)
    c.add_argument("--politica")
    sub.add_parser("verificar").add_argument("foto")
    d = sub.add_parser("comparar")
    d.add_argument("a")
    d.add_argument("b")
    a = ap.parse_args(argv)
    try:
        if a.cmd == "criar":
            foto = criar(a.dados, a.destino, json.loads(Path(a.politica).read_text()) if a.politica else None)
            m = manifesto(foto)
            print(foto, "apta" if m["apto"] else "NÃO APTA: " + "; ".join(m["motivos"]))
        elif a.cmd == "verificar":
            m = verificar(a.foto)
            print(f"confere: {len(m['arquivos'])} arquivos, identidade {m['identidade'][:16]}")
        else:
            dif = comparar(a.a, a.b)
            print("\n".join(dif) if dif else "iguais")
            return 1 if dif else 0
    except Divergente as e:
        print("DIVERGENTE:", e, file=sys.stderr)
        return 2
    return 0


if __name__ == "__main__":
    sys.exit(main())
