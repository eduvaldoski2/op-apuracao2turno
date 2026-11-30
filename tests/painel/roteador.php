<?php
// só para testes locais: finge HTTPS e troca a fonte de cotações por preços inventados
$_SERVER['HTTPS'] = 'on';
$cam = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#\.(css|js|svg|png|woff2|webmanifest)$#', $cam)) return false;
$GLOBALS['PI_FONTE_TESTE'] = function (array $t, string $range, string $interval) {
  $out = []; $agora = time();
  foreach ($t as $x) {
    $base = 5 + crc32($x) % 40; $pts = []; $bar = []; $n = $range === '5d' ? 60 : ($range === '5y' ? ($interval === '1d' ? 700 : 200) : 250); $passo = $range === '5d' ? 300 : 86400;
    for ($i = $n; $i >= 0; $i--) { $v = round($base * (1 + 0.08 * sin(($i + crc32($x) % 7) / 9)), 2); $ts = $agora - $i * $passo; $pts[] = [$ts, $v]; $bar[] = [$ts, $v, round($v * 1.01, 2), round($v * 0.99, 2), $v]; }
    $out[$x] = ['price' => end($pts)[1], 'time' => $agora, 'prev' => $pts[count($pts) - 2][1], 'points' => $pts, 'barras' => $bar];
  }
  return $out;
};
$GLOBALS['PI_LOGO_TESTE'] = fn() => '';
$GLOBALS['PI_RSS_TESTE'] = fn() => '';
require __DIR__ . '/investimentos/' . (str_ends_with($cam, '/mt5.php') ? 'mt5.php' : 'index.php');
