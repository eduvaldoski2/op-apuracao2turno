<?php
// Verifica os arquivos da edição em produção e expõe apenas o identificador e o hash.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

$estado = json_decode((string) @file_get_contents(__DIR__ . '/_estado_edicao.json'), true);
$edicao = $estado['edicao'] ?? '';
$hash = $estado['sha256'] ?? '';
if (!is_string($edicao) || !preg_match('/^\d{4}-\d{2}-\d{2}-\d{2}h$/D', $edicao)
    || !is_string($hash) || !preg_match('/^[0-9a-f]{64}$/D', $hash)
    || @hash_file('sha256', __DIR__ . '/_edicao.php') !== $hash
    || @hash_file('sha256', __DIR__ . '/arquivo/' . $edicao . '.php') !== $hash) {
    http_response_code(503);
    echo '{"erro":"edicao_ainda_nao_confirmada"}';
    exit;
}

echo json_encode(['edicao' => $edicao, 'sha256' => $hash]);
