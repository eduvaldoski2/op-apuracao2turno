<?php
// Operação simulada: risco, ordens, falhas da corretora, chave de parar e piloto. Ações e valores inventados.
require __DIR__ . '/base.php';
require $RAIZ . '/_piloto.php';

$T0 = strtotime('2026-12-01 10:30:00');   // terça-feira com pregão
$GLOBALS['PI_AGORA_TESTE'] = $T0;
$GLOBALS['PI_UNIVERSO_TESTE'] = ['AAAA3' => ['Alfa', 'S1'], 'BBBB4' => ['Beta', 'S2'], 'CCCC3' => ['Gama', 'S3'], 'DDDD3' => ['Delta', 'S4'], 'EEEE3' => ['Epsilon', 'S1']];
const LIMITES = ['max_valor_ordem_centavos' => 500000, 'max_ordens_dia' => 20, 'max_giro_dia_centavos' => 5000000, 'max_perda_dia' => 0.05];

// banco de simulação novo, com corretora de mentira que aceita falhas
function novo(bool $ligada = true, bool $limites = true): PiCorretoraFalha {
  static $n = 0; $n++;
  foreach (glob(PI_DADOS . '/paper*') as $a) unlink($a);
  pi_sim_db();
  $br = new PiCorretoraFalha(PI_DADOS . '/paper_corretora.sqlite', 'SIM-B', 0.001, pi_agora());
  $c = new PiCorretoraFalha(PI_DADOS . '/paper_corretora.sqlite', 'SIM-C', 0.001, pi_agora());
  pi_sim_prepara(['B' => $br, 'C' => $c]);
  if ($limites) pi_define_limites(LIMITES, 'teste');
  if ($ligada) { pi_muda_chave('global', 'PAPER', 't', 'dono'); pi_muda_chave('B', 'PAPER', 't', 'dono'); }
  return $br;
}
function ctx(array $x = [], int $preco = 1000): array {
  $precos = ['AAAA3' => 1000, 'BBBB4' => 1000, 'CCCC3' => 1000, 'DDDD3' => 1000, 'EEEE3' => 1000];
  return array_replace(['ambiente' => 'paper', 'agora' => pi_agora(), 'modelos' => ['v1' => ''], 'manifesto_atual' => 'm1', 'corretora_ok' => true, 'saude_ok' => true,
    'instrumentos' => array_keys($precos), 'cotacao' => ['preco_centavos' => $preco, 'hora' => pi_agora() - 60, 'guardada' => false, 'fonte' => 'yahoo_simulacao'],
    'precos' => $precos, 'setores' => ['AAAA3' => 'S1', 'BBBB4' => 'S2', 'CCCC3' => 'S3', 'DDDD3' => 'S4', 'EEEE3' => 'S1'], 'stop_centavos' => 950], $x);
}
function ordem(string $id, int $q = 100, string $t = 'AAAA3', string $lado = 'buy', int $lim = 1000, array $x = []): array {
  return array_replace(pi_intencao('B', $id, $t, $lado, $q, $lim, 'v1', 'm1', 'sinal'), $x);
}
function estado(string $cid): string { return (string)pi_sim('SELECT status FROM orders WHERE client_order_id=?', [$cid])->fetchColumn(); }
function envia(PiCorretora $br, string $id, int $q = 100, string $t = 'AAAA3'): string {
  [$st, $cid, $cod] = pi_propoe(ordem($id, $q, $t), ctx());
  if ($st !== 'RESERVADA') throw new Exception("ordem de teste vetada: " . implode(',', $cod));
  pi_despacha('B', $br); return $cid;
}
function bar(int $depois, float $preco, ?int $vol = 1000000, ?float $baixa = null): array { return [pi_agora() + $depois, $preco, $preco + 0.02, $baixa ?? $preco - 0.02, $preco, $vol]; }
function avanca(int $s, PiCorretoraSimulada ...$brs): void { $GLOBALS['PI_AGORA_TESTE'] = pi_agora() + $s; foreach ($brs as $b) $b->relogio(pi_agora()); }
function volta_hora(): void { global $T0; $GLOBALS['PI_AGORA_TESTE'] = $T0; }
function codigos(array $intencao, array $c): array { return pi_propoe($intencao, $c)[2]; }

