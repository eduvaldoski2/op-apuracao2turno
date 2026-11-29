#!/usr/bin/env bash
# Roda no GitHub Actions. $1 = pasta do relatório. Usa só dados públicos.
set -eo pipefail
saida="$1"
aqui="scripts/modelo"
pip install --quiet -r "$aqui/requirements.txt" pytest
python3 -u "$aqui/tests/test_casos.py"
python3 -u "$aqui/tests/sintetico.py" /tmp/sint 0.025
python3 -u "$aqui/tests/vazamento.py" /tmp/sint
python3 -u "$aqui/tests/test_saude.py" /tmp/sint
opcoes=()
# o período final só é calculado quando este arquivo existe no repositório
if [ -f "$aqui/ABRIR_TESTE" ]; then opcoes+=(--abre-teste); fi
python3 -u "$aqui/rodar.py" --dados /tmp/dados --saida "$saida" "${opcoes[@]}"
