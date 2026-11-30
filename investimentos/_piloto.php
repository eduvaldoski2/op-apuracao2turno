<?php
// Piloto da operação SIMULADA (carteiras B e C): lê os sinais, decide ou se abstém, passa pelo controle de risco, envia à
// corretora simulada, cuida das saídas, concilia e registra. Chamado pela tarefa automática. Nenhuma ordem real.
declare(strict_types=1);
require_once __DIR__ . '/_oms.php';
require_once __DIR__ . '/_modelo.php';
require_once __DIR__ . '/_acompanha.php';

const PI_APROVACAO_SIM = ['B' => 'promocao_B', 'C' => 'admissao_C'];   // cada carteira exige o seu próprio ato de aprovação
const PI_ENTRADAS_A_PARTIR = 1015;   // não compra nos primeiros minutos do pregão

function pi_sim_existe(): bool { return is_file(PI_DADOS . '/paper.sqlite'); }
// o que o piloto leu: se os arquivos mudarem entre a leitura e a ordem, ela é vetada
function pi_manifesto_sinais(): string {
  $p = []; foreach (['sinais', 'modelo'] as $n) { $a = PI_DADOS . "/$n.json"; clearstatcache(true, $a); $p[] = is_file($a) ? hash_file('sha256', $a) : 'ausente'; }
  return hash('sha256', implode('|', $p));
}
// versões que podem comprar nesta carteira: [versão => validade ('' = sem data)]
function pi_modelos_aprovados(string $c): array {
  $m = [];
  foreach (pi_sim('SELECT target, expires_at FROM approvals WHERE kind=? AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at >= ?)', [PI_APROVACAO_SIM[$c], date('Y-m-d', pi_agora())]) as $a) $m[$a['target']] = (string)$a['expires_at'];
  return $m;
}
function pi_decisao(string $c, string $tipo, string $motivo, array $x = []): void {
  pi_sim('INSERT INTO decisions (date,portfolio_id,kind,ticker,reason,model_version,data_manifest,intent_id,stop_minor,target_minor,horizon,signal_date,policy_version,expected_return,uncertainty,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
    [date('Y-m-d', pi_agora()), $c, $tipo, $x['ticker'] ?? null, $motivo, $x['modelo'] ?? null, $x['manifesto'] ?? null, $x['intencao'] ?? null, $x['stop'] ?? null, $x['alvo'] ?? null, $x['prazo'] ?? null,
      $x['sinal'] ?? null, pi_politica($c)['versao'] ?? null, $x['esperado'] ?? null, $x['erro'] ?? null, pi_utc()]);
}
function pi_ja_decidiu(string $c, string $tipo, ?string $motivo = null): bool {
  return (bool)pi_sim('SELECT 1 FROM decisions WHERE portfolio_id=? AND date=? AND kind=? AND (? IS NULL OR reason=?) LIMIT 1', [$c, date('Y-m-d', pi_agora()), $tipo, $motivo, $motivo])->fetchColumn();
}
function pi_abstem(string $c, string $motivo): void { if (!pi_ja_decidiu($c, 'ABSTEVE', $motivo)) pi_decisao($c, 'ABSTEVE', $motivo); }

function pi_intencao(string $c, string $id, string $t, string $lado, int $qtd, int $limite, string $modelo, string $manifesto, string $motivo): array {
  $agora = pi_agora(); $pol = pi_politica($c);
  return ['schema' => 'order_intent.v1', 'intent_id' => $id, 'portfolio_id' => $c, 'environment' => 'paper', 'instrument_id' => $t, 'side' => $lado, 'quantity' => $qtd,
    'limit_price' => number_format($limite / 100, 2, '.', ''), 'currency' => 'BRL', 'time_in_force' => 'DAY', 'asof' => pi_utc($agora), 'expires_at' => pi_utc($agora + 600),
    'model_version' => $modelo, 'policy_version' => (int)($pol['versao'] ?? 0), 'data_manifest' => $manifesto, 'decision_id' => $id, 'reason_code' => $motivo];
}