caso('Desligada por padrão; não há ambiente real; limites do dono em branco vetam');
$br = novo(false, false);
igual(pi_estado('B'), 'OFF', 'começa desligada');
$c = codigos(ordem('a1'), ctx());
ok(in_array('CHAVE_DESLIGADA', $c, true) && in_array('LIMITE_NAO_DEFINIDO', $c, true), 'sem chave e sem limites: vetada');
ok(pi_muda_chave('B', 'LIVE_ENABLED', 'x', 'dono') !== null, 'não existe estado de operação real');
pi_muda_chave('global', 'PAPER', 't', 'dono'); pi_muda_chave('B', 'PAPER', 't', 'dono');
ok(in_array('LIMITE_NAO_DEFINIDO', codigos(ordem('a2'), ctx()), true), 'ligada mas sem os quatro limites: nenhuma compra');
ok(pi_define_limites(['max_valor_ordem_centavos' => 1000], 'x') !== null, 'limites incompletos são recusados');
igual(pi_define_limites(LIMITES, 'teste'), null, 'limites completos aceitos');
ok(in_array('POLITICA_DIFERENTE', codigos(ordem('a3', 10, 'AAAA3', 'buy', 1000, ['policy_version' => 1]), ctx()), true), 'intenção feita com limites antigos é vetada');
ok(in_array('AMBIENTE_NAO_PAPER', codigos(ordem('a4', 10, 'AAAA3', 'buy', 1000, ['environment' => 'live']), ctx()), true), 'intenção para ambiente real é vetada');

caso('Controle de risco: cada violação veta com o motivo certo');
$br = novo();
$espera = [
  [ordem('r1', 100, 'ZZZZ3'), ctx(), 'INSTRUMENTO_DESCONHECIDO'], [ordem('r2'), ctx(['modelos' => []]), 'MODELO_NAO_APROVADO'],
  [ordem('r3'), ctx(['modelos' => ['v1' => '2026-11-01']]), 'MODELO_VENCIDO'], [ordem('r4'), ctx(['manifesto_atual' => 'm2']), 'DADOS_MUDARAM'],
  [ordem('r5', 100, 'AAAA3', 'buy', 1100), ctx(), 'PRECO_FORA_DA_BANDA'], [ordem('r6', 250), ctx(), 'CONCENTRACAO_ATIVO'],
  [ordem('r7', 100), ctx(['stop_centavos' => 800]), 'RISCO_POR_OPERACAO'], [ordem('r8'), ctx(['stop_centavos' => 0]), 'SEM_STOP'],
  [ordem('r9', 10, 'AAAA3', 'sell'), ctx(), 'SEM_POSICAO'], [ordem('r10', 100, 'AAAA3', 'buy', 1000, ['expires_at' => pi_utc(pi_agora() - 1)]), ctx(), 'INTENCAO_VENCIDA'],
  [ordem('r11'), ctx(['saude_ok' => false]), 'SAUDE'], [ordem('r12'), ctx(['setores' => []]), 'SETOR_DESCONHECIDO'],
];
foreach ($espera as [$i, $c, $cod]) ok(in_array($cod, codigos($i, $c), true), "veta por $cod");
ok(in_array('INTENCAO_REPETIDA', codigos(ordem('r1', 100, 'ZZZZ3'), ctx()), true), 'a mesma intenção não é avaliada duas vezes');
igual((int)pi_sim('SELECT COUNT(*) FROM reservations')->fetchColumn(), 0, 'veto não reserva nada');
igual((int)pi_sim('SELECT COUNT(*) FROM outbox')->fetchColumn(), 0, 'veto não vai para a fila');

