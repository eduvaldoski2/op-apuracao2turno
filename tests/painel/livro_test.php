<?php
// F3: livro-caixa, carteiras e rendimento. Ações e valores inventados.
require __DIR__ . '/base.php';
require $RAIZ . '/_modelo.php';
$AGORA = strtotime('2026-03-10 12:00'); $GLOBALS['PI_AGORA_TESTE'] = $AGORA;

caso('T01: a abertura do livro mantém o saldo e as quantidades do banco antigo; o inferido pelo preço pode voltar');
banco_antigo($AGORA);
pi_db();
igual(pi_caixa(), 1000.0, 'saldo igual');
igual(pi_qtd_livro(), ['AAAA3' => 60, 'BBBB4' => 10], 'quantidades no livro');
igual(pi_confere_livro(), [], 'livro confere com os lançamentos');
igual((int)pi_sql("SELECT COUNT(*) FROM ops WHERE portfolio_id='A'")->fetchColumn(), 3, 'tudo na carteira A');
igual((int)pi_sql('SELECT COUNT(*) FROM ledger_entries WHERE booked_at <> ?', [$AGORA])->fetchColumn(), 0, 'abertura com a hora da migração');
igual(pi_sql("SELECT quality FROM daily_nav WHERE date='2026-01-07'")->fetchColumn(), 'legado_sem_fluxos', 'foto antiga marcada');
igual(pi_serie_nav(), [], 'fotos antigas fora do rendimento');
$n = (int)pi_sql('SELECT COUNT(*) FROM ledger_entries')->fetchColumn(); pi_migra(pi_db()); igual((int)pi_sql('SELECT COUNT(*) FROM ledger_entries')->fetchColumn(), $n, 'migrar de novo não duplica');
igual(pi_desfaz(7), null, 'desfaz o lançamento inferido');
igual(pi_caixa(), 1500.0, 'o dinheiro dele volta (10 x 50)');
igual(pi_confere_livro(), [], 'livro confere');

