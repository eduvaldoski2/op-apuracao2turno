<?php
// Ordens da operação SIMULADA: banco separado, máquina de estados, fila de envio, eventos sem repetição, reservas,
// conciliação e chave de parar. Nada aqui alcança uma corretora real. Nenhum dado pessoal neste arquivo.
declare(strict_types=1);
require_once __DIR__ . '/_risco.php';
require_once __DIR__ . '/_corretora.php';
require_once __DIR__ . '/_livro.php';

const PI_SIM_CARTEIRAS = ['B', 'C'];
const PI_SIM_CAPITAL = ['B' => 1000000, 'C' => 200000];   // dinheiro fictício padrão, em centavos (C = 20% de B)
const PI_CHAVES = ['OFF', 'PAPER', 'PAUSED_NEW_RISK', 'INCIDENT_LOCKED'];   // LIVE_ENABLED não existe neste código
const PI_TRANSICOES = [
  'PROPOSTA' => ['VETADA', 'RESERVADA'], 'RESERVADA' => ['ENVIO_PENDENTE'], 'ENVIO_PENDENTE' => ['ACEITA', 'DESCONHECIDA', 'REJEITADA'],
  'ACEITA' => ['PARCIAL', 'EXECUTADA', 'CANCELAMENTO_PENDENTE', 'EXPIRADA'], 'PARCIAL' => ['PARCIAL', 'EXECUTADA', 'CANCELAMENTO_PENDENTE', 'EXPIRADA'],
  'CANCELAMENTO_PENDENTE' => ['CANCELADA', 'EXECUTADA'], 'DESCONHECIDA' => ['ACEITA', 'REJEITADA', 'EXECUTADA'],
];
const PI_FINAIS = ['VETADA', 'EXECUTADA', 'CANCELADA', 'REJEITADA', 'EXPIRADA'];