caso('T12: cotação velha, feriado, ano sem calendário e corretora fora do ar não geram risco novo');
ok(in_array('COTACAO_VELHA', codigos(ordem('t1'), ctx(['cotacao' => ['preco_centavos' => 1000, 'hora' => pi_agora() - 3600, 'guardada' => false, 'fonte' => 'yahoo_simulacao']])), true), 'cotação de uma hora atrás');
ok(in_array('FONTE_NAO_AUTORIZADA', codigos(ordem('t2'), ctx(['cotacao' => ['preco_centavos' => 1000, 'hora' => pi_agora(), 'guardada' => false, 'fonte' => 'outra']])), true), 'fonte não listada');
foreach (['2026-12-25 11:00' => 'SEM_PREGAO', '2026-12-05 11:00' => 'SEM_PREGAO', '2026-12-01 09:00' => 'SEM_PREGAO', '2028-03-01 11:00' => 'CALENDARIO_NAO_CONFIRMADO'] as $q => $cod) {
  $GLOBALS['PI_AGORA_TESTE'] = strtotime($q); ok(in_array($cod, codigos(ordem("t-$q"), ctx()), true), "$q: $cod");
}
volta_hora();
$br->falha = ['fora' => true];
ok(in_array('CORRETORA_FORA', codigos(ordem('t3'), ctx(['corretora_ok' => $br->health()])), true), 'corretora fora do ar');
$br->falha = [];
[$st, $cid] = pi_propoe(ordem('t4'), ctx()); $br->falha = ['fora' => true]; pi_despacha('B', $br);
igual(estado($cid), 'RESERVADA', 'fora do ar na hora do envio: espera, sem enviar'); igual($br->envios, 0, 'nada foi enviado');
$br->falha = []; avanca(600, $br); pi_despacha('B', $br);
igual(estado($cid), 'REJEITADA', 'autorização vencida não é usada depois'); igual($br->envios, 0, 'continua sem envio');
volta_hora();

caso('T07: sem resposta, repetição, execução parcial e cancelamento');
$br = novo(); $br->falha = ['submit' => 'timeout_recebeu']; $cid = envia($br, 'x1');
igual(estado($cid), 'DESCONHECIDA', 'sem resposta fica desconhecida'); $br->falha = [];
pi_despacha('B', $br); pi_despacha('B', $br); igual($br->envios, 1, 'nunca reenvia às cegas');
pi_sincroniza('B', $br); igual(estado($cid), 'ACEITA', 'consultando pelo nosso identificador, descobre que foi aceita');

$br = novo(); $br->falha = ['submit' => 'timeout_sem_receber']; $cid = envia($br, 'x2'); $br->falha = [];
pi_sincroniza('B', $br); igual(estado($cid), 'DESCONHECIDA', 'logo depois ainda não conclui nada');
avanca(660, $br); pi_sincroniza('B', $br); igual(estado($cid), 'REJEITADA', 'passados 10 minutos e a corretora não tem: rejeitada');
igual(pi_sim_caixa_livre('B'), PI_SIM_CAPITAL['B'], 'a reserva é devolvida'); igual($br->envios, 1, 'e não houve segundo envio'); volta_hora();

