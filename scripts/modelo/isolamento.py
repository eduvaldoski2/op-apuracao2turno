"""Roda um programa de pesquisa com o acesso cortado: só lê os próprios dados e o Python, só grava na pasta de saída,
sem rede e sem abrir outros programas. Cada tentativa fora disso é recusada e vira incidente.

Isto é uma trava contra erro e desvio do nosso próprio código, não uma barreira contra código hostil. A separação que
vale é a de ambiente: a pesquisa roda numa máquina sem credencial, sem as chaves do painel e sem o executor de ordens.

Uso: python3 isolamento.py --incidentes ARQ --ler DIR [...] --gravar DIR [...] [--cpu S] -- script.py args...
"""
import argparse
import datetime as dt
import json
import os
import resource
import runpy
import site
import sys
import sysconfig
from pathlib import Path

AQUI = Path(__file__).resolve().parent
MANTER = ("PATH", "LANG", "LC_ALL", "TZ", "SEMENTE", "PARAMETROS", "PYTHONHASHSEED")
EVENTOS_PROIBIDOS = ("socket.connect", "socket.bind", "socket.getaddrinfo", "socket.sendto", "subprocess.Popen", "os.system", "os.exec",
                     "os.spawn", "os.posix_spawn", "os.fork", "os.forkpty", "os.kill", "pty.spawn", "webbrowser.open")
EVENTOS_DE_GRAVACAO = ("os.remove", "os.rmdir", "os.mkdir", "os.rename", "os.chmod", "os.chown", "os.symlink", "os.link", "os.truncate", "shutil.rmtree")


def _dentro(caminho, raizes):
    return any(caminho == r or caminho.startswith(r.rstrip("/") + "/") for r in raizes)


def instalar(ler, gravar, incidentes):
    sistema = {sys.prefix, sys.base_prefix, sys.exec_prefix, "/usr", "/lib", "/lib64", "/proc", "/sys",
               "/dev/null", "/dev/urandom", "/etc/localtime", "/etc/timezone", sysconfig.get_paths()["purelib"], sysconfig.get_paths()["platlib"], str(AQUI),
               str(AQUI.parent / "fundamentos_cvm.py"), str(AQUI.parent / "__pycache__")}   # extrator de contas usado por empresas.py
    sistema |= set(site.getsitepackages())
    real = lambda p: os.path.realpath(os.fsdecode(p))
    gravaveis = [real(p) for p in gravar]
    legiveis = [real(p) for p in list(ler) + list(sistema)] + gravaveis
    arq = os.path.abspath(incidentes)
    abrir_incidentes = os.open(arq, os.O_WRONLY | os.O_APPEND | os.O_CREAT, 0o600)   # aberto antes da trava

    def nega(tipo, detalhe):
        linha = {"quando": dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds"), "tipo": tipo, "detalhe": str(detalhe)[:300]}
        os.write(abrir_incidentes, (json.dumps(linha, ensure_ascii=False) + "\n").encode())
        raise PermissionError(f"acesso negado à pesquisa: {tipo} {detalhe}")

    def gancho(evento, args):
        if evento == "open":
            caminho, modo, flags = args
            if not isinstance(caminho, (str, bytes, os.PathLike)):
                return
            p = real(caminho)
            escrita = any(c in (modo or "") for c in "wax+") or bool((flags or 0) & (os.O_WRONLY | os.O_RDWR | os.O_CREAT))
            if p.startswith("/proc/") and p.endswith(("/environ", "/mem")):
                nega("leitura", p)
            if escrita:
                if p != "/dev/null" and not _dentro(p, gravaveis):
                    nega("gravacao", p)
            elif not _dentro(p, legiveis):
                nega("leitura", p)
        elif evento in EVENTOS_PROIBIDOS:
            nega(evento, args[:2])
        elif evento in EVENTOS_DE_GRAVACAO:
            alvos = args[:2] if evento in ("os.rename", "os.link", "os.symlink") else args[:1]
            for a in alvos:
                if isinstance(a, (str, bytes, os.PathLike)) and not _dentro(real(a), gravaveis):
                    nega(evento, a)
        elif evento == "ctypes.dlopen" and args[0] and os.sep in str(args[0]) and not _dentro(real(args[0]), legiveis):
            nega(evento, args[0])

    sys.addaudithook(gancho)


def main(argv=None):
    argv = list(sys.argv[1:] if argv is None else argv)
    i = argv.index("--")
    ap = argparse.ArgumentParser()
    ap.add_argument("--incidentes", required=True)
    ap.add_argument("--ler", action="append", default=[])
    ap.add_argument("--gravar", action="append", default=[])
    ap.add_argument("--cpu", type=int, default=0)
    ap.add_argument("--disco-mb", type=int, default=2000)
    a = ap.parse_args(argv[:i])
    script, resto = argv[i + 1], argv[i + 2:]

    # o programa de pesquisa não herda variáveis do ambiente (onde poderiam estar chaves)
    limpo = {k: os.environ[k] for k in MANTER if k in os.environ}
    tmp = os.path.join(a.gravar[0], "_tmp")
    os.makedirs(tmp, exist_ok=True)
    os.environ.clear()
    os.environ.update(limpo, HOME=tmp, TMPDIR=tmp, LOKY_MAX_CPU_COUNT="1", PYTHONDONTWRITEBYTECODE="1", MPLCONFIGDIR=tmp)
    sys.dont_write_bytecode = True
    if a.cpu:
        resource.setrlimit(resource.RLIMIT_CPU, (a.cpu, a.cpu + 30))
    resource.setrlimit(resource.RLIMIT_FSIZE, (a.disco_mb << 20, a.disco_mb << 20))

    caminho = Path(script).resolve()
    sys.path[0] = str(caminho.parent)
    instalar(a.ler + [str(caminho.parent)], a.gravar, a.incidentes)
    sys.argv = [str(caminho)] + resto
    runpy.run_path(str(caminho), run_name="__main__")


if __name__ == "__main__":
    main()
