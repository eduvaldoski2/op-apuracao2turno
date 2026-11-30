#!/usr/bin/env python3
"""Procura segredos e dados pessoais nos arquivos versionados do sistema. Sai com 1 se achar.

Uso: python3 segredos.py [caminho ...]   (padrão: as pastas do sistema)
Mostra o arquivo, a linha e o tipo, nunca o valor encontrado."""
import re
import subprocess
import sys

PASTAS = ["investimentos", "tests/painel", "scripts/modelo", "scripts/minhas-acoes", ".github/workflows/minhas-acoes-testes.yml"]
PROIBIDOS = re.compile(r"(^|/)(config\.php|\.env[^/]*|[^/]+\.(sqlite|pem|key|p12|pfx))$")
REGRAS = [
    ("chave privada", re.compile(r"-----BEGIN (RSA |EC |OPENSSH |ENCRYPTED )?PRIVATE KEY-----\s*\n?[A-Za-z0-9+/]{40}")),
    ("chave da AWS", re.compile(r"\bAKIA[0-9A-Z]{16}\b")),
    ("token do GitHub", re.compile(r"\b(gh[pousr]_[A-Za-z0-9]{36}|github_pat_[A-Za-z0-9_]{50,})\b")),
    ("chave do Google", re.compile(r"\bAIza[0-9A-Za-z_-]{35}\b")),
    ("token do Slack", re.compile(r"\bxox[abprs]-[0-9A-Za-z-]{20,}")),
    ("segredo escrito no código", re.compile(r"""(?i)\b(api[_-]?key|api[_-]?secret|client[_-]?secret|password|passwd|senha|secret|token)\b['"]?\s*(=>|[:=])\s*['"][A-Za-z0-9+/_\-.!@#%^&*]{12,}['"]""")),
    ("e-mail pessoal", re.compile(r"(?i)\b[a-z0-9._%+-]+@(gmail|hotmail|outlook|yahoo|icloud|live|uol|bol|terra|protonmail|proton)\.(com|me)(\.br)?\b")),
    ("CPF", re.compile(r"\b\d{3}\.\d{3}\.\d{3}-\d{2}\b")),
]


def arquivos(caminhos):
    r = subprocess.run(["git", "ls-files", "-z", "--", *caminhos], capture_output=True, text=True, check=True)
    return [a for a in r.stdout.split("\0") if a]


def examina(nome, texto):
    achados = []
    for tipo, regra in REGRAS:
        for m in regra.finditer(texto):
            achados.append((nome, texto.count("\n", 0, m.start()) + 1, tipo))
    return achados


def main(argv):
    achados, lidos = [], 0
    for nome in arquivos(argv or PASTAS):
        if PROIBIDOS.search(nome):
            achados.append((nome, 0, "arquivo que não pode ser versionado"))
            continue
        try:
            texto = open(nome, encoding="utf-8").read()
        except (UnicodeDecodeError, OSError):
            continue
        lidos += 1
        achados += examina(nome, texto)
    for a, linha, tipo in achados:
        print(f"{a}:{linha}: {tipo}")
    print(f"{lidos} arquivos examinados; {len(achados)} achados")
    return 1 if achados else 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
