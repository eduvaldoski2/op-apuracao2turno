#!/usr/bin/env bash
# Análise estática do sistema: sintaxe de PHP, JavaScript, shell e Python; erros de nome em Python.
# Não substitui uma análise de tipos do PHP. Sai com erro se achar problema.
set -uo pipefail
cd "$(dirname "$0")/../.."
erros=0
falha() { echo "FALHOU: $1"; erros=$((erros + 1)); }
n=0
while IFS= read -r f; do n=$((n + 1)); php -l "$f" >/dev/null 2>&1 || falha "PHP $f"; done < <(git ls-files 'investimentos/*.php' 'tests/painel/*.php')
while IFS= read -r f; do n=$((n + 1)); node --check "$f" 2>/dev/null || falha "JavaScript $f"; done < <(git ls-files 'investimentos/*.js' | grep -v '/ocr/')
while IFS= read -r f; do n=$((n + 1)); bash -n "$f" || falha "shell $f"; done < <(git ls-files 'scripts/modelo/*.sh' 'scripts/minhas-acoes/*.sh' 'tests/painel/*.sh')
while IFS= read -r f; do n=$((n + 1)); python3 -c 'import sys; compile(open(sys.argv[1], encoding="utf-8").read(), sys.argv[1], "exec")' "$f" || falha "Python $f"; done < <(git ls-files 'scripts/modelo/*.py' 'scripts/minhas-acoes/*.py')
if python3 -m pyflakes --version >/dev/null 2>&1; then
  saida=$(git ls-files -z 'scripts/modelo/*.py' 'scripts/minhas-acoes/*.py' | xargs -0 python3 -m pyflakes 2>&1)
  graves=$(echo "$saida" | grep -E "undefined name|referenced before assignment|syntax error|redefinition of unused" || true)
  [ -n "$graves" ] && { echo "$graves"; falha "pyflakes"; }
  echo "pyflakes: $(echo "$saida" | grep -c . ) avisos (só nomes indefinidos e redefinições reprovam)"
else
  falha "pyflakes não instalado"
fi
echo "$n arquivos conferidos; $erros problemas"
[ "$erros" -eq 0 ]
