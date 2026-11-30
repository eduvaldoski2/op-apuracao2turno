#!/usr/bin/env bash
# Roda no GitHub Actions. $1 = pasta do relatório. Usa só dados públicos.
set -eo pipefail
saida="$1"
aqui="scripts/modelo"
pip install --quiet -r "$aqui/requirements.txt" pytest
python3 -u "$aqui/tests/test_casos.py"
python3 -u "$aqui/tests/test_ranking.py"
python3 -u "$aqui/tests/test_papel.py"
python3 -u "$aqui/tests/test_snapshot.py"
python3 -u "$aqui/tests/test_laboratorio.py"
python3 -u "$aqui/tests/sintetico.py" /tmp/sint 0.025
python3 -u "$aqui/tests/vazamento.py" /tmp/sint
python3 -u "$aqui/tests/vazamento2.py" /tmp/sint
python3 -u "$aqui/tests/test_saude.py" /tmp/sint
# ponta a ponta com dados artificiais: com padrão plantado e só com ruído
python3 -u "$aqui/tests/sintetico.py" /tmp/ruido 0.0
python3 -u "$aqui/rodar2.py" --dados /tmp/sint --saida /tmp/sint/rep --offline --rapido > /tmp/sint.log
python3 -u "$aqui/rodar2.py" --dados /tmp/ruido --saida /tmp/ruido/rep --offline --rapido > /tmp/ruido.log
python3 -u "$aqui/tests/conferencia2.py" /tmp/sint/rep/resultado2.json /tmp/ruido/rep/resultado2.json
# estudo com dados reais (rodada 2). A rodada 1 não é recalculada.
python3 -u "$aqui/rodar2.py" --dados /tmp/dados --saida "$saida"