// $mercado: ['cotacoes' => [ação => [preco_centavos, hora, guardada, fonte]], 'barras' => [ação => [[hora,abertura,máxima,mínima,fechamento,volume?]]]]
function pi_piloto_contexto(PiCorretora $br, array $mercado, string $t, int $stop): array {
  $precos = []; foreach ($mercado['cotacoes'] ?? [] as $x => $q) $precos[$x] = (int)$q['preco_centavos'];
  $setores = []; foreach (pi_universo() as $x => [, $s]) $setores[$x] = $s;
  return ['ambiente' => $br->ambiente(), 'agora' => pi_agora(), 'modelos' => [], 'manifesto_atual' => pi_manifesto_sinais(), 'corretora_ok' => $br->health(), 'saude_ok' => true,
    'instrumentos' => array_keys(pi_universo()), 'cotacao' => $mercado['cotacoes'][$t] ?? null, 'precos' => $precos, 'setores' => $setores, 'stop_centavos' => $stop];
}

// saídas: alvo, limite de perda ou prazo da compra que originou a posição. Vender reduz risco, então vale também com compras pausadas.
function pi_piloto_saidas(string $c, PiCorretora $br, array $mercado): void {
  $abertas = pi_sim("SELECT instrument_id FROM orders WHERE portfolio_id=? AND side='sell' AND status NOT IN ('VETADA','EXECUTADA','CANCELADA','REJEITADA','EXPIRADA')", [$c])->fetchAll(PDO::FETCH_COLUMN);
  foreach (pi_sim_posicoes($c) as $t => $q) {
    if ($q < 1 || in_array($t, $abertas, true)) continue;
    $compra = pi_sim("SELECT * FROM decisions WHERE portfolio_id=? AND kind='COMPRA' AND ticker=? ORDER BY id DESC LIMIT 1", [$c, $t])->fetch();
    $cot = $mercado['cotacoes'][$t] ?? null; if (!$compra || !$cot) continue;
    $p = (int)$cot['preco_centavos'];
    $pregoes = 0; for ($d = strtotime($compra['date'] . ' 12:00') + 86400; date('Y-m-d', $d) <= date('Y-m-d', pi_agora()); $d += 86400) if (pi_pregao(date('Y-m-d', $d)) ?? (int)date('N', $d) <= 5) $pregoes++;
    // vender no mesmo dia da compra seria day trade, que está fora das regras
    if ($compra['date'] >= date('Y-m-d', pi_agora())) continue;
    $motivo = $p <= (int)$compra['stop_minor'] ? 'saida_perda' : ($p >= (int)$compra['target_minor'] ? 'saida_alvo' : ($pregoes >= (int)$compra['horizon'] ? 'saida_prazo' : null));
    if ($motivo === null) continue;
    $n = (int)pi_sim("SELECT COUNT(*) FROM orders WHERE portfolio_id=? AND side='sell' AND instrument_id=? AND created_at>=?", [$c, $t, strtotime(date('Y-m-d', pi_agora()) . ' 00:00')])->fetchColumn();
    if ($n >= 3) continue;
    $manifesto = pi_manifesto_sinais(); $id = "$c:" . date('Y-m-d', pi_agora()) . ":$t:venda:$n";
    $i = pi_intencao($c, $id, $t, 'sell', $q, (int)floor($p * 0.995), (string)$compra['model_version'], $manifesto, $motivo);
    [$estado, , $codigos] = pi_propoe($i, pi_piloto_contexto($br, $mercado, $t, 0));
    pi_decisao($c, $estado === 'VETADA' ? 'VETADA' : 'VENDA', $estado === 'VETADA' ? implode(',', $codigos) : $motivo, ['ticker' => $t, 'modelo' => $compra['model_version'], 'manifesto' => $manifesto, 'intencao' => $id]);
  }
}

