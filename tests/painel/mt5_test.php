<?php
// Preço pelo MetaTrader 5: código de acesso, validação do que chega e uso no painel. Ações e valores inventados.
require __DIR__ . '/base.php';
$agora = strtotime('2026-03-04 11:00:00'); $GLOBALS['PI_AGORA_TESTE'] = $agora;
$GLOBALS['PI_FONTE_TESTE'] = function (array $t) use ($agora) {
  $out = [];
  foreach ($t as $x) $out[$x] = ['price' => 10.0, 'time' => $agora - 900, 'prev' => 9.5, 'points' => [[$agora - 172800, 9.0], [$agora - 86400, 9.5], [$agora - 900, 10.0]], 'barras' => []];
  return $out;
};
pi_db();
$corpo = fn(array $q) => json_encode(['q' => $q]);

caso('Desligado: nada entra');
ok(!pi_mt5_ligado(), 'começa desligado');
igual(pi_mt5_recebe('', $corpo([]))[0], 403, 'sem código');
igual(pi_mt5_recebe(str_repeat('a', 40), $corpo([]))[0], 403, 'código inventado');
ok(!is_file(pi_mt5_arq('precos.json')), 'nada gravado');

caso('Código: aparece uma vez e no servidor fica só o resumo');
$c = pi_mt5_gera();
ok(strlen($c) === 40 && ctype_xdigit($c), 'código longo');
ok(!str_contains((string)file_get_contents(pi_mt5_arq('chave')), $c), 'o código não fica guardado');
igual(pi_mt5_recebe($c . 'x', $corpo([]))[0], 403, 'código errado');
pi_sql("INSERT INTO regras (ticker) VALUES ('AAAA3')");
[$cod, $r] = pi_mt5_recebe($c, $corpo([]));
igual($cod, 200, 'código certo'); igual($r['pedir'], ['AAAA3'], 'devolve o que acompanhar');
pi_mt5_pede('BBBB4'); igual(pi_mt5_recebe($c, $corpo([]))[1]['pedir'], ['AAAA3', 'BBBB4'], 'a página aberta entra na lista');
$GLOBALS['PI_AGORA_TESTE'] = $agora + 700; igual(pi_mt5_recebe($c, $corpo([]))[1]['pedir'], ['AAAA3'], 'e sai depois de dez minutos');
$GLOBALS['PI_AGORA_TESTE'] = $agora;

caso('O que chega é conferido');
igual(pi_mt5_recebe($c, 'isto não é json')[0], 400, 'formato');
igual(pi_mt5_recebe($c, str_repeat(' ', 20001))[0], 413, 'tamanho');
igual(pi_mt5_recebe($c, $corpo(array_fill(0, 101, ['t' => 'AAAA3', 'p' => 1, 'i' => 0])))[0], 400, 'itens demais');
pi_mt5_recebe($c, $corpo([['t' => 'ruim', 'p' => 10, 'i' => 1], ['t' => 'AAAA3', 'p' => -1, 'i' => 1], ['t' => 'AAAA3', 'p' => '10', 'i' => 1], ['t' => 'AAAA3', 'p' => 10, 'i' => -5], ['t' => ['x'], 'p' => 10, 'i' => 1], 'solto']));
igual(pi_mt5_frescos(), [], 'itens errados são descartados');

caso('Preço da Clear entra no lugar do atrasado');
igual(pi_cotacoes(['AAAA3'], 0)['AAAA3']['clear'], false, 'sem envio, fonte de sempre');
pi_mt5_recebe($c, $corpo([['t' => 'AAAA3', 'p' => 10.4, 'i' => 3]]));
$q = pi_cotacoes(['AAAA3'], 0)['AAAA3'];
ok($q['clear'] && $q['preco'] === 10.4 && $q['hora'] === $agora - 3, 'preço e horário do MetaTrader');
ok(abs($q['dia'] - (10.4 / 9.5 - 1) * 100) < 0.001 && abs($q['dois'] - (10.4 / 9.0 - 1) * 100) < 0.001, 'variações recalculadas com o preço novo');

caso('Volta para a outra fonte quando não dá para confiar');
$GLOBALS['PI_AGORA_TESTE'] = $agora + PI_MT5_FRESCO + 1;
igual(pi_cotacoes(['AAAA3'], 0)['AAAA3']['preco'], 10.0, 'computador parou de enviar');
$GLOBALS['PI_AGORA_TESTE'] = $agora;
pi_mt5_recebe($c, $corpo([['t' => 'AAAA3', 'p' => 20.0, 'i' => 3]]));
igual(pi_cotacoes(['AAAA3'], 0)['AAAA3']['preco'], 10.0, 'preço absurdo é ignorado');
pi_mt5_recebe($c, $corpo([['t' => 'AAAA3', 'p' => 10.4, 'i' => 3600]]));
igual(pi_cotacoes(['AAAA3'], 0)['AAAA3']['preco'], 10.0, 'negócio mais velho que o da outra fonte é ignorado');

caso('Desligar apaga o código e os preços');
pi_mt5_desliga();
ok(!pi_mt5_ligado() && !is_file(pi_mt5_arq('precos.json')), 'arquivos apagados');
igual(pi_mt5_recebe($c, $corpo([]))[0], 403, 'o código antigo não vale mais');

caso('O programa do MetaTrader não tem como enviar ordem');
$mq = (string)file_get_contents(dirname(__DIR__, 2) . '/investimentos/mt5/PainelCotacoes.mq5');
ok(!preg_match('/\b(OrderSend|OrderSendAsync|OrderCheck|CTrade|PositionClose|PositionOpen|Buy|Sell|BuyLimit|SellLimit|OrderModify|OrderDelete)\b|#include|#import|MqlTradeRequest/', $mq), 'nenhuma função de ordem, biblioteca ou DLL');
ok(substr_count($mq, 'WebRequest(') === 1 && str_contains($mq, 'https://oficinapolitica.com.br/investimentos/mt5.php'), 'um único envio, para o painel');
fim();
