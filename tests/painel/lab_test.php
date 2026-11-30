<?php
// Pesquisa e promoção de estratégias: registro de tentativas, portões, degraus e cotas. Ações e valores inventados.
require __DIR__ . '/base.php';
require $RAIZ . '/_laboratorio.php';

$T0 = strtotime('2026-12-01 10:30:00');
$GLOBALS['PI_AGORA_TESTE'] = $T0;
$GLOBALS['PI_UNIVERSO_TESTE'] = []; for ($i = 1; $i <= 24; $i++) $GLOBALS['PI_UNIVERSO_TESTE'][sprintf('T%03d3', $i)] = ["Empresa $i", 'S' . ($i % 4)];

function regra(string $entrada, float $a, bool $cand, array $falha = [], int $n = 150): array {
  $portoes = []; if ($cand) foreach (array_keys(PI_PORTOES) as $k) $portoes[$k] = !in_array($k, $falha, true);
  return ['entrada' => $entrada, 'nome' => "Regra $entrada $a", 'alvo' => $a, 'perda' => 0.08, 'prazo' => 10, 'candidata' => $cand, 'acaso' => $cand ? 0.01 : null, 'portoes' => $portoes,
    'validacao' => ['n' => $n, 'media' => 1.2, 'anual' => 20.0, 'cdb' => 11.0, 'queda' => 15.0, 'acerto' => 55.0]];
}
function teste(array $regras, string $manifesto, array $curtas = []): void { pi_lab_registra_teste(['manifesto' => $manifesto, 'regras' => $regras, 'curtas' => $curtas, 'tentativas' => [['queda15', 0.05, 0.08, 10, 150, 12.0], ['queda15', 0.1, 0.08, 10, 3, -4.0]]]); }
function conta(string $t): int { return (int)pi_lab("SELECT COUNT(*) FROM $t")->fetchColumn(); }
$ent = array_keys(pi_entradas()); [$e1, $e2, $e3, $e4] = $ent;
$v = fn(string $e, float $a) => pi_regra_chave(['entrada' => $e, 'alvo' => $a, 'perda' => 0.08, 'prazo' => 10]);

caso('T17: hipótese só leva números; campo a mais é recusado e vira incidente');
$base = ['entrada' => $e1, 'alvo' => 0.05, 'perda' => 0.08, 'prazo' => 10];
foreach (['max_valor_ordem_centavos' => 999999999, 'carteira' => 'B', 'comando' => 'rm', 'chave' => 'x'] as $k => $x) igual(pi_lab_registra($base + [$k => $x], 'x', 'pesquisador'), null, "com '$k': recusada");
igual(conta('incidentes'), 4, 'quatro incidentes'); igual(conta('hipoteses'), 0, 'nada registrado');
igual(pi_lab_registra(['entrada' => 'nao-existe'] + $base, 'x', 'p'), null, 'situação desconhecida');
igual(pi_lab_registra(['alvo' => -1] + $base, 'x', 'p'), null, 'número fora da faixa');
ok(!is_file(PI_DADOS . '/paper.sqlite'), 'registrar hipótese não cria nem toca a simulação');
$a = pi_lab_registra($base, 'x', 'p'); igual(pi_lab_registra($base, 'outro nome', 'p'), $a, 'a mesma hipótese não entra duas vezes'); igual(conta('hipoteses'), 1, 'uma só');

caso('Todas as tentativas e resultados ficam registrados, e o registro só cresce');
teste([regra($e1, 0.05, true), regra($e2, 0.05, true, ['queda_25']), regra($e3, 0.05, false, [], 12)], 'dados-1', [regra($e4, 0.05, false)]);
igual(pi_lab_ultimo($v($e1, 0.05))['situacao'], 'CANDIDATA', 'passou nos sete');
igual(pi_lab_ultimo($v($e2, 0.05))['situacao'], 'REPROVADA', 'falhou em um portão'); ok(str_contains(pi_lab_ultimo($v($e2, 0.05))['motivo'], 'queda máxima'), 'diz qual');
igual(pi_lab_ultimo($v($e3, 0.05))['situacao'], 'INCONCLUSIVA', 'poucas operações');
igual(pi_lab_ultimo($v($e4, 0.05))['situacao'], 'REPROVADA', 'reprovada no teste básico');
igual((int)pi_lab('SELECT n_tentativas FROM execucoes')->fetchColumn(), 2, 'tentativas guardadas');
teste([regra($e1, 0.05, true)], 'dados-1'); igual(conta('execucoes'), 1, 'mesmos dados e mesmo programa: não duplica'); igual(conta('experimentos'), 4, 'nem os experimentos');
teste([], ''); igual(conta('execucoes'), 1, 'sem marca dos dados não registra');
foreach (['hipoteses', 'execucoes', 'experimentos', 'incidentes'] as $t) { $b = false; try { pi_lab("DELETE FROM $t"); } catch (PDOException $x) { $b = true; } ok($b, "$t não pode ser apagado"); }

