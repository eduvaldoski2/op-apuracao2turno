#!/usr/bin/env bash
set -euo pipefail

sha=${1:?Informe o SHA do envio}
[[ "$sha" =~ ^[0-9a-f]{40}$ ]]
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT

git fetch --no-tags --depth=1 origin "$sha"
git show "$sha:radar/tools/_envio.json" > "$tmp/envio.json"
base=$(jq -er '.base | strings | select(test("^[0-9a-f]{40}$"))' "$tmp/envio.json")
dia=$(jq -er '.dia | strings | select(test("^[0-9]{4}-[0-9]{2}-[0-9]{2}$"))' "$tmp/envio.json")
hora=$(jq -er '.hora | strings | select(test("^([01][0-9]|2[0-3])h$"))' "$tmp/envio.json")
simular=$(jq -r 'if (.simular | type) == "boolean" then .simular else error("informe simular") end' "$tmp/envio.json")
jq -jer '.patch | strings | select(length > 0)' "$tmp/envio.json" > "$tmp/edicao.patch"

if [[ "$simular" == false && "$dia-$hora" > "$(TZ=America/Sao_Paulo date +%F-%Hh)" ]]; then
  echo 'O horário da edição ainda não chegou em Brasília.'
  exit 1
fi

git fetch --no-tags --depth=1 origin "$base"
if ! git diff --quiet "$base" HEAD -- radar/_edicao.php radar/tools/pautas.json radar/arquivo; then
  echo 'O Radar mudou desde a redação. Refaça o envio sobre a main atual para preservar as alterações.'
  exit 1
fi

# Limita o patch à edição e ao livro de pautas. O publicador e o workflow vêm da main.
git apply --index --include=radar/_edicao.php --include=radar/tools/pautas.json "$tmp/edicao.patch"
git diff --cached --name-only --diff-filter=M -- radar/_edicao.php | grep -Fxq radar/_edicao.php
for arquivo in radar/_edicao.php radar/tools/pautas.json; do
  [[ "$(git ls-files --stage "$arquivo" | cut -d' ' -f1)" == 100644 ]]
done
jq -e '(.pautas | type == "array") and (.varredura | type == "array")' radar/tools/pautas.json > /dev/null

if timeout 45 git fetch --no-tags --depth=1 origin refs/heads/manchetes; then
  for arquivo in manchetes historico; do
    if git show "FETCH_HEAD:$arquivo.json" > "$tmp/$arquivo.json" && jq -e . "$tmp/$arquivo.json" > /dev/null; then
      mv "$tmp/$arquivo.json" "radar/tools/_$arquivo.json"
    fi
  done
fi

node radar/tools/publicar.cjs "$dia" "$hora"
if command -v php >/dev/null; then
  for arquivo in radar/_edicao.php radar/_publico.php radar/_dados_email.php radar/edicao-atual.php "radar/arquivo/$dia-$hora.php"; do
    php -l "$arquivo"
  done
fi
cmp radar/_edicao.php "radar/arquivo/$dia-$hora.php"
if [[ "$simular" == true ]]; then
  echo "Simulação concluída: arquivos da edição $dia $hora gerados e conferidos."
  exit 0
fi

git add -- radar/_edicao.php radar/_publico.php radar/_dados_email.php radar/_estado_edicao.json \
  "radar/arquivo/$dia-$hora.php" radar/tools/pautas.json
if [[ -f radar/arquivo/_avisos.log ]]; then git add -- radar/arquivo/_avisos.log; fi
if ! git diff --cached --quiet; then
  git -c user.name='Radar Oficina Política' -c user.email='41898282+github-actions[bot]@users.noreply.github.com' \
    commit -m "Radar ${hora} de ${dia}"
  git push origin HEAD:refs/heads/main
fi
echo "publicado=true" >> "$GITHUB_OUTPUT"
