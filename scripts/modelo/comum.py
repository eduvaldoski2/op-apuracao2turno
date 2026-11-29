"""Protocolo registrado e registro de execução."""
import json
import time
from pathlib import Path

AQUI = Path(__file__).resolve().parent
P = json.loads((AQUI / "protocolo.json").read_text(encoding="utf-8"))
P2 = json.loads((AQUI / "protocolo2.json").read_text(encoding="utf-8"))     # rodada 2
_t0 = time.time()
AVISOS = []


def log(msg):
    print(f"[{time.time() - _t0:7.1f}s] {msg}", flush=True)


def aviso(msg):
    AVISOS.append(msg)
    log("AVISO: " + msg)