function pi_sim_db(): PDO {
  static $db = null, $de = null; $arq = PI_DADOS . '/paper.sqlite';
  if ($db && $de === $arq && is_file($arq)) return $db;
  if (!is_dir(PI_DADOS)) @mkdir(PI_DADOS, 0700, true);
  $db = pi_abre_arquivo($arq); $de = $arq; $db->exec('PRAGMA busy_timeout=5000');
  if ($db->query("SELECT 1 FROM sqlite_master WHERE name='orders'")->fetchColumn()) {
    foreach (['signal_date' => 'TEXT', 'policy_version' => 'INTEGER', 'expected_return' => 'REAL', 'uncertainty' => 'REAL'] as $col => $tipo) pi_coluna($db, 'decisions', $col, $tipo);
    return $db;
  }
  $db->beginTransaction();
  foreach ([
    'CREATE TABLE config (k TEXT PRIMARY KEY, v TEXT)',
    'CREATE TABLE portfolios (id TEXT PRIMARY KEY, mode TEXT NOT NULL, currency TEXT NOT NULL, environment TEXT NOT NULL CHECK (environment = \'paper\'), enabled INTEGER NOT NULL, created_at TEXT NOT NULL)',
    'CREATE TABLE ledger_entries (id INTEGER PRIMARY KEY, portfolio_id TEXT NOT NULL REFERENCES portfolios(id), event_id TEXT NOT NULL, seq INTEGER NOT NULL, account TEXT NOT NULL, ticker TEXT, quantity INTEGER NOT NULL DEFAULT 0, debit_minor INTEGER NOT NULL CHECK (debit_minor >= 0), credit_minor INTEGER NOT NULL CHECK (credit_minor >= 0), booked_at INTEGER NOT NULL, effective_at TEXT NOT NULL, source TEXT NOT NULL, UNIQUE (portfolio_id, event_id, seq))',
    'CREATE TABLE risk_policies (version INTEGER PRIMARY KEY, portfolio_id TEXT NOT NULL, body TEXT NOT NULL, signature TEXT NOT NULL, created_at TEXT NOT NULL, created_by TEXT NOT NULL, reason TEXT NOT NULL)',
    'CREATE TABLE approvals (id INTEGER PRIMARY KEY, kind TEXT NOT NULL, target TEXT NOT NULL, approved_by TEXT NOT NULL, reason TEXT NOT NULL, created_at TEXT NOT NULL, expires_at TEXT, revoked_at TEXT)',
    'CREATE TABLE decisions (id INTEGER PRIMARY KEY, date TEXT NOT NULL, portfolio_id TEXT NOT NULL, kind TEXT NOT NULL, ticker TEXT, reason TEXT NOT NULL, model_version TEXT, data_manifest TEXT, intent_id TEXT, stop_minor INTEGER, target_minor INTEGER, horizon INTEGER, signal_date TEXT, policy_version INTEGER, expected_return REAL, uncertainty REAL, created_at TEXT NOT NULL)',
    'CREATE TABLE order_intents (intent_id TEXT PRIMARY KEY, portfolio_id TEXT NOT NULL, body TEXT NOT NULL, body_hash TEXT NOT NULL, created_at TEXT NOT NULL)',
    'CREATE TABLE risk_checks (id INTEGER PRIMARY KEY, intent_id TEXT NOT NULL, decision TEXT NOT NULL, codes TEXT NOT NULL, observed TEXT NOT NULL, policy_version INTEGER, reservation_id TEXT, nonce TEXT UNIQUE, authorization TEXT, used_at TEXT, created_at TEXT NOT NULL)',
    'CREATE TABLE orders (client_order_id TEXT PRIMARY KEY, intent_id TEXT NOT NULL UNIQUE REFERENCES order_intents(intent_id), broker_order_id TEXT, portfolio_id TEXT NOT NULL, environment TEXT NOT NULL CHECK (environment = \'paper\'), instrument_id TEXT NOT NULL, side TEXT NOT NULL, quantity INTEGER NOT NULL, limit_minor INTEGER NOT NULL, status TEXT NOT NULL, filled_qty INTEGER NOT NULL DEFAULT 0, reason TEXT, created_at INTEGER NOT NULL, updated_at INTEGER NOT NULL)',
    'CREATE TABLE order_events (event_id TEXT PRIMARY KEY, client_order_id TEXT, kind TEXT NOT NULL, payload TEXT NOT NULL, from_status TEXT, to_status TEXT, applied INTEGER NOT NULL, note TEXT, at INTEGER NOT NULL)',
    'CREATE TABLE fills (broker_exec_id TEXT NOT NULL, account TEXT NOT NULL, client_order_id TEXT NOT NULL, quantity INTEGER NOT NULL CHECK (quantity > 0), price_minor INTEGER NOT NULL, fees_minor INTEGER NOT NULL, at INTEGER NOT NULL, PRIMARY KEY (account, broker_exec_id))',
    'CREATE TABLE reservations (id TEXT PRIMARY KEY, client_order_id TEXT NOT NULL UNIQUE, portfolio_id TEXT NOT NULL, instrument_id TEXT NOT NULL, cash_minor INTEGER NOT NULL, quantity INTEGER NOT NULL, status TEXT NOT NULL, updated_at INTEGER NOT NULL)',
    'CREATE TABLE outbox (id INTEGER PRIMARY KEY, client_order_id TEXT NOT NULL, action TEXT NOT NULL, status TEXT NOT NULL DEFAULT \'pendente\', attempts INTEGER NOT NULL DEFAULT 0, created_at INTEGER NOT NULL, updated_at INTEGER NOT NULL, UNIQUE (client_order_id, action))',
    'CREATE TABLE reconciliations (id INTEGER PRIMARY KEY, portfolio_id TEXT NOT NULL, at TEXT NOT NULL, ok INTEGER NOT NULL)',
    'CREATE TABLE reconciliation_items (id INTEGER PRIMARY KEY, reconciliation_id INTEGER NOT NULL REFERENCES reconciliations(id), kind TEXT NOT NULL, detail TEXT NOT NULL)',
    'CREATE TABLE kill_switch (scope TEXT PRIMARY KEY, state TEXT NOT NULL, reason TEXT NOT NULL, at TEXT NOT NULL, changed_by TEXT NOT NULL)',
    'CREATE TABLE daily_nav (portfolio_id TEXT NOT NULL, date TEXT NOT NULL, nav_minor INTEGER NOT NULL, quality TEXT NOT NULL, recorded_at INTEGER NOT NULL, PRIMARY KEY (portfolio_id, date))',
    'CREATE TABLE audit_events (id INTEGER PRIMARY KEY, quando TEXT NOT NULL, ator TEXT NOT NULL, acao TEXT NOT NULL, dados TEXT, hash_ant TEXT NOT NULL, hash TEXT NOT NULL UNIQUE)',
    'CREATE TABLE job_runs (id INTEGER PRIMARY KEY, job TEXT NOT NULL, inicio TEXT NOT NULL, fim TEXT, ok INTEGER, resultado TEXT)',
  ] as $sql) $db->exec($sql);
  foreach (['order_events', 'fills', 'ledger_entries', 'audit_events', 'risk_policies'] as $t) foreach (['UPDATE', 'DELETE'] as $op) $db->exec("CREATE TRIGGER {$t}_sem_" . strtolower($op) . " BEFORE $op ON $t BEGIN SELECT RAISE(ABORT, '$t só cresce'); END");
  $agora = gmdate('Y-m-d\TH:i:s\Z', pi_agora());
  foreach (PI_SIM_CARTEIRAS as $c) $db->prepare('INSERT INTO portfolios VALUES (?,\'PAPER\',\'BRL\',\'paper\',1,?)')->execute([$c, $agora]);
  foreach (['global', 'B', 'C'] as $s) $db->prepare("INSERT INTO kill_switch VALUES (?,'OFF','estado inicial',?,'sistema')")->execute([$s, $agora]);
  $db->commit();
  return $db;
}
function pi_sim(string $sql, array $p = []): PDOStatement { $s = pi_sim_db()->prepare($sql); $s->execute($p); return $s; }
function pi_sim_audita(string $ator, string $acao, array $dados = []): void { pi_audita_em(pi_sim_db(), $ator, $acao, $dados); }
function pi_sim_atomico(callable $faz) {
  $db = pi_sim_db(); if ($db->inTransaction()) return $faz();
  $db->beginTransaction();
  try {
    $db->exec('UPDATE config SET v=v WHERE 0');   // trava a escrita já no começo: duas ordens ao mesmo tempo não passam pelo mesmo limite
    $r = $faz(); $db->commit(); return $r;
  } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
}
function pi_utc(?int $t = null): string { return gmdate('Y-m-d\TH:i:s\Z', $t ?? pi_agora()); }
function pi_sim_get(string $k, string $pad = ''): string { $v = pi_sim('SELECT v FROM config WHERE k=?', [$k])->fetchColumn(); return $v === false ? $pad : (string)$v; }
function pi_sim_set(string $k, string $v): void { pi_sim('INSERT INTO config (k,v) VALUES (?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v', [$k, $v]); }