// entradas: no máximo uma rodada por dia. Sem versão aprovada ou com dado velho, a decisão é não fazer nada.
function pi_piloto_entradas(string $c, PiCorretora $br, array $mercado): void {
  if (pi_ja_decidiu($c, 'RODADA')) return;
  $agora = pi_agora();
  if (!(pi_pregao(date('Y-m-d', $agora)) ?? false) || (int)date('Hi', $agora) < PI_ENTRADAS_A_PARTIR || (int)date('Hi', $agora) >= 1730) return;
  $modelos = pi_modelos_aprovados($c);
  if (!$modelos) { pi_abstem($c, 'nenhuma versão aprovada'); return; }
  // piora: a versão para de comprar sozinha (reduz risco); as posições seguem as regras de saída
  $ruins = array_intersect_key(pi_deriva(), $modelos);
  foreach ($ruins as $v => $x) pi_abstem($c, 'compras suspensas por piora de ' . $x['nome'] . ': ' . $x['motivos'][0]);
  $modelos = array_diff_key($modelos, $ruins);
  if (!$modelos) return;
  $manifesto = pi_manifesto_sinais(); $sin = pi_json('sinais');
  if (!$sin || ($sin['data'] ?? '') !== pi_ultimo_fechamento($agora)) { pi_abstem($c, 'sinais desatualizados'); return; }
  $candidatos = array_values(array_filter($sin['itens'] ?? [], fn($s) => isset($modelos[pi_regra_chave($s)])));
  if (!$candidatos) { pi_abstem($c, 'nenhum sinal de versão aprovada'); return; }
  pi_decisao($c, 'RODADA', count($candidatos) . ' sinal(is) avaliados', ['manifesto' => $manifesto]);
  $pol = pi_politica($c)['corpo'];
  foreach ($candidatos as $s) {
    $t = $s['ticker']; $versao = pi_regra_chave($s); $cot = $mercado['cotacoes'][$t] ?? null;
    $extra = ['ticker' => $t, 'modelo' => $versao, 'manifesto' => $manifesto, 'sinal' => $s['data'] ?? null, 'esperado' => $s['media'] ?? null, 'erro' => $s['erro'] ?? null];
    if (isset(pi_sim_posicoes($c)[$t])) { pi_decisao($c, 'ABSTEVE', 'a carteira já tem esta ação', $extra); continue; }
    if (!$cot) { pi_decisao($c, 'ABSTEVE', 'sem cotação', $extra); continue; }
    $teto = (int)floor($s['preco'] * (1 + PI_GAP_MAX) * 100);
    if ($cot['preco_centavos'] > $teto) { pi_decisao($c, 'ABSTEVE', 'preço acima do limite de compra', $extra); continue; }
    $limite = min($teto, (int)ceil($cot['preco_centavos'] * 1.002)); $stop = (int)round($s['perda'] * 100); $alvo = (int)round($s['alvo'] * 100);
    $ctx = pi_piloto_contexto($br, $mercado, $t, $stop);
    [$nav, $exp] = pi_sim_patrimonio($c, $ctx['precos']);
    $pendente = (int)pi_sim("SELECT COALESCE(SUM((quantity - filled_qty) * limit_minor),0) FROM orders WHERE portfolio_id=? AND side='buy' AND status NOT IN ('VETADA','EXECUTADA','CANCELADA','REJEITADA','EXPIRADA')", [$c])->fetchColumn();
    $qtd = pi_tamanho($pol, $nav, pi_sim_caixa_livre($c), $limite, $stop, $exp[$t] ?? 0, array_sum($exp) + $pendente);
    if ($qtd < 1) { pi_decisao($c, 'ABSTEVE', 'os limites não deixam comprar nem uma ação', $extra); continue; }
    $id = "$c:" . date('Y-m-d', $agora) . ":$t:compra";
    $i = pi_intencao($c, $id, $t, 'buy', $qtd, $limite, $versao, $manifesto, 'sinal');
    $ctx['modelos'] = $modelos;
    [$estado, , $codigos] = pi_propoe($i, $ctx);
    pi_decisao($c, $estado === 'VETADA' ? 'VETADA' : 'COMPRA', $estado === 'VETADA' ? implode(',', $codigos) : $s['regra'], $extra + ['intencao' => $id, 'stop' => $stop, 'alvo' => $alvo, 'prazo' => max(1, (int)$s['prazo'] - (int)$s['idade'])]);
    pi_despacha($c, $br);
  }
}