$br = novo(); $cid = envia($br, 'x3', 100); pi_sincroniza('B', $br);
$br->simula(['AAAA3' => [bar(300, 9.98, 4000)]]); pi_sincroniza('B', $br);   // 1% de 4.000 = 40 ações
igual(estado($cid), 'PARCIAL', 'execução parcial'); igual(pi_sim_posicoes('B'), ['AAAA3' => 40], 'posição parcial');
$br->simula(['AAAA3' => [bar(300, 9.98, 4000)]]); pi_sincroniza('B', $br); igual(pi_sim_posicoes('B'), ['AAAA3' => 40], 'a mesma barra, vista no ciclo seguinte, não executa de novo');
ok(pi_sim_caixa_livre('B') < pi_sim_caixa('B'), 'o resto continua reservado');
$br->falha = ['duplica' => true, 'embaralha' => true]; pi_sim_set('cursor_B', '0'); pi_sincroniza('B', $br); pi_sincroniza('B', $br); $br->falha = [];
igual(pi_sim_posicoes('B'), ['AAAA3' => 40], 'eventos repetidos não contam duas vezes');
$br->simula(['AAAA3' => [bar(600, 9.98, 100000)]]); pi_sincroniza('B', $br);
igual(estado($cid), 'EXECUTADA', 'completa'); igual(pi_sim_posicoes('B'), ['AAAA3' => 100], 'nunca passa do autorizado');
igual(pi_sim_caixa('B'), PI_SIM_CAPITAL['B'] - 99800 - 100, 'caixa: preço da abertura mais custo');
igual(pi_concilia('B', $br), [], 'conciliação confere'); igual(pi_chave('B')['state'], 'PAPER', 'sem incidente');

$cid = envia($br, 'x4', 50, 'BBBB4'); pi_sincroniza('B', $br);
ok(pi_pede_cancelamento($cid), 'pede cancelamento'); pi_despacha('B', $br); pi_sincroniza('B', $br);
igual(estado($cid), 'CANCELADA', 'cancelada');
igual((int)pi_sim("SELECT COUNT(*) FROM reservations WHERE status='ativa'")->fetchColumn(), 0, 'nada fica reservado');
$br->falha = ['submit' => 'rejeita']; $cid = envia($br, 'x5', 50, 'CCCC3'); $br->falha = []; pi_sincroniza('B', $br);
igual(estado($cid), 'REJEITADA', 'recusa da corretora');

caso('T08: queda depois de gravar a fila, e eventos fora de ordem, convergem');
foreach (['recebeu' => 'ACEITA', 'nao-recebeu' => 'REJEITADA'] as $caso => $fim) {
  volta_hora(); $br = novo(); [, $cid] = pi_propoe(ordem("q-$caso"), ctx());
  // o programa cai logo depois de marcar "tentando"
  pi_transita($cid, 'ENVIO_PENDENTE', "enviar-$cid"); pi_sim("UPDATE outbox SET status='tentando' WHERE client_order_id=?", [$cid]);
  if ($caso === 'recebeu') $br->submit(['client_order_id' => $cid, 'instrument_id' => 'AAAA3', 'side' => 'buy', 'quantity' => 100, 'limit_minor' => 1000, 'time_in_force' => 'DAY']);
  $antes = $br->envios; pi_despacha('B', $br);
  igual(estado($cid), 'DESCONHECIDA', "$caso: retomada não reenvia"); igual($br->envios, $antes, "$caso: nenhum envio novo");
  avanca(660, $br); pi_sincroniza('B', $br); igual(estado($cid), $fim, "$caso: converge pela consulta");
}
volta_hora(); $br = novo(); $cid = envia($br, 'q3', 100);
$br->simula(['AAAA3' => [bar(300, 10.0, 6000)]]); $br->simula(['AAAA3' => [bar(600, 10.0, 6000)]]);
$ev = $br->subscribe_events(0); ok(count($ev) === 3, 'aceite e duas execuções');
foreach (array_reverse($ev) as $e) pi_aplica_evento($e); foreach ($ev as $e) pi_aplica_evento($e);
igual(estado($cid), 'EXECUTADA', 'de trás para a frente e repetido: executada');
igual(pi_sim_posicoes('B'), ['AAAA3' => 100], 'posição certa'); igual(pi_chave('B')['state'], 'PAPER', 'sem incidente falso');

