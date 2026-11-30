<?php
require __DIR__ . '/base.php';
require $RAIZ . '/_modelo.php';
$AGORA = strtotime('2026-03-10 12:00'); $GLOBALS['PI_AGORA_TESTE'] = $AGORA;

caso('T16: se a cópia de segurança falha, o banco antigo não é alterado');
banco_antigo($AGORA);
file_put_contents(PI_DADOS . '/backups', 'um arquivo no lugar da pasta');
$antes = hash_file('sha256', PI_DADOS . '/painel.sqlite');
$erro = null; try { pi_db(); } catch (RuntimeException $e) { $erro = $e->getMessage(); }
ok($erro !== null, 'a abertura do banco levanta erro');
igual(hash_file('sha256', PI_DADOS . '/painel.sqlite'), $antes, 'arquivo do banco intacto');
unlink(PI_DADOS . '/backups');

caso('T01: migração do banco antigo preserva contagens, identificadores, saldo e posições');
$velho = pi_abre_arquivo(PI_DADOS . '/painel.sqlite'); $n0 = pi_contagens($velho);
$ids0 = $velho->query('SELECT group_concat(id) FROM (SELECT id FROM ops ORDER BY id)')->fetchColumn(); $velho = null;
pi_db();
$n1 = pi_contagens(pi_db()); foreach ($n0 as $t => $n) if ($t !== 'config') igual($n1[$t], $n, "linhas de $t");
igual(pi_sql('SELECT group_concat(id) FROM (SELECT id FROM ops ORDER BY id)')->fetchColumn(), $ids0, 'ids dos lançamentos');
igual(pi_caixa(), 1000.0, 'saldo');
$c = pi_carteira(); igual($c['posicoes']['AAAA3']['qtd'], 60, 'posição AAAA3'); igual($c['posicoes']['BBBB4']['qtd'], 10, 'posição BBBB4');
igual((int)pi_sql('SELECT COUNT(*) FROM schema_migrations')->fetchColumn(), 3, 'todas as versões registradas');
$copias = glob(PI_DADOS . '/backups/*antes-v*.sqlite'); igual(count($copias), 1, 'uma cópia antes de migrar');
ok(pi_backup_valido($copias[0]), 'a cópia confere');
igual(pi_contagens(pi_abre_arquivo($copias[0]))['ops'], 3, 'a cópia tem o banco antigo');
ok(!in_array('estado', pi_colunas(pi_abre_arquivo($copias[0]), 'ordens'), true), 'a cópia é anterior à mudança');
igual(pi_sql('SELECT qualidade FROM ops WHERE id=7')->fetchColumn(), 'a_conferir', 'lançamento inferido pelo preço fica a conferir');
igual(count(pi_a_conferir()), 1, 'um a conferir');
igual((int)pi_sql("SELECT COUNT(*) FROM ordens WHERE estado='anotada' AND validade_tipo='desconhecida'")->fetchColumn(), 2, 'ordens antigas: validade desconhecida');
pi_migra(pi_db()); igual(count(glob(PI_DADOS . '/backups/*.sqlite')), 1, 'rodar de novo não migra nem copia');

caso('T03: ordem antiga sem validade não vira provável, mesmo com o preço atingido');
$curtas = ['CCCC3' => ['barras' => [barra($AGORA - 3600, 7.0, 8.5, 7.5)]], 'AAAA3' => ['barras' => [barra($AGORA - 3600, 14.0, 16.0, 15.5)]]];
igual(pi_confere_ordens($curtas), [], 'nenhum aviso');
igual(pi_valem_ate_cancelar(), 2, 'o dono informa a validade das duas');
igual(pi_confere_ordens($curtas), [], 'preços de antes da informação não contam');

