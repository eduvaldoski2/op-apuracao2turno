<?php
// A referência de venda, conferida em séries montadas à mão.
require __DIR__ . '/base.php';
require $RAIZ . '/_modelo.php'; require $RAIZ . '/_referencia.php';
$agora = strtotime('2026-06-30 20:00');
// $n dias até 29/06/2026, com fechamento 10 e a máxima e a mínima dadas por dia
$serie = function (int $n, callable $dia) { $r = []; for ($i = 0; $i < $n; $i++) { [$baixa, $alta] = $dia($i); $r[] = barra(strtotime('2026-06-29 12:00') - ($n - 1 - $i) * 86400, $baixa, $alta, 10.0); } return $r; };

caso('Pouca história: sem referência');
igual(pi_referencia($serie(200, fn() => [9.5, 10.5]), null, $agora), null, 'menos de 250 pregões');

caso('Máxima sempre 5% acima: referência de 5%');
$r = pi_referencia($serie(400, fn() => [9.5, 10.5]), null, $agora);
igual($r['preco'], 10.5, 'preço'); ok(abs($r['alta'] - 0.05) < 1e-9, 'alta'); igual($r['preco4'], 10.5, 'um em quatro');
ok($r['caiu10'] == 0 && $r['nao'] === null && abs($r['com_alvo'] - 0.05) < 1e-9 && abs($r['segurando']) < 1e-9, 'sem queda, sempre chegou, segurar fica no zero');
igual($r['vezes'], 380, 'só janelas completas'); igual($r['ate'], '2026-06-29', 'último dia usado');

caso('O dia ainda em andamento não entra na conta');
$s = $serie(400, fn() => [9.5, 10.5]); $s[] = barra(strtotime('2026-06-30 11:00'), 1.0, 100.0, 50.0);
$r = pi_referencia($s, null, strtotime('2026-06-30 12:00')); igual($r['ate'], '2026-06-29', 'ignorou o candle aberto'); igual($r['base'], 10.0, 'parte do último fechamento');

caso('Ordem de compra abaixo do preço: parte do preço da ordem e só conta quando ela teria executado');
$s = $serie(400, fn() => [9.5, 10.5]);
$r = pi_referencia($s, 9.7, $agora); igual($r['base'], 9.7, 'base é a ordem'); igual($r['preco'], 10.5, 'chega ao mesmo preço'); ok($r['alta'] > 0.08, 'alta maior sobre a compra');
igual(pi_referencia($s, 9.0, $agora), null, 'a ordem nunca teria executado: sem referência');

caso('Queda de 10% no caminho é contada');
$r = pi_referencia($serie(400, fn($i) => [$i % 5 === 0 ? 8.9 : 9.9, 10.2]), null, $agora); ok($r['caiu10'] == 1.0, 'toda janela de 20 pregões tem uma queda');

caso('Prazos curtos: cada um olha só os seus pregões');
$s = $serie(400, fn($i) => [9.5, $i % 5 === 0 ? 11.0 : 10.1]);
$dois = pi_referencia($s, null, $agora, 2); $cinco = pi_referencia($s, null, $agora, 5);
ok(abs($dois['alta'] - 0.01) < 1e-9, 'em 2 pregões, na metade das vezes só vai a 1%'); ok(abs($cinco['alta'] - 0.10) < 1e-9, 'em 5 pregões sempre passa por um pico de 10%');
ok(abs($dois['queda'] + 0.05) < 1e-9 && $dois['preco_queda'] == 9.5, 'queda típica no prazo');
$m = pi_metas($s, null, $agora); igual(array_keys($m), [2, 5, 10, 20], 'quatro prazos');
igual(pi_metas($serie(200, fn() => [9.5, 10.5]), null, $agora), null, 'sem história, sem metas');
$m = pi_metas($serie(400, fn() => [9.5, 10.0]), null, $agora); igual($m, null, 'se nunca sobe, não inventa meta');

fim();