caso('Incidente: execução além do autorizado ou ordem que o sistema não criou travam a carteira');
$br = novo(); $cid = envia($br, 'i1', 10); pi_sincroniza('B', $br);
$br->injeta(['tipo' => 'execucao', 'client_order_id' => $cid, 'exec_id' => 'extra', 'qty' => 11, 'price_minor' => 1000, 'fees_minor' => 0]); pi_sincroniza('B', $br);
igual(pi_chave('B')['state'], 'INCIDENT_LOCKED', 'travada'); igual(pi_sim_posicoes('B'), [], 'a execução a mais não entra');
ok(in_array('INCIDENTE', codigos(ordem('i2', 10, 'BBBB4'), ctx()), true), 'travada não compra');
ok(pi_muda_chave('B', 'OFF', '', 'sistema') !== null, 'só o dono destrava');
ok(pi_muda_chave('B', 'PAPER', 'ok', 'dono') !== null, 'não religa direto');
ok(pi_muda_chave('B', 'OFF', 'ok', 'dono') !== null, 'sem conciliação limpa depois do incidente, não destrava');
avanca(5, $br); igual(pi_concilia('B', $br), [], 'conciliação limpa'); igual(pi_muda_chave('B', 'OFF', 'conferido', 'dono'), null, 'destrava e fica desligada');
volta_hora(); $br = novo();
$br->injeta(['tipo' => 'aceito', 'client_order_id' => 'NAO-E-NOSSA']); pi_sincroniza('B', $br);
igual(pi_chave('B')['state'], 'INCIDENT_LOCKED', 'ordem desconhecida trava');
$br = novo(); $br->deposita(-100);
ok(pi_concilia('B', $br) !== [], 'caixa diferente aparece'); igual(pi_chave('B')['state'], 'INCIDENT_LOCKED', 'divergência trava');

caso('T13: a chave de parar sobrevive a reinício e a simulação não aceita corretora real');
$br = novo(); pi_muda_chave('global', 'OFF', 'parar', 'dono');
$filho = 'putenv("PI_TMP=' . PI_DADOS . '"); define("PI_DADOS", getenv("PI_TMP")); require ' . var_export($RAIZ . '/_lib.php', true) . '; require ' . var_export($RAIZ . '/_oms.php', true) . '; echo pi_estado("B");';
igual(trim((string)shell_exec('php -r ' . escapeshellarg($filho))), 'OFF', 'outro processo lê a chave desligada');
igual(pi_estado('B'), 'OFF', 'geral desligada vence a da carteira');
$falsa = new class(PI_DADOS . '/outra.sqlite') extends PiCorretoraSimulada { public function ambiente(): string { return 'live'; } };
$recusou = false; try { pi_despacha('B', $falsa); } catch (RuntimeException $e) { $recusou = true; } ok($recusou, 'envio para ambiente real é recusado');
$recusou = false; try { pi_piloto([], ['B' => $falsa, 'C' => $falsa]); } catch (RuntimeException $e) { $recusou = true; } ok($recusou, 'o piloto também recusa');
$br = novo(); [, $cid] = pi_propoe(ordem('k1'), ctx()); pi_muda_chave('B', 'OFF', 'parar', 'dono'); pi_despacha('B', $br);
igual(estado($cid), 'REJEITADA', 'desligada entre a reserva e o envio: não envia'); igual($br->envios, 0, 'nada saiu');
$br = novo(); [, $cid] = pi_propoe(ordem('k2'), ctx());
pi_sim('UPDATE order_intents SET body=? WHERE intent_id=?', [json_encode(ordem('k2', 900)), 'k2']); pi_despacha('B', $br);
igual(estado($cid), 'REJEITADA', 'intenção alterada depois de autorizada não é enviada'); igual($br->envios, 0, 'nada saiu');