caso('T03: ordem válida com preço atingido fica provável; saldo e posições não mudam');
$GLOBALS['PI_AGORA_TESTE'] = $AGORA + 86400; $depois = ['CCCC3' => ['barras' => [barra($AGORA + 80000, 7.0, 8.5, 7.5)]]];
$caixa = pi_caixa(); $n = (int)pi_sql('SELECT COUNT(*) FROM ops')->fetchColumn();
$av = pi_confere_ordens($depois); igual(count($av), 1, 'um aviso');
ok(str_starts_with($av[0] ?? '', 'Provável execução'), 'o aviso diz que é provável');
igual(pi_sql('SELECT estado FROM ordens WHERE id=4')->fetchColumn(), 'provavel', 'estado provável');
igual(pi_caixa(), $caixa, 'saldo intacto'); igual((int)pi_sql('SELECT COUNT(*) FROM ops')->fetchColumn(), $n, 'nenhum lançamento');
igual(pi_confere_ordens($depois), [], 'não avisa de novo');

caso('"Não executou" volta a anotada e ignora o que já passou');
igual(pi_nao_executou(4), null, 'aceita');
igual(pi_confere_ordens($depois), [], 'a mesma barra não marca de novo');

caso('T03: ordem vencida não é marcada nem reaberta');
$id = pi_nova_ordem('C', 'DDDD3', 5, 20.0, '2026-03-12');
$GLOBALS['PI_AGORA_TESTE'] = strtotime('2026-03-16 12:00');
$tarde = ['DDDD3' => ['barras' => [barra(strtotime('2026-03-16 11:00'), 19.0, 21.0, 20.5)]]];
igual(pi_confere_ordens($tarde), [], 'preço depois do vencimento não conta');
ok(!in_array($id, array_map(fn($o) => (int)$o['id'], pi_ordens_abertas()), true), 'não aparece como aberta');
igual(count(pi_expira_ordens()), 1, 'expira uma vez'); igual(pi_expira_ordens(), [], 'não repete');
igual(pi_sql('SELECT estado FROM ordens WHERE id=?', [$id])->fetchColumn(), 'expirada', 'expirada');
ok(pi_nao_executou($id) !== null, 'não reabre');
igual(pi_reservado(), 160.0, 'vencida não reserva dinheiro');

caso('Só a confirmação do dono mexe no saldo; execução parcial deixa o resto anotado');
$caixa = pi_caixa();
igual(pi_confirma_ordem(4, 7.9, 8, '2026-03-16', true), null, 'confirma 8 de 20');
igual(pi_caixa(), round($caixa - 8 * 7.9, 2), 'saldo desce o valor executado');
igual((int)pi_sql('SELECT qtd FROM ordens WHERE id=4')->fetchColumn(), 12, 'restam 12');
igual(pi_carteira()['posicoes']['CCCC3']['qtd'], 8, 'posição de 8');
ok(pi_confirma_ordem(4, 7.9, 13, '', true) !== null, 'não aceita mais que a ordem');
igual(pi_confirma_ordem(4, null, 12, '', true), null, 'confirma o resto');
igual(pi_sql('SELECT estado FROM ordens WHERE id=4')->fetchColumn(), 'executada', 'ordem encerrada, não apagada');
ok(pi_confirma_ordem(4, 7.9, 1, '', true) !== null, 'não confirma duas vezes');

caso('Estorno: nada é apagado e o saldo volta');
$u = (int)pi_sql('SELECT MAX(id) FROM ops')->fetchColumn(); $caixa = pi_caixa(); $n = (int)pi_sql('SELECT COUNT(*) FROM ops')->fetchColumn();
igual(pi_estorna($u, 'teste'), null, 'estorna');
igual((int)pi_sql('SELECT COUNT(*) FROM ops')->fetchColumn(), $n, 'a linha continua lá');
igual(pi_caixa(), round($caixa + 12 * 8.0, 2), 'saldo devolvido'); igual(pi_carteira()['posicoes']['CCCC3']['qtd'], 8, 'posição recalculada');
ok(pi_estorna($u, 'de novo') !== null, 'não estorna duas vezes');
$caixa = pi_caixa(); igual(pi_estorna(9, 'legado'), null, 'estorna lançamento antigo');
igual(pi_caixa(), $caixa, 'lançamento antigo, que não se sabe se mexeu no saldo, não altera o saldo');