// ---------- chave de parar ----------
function pi_chave(string $escopo): array { return pi_sim('SELECT * FROM kill_switch WHERE scope=?', [$escopo])->fetch(); }
// o estado que vale para uma carteira: o mais restritivo entre o geral e o dela
function pi_estado(string $carteira): string {
  $e = [pi_chave('global')['state'], pi_chave($carteira)['state']];
  foreach (['INCIDENT_LOCKED', 'OFF', 'PAUSED_NEW_RISK'] as $x) if (in_array($x, $e, true)) return $x;
  return $e === ['PAPER', 'PAPER'] ? 'PAPER' : 'OFF';
}
function pi_muda_chave(string $escopo, string $estado, string $motivo, string $por): ?string {
  if (!in_array($escopo, ['global', 'B', 'C'], true) || !in_array($estado, PI_CHAVES, true)) return 'Estado inválido. Operação real não existe neste sistema.';
  return pi_sim_atomico(function () use ($escopo, $estado, $motivo, $por) {
    $atual = pi_chave($escopo)['state'];
    if ($atual === 'INCIDENT_LOCKED' && $estado !== 'INCIDENT_LOCKED') {
      if ($por !== 'dono' || trim($motivo) === '') return 'Um incidente só é destravado pelo dono, com o motivo.';
      if ($estado === 'PAPER') return 'Depois de um incidente, desligue ou pause antes de religar.';
      if ($escopo !== 'global') {
        $ult = pi_sim('SELECT ok, at FROM reconciliations WHERE portfolio_id=? ORDER BY id DESC LIMIT 1', [$escopo])->fetch();
        if (!$ult || !(int)$ult['ok'] || $ult['at'] < pi_chave($escopo)['at']) return 'Só destrava depois de uma conciliação sem divergência.';
      }
    }
    pi_sim('UPDATE kill_switch SET state=?, reason=?, at=?, changed_by=? WHERE scope=?', [$estado, mb_substr($motivo, 0, 300), pi_utc(), $por, $escopo]);
    pi_sim_audita($por, 'chave', ['escopo' => $escopo, 'de' => $atual, 'para' => $estado, 'motivo' => $motivo]);
    return null;
  });
}
function pi_incidente(string $carteira, string $motivo): void {
  if (pi_chave($carteira)['state'] === 'INCIDENT_LOCKED') return;
  pi_muda_chave($carteira, 'INCIDENT_LOCKED', $motivo, 'sistema');
  $GLOBALS['PI_INCIDENTES'][] = "carteira $carteira: $motivo";
}

