<?php
// Acompanhamento: ganho acima da renda fixa, abstenção, faixa de rendimento, piora com suspensão, avisos por tipo,
// capital fictício e segundo fator. Ações e valores inventados.
require __DIR__ . '/base.php';
require $RAIZ . '/_piloto.php';
require $RAIZ . '/_laboratorio.php';
require $RAIZ . '/_fator.php';

$GLOBALS['PI_AGORA_TESTE'] = strtotime('2026-12-01 10:30:00');
$GLOBALS['PI_UNIVERSO_TESTE'] = ['AAAA3' => ['Alfa', 'S1'], 'BBBB4' => ['Beta', 'S2']];

caso('Erro-padrão da média: operações do mesmo mês contam juntas');
$datas = []; for ($d = strtotime('2024-01-02'); count($datas) < 120; $d += 86400) if (date('N', $d) <= 5) $datas[] = date('Y-m-d', $d);
$ops = []; foreach ([0, 25, 50, 75, 100] as $k => $i) $ops[$datas[$i]] = [[1.0, 'AAAA3', $datas[$i + 3], [0.05, -0.03, 0.02, -0.04, 0.06][$k], []]];
$m = pi_simula($ops, $datas, [], 10000.0);
igual($m['n'], 5, 'cinco operações'); ok($m['erro'] !== null && $m['erro'] > 0.5 && $m['erro'] < 5, 'erro-padrão em % por operação');
$liq = array_map(fn($r) => ((1 + $r) * (1 - PI_CUSTO) - PI_CUSTO - 1), [0.05, -0.03, 0.02, -0.04, 0.06]); $mu = array_sum($liq) / 5;
$ep = 100 * sqrt(5 / 4 * array_sum(array_map(fn($x) => ($x - $mu) ** 2, $liq))) / 5; ok(abs($m['erro'] - $ep) < 1e-9, 'com um mês por operação, é o erro-padrão comum');
igual(pi_simula([], $datas, [], 10000.0)['erro'], null, 'sem operações não há erro');

caso('Ganho acima da renda fixa, com faixa');
$x = pi_sobre_rf(['media' => 1.0, 'prazo' => 10, 'erro' => 0.8, 'n' => 50], ['2024-01-02' => 0.0004]);
ok(abs($x['rf'] - 100 * (pow(1 + 0.0004 * (1 - PI_IR_CDB), 10) - 1)) < 1e-9, 'renda fixa líquida no prazo');
ok(abs($x['excesso'] - (1.0 - $x['rf'])) < 1e-9 && $x['de'] < 0 && $x['ate'] > 0, 'faixa passa pelo zero');
igual(pi_sobre_rf(['media' => 1.0, 'prazo' => 10], ['2024-01-02' => 0.0004])['de'], null, 'sem erro-padrão, sem faixa');
igual(pi_sobre_rf(['media' => 1.0, 'prazo' => 10], []), null, 'sem CDI, nada');

caso('Motivo da abstenção e por que a regra não vale');
$regra = ['entrada' => 'queda15', 'alvo' => 0.05, 'perda' => 0.04, 'prazo' => 5, 'aprovada' => false, 'candidata' => false, 'validacao' => ['n' => 12, 'media' => -0.2, 'anual' => 1, 'cdb' => 10, 'queda' => 10]];
ok(str_contains((string)pi_motivo_abstencao(null, null), 'primeiro cálculo'), 'sem modelo');
ok(str_contains((string)pi_motivo_abstencao(['regras' => [$regra], 'curtas' => []], []), 'A única regra testada não passou'), 'nada passou');
ok(str_contains((string)pi_motivo_abstencao(['regras' => [['candidata' => true] + $regra], 'curtas' => []], []), 'nenhuma foi aprovada'), 'candidata sem aprovação');
$ap = ['aprovada' => true] + $regra;
ok(str_contains((string)pi_motivo_abstencao(['regras' => [$ap]], ['data' => '2026-11-01', 'itens' => []]), 'desatualizados'), 'dado velho');
ok(str_contains((string)pi_motivo_abstencao(['regras' => [$ap]], ['data' => '2026-11-30', 'itens' => []]), 'não deram sinal'), 'sem sinal');
igual(pi_motivo_abstencao(['regras' => [$ap]], ['data' => '2026-11-30', 'itens' => [['aprovada' => true]]]), null, 'há indicação');
$p = pi_porque_nao($regra); ok(str_contains($p, 'poucas operações') && str_contains($p, 'não foi positiva') && str_contains($p, 'renda fixa'), 'lista os motivos');

