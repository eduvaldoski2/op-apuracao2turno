<?php
// Registro da pesquisa e escada de promoção das estratégias: tentativa registrada -> candidata -> admitida na carteira C
// (simulação) -> promovida para a B (simulação). Subir de degrau é sempre um ato do dono, e nenhum degrau é operação real.
// Uma hipótese é só um conjunto de números: não leva código, limite, ordem nem credencial. Nenhum dado pessoal aqui.
declare(strict_types=1);
require_once __DIR__ . '/_lib.php';
require_once __DIR__ . '/_modelo.php';
require_once __DIR__ . '/_piloto.php';

// parâmetros de teste do laboratório (não aprovados para dinheiro real)
const PI_LAB = ['em_c' => 2, 'admissoes_30d' => 3, 'validade_dias' => 90, 'teste_recente_dias' => 30, 'ops_b' => 40, 'pregoes_b' => 63];
const PI_PORTOES = ['excesso_2pp' => 'render 2 pontos ao ano acima do CDI líquido', 'operacoes_100' => 'pelo menos 100 operações', 'queda_25' => 'queda máxima de 25%',
  'acaso_005' => 'melhor que compras ao acaso', 'sem_melhor_acao' => 'positiva sem a melhor ação', 'sem_melhor_ano' => 'positiva sem o melhor ano', 'custo_dobrado' => 'positiva com o dobro do custo'];

function pi_lab_existe(): bool { return is_file(PI_DADOS . '/pesquisa.sqlite'); }
function pi_lab_db(): PDO {
  static $db = null, $de = null; $arq = PI_DADOS . '/pesquisa.sqlite';
  if ($db && $de === $arq && is_file($arq)) return $db;
  if (!is_dir(PI_DADOS)) @mkdir(PI_DADOS, 0700, true);
  $db = pi_abre_arquivo($arq); $de = $arq; $db->exec('PRAGMA busy_timeout=5000');
  if ($db->query("SELECT 1 FROM sqlite_master WHERE name='experimentos'")->fetchColumn()) return $db;
  $db->beginTransaction();
  foreach (['CREATE TABLE config (k TEXT PRIMARY KEY, v TEXT)',
    'CREATE TABLE hipoteses (versao TEXT PRIMARY KEY, nome TEXT NOT NULL, spec TEXT NOT NULL, origem TEXT NOT NULL, criada TEXT NOT NULL)',
    'CREATE TABLE execucoes (id INTEGER PRIMARY KEY, quando TEXT NOT NULL, manifesto TEXT NOT NULL, codigo TEXT NOT NULL, n_tentativas INTEGER NOT NULL, tentativas TEXT NOT NULL, UNIQUE (manifesto, codigo))',
    'CREATE TABLE experimentos (id INTEGER PRIMARY KEY, versao TEXT NOT NULL REFERENCES hipoteses(versao), execucao_id INTEGER NOT NULL REFERENCES execucoes(id), quando TEXT NOT NULL, situacao TEXT NOT NULL, motivo TEXT NOT NULL, medidas TEXT NOT NULL, UNIQUE (versao, execucao_id))',
    'CREATE TABLE trilha (id INTEGER PRIMARY KEY, versao TEXT NOT NULL, quando TEXT NOT NULL, ator TEXT NOT NULL, de TEXT NOT NULL, para TEXT NOT NULL, motivo TEXT NOT NULL, evidencia TEXT NOT NULL)',
    'CREATE TABLE incidentes (id INTEGER PRIMARY KEY, quando TEXT NOT NULL, tipo TEXT NOT NULL, detalhe TEXT NOT NULL)'] as $sql) $db->exec($sql);
  foreach (['hipoteses', 'execucoes', 'experimentos', 'trilha', 'incidentes'] as $t) foreach (['UPDATE', 'DELETE'] as $op) $db->exec("CREATE TRIGGER {$t}_sem_" . strtolower($op) . " BEFORE $op ON $t BEGIN SELECT RAISE(ABORT, '$t só cresce'); END");
  $db->commit();
  return $db;
}
function pi_lab(string $sql, array $p = []): PDOStatement { $s = pi_lab_db()->prepare($sql); $s->execute($p); return $s; }
function pi_lab_incidente(string $tipo, string $detalhe): void { pi_lab('INSERT INTO incidentes (quando,tipo,detalhe) VALUES (?,?,?)', [pi_utc(), $tipo, mb_substr($detalhe, 0, 300)]); }