// ---------- políticas ----------
function pi_politica(string $carteira): ?array {
  $r = pi_sim('SELECT * FROM risk_policies WHERE portfolio_id=? ORDER BY version DESC LIMIT 1', [$carteira])->fetch(); if (!$r) return null;
  $body = json_decode($r['body'], true);
  return ['versao' => (int)$r['version'], 'corpo' => $body, 'assinada' => hash_equals(pi_assina([(int)$r['version'], $carteira, $body]), $r['signature'])];
}
function pi_grava_politica(string $carteira, array $corpo, string $por, string $motivo): int {
  return pi_sim_atomico(function () use ($carteira, $corpo, $por, $motivo) {
    $v = 1 + (int)pi_sim('SELECT COALESCE(MAX(version),0) FROM risk_policies')->fetchColumn();
    $corpo = json_decode(json_encode($corpo, JSON_PRESERVE_ZERO_FRACTION), true);
    pi_sim('INSERT INTO risk_policies VALUES (?,?,?,?,?,?,?)', [$v, $carteira, json_encode($corpo, JSON_PRESERVE_ZERO_FRACTION), pi_assina([$v, $carteira, $corpo]), pi_utc(), $por, $motivo]);
    pi_sim_audita($por, 'politica', ['carteira' => $carteira, 'versao' => $v, 'motivo' => $motivo]);
    return $v;
  });
}
// o dono define os quatro limites que faltam (só na simulação)
function pi_define_limites(array $l, string $motivo): ?string {
  $v = [];
  foreach (PI_LIMITES_DO_DONO as $k) {
    $x = $l[$k] ?? null; if ($x === null || !is_numeric($x) || $x <= 0) return 'Preencha os quatro limites com valores maiores que zero.';
    $v[$k] = $k === 'max_perda_dia' ? (float)$x : (int)$x;
  }
  if ($v['max_perda_dia'] > 0.5) return 'A perda máxima do dia precisa ser de até 50%.';
  if (trim($motivo) === '') return 'Escreva o motivo.';
  foreach (PI_SIM_CARTEIRAS as $c) pi_grava_politica($c, array_merge((pi_politica($c)['corpo'] ?? PI_POLITICA_TESTE), $v), 'dono', $motivo);
  return null;
}
// dinheiro fictício de cada carteira: B é escolhido na preparação e C é sempre 20% de B
function pi_sim_capital(string $c): int { $b = (int)pi_sim_get('capital_B', (string)PI_SIM_CAPITAL['B']); return $c === 'B' ? $b : intdiv($b * 20, 100); }
// só vale antes de a simulação receber o dinheiro; depois, o livro não muda
function pi_sim_define_capital(int $centavos): ?string {
  if ((int)pi_sim('SELECT COUNT(*) FROM ledger_entries')->fetchColumn() > 0) return 'A simulação já foi preparada: o valor inicial não muda mais.';
  if ($centavos < 100000 || $centavos > 100000000) return 'Informe um valor fictício entre R$ 1.000 e R$ 1.000.000.';
  pi_sim_set('capital_B', (string)$centavos); pi_sim_audita('dono', 'capital_ficticio', ['centavos_B' => $centavos]);
  return null;
}
// primeira vez: política de teste (sem os limites do dono) e dinheiro fictício
function pi_sim_prepara(array $corretoras = []): void {
  foreach (PI_SIM_CARTEIRAS as $cart) {
    if (!pi_politica($cart)) pi_grava_politica($cart, PI_POLITICA_TESTE, 'sistema', 'limites de teste do plano; os quatro do dono estão em aberto');
    if (!pi_sim('SELECT 1 FROM ledger_entries WHERE portfolio_id=? LIMIT 1', [$cart])->fetchColumn()) {
      $v = pi_sim_capital($cart);
      pi_sim_atomico(fn() => pi_lanca_em(pi_sim_db(), $cart, 'abertura:ficticia', [['caixa', null, 0, $v], ['abertura', null, 0, -$v]], date('Y-m-d', pi_agora()), 'ficticio', pi_agora()));
      $br = $corretoras[$cart] ?? pi_corretora_sim($cart); if ($br instanceof PiCorretoraSimulada) $br->deposita($v);
    }
  }
}
function pi_corretora_sim(string $carteira): PiCorretoraSimulada { return new PiCorretoraSimulada(PI_DADOS . '/paper_corretora.sqlite', "SIM-$carteira", (float)PI_POLITICA_TESTE['custo_lado']); }

// ---------- posições e dinheiro simulados ----------
function pi_sim_caixa(string $c): int { return (int)pi_sim("SELECT COALESCE(SUM(debit_minor - credit_minor),0) FROM ledger_entries WHERE portfolio_id=? AND account='caixa'", [$c])->fetchColumn(); }
function pi_sim_posicoes(string $c): array {
  $p = []; foreach (pi_sim("SELECT ticker, SUM(quantity) q FROM ledger_entries WHERE portfolio_id=? AND account='acoes' GROUP BY ticker HAVING SUM(quantity) <> 0", [$c]) as $r) $p[$r['ticker']] = (int)$r['q'];
  return $p;
}
// vendas dos dois últimos pregões ainda não liquidaram: não servem para comprar
function pi_sim_a_liquidar(string $c): int {
  return (int)pi_sim("SELECT COALESCE(SUM(f.quantity * f.price_minor - f.fees_minor),0) FROM fills f JOIN orders o USING (client_order_id) WHERE o.portfolio_id=? AND o.side='sell' AND f.at >= ?", [$c, strtotime(pi_dias_uteis_atras(1) . ' 00:00')])->fetchColumn();
}
function pi_sim_caixa_livre(string $c): int {
  return pi_sim_caixa($c) - max(0, pi_sim_a_liquidar($c)) - (int)pi_sim("SELECT COALESCE(SUM(cash_minor),0) FROM reservations WHERE portfolio_id=? AND status='ativa'", [$c])->fetchColumn();
}

// patrimônio simulado ao preço informado; sem preço de alguma posição, o terceiro item é falso (e nada novo passa)
function pi_sim_patrimonio(string $c, array $precos): array {
  $nav = pi_sim_caixa($c); $exp = []; $completo = true;
  foreach (pi_sim_posicoes($c) as $t => $q) {
    $p = (int)($precos[$t] ?? 0); if ($p < 1) { $completo = false; continue; }
    $exp[$t] = $q * $p; $nav += $q * $p;
  }
  return [$nav, $exp, $completo];
}

