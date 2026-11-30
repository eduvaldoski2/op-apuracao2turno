#!/bin/sh
# Todos os testes do painel (dados inventados, pasta temporária). Sai com erro se algum falhar.
cd "$(dirname "$0")" && for t in *_test.php; do echo "== $t"; php "$t" || exit 1; done
