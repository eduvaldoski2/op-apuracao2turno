"""Compara os números de duas saídas JSON, ignorando horários. Uso: python3 comparar_resultados.py A.json B.json [--tolerancia X] [--so chave ...]

Sai 0 se igual dentro da tolerância, 1 se diferente."""
import argparse
import json
import math
import sys
from pathlib import Path

IGNORAR = ("gerado", "dados_congelados_antes", "duracao", "tempo")


def diferencas(a, b, tol, caminho="", saida=None):
    """Lista (caminho, a, b). A diferença numérica vale em termos absolutos ou relativos, o que for maior."""
    saida = [] if saida is None else saida
    if isinstance(a, dict) and isinstance(b, dict):
        for k in sorted(set(a) | set(b)):
            if k in IGNORAR:
                continue
            if k not in a or k not in b:
                saida.append((f"{caminho}/{k}", "presente" if k in a else "ausente", "presente" if k in b else "ausente"))
            else:
                diferencas(a[k], b[k], tol, f"{caminho}/{k}", saida)
    elif isinstance(a, list) and isinstance(b, list):
        if len(a) != len(b):
            saida.append((caminho, f"{len(a)} itens", f"{len(b)} itens"))
        for i, (x, y) in enumerate(zip(a, b)):
            diferencas(x, y, tol, f"{caminho}/{i}", saida)
    elif isinstance(a, (int, float)) and isinstance(b, (int, float)) and not isinstance(a, bool) and not isinstance(b, bool):
        if not math.isclose(a, b, rel_tol=tol, abs_tol=tol):
            saida.append((caminho, a, b))
    elif a != b:
        saida.append((caminho, a, b))
    return saida


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__)
    ap.add_argument("a")
    ap.add_argument("b")
    ap.add_argument("--tolerancia", type=float, default=1e-6)
    ap.add_argument("--so", nargs="*", help="comparar só estas chaves de primeiro nível")
    x = ap.parse_args(argv)
    a, b = (json.loads(Path(p).read_text(encoding="utf-8")) for p in (x.a, x.b))
    if x.so:
        a, b = {k: a.get(k) for k in x.so}, {k: b.get(k) for k in x.so}
    d = diferencas(a, b, x.tolerancia)
    print(f"iguais (tolerância {x.tolerancia:g})" if not d else f"{len(d)} diferenças; primeiras:")
    for c, u, v in d[:20]:
        print(f"  {c}: {str(u)[:80]} | {str(v)[:80]}")
    return 1 if d else 0


if __name__ == "__main__":
    sys.exit(main())