// ---------- intenção, risco, reserva e fila ----------
// Tudo numa transação: o que o risco observou é o que vale quando a reserva é criada. Devolve [estado, client_order_id, códigos].
function pi_propoe(array $intencao, array $contexto): array {
  return pi_sim_atomico(function () use ($intencao, $contexto) {
    $c = $intencao['portfolio_id'];
    $ja = pi_sim('SELECT o.status, o.client_order_id FROM order_intents i JOIN orders o USING (intent_id) WHERE i.intent_id=?', [$intencao['intent_id']])->fetch();
    if ($ja) return [$ja['status'], $ja['client_order_id'], ['INTENCAO_REPETIDA']];
    $pol = pi_politica($c);
    // o que muda a cada ordem é lido aqui dentro, nunca de antes
    $contexto['estado'] = pi_estado($c);
    $contexto['politica'] = $pol['corpo'] ?? null; $contexto['politica_versao'] = $pol['versao'] ?? null; $contexto['politica_assinada'] = $pol['assinada'] ?? false;
    $contexto['posicoes'] = pi_sim_posicoes($c); $contexto['caixa_livre'] = pi_sim_caixa_livre($c);
    [$nav, $exposicao, $completo] = pi_sim_patrimonio($c, $contexto['precos'] ?? []);
    $contexto['nav'] = $nav; $contexto['exposicao'] = $exposicao; $contexto['saude_ok'] = ($contexto['saude_ok'] ?? false) && $completo;
    $hojeStr = date('Y-m-d', $contexto['agora']);
    $contexto['pico'] = max($nav, (int)pi_sim('SELECT COALESCE(MAX(nav_minor),0) FROM daily_nav WHERE portfolio_id=?', [$c])->fetchColumn(), pi_sim_capital($c));
    $contexto['nav_inicio_dia'] = (int)(pi_sim('SELECT nav_minor FROM daily_nav WHERE portfolio_id=? AND date<? ORDER BY date DESC LIMIT 1', [$c, $hojeStr])->fetchColumn() ?: pi_sim_capital($c));
    $abertas = pi_sim("SELECT instrument_id, side, quantity - filled_qty resto, limit_minor FROM orders WHERE portfolio_id=? AND status NOT IN ('VETADA','EXECUTADA','CANCELADA','REJEITADA','EXPIRADA')", [$c])->fetchAll();
    $contexto['abertas'] = $abertas;
    $contexto['reservado_qtd'] = [];
    foreach ($abertas as $a) {
      if ($a['side'] === 'sell') $contexto['reservado_qtd'][$a['instrument_id']] = ($contexto['reservado_qtd'][$a['instrument_id']] ?? 0) + $a['resto'];
      else $contexto['exposicao'][$a['instrument_id']] = ($contexto['exposicao'][$a['instrument_id']] ?? 0) + $a['resto'] * $a['limit_minor'];
    }
    $dia = strtotime(date('Y-m-d', $contexto['agora']) . ' 00:00');
    $contexto['ordens_hoje'] = (int)pi_sim("SELECT COUNT(*) FROM orders WHERE portfolio_id=? AND side='buy' AND status<>'VETADA' AND created_at>=?", [$c, $dia])->fetchColumn();
    $contexto['giro_hoje'] = (int)pi_sim("SELECT COALESCE(SUM(quantity*limit_minor),0) FROM orders WHERE portfolio_id=? AND side='buy' AND status<>'VETADA' AND created_at>=?", [$c, $dia])->fetchColumn();
    $r = pi_avalia_risco($intencao, $contexto);

    $cid = 'OP-' . $c . '-' . substr(hash('sha256', $intencao['intent_id']), 0, 20);
    $preco = (int)round(((float)$intencao['limit_price']) * 100); $agora = $contexto['agora'];
    pi_sim('INSERT INTO order_intents VALUES (?,?,?,?,?)', [$intencao['intent_id'], $c, json_encode($intencao), pi_intencao_resumo($intencao), pi_utc($agora)]);
    pi_sim("INSERT INTO orders (client_order_id,intent_id,portfolio_id,environment,instrument_id,side,quantity,limit_minor,status,created_at,updated_at) VALUES (?,?,?,'paper',?,?,?,?,'PROPOSTA',?,?)",
      [$cid, $intencao['intent_id'], $c, $intencao['instrument_id'], $intencao['side'], (int)$intencao['quantity'], $preco, $agora, $agora]);
    $reserva = null; $aut = null;
    if ($r['decision'] === 'ALLOW') {
      $reserva = 'R-' . bin2hex(random_bytes(8));
      $venda = $intencao['side'] === 'sell'; $q = (int)$intencao['quantity'];
      pi_sim("INSERT INTO reservations VALUES (?,?,?,?,?,?,'ativa',?)", [$reserva, $cid, $c, $intencao['instrument_id'], $venda ? 0 : (int)ceil($q * $preco * (1 + $contexto['politica']['custo_lado'])), $venda ? $q : 0, $agora]);
      $aut = pi_autoriza($intencao, $reserva, $agora, (int)$contexto['politica']['validade_decisao']);
      pi_sim("INSERT INTO outbox (client_order_id,action,created_at,updated_at) VALUES (?,'enviar',?,?)", [$cid, $agora, $agora]);
    }
    pi_sim('INSERT INTO risk_checks (intent_id,decision,codes,observed,policy_version,reservation_id,nonce,authorization,created_at) VALUES (?,?,?,?,?,?,?,?,?)',
      [$intencao['intent_id'], $r['decision'], json_encode($r['codes']), json_encode($r['observed']), $contexto['politica_versao'], $reserva, $aut['nonce'] ?? null, $aut ? json_encode($aut) : null, pi_utc($agora)]);
    pi_transita($cid, $r['decision'] === 'ALLOW' ? 'RESERVADA' : 'VETADA', "risco-$cid", implode(',', $r['codes']));
    pi_sim_audita('sistema', 'risco', ['ordem' => $cid, 'decisao' => $r['decision'], 'codigos' => $r['codes']]);
    return [$r['decision'] === 'ALLOW' ? 'RESERVADA' : 'VETADA', $cid, $r['codes']];
  });
}