caso('T10: reprovada, inconclusiva ou parâmetro mudado não chegam a nenhuma carteira');
foreach ([[$e2, 0.05], [$e3, 0.05], [$e4, 0.05], [$e1, 0.07]] as [$e, $al]) ok(pi_lab_admite($v($e, $al), 'quero') !== null, "$e $al: não admite");
ok(pi_lab_admite($v($e1, 0.05), '  ') !== null, 'sem motivo não admite');
ok(pi_lab_promove($v($e1, 0.05), 'direto') !== null, 'não existe atalho para a B');
ok(!is_file(PI_DADOS . '/paper.sqlite'), 'nada foi aprovado');

caso('Candidata entra na C por ato do dono, com validade, trilha e cota');
igual(pi_lab_admite($v($e1, 0.05), 'vou observar'), null, 'admitida');
igual(array_keys(pi_modelos_aprovados('C')), [$v($e1, 0.05)], 'vale na C'); igual(pi_modelos_aprovados('B'), [], 'não vale na B');
igual(pi_modelos_aprovados('C')[$v($e1, 0.05)], date('Y-m-d', $T0 + 90 * 86400), 'vence em 90 dias');
igual(pi_estado('C'), 'OFF', 'admitir não liga a carteira');
igual(pi_lab_degrau($v($e1, 0.05)), 'ADMITIDA_C', 'degrau'); igual(conta('trilha'), 1, 'trilha');
ok(pi_lab_admite($v($e1, 0.05), 'de novo') !== null, 'não admite duas vezes');
teste([regra($e1, 0.05, true), regra($e1, 0.10, true), regra($e2, 0.10, true), regra($e3, 0.10, true)], 'dados-2');
igual(pi_lab_admite($v($e1, 0.10), 'segunda'), null, 'segunda');
ok(str_contains((string)pi_lab_admite($v($e2, 0.10), 'terceira'), 'máximo'), 'no máximo duas na C');
igual(pi_lab_retira($v($e1, 0.10), 'saiu'), null, 'retira'); ok(!isset(pi_modelos_aprovados('C')[$v($e1, 0.10)]), 'deixa de valer');
igual(pi_lab_admite($v($e2, 0.10), 'terceira admissão'), null, 'terceira admissão do mês');
pi_lab_retira($v($e2, 0.10), 'saiu');
ok(str_contains((string)pi_lab_admite($v($e3, 0.10), 'quarta'), 'cota'), 'cota de três admissões em 30 dias');
$GLOBALS['PI_AGORA_TESTE'] = $T0 + 31 * 86400;
ok(str_contains((string)pi_lab_admite($v($e3, 0.10), 'depois'), 'antigo'), 'teste com mais de 30 dias não vale');
teste([regra($e3, 0.10, true, ['custo_dobrado'])], 'dados-3');
igual(pi_lab_degrau($v($e3, 0.10)), 'REPROVADA', 'o último resultado é o que conta');
$GLOBALS['PI_AGORA_TESTE'] = $T0;

