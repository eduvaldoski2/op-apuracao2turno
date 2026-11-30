#!/bin/sh
# Todos os testes do painel (dados inventados, pasta temporária). Sai com erro se algum falhar.
cd "$(dirname "$0")" || exit 1
for t in *_test.php; do echo "== $t"; php "$t" || exit 1; done
if command -v node >/dev/null; then echo "== ler_test.cjs"; node ler_test.cjs || exit 1; else echo "== ler_test.cjs: sem node, não rodou"; fi