// os botões da tela Automação. Devolve [deu certo, mensagem]. Nada aqui liga operação real.
function pi_sim_acao(string $acao, string $carteira, callable $p): array {
  if ($acao === 'sim_preparar') {
    $v = trim((string)$p('capital'));
    if ($v !== '') { $n = pi_num($v); if ($n === null) return [false, 'Valor fictício inválido.']; if ($err = pi_sim_define_capital(pi_centavos($n))) return [false, $err]; }
    pi_sim_prepara(); pi_audita('dono', 'simulacao_preparada'); return [true, 'Simulação preparada. Ela continua desligada até você ligar.'];
  }
  if (!pi_sim_existe()) return [false, 'Prepare a simulação primeiro.'];
  $uma = in_array($carteira, PI_SIM_CARTEIRAS, true);
  switch ($acao) {
    case 'sim_ligar':
      if (!$uma) break;
      if (pi_chave($carteira)['state'] === 'INCIDENT_LOCKED' || pi_chave('global')['state'] === 'INCIDENT_LOCKED') return [false, 'Destrave o incidente antes.'];
      $err = pi_muda_chave('global', 'PAPER', 'ligada pelo dono', 'dono') ?? pi_muda_chave($carteira, 'PAPER', 'ligada pelo dono', 'dono');
      return [$err === null, $err ?? "Simulação da carteira $carteira ligada."];
    case 'sim_pausar':
      if (!$uma) break;
      $err = pi_muda_chave($carteira, 'PAUSED_NEW_RISK', 'pausada pelo dono', 'dono');
      return [$err === null, $err ?? "Carteira $carteira não compra mais. Saídas continuam."];
    case 'sim_desligar':
      if (!$uma && $carteira !== 'global') break;
      $err = pi_muda_chave($carteira, 'OFF', 'desligada pelo dono', 'dono');
      return [$err === null, $err ?? ($uma ? "Carteira $carteira desligada." : 'Tudo desligado.')];
    case 'sim_destravar':
      if (!$uma) break;
      $br = pi_corretora_sim($carteira);
      if (pi_concilia($carteira, $br)) return [false, 'A conferência ainda não bate. A carteira continua travada.'];
      $err = pi_muda_chave($carteira, 'OFF', trim($p('motivo')), 'dono');
      return [$err === null, $err ?? "Carteira $carteira destravada e desligada."];
    case 'sim_limites':
      $v = pi_num($p('max_valor')); $g = pi_num($p('max_giro')); $d = pi_num($p('max_perda'));
      $err = pi_define_limites(['max_valor_ordem_centavos' => $v ? pi_centavos($v) : null, 'max_ordens_dia' => (int)$p('max_ordens') ?: null, 'max_giro_dia_centavos' => $g ? pi_centavos($g) : null, 'max_perda_dia' => $d ? $d / 100 : null], $p('motivo'));
      return [$err === null, $err ?? 'Limites da simulação salvos.'];
  }
  return [false, 'Pedido inválido.'];
}

// marca para saber, depois, o que aconteceu com as ordens nesta passada
function pi_sim_marca(): int { return (int)pi_sim('SELECT COALESCE(MAX(rowid),0) FROM order_events')->fetchColumn(); }
// avisos separados por tipo: ordem proposta, aceita e recusada. Devolve [título => linhas].
function pi_sim_avisos(int $depois): array {
  $tipos = ['RESERVADA' => 'Simulação: ordem proposta', 'ACEITA' => 'Simulação: ordem aceita', 'VETADA' => 'Simulação: ordem recusada', 'REJEITADA' => 'Simulação: ordem recusada'];
  $out = [];
  foreach (pi_sim('SELECT e.to_status s, e.note, o.portfolio_id c, o.side, o.quantity q, o.instrument_id t FROM order_events e JOIN orders o USING (client_order_id) WHERE e.rowid > ? AND e.applied = 1 ORDER BY e.rowid', [$depois]) as $e) {
    if (!isset($tipos[$e['s']])) continue;
    $porque = $e['s'] === 'VETADA' ? ' (controle de risco)' : ($e['s'] === 'REJEITADA' ? ' (' . $e['note'] . ')' : '');
    $out[$tipos[$e['s']]][] = 'Dinheiro fictício: ' . ($e['side'] === 'buy' ? 'compra' : 'venda') . " de {$e['q']} {$e['t']}, carteira {$e['c']}$porque.";
  }
  return $out;
}