caso('T06: ordens ao mesmo tempo não passam juntas do limite');
$br = novo();
$vai = PI_DADOS . '/vai';
$filho = '<?php date_default_timezone_set("America/Sao_Paulo"); define("PI_DADOS", ' . var_export(PI_DADOS, true) . '); require ' . var_export($RAIZ . '/_piloto.php', true) . '; require_once ' . var_export($RAIZ . '/_lib.php', true) . ';
$GLOBALS["PI_AGORA_TESTE"] = ' . $T0 . '; $t = $argv[1]; while (!file_exists(' . var_export($vai, true) . ')) usleep(2000);
$precos = ["AAAA3"=>1000,"BBBB4"=>1000,"CCCC3"=>1000,"DDDD3"=>1000];
$ctx = ["ambiente"=>"paper","agora"=>pi_agora(),"modelos"=>["v1"=>""],"manifesto_atual"=>"m1","corretora_ok"=>true,"saude_ok"=>true,"instrumentos"=>array_keys($precos),
 "cotacao"=>["preco_centavos"=>1000,"hora"=>pi_agora()-60,"guardada"=>false,"fonte"=>"yahoo_simulacao"],"precos"=>$precos,"setores"=>["AAAA3"=>"S1","BBBB4"=>"S2","CCCC3"=>"S3","DDDD3"=>"S4"],"stop_centavos"=>950];
echo pi_propoe(pi_intencao("B","par-$t",$t,"buy",190,1000,"v1","m1","sinal"), $ctx)[0];';
file_put_contents(PI_DADOS . '/filho.php', $filho);
$procs = [];
foreach (['AAAA3', 'BBBB4', 'CCCC3', 'DDDD3'] as $t) { $p = proc_open(['php', PI_DADOS . '/filho.php', $t], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes); $procs[] = [$p, $pipes]; }
usleep(300000); touch($vai);
$res = []; foreach ($procs as [$p, $pipes]) { $res[] = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]); proc_close($p); }
sort($res); igual($res, ['RESERVADA', 'RESERVADA', 'RESERVADA', 'VETADA'], 'quatro ao mesmo tempo: só três cabem (25% fica em dinheiro)');
$br = novo(); envia($br, 'v0', 100); pi_sincroniza('B', $br); $br->simula(['AAAA3' => [bar(300, 10.0)]]); pi_sincroniza('B', $br);
[$a] = pi_propoe(ordem('v1', 100, 'AAAA3', 'sell'), ctx()); [$b, , $cod] = pi_propoe(ordem('v2', 100, 'AAAA3', 'sell'), ctx());
ok($a === 'RESERVADA' && $b === 'VETADA' && (in_array('SEM_POSICAO', $cod, true) || in_array('ORDEM_DUPLICADA', $cod, true)), 'as mesmas ações não são vendidas duas vezes');

caso('T18: salto de preço, pouca liquidez e ordem que não executa');
$br = novo(); $cid = envia($br, 'g1', 100); pi_sincroniza('B', $br);
$br->simula(['AAAA3' => [bar(300, 10.40, 1000000, 10.30)]]); pi_sincroniza('B', $br); igual(estado($cid), 'ACEITA', 'preço saltou acima do limite: não executa');
$br->simula(['AAAA3' => [bar(600, 9.99, 0)]]); pi_sincroniza('B', $br); igual(pi_sim_posicoes('B'), [], 'sem volume: não executa');
$br->simula(['AAAA3' => [[pi_agora() - 300, 9.9, 9.9, 9.8, 9.9, 100000]]]); pi_sincroniza('B', $br); igual(pi_sim_posicoes('B'), [], 'preço de antes do envio não vale');
$br->encerra_dia(date('Y-m-d', pi_agora())); pi_sincroniza('B', $br);
igual(estado($cid), 'EXPIRADA', 'vence no fim do dia'); igual(pi_sim_caixa_livre('B'), PI_SIM_CAPITAL['B'], 'o dinheiro volta a ficar livre');