// muda o estado só por uma transição permitida; o mesmo evento nunca é aplicado duas vezes
function pi_transita(string $cid, string $para, string $eventoId, string $nota = '', array $dados = []): bool {
  return pi_sim_atomico(function () use ($cid, $para, $eventoId, $nota, $dados) {
    if (pi_sim('SELECT 1 FROM order_events WHERE event_id=?', [$eventoId])->fetchColumn()) return false;
    $o = pi_sim('SELECT status FROM orders WHERE client_order_id=?', [$cid])->fetch(); if (!$o) return false;
    $de = $o['status']; $pode = in_array($para, PI_TRANSICOES[$de] ?? [], true);
    pi_sim('INSERT INTO order_events VALUES (?,?,?,?,?,?,?,?,?)', [$eventoId, $cid, 'estado', json_encode($dados), $de, $para, (int)$pode, $nota, pi_agora()]);
    if (!$pode) return false;
    pi_sim('UPDATE orders SET status=?, reason=?, updated_at=? WHERE client_order_id=?', [$para, $nota, pi_agora(), $cid]);
    if (in_array($para, PI_FINAIS, true)) pi_sim("UPDATE reservations SET status='liberada', updated_at=? WHERE client_order_id=? AND status='ativa'", [pi_agora(), $cid]);
    return true;
  });
}

// aplica um evento vindo da corretora (repetido ou fora de ordem não estraga nada)
function pi_aplica_evento(array $e): void {
  pi_sim_atomico(function () use ($e) {
    $id = 'br-' . $e['event_id'];
    if (pi_sim('SELECT 1 FROM order_events WHERE event_id=?', [$id])->fetchColumn()) return;
    $o = pi_sim('SELECT * FROM orders WHERE client_order_id=?', [$e['client_order_id'] ?? ''])->fetch();
    $registra = fn(int $aplicado, string $nota) => pi_sim('INSERT INTO order_events VALUES (?,?,?,?,?,?,?,?,?)', [$id, $e['client_order_id'] ?? null, $e['tipo'], json_encode($e), $o['status'] ?? null, null, $aplicado, $nota, pi_agora()]);
    if (!$o) { $registra(0, 'ordem desconhecida'); foreach (PI_SIM_CARTEIRAS as $c) if (str_ends_with((string)($e['account'] ?? ''), "-$c")) pi_incidente($c, 'a corretora informou uma ordem que o sistema não criou'); return; }
    $cid = $o['client_order_id']; $c = $o['portfolio_id'];
    $passa = function (string $para) use ($cid, $id) { pi_transita($cid, $para, "$id-$para", 'corretora'); };
    $estado = fn() => pi_sim('SELECT status FROM orders WHERE client_order_id=?', [$cid])->fetchColumn();
    if (isset($e['broker_order_id'])) pi_sim('UPDATE orders SET broker_order_id=? WHERE client_order_id=? AND broker_order_id IS NULL', [$e['broker_order_id'], $cid]);
    // a corretora conhece a ordem: se ainda estava sem resposta, ela foi aceita
    if (in_array($e['tipo'], ['aceito', 'execucao', 'expirado', 'cancelado'], true) && in_array($estado(), ['ENVIO_PENDENTE', 'DESCONHECIDA'], true)) $passa('ACEITA');
    switch ($e['tipo']) {
      case 'aceito': $registra(1, ''); break;
      case 'rejeitado': $passa('REJEITADA'); $registra(1, ''); break;
      case 'expirado': if ($estado() === 'CANCELAMENTO_PENDENTE') { $passa('CANCELADA'); } else $passa('EXPIRADA'); $registra(1, ''); break;
      case 'cancelado': if (in_array($estado(), ['ACEITA', 'PARCIAL'], true)) $passa('CANCELAMENTO_PENDENTE'); $passa('CANCELADA'); $registra(1, ''); break;
      case 'cancel_recusado': $registra(1, 'cancelamento recusado'); break;
      case 'execucao':
        $conta = (string)$e['account'];
        if (pi_sim('SELECT 1 FROM fills WHERE account=? AND broker_exec_id=?', [$conta, $e['exec_id']])->fetchColumn()) { $registra(0, 'execução repetida'); return; }
        $q = (int)$e['qty']; $preco = (int)$e['price_minor']; $taxas = (int)$e['fees_minor'];
        $total = (int)$o['filled_qty'] + $q;
        if ($q < 1 || $total > (int)$o['quantity']) { $registra(0, 'execução maior que o autorizado'); pi_incidente($c, "execução maior que a autorizada em $cid"); return; }
        $antes = $estado();
        pi_sim('INSERT INTO fills VALUES (?,?,?,?,?,?,?)', [$e['exec_id'], $conta, $cid, $q, $preco, $taxas, (int)($e['at'] ?? pi_agora())]);
        pi_sim('UPDATE orders SET filled_qty=?, updated_at=? WHERE client_order_id=?', [$total, pi_agora(), $cid]);
        $compra = $o['side'] === 'buy'; $bruto = $q * $preco;
        pi_lanca_em(pi_sim_db(), $c, "fill:$conta:{$e['exec_id']}", [['acoes', $o['instrument_id'], $compra ? $q : -$q, $compra ? $bruto : -$bruto], ['taxas', $o['instrument_id'], 0, $taxas], ['caixa', null, 0, $compra ? -($bruto + $taxas) : $bruto - $taxas]], date('Y-m-d', pi_agora()), 'simulacao', pi_agora());
        // a reserva diminui na proporção do que já executou
        $resto = (int)$o['quantity'] - $total;
        pi_sim("UPDATE reservations SET cash_minor = cash_minor * ? / ?, quantity = CASE WHEN quantity > 0 THEN ? ELSE 0 END, updated_at=? WHERE client_order_id=? AND status='ativa'", [$resto, $resto + $q, $resto, pi_agora(), $cid]);
        if (in_array($antes, PI_FINAIS, true)) { $registra(1, 'execução depois de encerrada'); pi_incidente($c, "a corretora executou uma ordem já encerrada ($cid)"); return; }
        if ($total === (int)$o['quantity']) $passa('EXECUTADA'); elseif (in_array($antes, ['ACEITA', 'PARCIAL'], true)) $passa('PARCIAL');
        $registra(1, '');
        $GLOBALS['PI_EXECUCOES'][] = ($compra ? 'compra' : 'venda') . " de $q {$o['instrument_id']} (carteira $c)";
        break;
      default: $registra(0, 'tipo desconhecido');
    }
  });
}