caso('Lançamento antigo inferido: "não executou" estorna e reabre a ordem sem validade');
$caixa = pi_caixa(); igual(pi_desfaz(7), null, 'desfaz');
igual(pi_caixa(), round($caixa + 500.0, 2), 'saldo volta'); ok(!isset(pi_carteira()['posicoes']['BBBB4']), 'posição sai');
igual(pi_sql('SELECT validade_tipo FROM ordens ORDER BY id DESC LIMIT 1')->fetchColumn(), 'desconhecida', 'ordem reaberta a confirmar');

caso('Substituir por importação: cópia antes e nada apagado');
$n = (int)pi_sql('SELECT COUNT(*) FROM ops')->fetchColumn(); $nc = count(glob(PI_DADOS . '/backups/*.sqlite'));
[$bom] = pi_importar("SALDO;300,00\nCOMPRA;EEEE3;3;10,00\nORDEM;COMPRA;EEEE3;1;9,00", true);
ok($bom, 'importou'); igual((int)pi_sql('SELECT COUNT(*) FROM ops')->fetchColumn(), $n + 1, 'os antigos ficam guardados');
igual(array_keys(pi_carteira()['posicoes']), ['EEEE3'], 'carteira substituída');
igual(count(pi_ordens_abertas()), 1, 'só a ordem nova aberta'); igual(count(glob(PI_DADOS . '/backups/*.sqlite')), $nc + 1, 'cópia feita antes');
[$bom] = pi_importar("COMPRA;EEEE3;1;10,00\nLIXO", false); ok(!$bom, 'linha ruim recusa tudo'); igual(pi_carteira()['posicoes']['EEEE3']['qtd'], 3, 'nada entrou pela metade');
rename(PI_DADOS . '/backups', PI_DADOS . '/backups-guardadas'); file_put_contents(PI_DADOS . '/backups', 'x');
[$bom, $m] = pi_importar('COMPRA;EEEE3;1;10,00', true); ok(!$bom && str_contains($m, 'cópia'), 'sem cópia, não substitui'); igual(pi_carteira()['posicoes']['EEEE3']['qtd'], 3, 'carteira intacta');
unlink(PI_DADOS . '/backups'); rename(PI_DADOS . '/backups-guardadas', PI_DADOS . '/backups');

caso('Print ajusta um lançamento inferido por estorno, sem sobrescrever');
pi_sql("INSERT INTO ops (id,tipo,ticker,data,qtd,preco,auto,exato,origem,qualidade,mexeu_caixa) VALUES (90,'C','FFFF3','2026-03-01',4,25.0,1,1,'inferida_pelo_preco','a_conferir',1)");
pi_lanca('op:90', pi_linhas_op(['tipo' => 'C', 'ticker' => 'FFFF3', 'qtd' => 4, 'preco' => 25.0, 'taxas' => 0], true), 'teste', '2026-03-01');
$caixa = pi_caixa();
[$bom] = pi_importar_print([['tipo' => 'operacao', 'lado' => 'C', 'ticker' => 'FFFF3', 'qtd' => 4, 'preco' => '24,80', 'data' => '2026-03-01']], true);
ok($bom, 'importou'); ok(pi_sql('SELECT estornado_em FROM ops WHERE id=90')->fetchColumn() !== null, 'o inferido foi estornado');
igual((float)pi_sql('SELECT preco FROM ops WHERE id=90')->fetchColumn(), 25.0, 'sem sobrescrever o preço antigo');
igual(pi_caixa(), round($caixa + 0.2 * 4, 2), 'saldo acompanha a diferença'); igual(pi_carteira()['posicoes']['FFFF3']['qtd'], 4, 'sem duplicar');
igual(pi_confere_livro(), [], 'livro confere depois de importar e ajustar');