// ---------- piloto ----------
function sinais(array $x = []): void {
  $s = array_replace(['ticker' => 'AAAA3', 'entrada' => 'queda15', 'regra' => 'Regra de teste', 'alvo_pct' => 0.05, 'perda_pct' => 0.04, 'prazo' => 5, 'idade' => 0, 'preco' => 10.0, 'alvo' => 10.5, 'perda' => 9.6, 'data' => '2026-11-30'], $x);
  file_put_contents(PI_DADOS . '/sinais.json', json_encode(['data' => $x['dia'] ?? '2026-11-30', 'itens' => [$s]]));
}
function mercado(float $preco, array $barras = []): array { return ['cotacoes' => ['AAAA3' => ['preco_centavos' => (int)round($preco * 100), 'hora' => pi_agora() - 600, 'guardada' => false, 'fonte' => 'yahoo_simulacao']], 'barras' => ['AAAA3' => $barras]]; }
function aprova(string $c): void {
  $s = json_decode(file_get_contents(PI_DADOS . '/sinais.json'), true)['itens'][0];
  pi_sim('INSERT INTO approvals (kind,target,approved_by,reason,created_at) VALUES (?,?,?,?,?)', [PI_APROVACAO_SIM[$c], pi_regra_chave($s), 'dono', 'teste', pi_utc()]);
}
function decisoes(): array { return array_map(fn($d) => "{$d['portfolio_id']} {$d['kind']} {$d['reason']}", pi_sim('SELECT * FROM decisions ORDER BY id')->fetchAll()); }
function par(): array { $b = new PiCorretoraFalha(PI_DADOS . '/paper_corretora.sqlite', 'SIM-B'); $c = new PiCorretoraFalha(PI_DADOS . '/paper_corretora.sqlite', 'SIM-C'); return ['B' => $b, 'C' => $c]; }

caso('Piloto: sem versão aprovada, a decisão é não fazer nada (uma vez por dia)');
volta_hora(); novo(); $brs = par(); sinais();
pi_piloto(mercado(10.0), $brs); avanca(900); pi_piloto(mercado(10.0), $brs);
igual(decisoes(), ['B ABSTEVE nenhuma versão aprovada'], 'B se abstém uma vez; C está desligada e não decide');
igual($brs['B']->envios, 0, 'nada enviado');
pi_sql("INSERT INTO aprovacoes (chave,criada,por,motivo) VALUES (?,?,?,?)", [pi_regra_chave(['entrada' => 'queda15', 'alvo_pct' => 0.05, 'perda_pct' => 0.04, 'prazo' => 5]), date('c'), 'dono', 't']);
igual(pi_modelos_aprovados('B'), [], 'aprovar uma recomendação não autoriza a carteira automática');
pi_sql('DELETE FROM aprovacoes');

caso('Piloto: versão aprovada compra na simulação; T10: mudar um parâmetro exige nova aprovação');
volta_hora(); novo(); $brs = par(); sinais(); aprova('B');
sinais(['alvo_pct' => 0.07]); pi_piloto(mercado(10.0), $brs);
igual(decisoes(), ['B ABSTEVE nenhum sinal de versão aprovada'], 'parâmetro mudou: não compra'); igual($brs['B']->envios, 0, 'nada enviado');
volta_hora(); novo(); $brs = par(); sinais(); aprova('B');
sinais(['dia' => '2026-11-27']); pi_piloto(mercado(10.0), $brs);
igual(decisoes(), ['B ABSTEVE sinais desatualizados'], 'sinais velhos: não compra');
volta_hora(); novo(); $brs = par(); sinais(); aprova('B');
pi_piloto(mercado(10.0), $brs); igual($brs['B']->envios, 1, 'uma ordem enviada');
$o = pi_sim('SELECT * FROM orders')->fetch();
igual([$o['status'], (int)$o['quantity'], (int)$o['limit_minor']], ['ACEITA', 199, 1002], 'quantidade limitada a 20% do patrimônio fictício');
avanca(900); $av = pi_piloto(mercado(10.0, [[pi_agora() - 600, 10.0, 10.02, 9.98, 10.0, 1000000]]), $brs);
igual(pi_sim_posicoes('B'), ['AAAA3' => 199], 'executou na corretora de mentira'); igual($brs['B']->envios, 1, 'não compra de novo');
ok(count($av) === 1 && str_starts_with($av[0], 'Simulação (dinheiro fictício)'), 'o aviso diz que é simulação');
igual((int)pi_sim("SELECT COUNT(*) FROM daily_nav WHERE portfolio_id='B'")->fetchColumn(), 1, 'foto do dia');
ok(pi_sim("SELECT ok FROM job_runs WHERE job='piloto' ORDER BY id DESC LIMIT 1")->fetchColumn() == 1, 'batimento registrado');
avanca(900); pi_piloto(mercado(9.0), $brs); igual((int)pi_sim("SELECT COUNT(*) FROM orders WHERE side='sell'")->fetchColumn(), 0, 'não vende no dia da compra (seria day trade)');