caso('Faixa de rendimento: só com amostra, e sempre a mesma para o mesmo dado');
igual(pi_faixa_anual(array_fill(0, PI_AMOSTRA_MINIMA - 1, 0.001)), null, 'amostra pequena: nada');
mt_srand(3); $d = []; for ($i = 0; $i < 200; $i++) $d[] = 0.0005 + (mt_rand(-1000, 1000) / 1e5); mt_srand();
$f = pi_faixa_anual($d); ok($f[1] < $f[0] && $f[0] < $f[2], 'média dentro da faixa'); igual(pi_faixa_anual($d), $f, 'repetível');
$c = pi_faixa_anual(array_fill(0, 80, 0.001)); ok(abs($c[1] - 0.252) < 1e-9 && abs($c[2] - 0.252) < 1e-9, 'sem variação, faixa de um ponto');
$exc = pi_excessos([['data' => '2026-01-05', 'nav' => 1000, 'fluxo' => 0], ['data' => '2026-01-06', 'nav' => 1010, 'fluxo' => 0]], ['2026-01-05' => 0.0004, '2026-01-06' => 0.0004]);
ok(abs($exc['2026-01-06'] - (0.01 - 0.0004)) < 1e-9, 'retorno menos o CDI do intervalo');
igual(pi_compara_simuladas([]), null, 'sem simulação, sem comparação');

caso('Capital fictício: escolhido antes, C é 20% de B, depois não muda');
pi_sim_db();
ok(pi_sim_define_capital(50000) !== null, 'abaixo do mínimo');
igual(pi_sim_acao('sim_preparar', '', fn($k) => $k === 'capital' ? '20.000,00' : '')[0], true, 'preparada com R$ 20 mil');
igual([pi_sim_caixa('B'), pi_sim_caixa('C')], [2000000, 400000], 'B e C');
ok(pi_sim_define_capital(3000000) !== null, 'não muda depois');

caso('Quadro das carteiras');
$q = pi_quadro_carteiras(0);
igual(array_keys($q), ['A', 'B', 'C'], 'três linhas'); igual($q['B']['modo'], 'Desligada', 'B desligada');
ok(str_contains($q['A']['conferencia'], 'extrato da corretora ainda não conferido'), 'extrato pendente');
pi_set('abertura_conferida', '2026-12-01'); ok(str_contains(pi_quadro_carteiras(0)['A']['conferencia'], 'conferido por você em 01/12'), 'extrato conferido');

caso('Piora: indicações ao vivo negativas ou teste semanal reprovado suspendem as compras da versão');
$spec = ['entrada' => 'queda15', 'alvo' => 0.05, 'perda' => 0.04, 'prazo' => 5]; $v = pi_lab_registra($spec, 'Regra de teste', 'teste');
pi_sim('INSERT INTO approvals (kind,target,approved_by,reason,created_at) VALUES (?,?,?,?,?)', [PI_APROVACAO_SIM['B'], $v, 'dono', 't', pi_utc()]);
igual(pi_deriva(), [], 'sem histórico, sem alerta');
$grava = function (int $n, float $res) { for ($i = 0; $i < $n; $i++) pi_sql("INSERT INTO recs (data,ticker,entrada,nome,aprovada,preco,alvo,perda,prazo,status,venda_em,resultado) VALUES (?,?, 'queda15','x',1,10,0.05,0.04,5,'encerrada',?,?)", [date('Y-m-d', strtotime('2026-01-01') + $i * 86400), 'AAAA3', date('Y-m-d', strtotime('2026-01-08') + $i * 86400), $res]); };
$grava(PI_DERIVA_OPS - 1, -2.0); igual(pi_deriva(), [], 'menos que o mínimo de operações não conta');
pi_sql('DELETE FROM recs'); $grava(PI_DERIVA_OPS, -2.0);
$d = pi_deriva(); igual(array_keys($d), [$v], 'alerta'); igual($d[$v]['onde'], ['B'], 'onde está aprovada'); ok(str_contains($d[$v]['motivos'][0], 'média negativa'), 'motivo');
pi_define_limites(['max_valor_ordem_centavos' => 500000, 'max_ordens_dia' => 5, 'max_giro_dia_centavos' => 5000000, 'max_perda_dia' => 0.05], 't');
pi_muda_chave('global', 'PAPER', 't', 'dono'); pi_muda_chave('B', 'PAPER', 't', 'dono');
$br = pi_corretora_sim('B'); $br->relogio(pi_agora());
file_put_contents(PI_DADOS . '/sinais.json', json_encode(['data' => '2026-11-30', 'itens' => [['ticker' => 'AAAA3', 'entrada' => 'queda15', 'regra' => 'Regra de teste', 'alvo_pct' => 0.05, 'perda_pct' => 0.04, 'prazo' => 5, 'idade' => 0, 'preco' => 10.0, 'alvo' => 10.5, 'perda' => 9.6, 'data' => '2026-11-30', 'media' => 0.8, 'erro' => 0.4]]]));
file_put_contents(PI_DADOS . '/modelo.json', '{}');
$mercado = ['cotacoes' => ['AAAA3' => ['preco_centavos' => 1000, 'hora' => pi_agora() - 60, 'guardada' => false, 'fonte' => 'yahoo_simulacao']], 'barras' => []];
pi_piloto_entradas('B', $br, $mercado);
igual((int)pi_sim('SELECT COUNT(*) FROM orders')->fetchColumn(), 0, 'não compra');
ok(str_contains((string)pi_sim('SELECT reason FROM decisions ORDER BY id DESC LIMIT 1')->fetchColumn(), 'suspensas por piora'), 'e registra o porquê');