caso('Auditoria: cadeia íntegra, e não se altera nem se apaga');
igual(pi_auditoria_quebrada(pi_db()), null, 'cadeia inteira');
ok((int)pi_sql('SELECT COUNT(*) FROM audit_events')->fetchColumn() > 10, 'há registros');
foreach (['UPDATE audit_events SET dados=\'x\' WHERE id=1', 'DELETE FROM audit_events WHERE id=1'] as $q) { $e = null; try { pi_db()->exec($q); } catch (PDOException $x) { $e = $x; } ok($e !== null, "bloqueado: $q"); }
$alt = PI_DADOS . '/adulterado.sqlite'; pi_db()->exec('VACUUM INTO ' . pi_db()->quote($alt));
$x = pi_abre_arquivo($alt); $x->exec('DROP TRIGGER audit_sem_alterar'); $x->exec("UPDATE audit_events SET dados='{}' WHERE id=2"); igual(pi_auditoria_quebrada($x), 2, 'adulteração é percebida');

caso('T10: o teste automático não aprova; arquivo antigo dizendo "aprovada" não vale');
$regra = ['entrada' => 'queda15', 'nome' => 'inventada', 'alvo' => 0.05, 'perda' => 0.08, 'prazo' => 10, 'aprovada' => true];
$sinal = ['ticker' => 'AAAA3', 'entrada' => 'queda15', 'alvo' => 10.5, 'perda' => 9.2, 'alvo_pct' => 0.05, 'perda_pct' => 0.08, 'prazo' => 10, 'aprovada' => true];
file_put_contents(PI_DADOS . '/modelo.json', json_encode(['quando' => date('c'), 'regras' => [$regra], 'curtas' => []]));
file_put_contents(PI_DADOS . '/sinais.json', json_encode(['data' => '2026-03-16', 'itens' => [$sinal]]));
igual(pi_modelo()['regras'][0]['aprovada'], false, 'regra não aprovada'); igual(pi_modelo()['regras'][0]['candidata'], true, 'fica como candidata');
igual(pi_json('sinais')['itens'][0]['aprovada'], false, 'sinal não aprovado');
ok(!preg_match('/\$c\[\'aprovada\'\]\s*=\s*\$v/', file_get_contents($RAIZ . '/_modelo.php')), 'o teste não grava aprovação');
pi_sql('INSERT INTO aprovacoes (chave,criada,por,motivo,validade) VALUES (?,?,?,?,?)', [pi_regra_chave($regra), date('c'), 'teste', 'inventada', '2026-12-31']);
igual(pi_json('sinais')['itens'][0]['aprovada'], true, 'com aprovação registrada, vale');
file_put_contents(PI_DADOS . '/sinais.json', json_encode(['data' => '2026-03-16', 'itens' => [array_merge($sinal, ['perda_pct' => 0.15])]]));
igual(pi_json('sinais')['itens'][0]['aprovada'], false, 'mudou um parâmetro, a aprovação não vale');
file_put_contents(PI_DADOS . '/sinais.json', json_encode(['data' => '2026-03-16', 'itens' => [$sinal]]));
pi_sql('UPDATE aprovacoes SET revogada=?', [date('c')]); igual(pi_json('sinais')['itens'][0]['aprovada'], false, 'revogada deixa de valer');

caso('Restauração: volta à cópia e guarda o banco que existia');
$copia = pi_backup(pi_db(), 'ponto'); $caixa = pi_caixa(); pi_define_caixa(999999, 'teste');
$r = PI_DADOS; $cmd = 'PI_TMP=' . escapeshellarg($r) . ' php -r ' . escapeshellarg('require "' . __DIR__ . '/base.php"; echo basename(pi_restaura("' . $copia . '"));');
$guardado = trim((string)shell_exec($cmd));
ok(str_contains($guardado, 'antes-de-restaurar'), 'guardou o banco anterior');
igual((float)pi_abre_arquivo(PI_DADOS . '/painel.sqlite')->query("SELECT SUM(debit_minor - credit_minor) FROM ledger_entries WHERE portfolio_id='A' AND account='caixa'")->fetchColumn() / 100, $caixa, 'saldo da cópia de volta');
file_put_contents($copia, 'estragada', FILE_APPEND); ok(!pi_backup_valido($copia), 'cópia alterada é recusada');
fim();