// única porta de entrada de uma hipótese: campos exatos, todos conferidos. Qualquer coisa além disso é recusada e registrada.
function pi_lab_spec(array $x): ?array {
  $campos = ['entrada', 'alvo', 'perda', 'prazo'];
  $extra = array_diff(array_keys($x), $campos);
  if ($extra) { pi_lab_incidente('hipotese_com_campo_proibido', implode(', ', $extra)); return null; }
  if (!isset(pi_entradas()[$x['entrada'] ?? '']) || !is_numeric($x['alvo'] ?? null) || !is_numeric($x['perda'] ?? null) || !is_int($x['prazo'] ?? null)
    || $x['alvo'] <= 0 || $x['alvo'] >= 1 || $x['perda'] <= 0 || $x['perda'] >= 1 || $x['prazo'] < 1 || $x['prazo'] > 60) { pi_lab_incidente('hipotese_invalida', json_encode($x) ?: ''); return null; }
  return ['entrada' => (string)$x['entrada'], 'alvo' => (float)$x['alvo'], 'perda' => (float)$x['perda'], 'prazo' => (int)$x['prazo']];
}
// devolve a versão (a mesma hipótese nunca entra duas vezes) ou null se recusada
function pi_lab_registra(array $x, string $nome, string $origem): ?string {
  $s = pi_lab_spec($x); if (!$s) return null; $v = pi_regra_chave($s);
  pi_lab('INSERT OR IGNORE INTO hipoteses VALUES (?,?,?,?,?)', [$v, mb_substr($nome, 0, 120), json_encode($s), $origem, pi_utc()]);
  return $v;
}
// guarda o teste semanal do servidor: todas as combinações tentadas e a situação das escolhidas
function pi_lab_registra_teste(array $mod): void {
  $codigo = hash_file('sha256', __DIR__ . '/_modelo.php'); $manifesto = (string)($mod['manifesto'] ?? '');
  if ($manifesto === '') return;
  pi_lab('INSERT OR IGNORE INTO execucoes (quando,manifesto,codigo,n_tentativas,tentativas) VALUES (?,?,?,?,?)', [pi_utc(), $manifesto, $codigo, count($mod['tentativas'] ?? []), json_encode($mod['tentativas'] ?? [])]);
  $exec = (int)pi_lab('SELECT id FROM execucoes WHERE manifesto=? AND codigo=?', [$manifesto, $codigo])->fetchColumn();
  foreach (array_merge($mod['regras'] ?? [], $mod['curtas'] ?? []) as $r) {
    $v = pi_lab_registra(['entrada' => $r['entrada'], 'alvo' => $r['alvo'], 'perda' => $r['perda'], 'prazo' => (int)$r['prazo']], $r['nome'], 'teste do servidor'); if (!$v) continue;
    $val = $r['validacao'] ?? []; $portoes = $r['portoes'] ?? [];
    $falhou = array_keys(array_filter($portoes, fn($ok) => $ok !== true));
    if (!empty($r['candidata']) && count($portoes) === count(PI_PORTOES) && !$falhou) [$sit, $motivo] = ['CANDIDATA', 'passou nos sete portões'];
    elseif (!empty($r['candidata'])) [$sit, $motivo] = ['REPROVADA', 'não passou em: ' . implode('; ', array_map(fn($k) => PI_PORTOES[$k] ?? $k, $falhou)) ];
    elseif (($val['n'] ?? 0) < 30) [$sit, $motivo] = ['INCONCLUSIVA', 'poucas operações na validação (' . (int)($val['n'] ?? 0) . ')'];
    else [$sit, $motivo] = ['REPROVADA', 'não passou no teste básico fora da amostra'];
    pi_lab('INSERT OR IGNORE INTO experimentos (versao,execucao_id,quando,situacao,motivo,medidas) VALUES (?,?,?,?,?,?)',
      [$v, $exec, pi_utc(), $sit, $motivo, json_encode(['validacao' => array_intersect_key($val, array_flip(['n', 'media', 'erro', 'anual', 'cdb', 'queda', 'acerto'])), 'acaso' => $r['acaso'] ?? null, 'portoes' => $portoes])]);
  }
}
function pi_lab_ultimo(string $versao): ?array { return pi_lab('SELECT * FROM experimentos WHERE versao=? ORDER BY id DESC LIMIT 1', [$versao])->fetch() ?: null; }
function pi_lab_aprovacao(string $c, string $versao): ?array {
  if (!pi_sim_existe()) return null;
  return pi_sim('SELECT * FROM approvals WHERE kind=? AND target=? AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at >= ?) ORDER BY id DESC LIMIT 1', [PI_APROVACAO_SIM[$c], $versao, date('Y-m-d', pi_agora())])->fetch() ?: null;
}
function pi_lab_degrau(string $versao): string {
  if (pi_lab_aprovacao('B', $versao)) return 'PROMOVIDA_B';
  if (pi_lab_aprovacao('C', $versao)) return 'ADMITIDA_C';
  return pi_lab_ultimo($versao)['situacao'] ?? 'REGISTRADA';
}
function pi_lab_anota(string $versao, string $de, string $para, string $motivo, array $evidencia, string $ator = 'dono'): void {
  pi_lab('INSERT INTO trilha (versao,quando,ator,de,para,motivo,evidencia) VALUES (?,?,?,?,?,?,?)', [$versao, pi_utc(), $ator, $de, $para, mb_substr($motivo, 0, 300), json_encode($evidencia)]);
}
// por que esta versão ainda não pode entrar na C (null: pode)
function pi_lab_impede_c(string $versao): ?string {
  $u = pi_lab_ultimo($versao);
  if (!$u || $u['situacao'] !== 'CANDIDATA') return 'só entra quem passou nos sete portões no último teste';
  if (pi_agora() - strtotime($u['quando']) > PI_LAB['teste_recente_dias'] * 86400) return 'o teste é antigo demais';
  if (pi_lab_aprovacao('C', $versao)) return 'já está na carteira C';
  if (pi_sim_existe()) {
    if (count(pi_modelos_aprovados('C')) >= PI_LAB['em_c']) return 'a carteira C já tem o máximo de ' . PI_LAB['em_c'] . ' estratégias';
    $n = (int)pi_sim("SELECT COUNT(*) FROM approvals WHERE kind=? AND created_at >= ?", [PI_APROVACAO_SIM['C'], pi_utc(pi_agora() - 30 * 86400)])->fetchColumn();
    if ($n >= PI_LAB['admissoes_30d']) return 'cota de admissões do mês esgotada';
  }
  return null;
}
function pi_lab_aprova(string $c, string $versao, string $motivo, array $evidencia): void {
  pi_sim('INSERT INTO approvals (kind,target,approved_by,reason,created_at,expires_at) VALUES (?,?,?,?,?,?)', [PI_APROVACAO_SIM[$c], $versao, 'dono', mb_substr($motivo, 0, 300), pi_utc(), date('Y-m-d', pi_agora() + PI_LAB['validade_dias'] * 86400)]);
  pi_sim_audita('dono', 'aprovacao_' . PI_APROVACAO_SIM[$c], ['versao' => $versao, 'motivo' => $motivo, 'evidencia' => $evidencia]);
}
function pi_lab_admite(string $versao, string $motivo): ?string {
  if (trim($motivo) === '') return 'Escreva o motivo.';
  if ($i = pi_lab_impede_c($versao)) return "Não pode: $i.";
  pi_sim_prepara(); $u = pi_lab_ultimo($versao); $de = pi_lab_degrau($versao);
  pi_lab_aprova('C', $versao, $motivo, ['experimento' => (int)$u['id']]);
  pi_lab_anota($versao, $de, 'ADMITIDA_C', $motivo, ['experimento' => (int)$u['id']]);
  return null;
}
// operações encerradas desta versão na carteira C simulada: retorno líquido de cada ida e volta
function pi_lab_evidencia(string $versao): array {
  $r = ['ops' => 0, 'media' => null, 'pregoes' => 0, 'desde' => null];
  if (!pi_sim_existe()) return $r;
  $desde = pi_sim("SELECT MIN(created_at) FROM approvals WHERE kind=? AND target=?", [PI_APROVACAO_SIM['C'], $versao])->fetchColumn(); if (!$desde) return $r;
  $r['desde'] = $desde;
  $r['pregoes'] = (int)pi_sim("SELECT COUNT(*) FROM daily_nav WHERE portfolio_id='C' AND date >= ?", [substr($desde, 0, 10)])->fetchColumn();
  $rets = [];
  foreach (pi_sim("SELECT d.ticker, o.client_order_id, o.created_at FROM decisions d JOIN orders o ON o.intent_id=d.intent_id WHERE d.portfolio_id='C' AND d.kind='COMPRA' AND d.model_version=? ORDER BY o.created_at", [$versao])->fetchAll() as $c) {
    $b = pi_sim('SELECT COALESCE(SUM(quantity),0) q, COALESCE(SUM(quantity*price_minor+fees_minor),0) v FROM fills WHERE client_order_id=?', [$c['client_order_id']])->fetch();
    if (!(int)$b['q']) continue;
    // vendas desta ação depois da compra e antes da compra seguinte dela
    $prox = pi_sim("SELECT COALESCE(MIN(created_at), 9999999999) FROM orders WHERE portfolio_id='C' AND side='buy' AND instrument_id=? AND created_at > ? AND filled_qty > 0", [$c['ticker'], $c['created_at']])->fetchColumn();
    $s = pi_sim("SELECT COALESCE(SUM(f.quantity),0) q, COALESCE(SUM(f.quantity*f.price_minor-f.fees_minor),0) v FROM fills f JOIN orders o USING (client_order_id) WHERE o.portfolio_id='C' AND o.side='sell' AND o.instrument_id=? AND o.created_at > ? AND o.created_at < ?", [$c['ticker'], $c['created_at'], $prox])->fetch();
    if ((int)$s['q'] >= (int)$b['q']) $rets[] = (int)$s['v'] / (int)$b['v'] - 1;
  }
  $r['ops'] = count($rets); $r['media'] = $rets ? 100 * array_sum($rets) / count($rets) : null;
  return $r;
}
// desafiante x campeã: para ir à B precisa de histórico próprio na C e superar a que já está lá (sem nenhuma, a referência é não operar)
function pi_lab_impede_b(string $versao): ?string {
  if (!pi_lab_aprovacao('C', $versao)) return 'precisa estar na carteira C';
  if (pi_lab_aprovacao('B', $versao)) return 'já está na carteira B';
  require_once __DIR__ . '/_acompanha.php';
  if (isset(pi_deriva()[$versao])) return 'a estratégia piorou';
  $e = pi_lab_evidencia($versao);
  if ($e['ops'] < PI_LAB['ops_b']) return "faltam operações na C ({$e['ops']} de " . PI_LAB['ops_b'] . ')';
  if ($e['pregoes'] < PI_LAB['pregoes_b']) return "faltam pregões na C ({$e['pregoes']} de " . PI_LAB['pregoes_b'] . ')';
  if ($e['media'] <= 0) return 'o resultado na C não é positivo';
  foreach (array_keys(pi_modelos_aprovados('B')) as $campea) { $c = pi_lab_evidencia((string)$campea); if ($c['media'] !== null && $e['media'] <= $c['media']) return 'não superou a estratégia que está na B'; }
  return null;
}
function pi_lab_promove(string $versao, string $motivo): ?string {
  if (trim($motivo) === '') return 'Escreva o motivo.';
  if ($i = pi_lab_impede_b($versao)) return "Não pode: $i.";
  $e = pi_lab_evidencia($versao);
  pi_lab_aprova('B', $versao, $motivo, $e);
  pi_lab_anota($versao, 'ADMITIDA_C', 'PROMOVIDA_B', $motivo, $e);
  return null;
}
function pi_lab_retira(string $versao, string $motivo): ?string {
  if (trim($motivo) === '') return 'Escreva o motivo.';
  $de = pi_lab_degrau($versao); if (!in_array($de, ['ADMITIDA_C', 'PROMOVIDA_B'], true)) return 'Esta versão não está em nenhuma carteira.';
  pi_sim('UPDATE approvals SET revoked_at=? WHERE target=? AND revoked_at IS NULL', [pi_utc(), $versao]);
  pi_sim_audita('dono', 'aprovacao_retirada', ['versao' => $versao, 'motivo' => $motivo]);
  pi_lab_anota($versao, $de, pi_lab_degrau($versao), $motivo, []);
  return null;
}