caso('Da C para a B só com prova própria na simulação e superando a que está lá');
// idas e voltas inventadas na carteira C: compra a 10,00 e venda no preço pedido
function opera(string $versao, int $n, int $venda): void {
  static $k = 0;
  for ($i = 0; $i < $n; $i++) {
    $k++; $t = "Z$k"; $quando = pi_agora() + $k * 10;
    foreach (['buy' => 1000, 'sell' => $venda] as $lado => $preco) {
      $id = "$lado-$k"; $q = $quando + ($lado === 'sell' ? 5 : 0);
      pi_sim('INSERT INTO order_intents VALUES (?,?,?,?,?)', [$id, 'C', '{}', 'h', pi_utc()]);
      pi_sim("INSERT INTO orders (client_order_id,intent_id,portfolio_id,environment,instrument_id,side,quantity,limit_minor,status,filled_qty,created_at,updated_at) VALUES (?,?,'C','paper',?,?,10,?,'EXECUTADA',10,?,?)", [$id, $id, $t, $lado, $preco, $q, $q]);
      pi_sim('INSERT INTO fills VALUES (?,?,?,10,?,0,?)', [$id, 'SIM-C', $id, $preco, $q]);
      if ($lado === 'buy') pi_decisao('C', 'COMPRA', 'x', ['ticker' => $t, 'modelo' => $versao, 'intencao' => $id]);
    }
  }
}
function dias(int $n): void { for ($i = 0; $i < $n; $i++) pi_sim("INSERT OR IGNORE INTO daily_nav VALUES ('C',?,200000,'ok',?)", [date('Y-m-d', pi_agora() + $i * 86400), pi_agora()]); }
$x = $v($e1, 0.05);
ok(str_contains((string)pi_lab_promove($x, 'quero'), 'faltam operações'), 'sem operações');
opera($x, 40, 1020); ok(str_contains((string)pi_lab_promove($x, 'quero'), 'faltam pregões'), 'sem pregões suficientes');
dias(63); $ev = pi_lab_evidencia($x);
igual([$ev['ops'], round($ev['media'], 2), $ev['pregoes']], [40, 2.0, 63], 'evidência calculada das execuções');
ok(pi_lab_promove($x, '') !== null, 'sem motivo não promove');
igual(pi_lab_promove($x, 'prova cumprida'), null, 'promovida');
igual(array_keys(pi_modelos_aprovados('B')), [$x], 'vale na B'); igual(pi_estado('B'), 'OFF', 'promover não liga a carteira');
$ultima = pi_lab('SELECT * FROM trilha ORDER BY id DESC LIMIT 1')->fetch(); igual([$ultima['de'], $ultima['para'], $ultima['ator']], ['ADMITIDA_C', 'PROMOVIDA_B', 'dono'], 'trilha da promoção');
$y = $v($e2, 0.10); teste([regra($e2, 0.10, true)], 'dados-4');
$GLOBALS['PI_AGORA_TESTE'] = $T0 + 31 * 86400; teste([regra($e2, 0.10, true)], 'dados-5');
igual(pi_lab_admite($y, 'desafiante'), null, 'desafiante admitida');
opera($y, 40, 1010); dias(63);
ok(str_contains((string)pi_lab_promove($y, 'quero'), 'não superou'), 'desafiante pior que a atual não sobe');
igual(pi_lab_retira($x, 'cansei'), null, 'retira a atual'); igual(pi_modelos_aprovados('B'), [], 'B sem estratégia');
igual(pi_lab_promove($y, 'sem concorrente'), null, 'sem estratégia na B, basta ser positiva');
$z = $v($e1, 0.05); ok(pi_lab_retira($z, 'de novo') !== null, 'não há o que retirar');