caso('Sem piora, a decisão guarda sinal, política, retorno esperado e incerteza; avisos separados por tipo');
pi_sql('DELETE FROM recs'); $marca = pi_sim_marca();
pi_piloto_entradas('B', $br, $mercado); pi_despacha('B', $br); pi_sincroniza('B', $br);
$dec = pi_sim("SELECT * FROM decisions WHERE kind='COMPRA' ORDER BY id DESC LIMIT 1")->fetch();
igual([$dec['signal_date'] ?? null, $dec['expected_return'] ?? null, $dec['uncertainty'] ?? null, (int)($dec['policy_version'] ?? 0) > 0], ['2026-11-30', 0.8, 0.4, true], 'colunas preenchidas');
$av = pi_sim_avisos($marca);
igual(array_keys($av), ['Simulação: ordem proposta', 'Simulação: ordem aceita'], 'um título por tipo');
ok(str_contains($av['Simulação: ordem proposta'][0], 'Dinheiro fictício') && str_contains($av['Simulação: ordem proposta'][0], 'AAAA3'), 'diz que é fictício');
igual(pi_sim_avisos(pi_sim_marca()), [], 'nada novo, nenhum aviso');
$marca = pi_sim_marca();
[$st] = pi_propoe(pi_intencao('B', 'recusa', 'ZZZZ3', 'buy', 1, 1000, $v, 'm', 'sinal'), pi_piloto_contexto($br, $mercado, 'ZZZZ3', 950));
igual(array_keys(pi_sim_avisos($marca)), ['Simulação: ordem recusada'], 'recusa é outro tipo');

caso('Teste semanal reprovado também conta como piora');
pi_lab('INSERT INTO execucoes (quando,manifesto,codigo,n_tentativas,tentativas) VALUES (?,?,?,?,?)', [pi_utc(), 'abc', 'def', 1, '[]']);
pi_lab('INSERT INTO experimentos (versao,execucao_id,quando,situacao,motivo,medidas) VALUES (?,?,?,?,?,?)', [$v, 1, pi_utc(), 'REPROVADA', 'não passou no teste básico', '{}']);
ok(str_contains(pi_deriva()[$v]['motivos'][0] ?? '', 'último teste semanal'), 'alerta pelo teste');
ok(str_contains((string)pi_lab_impede_b($v), 'carteira C') || str_contains((string)pi_lab_impede_b($v), 'piorou'), 'não sobe para a B');

caso('Segundo fator: valores de referência do padrão (RFC 6238, SHA-1)');
$k = '12345678901234567890';
foreach ([59 => '94287082', 1111111109 => '07081804', 1111111111 => '14050471', 1234567890 => '89005924', 2000000000 => '69279037', 20000000000 => '65353130'] as $t => $esp) igual(pi_totp($k, intdiv($t, 30), 8), $esp, "tempo $t");
igual(pi_base32($k), 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 'base32'); igual(pi_base32_ler(pi_base32($k)), $k, 'ida e volta'); igual(pi_base32_ler('!!'), '', 'inválido');

caso('Segundo fator: opcional, só nos botões que aumentam risco, sem reuso e com bloqueio');
igual(pi_fator_exige('sim_ligar', ''), null, 'desligado: nada muda');
pi_fator_prepara(); ok(!pi_fator_ativo(), 'preparar não liga'); ok(pi_fator_liga('000000') !== null, 'código errado não liga');
$s = pi_get('fator_novo'); $agora = fn() => pi_totp(pi_base32_ler($s), intdiv(pi_agora(), 30));
igual(pi_fator_liga($agora()), null, 'liga com o código certo'); ok(pi_fator_ativo(), 'ativo');
foreach (['sim_desligar', 'sim_pausar', 'lab_retirar', 'op', 'regra'] as $a) igual(pi_fator_exige($a, ''), null, "$a não pede código");
foreach (PI_FATOR_ACOES as $a) ok(pi_fator_exige($a, '') !== null, "$a pede código");
pi_set('fator_erros', '0'); pi_set('fator_bloqueado_ate', '0');
ok(pi_fator_exige('sim_ligar', $agora()) !== null, 'o código usado para ligar não vale de novo');
$GLOBALS['PI_AGORA_TESTE'] += 60; igual(pi_fator_exige('sim_ligar', $agora()), null, 'código seguinte vale');
pi_set('fator_erros', '0'); for ($i = 0; $i < PI_FATOR_ERROS; $i++) pi_fator_exige('sim_ligar', '000000');
$GLOBALS['PI_AGORA_TESTE'] += 60; ok(str_contains((string)pi_fator_exige('sim_ligar', $agora()), 'Muitas tentativas'), 'bloqueia depois de errar');
$GLOBALS['PI_AGORA_TESTE'] += PI_FATOR_BLOQUEIO; igual(pi_fator_exige('sim_ligar', $agora()), null, 'volta depois do prazo');
$GLOBALS['PI_AGORA_TESTE'] += 60; igual(pi_fator_desliga($agora()), null, 'desliga com código'); ok(!pi_fator_ativo(), 'desligado');
igual(pi_auditoria_quebrada(pi_db()), null, 'auditoria íntegra');
fim();