// ---------- fila de envio ----------
// Marca "tentando" antes de falar com a corretora: se o programa cair no meio, a retomada CONSULTA e nunca reenvia às cegas.
function pi_despacha(string $carteira, PiCorretora $br): void {
  if ($br->ambiente() !== 'paper') throw new RuntimeException('este sistema só envia para corretora simulada');
  $fila = pi_sim("SELECT x.* FROM outbox x JOIN orders o USING (client_order_id) WHERE o.portfolio_id=? AND x.status IN ('pendente','tentando') ORDER BY x.id", [$carteira])->fetchAll();
  foreach ($fila as $item) {
    $o = pi_sim('SELECT * FROM orders WHERE client_order_id=?', [$item['client_order_id']])->fetch(); $cid = $o['client_order_id'];
    $feito = fn(string $st = 'feito') => pi_sim('UPDATE outbox SET status=?, updated_at=? WHERE id=?', [$st, pi_agora(), $item['id']]);
    if ($item['action'] === 'cancelar') {
      if (!in_array($o['status'], ['ACEITA', 'PARCIAL', 'CANCELAMENTO_PENDENTE'], true)) { $feito('falhou'); continue; }
      pi_transita($cid, 'CANCELAMENTO_PENDENTE', "cancelar-$cid", 'pedido de cancelamento');
      try { $br->cancel($cid); $feito(); } catch (PiTimeout | PiForaDoAr $e) { /* fica na fila: cancelar de novo é seguro */ }
      continue;
    }
    if ($item['status'] === 'tentando') { pi_transita($cid, 'DESCONHECIDA', "sem-resposta-$cid", 'o programa parou durante o envio'); $feito(); continue; }
    if ($o['status'] !== 'RESERVADA') { $feito('falhou'); continue; }
    if (!$br->health()) continue;
    $rc = pi_sim("SELECT * FROM risk_checks WHERE intent_id=? AND decision='ALLOW' ORDER BY id DESC LIMIT 1", [$o['intent_id']])->fetch();
    $intencao = json_decode((string)pi_sim('SELECT body FROM order_intents WHERE intent_id=?', [$o['intent_id']])->fetchColumn(), true);
    $recusa = !$rc || $rc['used_at'] ? 'sem autorização válida' : pi_confere_autorizacao($intencao, json_decode($rc['authorization'], true), pi_agora());
    $estado = pi_estado($carteira);
    if (!$recusa && !($estado === 'PAPER' || ($estado === 'PAUSED_NEW_RISK' && $o['side'] === 'sell'))) $recusa = 'interrompido antes do envio';
    // a intenção de enviar fica gravada antes de qualquer contato
    pi_sim_atomico(function () use ($cid, $item, $rc, $recusa) {
      pi_transita($cid, 'ENVIO_PENDENTE', "enviar-$cid", '');
      pi_sim("UPDATE outbox SET status=?, attempts=attempts+1, updated_at=? WHERE id=?", [$recusa ? 'falhou' : 'tentando', pi_agora(), $item['id']]);
      if ($rc && !$recusa) pi_sim('UPDATE risk_checks SET used_at=? WHERE id=? AND used_at IS NULL', [pi_utc(), $rc['id']]);
    });
    if ($recusa) { pi_transita($cid, 'REJEITADA', "recusa-$cid", $recusa); continue; }
    try {
      $br->submit(['client_order_id' => $cid, 'instrument_id' => $o['instrument_id'], 'side' => $o['side'], 'quantity' => (int)$o['quantity'], 'limit_minor' => (int)$o['limit_minor'], 'time_in_force' => 'DAY']);
      $feito();
    } catch (PiTimeout $e) { pi_transita($cid, 'DESCONHECIDA', "sem-resposta-$cid", 'sem resposta da corretora'); $feito(); }
    catch (PiForaDoAr $e) { pi_transita($cid, 'REJEITADA', "fora-$cid", 'a corretora estava fora do ar; nada foi enviado'); $feito('falhou'); }
  }
}
function pi_pede_cancelamento(string $cid): bool {
  $o = pi_sim('SELECT status FROM orders WHERE client_order_id=?', [$cid])->fetch();
  if (!$o || !in_array($o['status'], ['ACEITA', 'PARCIAL'], true)) return false;
  pi_sim("INSERT OR IGNORE INTO outbox (client_order_id,action,created_at,updated_at) VALUES (?,'cancelar',?,?)", [$cid, pi_agora(), pi_agora()]);
  return true;
}
// lê os eventos novos e resolve o que está sem resposta, consultando pelo nosso identificador
function pi_sincroniza(string $carteira, PiCorretora $br): bool {
  try {
    $k = "cursor_$carteira"; $desde = (int)pi_sim_get($k, '0'); $max = $desde;
    $ev = $br->subscribe_events($desde);
    usort($ev, fn($a, $b) => $a['seq'] <=> $b['seq']);
    foreach ($ev as $e) { pi_aplica_evento($e); $max = max($max, (int)$e['seq']); }
    pi_sim_set($k, (string)$max);
    foreach (pi_sim("SELECT * FROM orders WHERE portfolio_id=? AND status='DESCONHECIDA'", [$carteira])->fetchAll() as $o) {
      $la = $br->query_by_client_id($o['client_order_id']);
      if ($la) { foreach ($br->subscribe_events(0) as $e) if (($e['client_order_id'] ?? '') === $o['client_order_id']) pi_aplica_evento($e); }
      elseif ($br->health() && pi_agora() - (int)$o['updated_at'] >= 600) pi_transita($o['client_order_id'], 'REJEITADA', "nao-recebida-{$o['client_order_id']}", 'a corretora confirmou que não recebeu');
    }
    return true;
  } catch (PiTimeout | PiForaDoAr $e) { return false; }
}