caso('T04: compra, venda, estorno, dividendo e desdobramento fecham o livro');
igual(pi_operacao('C', 'CCCC3', 10, 7.25, 0.55, '2026-03-09', true), null, 'compra');
igual(pi_caixa(), round(1500 - 72.5 - 0.55, 2), 'saldo em centavos exatos');
igual(pi_operacao('V', 'CCCC3', 4, 8.10, 0.20, '2026-03-10', true), null, 'venda');
igual(pi_caixa(), round(1500 - 73.05 + 32.4 - 0.2, 2), 'saldo após venda');
ok(pi_operacao('V', 'CCCC3', 99, 8.0, 0, '', true) !== null, 'não vende o que não tem');
$antes = pi_caixa();
igual(pi_provento('CCCC3', 1.23, '2026-03-10', true), null, 'provento'); igual(pi_caixa(), round($antes + 1.23, 2), 'provento soma no saldo');
igual(pi_ajusta_qtd('CCCC3', 6, '2026-03-10'), null, 'desdobramento');
igual(pi_carteira()['posicoes']['CCCC3']['qtd'], 12, 'quantidade dobrada'); igual(pi_qtd_livro()['CCCC3'], 12, 'também no livro');
ok(pi_carteira()['posicoes']['CCCC3']['custo'] > 40, 'o custo não some no desdobramento');
ok(pi_ajusta_qtd('CCCC3', -99, '') !== null, 'não fica negativo');
$ids = pi_sql("SELECT id FROM ops_validas WHERE ticker='CCCC3' ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN);
foreach ($ids as $id) igual(pi_estorna((int)$id, 'teste'), null, "estorno $id");
igual(pi_caixa(), 1500.0, 'todos os estornos devolvem o saldo'); ok(!isset(pi_qtd_livro()['CCCC3']), 'quantidade zerada');
igual((int)pi_sql('SELECT COUNT(*) FROM (SELECT event_id FROM ledger_entries GROUP BY event_id HAVING SUM(debit_minor)<>SUM(credit_minor))')->fetchColumn(), 0, 'todo evento fecha');
igual(pi_confere_livro(), [], 'livro confere');
foreach (['UPDATE ledger_entries SET debit_minor=1 WHERE id=1', 'DELETE FROM ledger_entries WHERE id=1'] as $q) { $e = null; try { pi_db()->exec($q); } catch (PDOException $x) { $e = $x; } ok($e !== null, "o livro não se altera: $q"); }
$e = null; try { pi_lanca('x:1', [['caixa', null, 0, 5]], 'teste'); } catch (RuntimeException $x) { $e = $x; } ok($e !== null, 'evento que não fecha é recusado');
$e = null; try { pi_lanca('x:2', [['caixa', null, 0, 5], ['aporte', null, 0, -5]], 'teste', null, 'S'); } catch (RuntimeException $x) { $e = $x; } ok($e !== null, 'a carteira sombra não tem dinheiro');
$e = null; try { pi_lanca('abertura:caixa', [['caixa', null, 0, 5], ['aporte', null, 0, -5]], 'teste'); } catch (PDOException $x) { $e = $x; } ok($e !== null, 'o mesmo evento não entra duas vezes');

caso('Aporte e retirada');
igual(pi_aporte(100.0), null, 'aporte'); ok(pi_aporte(-99999.0) !== null, 'retirada maior que o saldo é recusada'); igual(pi_aporte(-100.0), null, 'retirada'); igual(pi_caixa(), 1500.0, 'saldo');

caso('A liquidar em dois pregões');
igual(pi_operacao('V', 'AAAA3', 10, 12.0, 0, '2026-03-10', true), null, 'venda de hoje');
igual(pi_a_liquidar(), 12000, 'venda ainda não liquidada');
igual(pi_operacao('V', 'AAAA3', 10, 12.0, 0, '2026-03-04', true), null, 'venda antiga');
igual(pi_a_liquidar(), 12000, 'a antiga já liquidou');

caso('T05: alocação e transferência para B ou C são recusadas; a carteira A fica intacta');
igual(pi_valida_alocacao(100000, 20000), ['ok' => true, 'A' => 76000, 'B' => 20000, 'C' => 4000], 'C é 20% de B, além de B');
ok(!pi_valida_alocacao(100000, 50000)['ok'], 'A não pode ficar com 40%');
ok(!pi_valida_alocacao(100000, 41667)['ok'], 'A precisa passar da metade');
ok(pi_valida_alocacao(0, 0)['ok'], 'tudo zero'); ok(!pi_valida_alocacao(100, -1)['ok'], 'negativo');
$saldo = pi_caixa(); $n = (int)pi_sql('SELECT COUNT(*) FROM ledger_entries')->fetchColumn();
foreach ([['B', 100, 'dono'], ['C', 100, 'dono'], ['B', 100, 'sistema'], ['A', 100, 'dono'], ['B', -5, 'dono']] as [$para, $v, $ator]) ok(pi_transfere($para, $v, $ator) !== null, "negado $para $v $ator");
igual(pi_caixa(), $saldo, 'saldo de A intacto'); igual((int)pi_sql('SELECT COUNT(*) FROM ledger_entries')->fetchColumn(), $n, 'nenhum lançamento');
igual((int)pi_sql("SELECT COUNT(*) FROM audit_events WHERE acao='transferencia_negada'")->fetchColumn(), 5, 'negações registradas');
// com uma carteira habilitada e alocada (só no teste), respeita o teto e o saldo livre
pi_sql("UPDATE portfolios SET enabled=1 WHERE id='B'"); pi_sql("INSERT INTO capital_allocations (portfolio_id,amount_minor,effective_at,approved_by,reason) VALUES ('B',5000,'2026-03-10','dono','teste')");
ok(pi_transfere('B', 6000, 'dono') !== null, 'acima da alocação');
igual(pi_transfere('B', 5000, 'dono'), null, 'dentro da alocação');
igual(pi_saldo_centavos('caixa', 'B'), 5000, 'B recebeu'); igual(pi_caixa(), round($saldo - 50, 2), 'A cedeu'); igual(pi_confere_livro(), [], 'livro confere');
ok(pi_transfere('B', 1, 'dono') !== null, 'não passa do teto somando');

caso('T14: retorno no tempo, retorno do dinheiro e comparações em casos conhecidos');
$s = [['data' => '2026-01-01', 'nav' => 10000, 'fluxo' => 0], ['data' => '2026-01-02', 'nav' => 11000, 'fluxo' => 0], ['data' => '2026-01-05', 'nav' => 22000, 'fluxo' => 11000], ['data' => '2026-01-06', 'nav' => 19800, 'fluxo' => 0]];
$r = array_values(pi_retornos($s));
ok(abs($r[0] - 0.10) < 1e-12 && abs($r[1] - 0.0) < 1e-12 && abs($r[2] + 0.10) < 1e-12, 'aporte não conta como ganho');
$m = pi_medidas($s);
ok(abs($m['twr'] - (1.1 * 0.9 - 1)) < 1e-12, 'retorno no tempo: -1%');
ok(abs($m['queda'] - 0.10) < 1e-12, 'queda máxima 10%');
ok($m['mwr'] < $m['twr'], 'quem pôs mais dinheiro antes da queda ganhou menos');
$u = [['data' => '2026-01-01', 'nav' => 10000, 'fluxo' => 0], ['data' => '2026-02-01', 'nav' => 10500, 'fluxo' => 0]];
ok(abs(pi_mwr($u) - 0.05) < 1e-9, 'sem aportes, os dois retornos coincidem');
$w = [['data' => '2026-01-01', 'nav' => 10000, 'fluxo' => 0], ['data' => '2026-01-02', 'nav' => 5000, 'fluxo' => -5000]];
ok(abs(pi_medidas($w)['twr']) < 1e-12, 'retirada não é perda');
ok(pi_medidas($s)['sharpe'] === null && pi_medidas($s)['amostra_pequena'], 'amostra pequena não gera Sharpe');
// 80 pregões: carteira = 2 x índice
$serie = []; $ib = []; $cdi = []; $v = 100000; $i = 100.0; $d = strtotime('2026-01-01');
for ($k = 0; $k < 81; $k++, $d += 86400) { $data = date('Y-m-d', $d); $ri = $k ? 0.001 * (($k % 5) - 2) + 0.0002 : 0; $i *= 1 + $ri; $v = (int)round($v * (1 + 2 * $ri)); $serie[] = ['data' => $data, 'nav' => $v, 'fluxo' => 0]; $ib[$data] = $i; $cdi[$data] = 0.0004; }
$m = pi_medidas($serie, $cdi, $ib);
ok(abs($m['beta'] - 2) < 0.02, 'beta 2');
ok(abs($m['cdi'] - (1.0004 ** 80 - 1)) < 1e-12, 'CDI composto nos intervalos');
ok(abs($m['ibov'] - ($i / 100 - 1)) < 1e-12, 'índice no período');
ok($m['sharpe'] !== null && $m['sortino'] !== null, 'com amostra suficiente há Sharpe e Sortino');

caso('Foto diária e fluxos pela hora do registro');
pi_sql("DELETE FROM daily_nav WHERE quality='ok'");
$GLOBALS['PI_AGORA_TESTE'] = strtotime('2026-04-01 18:00'); pi_grava_nav('2026-04-01', 100000);
$GLOBALS['PI_AGORA_TESTE'] = strtotime('2026-04-02 11:00'); igual(pi_aporte(200.0), null, 'aporte'); igual(pi_provento('AAAA3', 3.0, '2026-04-02', true), null, 'provento');
$GLOBALS['PI_AGORA_TESTE'] = strtotime('2026-04-02 18:00'); pi_grava_nav('2026-04-02', 120300);
$sn = pi_serie_nav(); igual($sn[1]['fluxo'], 20000, 'aporte é fluxo; provento não'); ok(abs(array_values(pi_retornos($sn))[0] - 300 / 120000) < 1e-12, 'provento é ganho');
caso('Corrigir preço preserva cronologia, venda parcial e livro-caixa');
$saldo = pi_caixa(); $real = pi_carteira()['realizado'];
igual(pi_operacao('C', 'ZZZZ3', 10, 10.0, 0, '2026-04-02', true), null, 'compra');
$id = (int)pi_db()->lastInsertId();
$id = (int)pi_sql("SELECT id FROM ops_validas WHERE ticker='ZZZZ3' AND tipo='C'")->fetchColumn();
igual(pi_operacao('V', 'ZZZZ3', 4, 12.0, 0, '2026-04-02', true), null, 'venda no mesmo dia');
igual(pi_corrige_compra($id, 9.0), null, 'corrige mesmo com venda parcial');
igual(pi_qtd('ZZZZ3'), 6, 'quantidade inalterada');
igual(pi_carteira()['posicoes']['ZZZZ3']['custo'], 54.0, 'preço médio corrigido');
igual(pi_carteira()['realizado'], $real + 12.0, 'lucro realizado recalculado');
igual(pi_caixa(), round($saldo - 90 + 48, 2), 'caixa acompanha a diferença');
igual(pi_confere_livro(), [], 'livro confere');
ok(pi_corrige_compra($id, 8.0) !== null, 'não corrige o lançamento estornado novamente');
$novo = (int)pi_sql("SELECT id FROM ops_validas WHERE ticker='ZZZZ3' AND tipo='C'")->fetchColumn();
igual(pi_corrige_compra($novo, 8.0), null, 'segunda correção');
igual(pi_carteira()['posicoes']['ZZZZ3']['custo'], 48.0, 'ordem cronológica preservada');
igual(pi_confere_livro(), [], 'livro confere após segunda correção');
$saldo = pi_caixa();
igual(pi_operacao('C', 'YYYY3', 5, 10.0, 0, '', false), null, 'posição inicial sem caixa');
$id = (int)pi_sql("SELECT id FROM ops_validas WHERE ticker='YYYY3'")->fetchColumn();
igual(pi_corrige_compra($id, 11.0), null, 'corrige posição inicial');
igual(pi_caixa(), $saldo, 'não mexe no caixa da posição inicial');
igual(pi_carteira()['posicoes']['YYYY3']['custo'], 55.0, 'custo corrigido');
igual(pi_confere_livro(), [], 'livro confere');
fim();
