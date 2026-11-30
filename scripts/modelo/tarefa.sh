#!/usr/bin/env bash
# Roda no GitHub Actions. $1 = pasta do relatório (com o registro/ anterior, se houver). Usa só dados públicos.
# Os arquivos brutos ficam fora do repositório: só saem daqui resultados, resumos (SHA-256) e o registro.
set -eo pipefail
saida="$1"
aqui="scripts/modelo"
pip install --quiet -r "$aqui/requirements.txt" pytest
for t in casos ranking papel snapshot laboratorio robustez; do python3 -u "$aqui/tests/test_$t.py"; done
python3 -u "$aqui/tests/sintetico.py" /tmp/sint 0.025
python3 -u "$aqui/tests/vazamento.py" /tmp/sint
python3 -u "$aqui/tests/vazamento2.py" /tmp/sint
python3 -u "$aqui/tests/test_saude.py" /tmp/sint
# ponta a ponta com dados artificiais: com padrão plantado e só com ruído
python3 -u "$aqui/tests/sintetico.py" /tmp/ruido 0.0
python3 -u "$aqui/rodar2.py" --dados /tmp/sint --saida /tmp/sint/rep --offline --rapido > /tmp/sint.log
python3 -u "$aqui/rodar2.py" --dados /tmp/ruido --saida /tmp/ruido/rep --offline --rapido > /tmp/ruido.log
python3 -u "$aqui/tests/conferencia2.py" /tmp/sint/rep/resultado2.json /tmp/ruido/rep/resultado2.json

# estudo com dados reais: arquivos -> fotografia conferida -> duas execuções sobre cópias novas dela
python3 -u "$aqui/rodar2.py" --dados /tmp/dados --saida /tmp/baixa --so-baixar
foto=$(python3 "$aqui/snapshot.py" criar --dados /tmp/dados --destino /tmp/fotos --politica "$aqui/politica_fontes.json" | tee "$saida/fotografia.txt" | tail -1 | cut -d' ' -f1)
cat "$saida/fotografia.txt"
cp "$foto/manifesto.json" "$saida/manifesto.json"
reg="$saida/registro"
estudo=(python3 -u "$aqui/rodar2.py" --dados '{dados}' --saida '{saida}' --offline)
python3 -u "$aqui/registro.py" executar --foto "$foto" --registro "$reg" \
  --hipotese "Rodada 2 sobre fotografia conferida, com os estresses do protocolo robustez-1 (nenhuma estratégia nova)" -- "${estudo[@]}" \
  | tee "$saida/execucao1.txt" || true
primeira=$(tail -1 "$saida/execucao1.txt" | cut -d' ' -f1)
um="$reg/execucoes/$primeira/saida"
if [ ! -f "$um/resultado2.json" ]; then
  echo "a primeira execução não produziu resultado"; tail -40 "$reg/execucoes/$primeira/log.txt" || true; exit 1
fi
cp "$um/resultado2.json" "$um/relatorio2.md" "$saida/"
cp "$reg/execucoes/$primeira/log.txt" "$saida/estudo.log"
python3 -u "$aqui/registro.py" reproduzir --registro "$reg" --execucao "$primeira" | tee "$saida/execucao2.txt" || true
segunda=$(tail -1 "$saida/execucao2.txt" | awk '{print $2}')
{
  echo "## Duas execuções sobre a mesma fotografia (resumo exato)"; cat "$saida/execucao2.txt"
  echo; echo "## Duas execuções, números com tolerância 1e-6"
  python3 "$aqui/comparar_resultados.py" "$um/resultado2.json" "$reg/execucoes/$segunda/saida/resultado2.json" || true
  antes="$aqui/relatorios/2026-11-29-rodada2.json"
  echo; echo "## Dados desta fotografia x dados usados em 29/11"
  python3 "$aqui/comparar_resultados.py" "$antes" "$um/resultado2.json" --so arquivos || true
  echo; echo "## Números desta execução x os de 29/11"
  python3 "$aqui/comparar_resultados.py" "$antes" "$um/resultado2.json" --so versoes tentativas_acumuladas pbo selecionadas familias desenvolvimento exame_desenvolvimento barreira candidata_rodada_1 || true
  echo; echo "## Registro"
  python3 "$aqui/registro.py" conferir --registro "$reg" || true
} | tee "$saida/comparacao.txt"