caso('Piloto: saída no limite de perda, também com compras pausadas; desligar não vende');
$GLOBALS['PI_AGORA_TESTE'] = strtotime('2026-12-02 11:00'); sinais(['dia' => '2026-12-01', 'data' => '2026-12-01']);
pi_muda_chave('B', 'OFF', 't', 'dono'); pi_piloto(mercado(9.0), $brs);
igual((int)pi_sim("SELECT COUNT(*) FROM orders WHERE side='sell'")->fetchColumn(), 0, 'desligada não vende nada');
pi_muda_chave('B', 'PAUSED_NEW_RISK', 't', 'dono'); avanca(900); pi_piloto(mercado(9.5), $brs);
$o = pi_sim("SELECT * FROM orders WHERE side='sell'")->fetch();
igual([$o['status'] ?? null, (int)($o['quantity'] ?? 0)], ['ACEITA', 199], 'venda de saída enviada');
avanca(900); pi_piloto(mercado(9.5, [[pi_agora() - 600, 9.5, 9.52, 9.48, 9.5, 1000000]]), $brs);
igual(pi_sim_posicoes('B'), [], 'saiu'); igual(pi_chave('B')['state'], 'PAUSED_NEW_RISK', 'conciliação continua batendo');
ok(pi_sim_a_liquidar('B') > 0 && pi_sim_caixa_livre('B') < pi_sim_caixa('B'), 'o dinheiro da venda só libera depois de liquidar');

caso('Piloto: desligar cancela o que ainda não executou');
volta_hora(); novo(); $brs = par(); sinais(); aprova('B'); pi_piloto(mercado(10.0), $brs);
pi_muda_chave('global', 'OFF', 't', 'dono'); avanca(900); pi_piloto(mercado(10.0), $brs);
igual(pi_sim('SELECT status FROM orders')->fetchColumn(), 'CANCELADA', 'ordem aberta cancelada'); igual(pi_sim_posicoes('B'), [], 'sem posição');

caso('Registros só crescem e o banco real não é tocado');
$recusou = 0; foreach (['order_events', 'ledger_entries', 'audit_events', 'risk_policies'] as $tab) try { pi_sim("DELETE FROM $tab"); } catch (PDOException $e) { $recusou++; }
igual($recusou, 4, 'não se apaga evento, lançamento, auditoria nem política');
igual(pi_auditoria_quebrada(pi_sim_db()), null, 'cadeia da auditoria íntegra');
igual((int)pi_sql('SELECT COUNT(*) FROM ledger_entries')->fetchColumn(), 0, 'nada no livro-caixa das carteiras reais');
igual((int)pi_sql('SELECT COUNT(*) FROM ops')->fetchColumn() + (int)pi_sql('SELECT COUNT(*) FROM ordens')->fetchColumn(), 0, 'nada nas ordens reais');
fim();
