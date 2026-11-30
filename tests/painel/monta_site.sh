#!/bin/sh
# Monta uma cópia do painel em pasta temporária, com um login de mentira, para testar pelo navegador. Uso: monta_site.sh PASTA
set -e
AQUI=$(cd "$(dirname "$0")" && pwd); RAIZ=$(cd "$AQUI/../.." && pwd); S="$1"
rm -rf "$S"; mkdir -p "$S/api" "$S/investimentos"
cp -r "$RAIZ/investimentos/." "$S/investimentos/"; rm -rf "$S/investimentos/dados"; mkdir -p "$S/investimentos/dados"
# o dono da cópia de teste é um e-mail inventado; o login é o que o roteador disser
H=$(printf 'dono@teste.invalid' | sha256sum | cut -d' ' -f1)
sed -i "s/^const PI_DONO = '[0-9a-f]*';/const PI_DONO = '$H';/" "$S/investimentos/_lib.php"
echo '<?php $TESTE = true;' > "$S/api/config.php"
cat > "$S/api/_conta.php" <<'PHP'
<?php
function usuario_atual() { return ($_COOKIE['teste_login'] ?? '') === 'dono' ? ['id' => 1, 'canal' => 'email', 'contato' => 'dono@teste.invalid'] : null; }
function cfg($k, $p = null) { return $k === 'CONTA' ? ['teste' => true] : $p; }
PHP
cp "$AQUI/roteador.php" "$S/roteador.php"