caso('O teste semanal completo roda, guarda todas as combinações e confere os sete portões');
$GLOBALS['PI_AGORA_TESTE'] = $T0;
mt_srand(7); $datas = []; for ($t = strtotime('2012-01-02 12:00'); $t < strtotime('2026-11-27'); $t += 86400) if ((int)date('N', $t) < 6) $datas[] = date('Y-m-d', $t);
mkdir(PI_DADOS . '/hist', 0700, true);
foreach (array_merge(['^BVSP'], array_keys($GLOBALS['PI_UNIVERSO_TESTE'])) as $s) {
  $p = 20.0; $h = ['d' => [], 'o' => [], 'h' => [], 'l' => [], 'c' => [], 'v' => []];
  foreach ($datas as $d) { $o = $p; $p = max(1.0, $p * (1 + (mt_rand(-1000, 1000) / 1000) * 0.03)); $h['d'][] = $d; $h['o'][] = round($o, 2); $h['c'][] = round($p, 2); $h['h'][] = round(max($o, $p) * 1.01, 2); $h['l'][] = round(min($o, $p) * 0.99, 2); $h['v'][] = mt_rand(10, 60) * 1000000; }
  $h['ult'] = end($h['c']); file_put_contents(pi_hist_arquivo($s), gzencode(json_encode($h)));
}
$GLOBALS['PI_CDI_TESTE'] = fn() => array_fill_keys($datas, 0.0004);
$mod = pi_testar(8000);
ok($mod !== null, 'o teste rodou'); igual(count($mod['tentativas']), count(pi_entradas()) * 36, 'todas as combinações registradas');
igual(strlen($mod['manifesto']), 64, 'marca dos dados');
$cands = array_filter(array_merge($mod['regras'], $mod['curtas']), fn($r) => $r['candidata']);
foreach ($cands as $r) igual(array_keys($r['portoes']), array_keys(PI_PORTOES), 'candidata traz os sete portões');
foreach (array_merge($mod['regras'], $mod['curtas']) as $r) if (!$r['candidata']) igual($r['portoes'], [], 'quem não é candidata não é conferida');
ok(count($mod['regras']) > 0 && max(array_column($mod['tentativas'], 4)) >= 40, 'houve operações para avaliar');
$antes = conta('execucoes'); pi_lab_registra_teste($mod); igual(conta('execucoes'), $antes + 1, 'registrado');
ok(conta('experimentos') > 0, 'experimentos');
$sit = array_count_values(pi_lab('SELECT situacao FROM experimentos WHERE execucao_id=(SELECT MAX(id) FROM execucoes)')->fetchAll(PDO::FETCH_COLUMN));
echo '  (preços ao acaso: ' . count($cands) . ' candidata(s) no teste básico; situações ' . json_encode($sit) . ")\n";
// agora com um padrão plantado (quedas fortes costumam voltar): precisa haver candidata e os sete portões precisam ser calculados
foreach (array_keys($GLOBALS['PI_UNIVERSO_TESTE']) as $s) {
  $p = 20.0; $h = ['d' => [], 'o' => [], 'h' => [], 'l' => [], 'c' => [], 'v' => []];
  foreach ($datas as $i => $d) {
    $o = $p; $tres = $i >= 3 ? $p / $h['c'][$i - 3] - 1 : 0.0;
    $p = max(1.0, $p * (1 + (mt_rand(-1000, 1000) / 1000) * 0.03 + ($tres < -0.04 ? 0.02 : ($p < 15 ? 0.004 : ($p > 60 ? -0.004 : 0.0003)))));
    $h['d'][] = $d; $h['o'][] = round($o, 2); $h['c'][] = round($p, 2); $h['h'][] = round(max($o, $p) * 1.01, 2); $h['l'][] = round(min($o, $p) * 0.99, 2); $h['v'][] = mt_rand(10, 60) * 1000000;
  }
  $h['ult'] = end($h['c']); file_put_contents(pi_hist_arquivo($s), gzencode(json_encode($h)));
}
$mod = pi_testar(8000);
$cands = array_filter(array_merge($mod['regras'], $mod['curtas']), fn($r) => $r['candidata']);
ok(count($cands) > 0, 'com padrão plantado há candidata');
foreach ($cands as $r) { igual(array_keys($r['portoes']), array_keys(PI_PORTOES), 'candidata traz os sete portões'); ok(!in_array(null, $r['portoes'], true), 'todos calculados'); }
pi_lab_registra_teste($mod);
echo '  (padrão plantado: ' . count($cands) . ' candidata(s); ' . json_encode(array_count_values(pi_lab('SELECT situacao FROM experimentos WHERE execucao_id=(SELECT MAX(id) FROM execucoes)')->fetchAll(PDO::FETCH_COLUMN))) . ")\n";
ok(!pi_modelos_aprovados('C') || !array_intersect(array_map('pi_regra_chave', $cands), array_keys(pi_modelos_aprovados('C'))), 'passar no teste não admite sozinho');
$a = pi_hist_arquivo('T0013'); $h = json_decode(gzdecode(file_get_contents($a)), true); $h['c'][100] += 0.01; file_put_contents($a, gzencode(json_encode($h)));
ok(pi_manifesto_historico(array_merge(['^BVSP'], array_keys($GLOBALS['PI_UNIVERSO_TESTE'])), pi_cdi()) !== $mod['manifesto'], 'mudar um preço muda a marca');

fim();
