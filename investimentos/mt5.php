<?php
// Entrada dos preços do MetaTrader 5. Só aceita POST com o código gerado pelo dono em Ajustes. Não devolve dados da carteira além dos códigos a acompanhar.
declare(strict_types=1);
date_default_timezone_set('America/Sao_Paulo');
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex, nofollow'); header('X-Content-Type-Options: nosniff');
$https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443';
if (!$https || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('{"erro":"metodo"}'); }
require __DIR__ . '/_lib.php';
[$cod, $r] = pi_mt5_recebe((string)($_SERVER['HTTP_X_CODIGO'] ?? ''), (string)file_get_contents('php://input', false, null, 0, 20001));
http_response_code($cod); echo json_encode($r);