// uma passada completa. Devolve as novidades para avisar (já marcadas como simulação).
function pi_piloto(array $mercado, array $corretoras = []): array {
  $GLOBALS['PI_EXECUCOES'] = []; $GLOBALS['PI_INCIDENTES'] = [];
  $agora = pi_agora(); $hoje = date('Y-m-d', $agora); $inicio = pi_utc(); $resumo = [];
  foreach (PI_SIM_CARTEIRAS as $c) {
    $corretoras[$c] ??= pi_corretora_sim($c);
    if ($corretoras[$c]->ambiente() !== 'paper') throw new RuntimeException('o piloto só aceita corretora simulada');
    if ($corretoras[$c] instanceof PiCorretoraSimulada) $corretoras[$c]->relogio($agora);
  }
  pi_sim_prepara($corretoras);
  foreach (PI_SIM_CARTEIRAS as $c) {
    $br = $corretoras[$c];
    $ok = pi_sincroniza($c, $br);
    // a corretora simulada executa com os preços que vieram depois do envio
    if ($ok && $br instanceof PiCorretoraSimulada) {
      $br->simula($mercado['barras'] ?? []);
      if ((int)date('Hi', $agora) >= 1755) $br->encerra_dia($hoje); else $br->encerra_dia(date('Y-m-d', $agora - 86400));
      $ok = pi_sincroniza($c, $br);
    }
    $itens = pi_concilia($c, $br);
    $estado = pi_estado($c);
    // desligar ou pausar cancela o que ainda não executou (cancelar só reduz risco; nada é vendido por isso)
    if ($estado !== 'PAPER') foreach (pi_sim("SELECT client_order_id, side FROM orders WHERE portfolio_id=? AND status IN ('ACEITA','PARCIAL')", [$c])->fetchAll() as $o) if ($estado !== 'PAUSED_NEW_RISK' || $o['side'] === 'buy') pi_pede_cancelamento($o['client_order_id']);
    pi_despacha($c, $br);
    if ($ok && !$itens && in_array($estado, ['PAPER', 'PAUSED_NEW_RISK'], true) && (pi_pregao($hoje) ?? false)) {
      pi_piloto_saidas($c, $br, $mercado);
      if ($estado === 'PAPER') pi_piloto_entradas($c, $br, $mercado);
      pi_despacha($c, $br);
    }
    pi_sincroniza($c, $br);
    // foto do dia: só com preço atual de todas as posições
    $precos = []; foreach ($mercado['cotacoes'] ?? [] as $t => $q) if (empty($q['guardada'])) $precos[$t] = (int)$q['preco_centavos'];
    [$nav, , $completo] = pi_sim_patrimonio($c, $precos);
    if ($completo && (pi_pregao($hoje) ?? false)) pi_sim("INSERT INTO daily_nav VALUES (?,?,?,'simulada',?) ON CONFLICT(portfolio_id,date) DO UPDATE SET nav_minor=excluded.nav_minor, recorded_at=excluded.recorded_at", [$c, $hoje, $nav, $agora]);
    $resumo[] = "$c " . ['OFF' => 'desligada', 'PAPER' => 'ligada', 'PAUSED_NEW_RISK' => 'compras pausadas', 'INCIDENT_LOCKED' => 'travada'][$estado] . ($ok ? '' : ' (corretora sem resposta)') . ($itens ? ' (divergência)' : '');
  }
  pi_sim("INSERT INTO job_runs (job,inicio,fim,ok,resultado) VALUES ('piloto',?,?,?,?)", [$inicio, pi_utc(), $GLOBALS['PI_INCIDENTES'] ? 0 : 1, implode('; ', $resumo)]);
  $avisos = [];
  foreach ($GLOBALS['PI_EXECUCOES'] as $x) $avisos[] = "Simulação (dinheiro fictício): $x.";
  foreach ($GLOBALS['PI_INCIDENTES'] as $x) $avisos[] = "Simulação travada por segurança, $x. Veja Automação.";
  return $avisos;
}

// busca os preços para o piloto (fonte gratuita, com atraso: só serve para simulação)
function pi_piloto_mercado(): array {
  $t = [];
  foreach (PI_SIM_CARTEIRAS as $c) $t = array_merge($t, array_keys(pi_sim_posicoes($c)), pi_sim('SELECT DISTINCT instrument_id FROM orders WHERE portfolio_id=? AND status NOT IN (\'VETADA\',\'EXECUTADA\',\'CANCELADA\',\'REJEITADA\',\'EXPIRADA\')', [$c])->fetchAll(PDO::FETCH_COLUMN));
  $t = array_values(array_unique(array_merge($t, array_column(pi_json('sinais')['itens'] ?? [], 'ticker'))));
  $m = ['cotacoes' => [], 'barras' => []];
  foreach (pi_serie($t, '5d', '5m', 120, 'piloto')['quotes'] as $x => $q) {
    $m['cotacoes'][$x] = ['preco_centavos' => pi_centavos((float)$q['price']), 'hora' => (int)$q['time'], 'guardada' => !empty($q['cached']), 'fonte' => 'yahoo_simulacao'];
    $m['barras'][$x] = $q['barras'] ?? [];
  }
  return $m;
}
