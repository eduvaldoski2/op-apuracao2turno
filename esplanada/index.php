<?php
// "A nova Esplanada": acompanhamento da montagem do ministério de Lula 4. Protegida por conta gratuita (a mesma do painel e do Radar).
// Os dados ficam em _dados.json (ministérios, nomes e atualizações); _conteudo.php monta a página. Qualquer falha
// (sem config, contas desligadas, erro no banco) cai na tela de entrada: nunca abre o conteúdo.
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: strict-origin-when-cross-origin');

$logado = false; $contasAtivas = false;
try {
  $cfg = __DIR__ . '/../api/config.php';
  if (is_file($cfg)) {
    require $cfg;
    require __DIR__ . '/../api/_conta.php';
    $contasAtivas = (bool)cfg('CONTA_ATIVA', false);
    if ($contasAtivas) $logado = (bool)usuario_atual();
  }
} catch (Throwable $e) { $logado = false; }

if ($logado) {
  $json = @file_get_contents(__DIR__ . '/_dados.json');
  $dados = $json === false ? null : json_decode($json, true);
  if (!is_array($dados) || empty($dados['grupos'])) { http_response_code(503); echo 'Página temporariamente indisponível.'; exit; }
  define('ESPLANADA_OK', 1);
  include __DIR__ . '/_conteudo.php';
  exit;
}
$login = @file_get_contents(__DIR__ . '/_login.html');
if ($login === false) { http_response_code(503); echo 'Página temporariamente indisponível.'; exit; }
echo str_replace('__CONTAS__', $contasAtivas ? '1' : '0', $login);