// compara a corretora simulada com o nosso registro. Divergência trava a carteira.
function pi_concilia(string $carteira, PiCorretora $br): array {
  try {
    pi_sincroniza($carteira, $br);
    $itens = [];
    $conta = $br->get_account(); if ((int)$conta['caixa'] !== pi_sim_caixa($carteira)) $itens[] = ['caixa', "corretora {$conta['caixa']}, sistema " . pi_sim_caixa($carteira)];
    $la = $br->get_positions(); $aqui = pi_sim_posicoes($carteira);
    foreach (array_keys($la + $aqui) as $t) if (($la[$t] ?? 0) !== ($aqui[$t] ?? 0)) $itens[] = ['posicao', "$t: corretora " . ($la[$t] ?? 0) . ', sistema ' . ($aqui[$t] ?? 0)];
    foreach ($br->get_orders() as $o) {
      $n = pi_sim('SELECT filled_qty FROM orders WHERE client_order_id=?', [$o['client_order_id']])->fetch();
      if (!$n) $itens[] = ['ordem', "desconhecida: {$o['client_order_id']}"];
      elseif ((int)$n['filled_qty'] !== (int)$o['filled']) $itens[] = ['execucao', "{$o['client_order_id']}: corretora {$o['filled']}, sistema {$n['filled_qty']}"];
    }
  } catch (PiTimeout | PiForaDoAr $e) { return [['corretora', 'sem resposta']]; }   // não é divergência: sem resposta, nada novo passa
  pi_sim('INSERT INTO reconciliations (portfolio_id,at,ok) VALUES (?,?,?)', [$carteira, pi_utc(), $itens ? 0 : 1]); $id = pi_sim_db()->lastInsertId();
  foreach ($itens as [$k, $d]) pi_sim('INSERT INTO reconciliation_items (reconciliation_id,kind,detail) VALUES (?,?,?)', [$id, $k, $d]);
  if ($itens) pi_incidente($carteira, 'a conciliação com a corretora simulada não confere');
  return $itens;
}
