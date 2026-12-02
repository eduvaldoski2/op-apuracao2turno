<?php
// Banco do painel: versões, cópia de segurança conferida e registro de auditoria. Nenhum dado pessoal neste arquivo.
declare(strict_types=1);

const PI_COPIAS_DIARIAS = 30;   // quantas cópias diárias ficam guardadas (as feitas antes de mudanças não são apagadas)

// ---------- cópia de segurança ----------
function pi_contagens(PDO $db): array {
  $n = [];
  foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $t) $n[$t] = (int)$db->query("SELECT COUNT(*) FROM \"$t\"")->fetchColumn();
  return $n;
}
function pi_abre_arquivo(string $arq): PDO { return new PDO('sqlite:' . $arq, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]); }
function pi_integro(PDO $db): bool { return $db->query('PRAGMA integrity_check')->fetchColumn() === 'ok'; }

// Cópia consistente (o próprio SQLite grava), reaberta e conferida. Qualquer problema levanta erro: quem chamou não deve seguir.
function pi_backup(PDO $db, string $motivo): string {
  $dir = PI_DADOS . '/backups';
  if (!is_dir($dir) && !@mkdir($dir, 0700, true)) throw new RuntimeException('não foi possível criar a pasta de cópias de segurança');
  $base = "$dir/painel-" . date('Ymd-His', pi_agora()) . '-' . preg_replace('/[^a-z0-9-]/', '', $motivo);
  $arq = "$base.sqlite"; for ($i = 2; file_exists($arq); $i++) $arq = "$base-$i.sqlite";
  try { $db->exec('VACUUM INTO ' . $db->quote($arq)); }
  catch (PDOException $e) { @unlink($arq); throw new RuntimeException('a cópia de segurança falhou: ' . $e->getMessage()); }
  try {
    $c = pi_abre_arquivo($arq); $bom = pi_integro($c) && pi_contagens($c) == pi_contagens($db); $c = null;
  } catch (PDOException $e) { $bom = false; }
  if (!$bom) { @unlink($arq); throw new RuntimeException('a cópia de segurança não conferiu'); }
  @chmod($arq, 0600);
  if (@file_put_contents("$arq.sha256", hash_file('sha256', $arq) . "\n") === false) { @unlink($arq); throw new RuntimeException('não foi possível gravar o resumo da cópia'); }
  if ($motivo === 'diaria') {
    $velhas = glob("$dir/painel-*-diaria*.sqlite") ?: []; sort($velhas);
    foreach (array_slice($velhas, 0, -PI_COPIAS_DIARIAS) as $v) { @unlink($v); @unlink("$v.sha256"); }
  }
  return $arq;
}
// a cópia ainda é a mesma que foi gravada e continua legível?
function pi_backup_valido(string $arq): bool {
  if (!is_file($arq) || !is_file("$arq.sha256")) return false;
  if (trim((string)file_get_contents("$arq.sha256")) !== hash_file('sha256', $arq)) return false;
  try { return pi_integro(pi_abre_arquivo($arq)); } catch (PDOException $e) { return false; }
}
// Troca o banco atual por uma cópia conferida (usada só pela linha de comando, em cron/restaura.php). Antes, guarda o banco atual.
function pi_restaura(string $arq): string {
  if (!pi_backup_valido($arq)) throw new RuntimeException('a cópia escolhida não confere');
  $atual = PI_DADOS . '/painel.sqlite'; $guardado = '';
  if (is_file($atual)) { $db = pi_abre_arquivo($atual); $guardado = pi_backup($db, 'antes-de-restaurar'); $db = null; }
  $tmp = "$atual.novo";
  if (!@copy($arq, $tmp) || !rename($tmp, $atual)) throw new RuntimeException('não foi possível substituir o banco');
  @unlink("$atual-journal"); @unlink("$atual-wal"); @unlink("$atual-shm");
  return $guardado;
}

// ---------- auditoria: só se acrescenta; cada linha leva o resumo da anterior ----------
function pi_audita_em(PDO $db, string $ator, string $acao, array $dados = []): void {
  $propria = !$db->inTransaction(); if ($propria) $db->beginTransaction();
  try {
    $db->exec('UPDATE config SET v=v WHERE 0');   // segura a escrita antes de ler a última linha
    $ant = (string)($db->query('SELECT hash FROM audit_events ORDER BY id DESC LIMIT 1')->fetchColumn() ?: '');
    $quando = gmdate('Y-m-d\TH:i:s\Z', pi_agora()); $j = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    $db->prepare('INSERT INTO audit_events (quando,ator,acao,dados,hash_ant,hash) VALUES (?,?,?,?,?,?)')->execute([$quando, $ator, $acao, $j, $ant, hash('sha256', "$ant|$quando|$ator|$acao|$j")]);
    if ($propria) $db->commit();
  } catch (Throwable $e) { if ($propria && $db->inTransaction()) $db->rollBack(); throw $e; }
}
// devolve o número da primeira linha que não confere, ou null se a cadeia está inteira
function pi_auditoria_quebrada(PDO $db): ?int {
  $ant = '';
  foreach ($db->query('SELECT * FROM audit_events ORDER BY id') as $l) {
    if ($l['hash_ant'] !== $ant || $l['hash'] !== hash('sha256', "$ant|{$l['quando']}|{$l['ator']}|{$l['acao']}|{$l['dados']}")) return (int)$l['id'];
    $ant = $l['hash'];
  }
  return null;
}

// ---------- versões do banco ----------
function pi_colunas(PDO $db, string $tabela): array { return array_column($db->query("PRAGMA table_info($tabela)")->fetchAll(), 'name'); }
function pi_coluna(PDO $db, string $tabela, string $coluna, string $tipo): void { if (!in_array($coluna, pi_colunas($db, $tabela), true)) $db->exec("ALTER TABLE $tabela ADD COLUMN $coluna $tipo"); }

function pi_migracoes(): array {
  return [
    1 => ['base', function (PDO $db): void {
      // registro permanente de tudo o que o modelo indicou, com o que aconteceu depois
      $db->exec("CREATE TABLE IF NOT EXISTS recs (id INTEGER PRIMARY KEY, data TEXT, ticker TEXT, entrada TEXT, nome TEXT, aprovada INTEGER, preco REAL, alvo REAL, perda REAL, prazo INTEGER, prob REAL, esperado REAL, status TEXT DEFAULT 'aguardando', compra_em TEXT, venda_em TEXT, resultado REAL, UNIQUE(data, ticker))");
      $db->exec('CREATE TABLE IF NOT EXISTS noticias (data TEXT, ticker TEXT, titulo TEXT, url TEXT, tom TEXT, UNIQUE(ticker, url))');
      $db->exec('CREATE TABLE IF NOT EXISTS historico (data TEXT PRIMARY KEY, patrimonio REAL, resultado REAL)');
      $db->exec('CREATE TABLE IF NOT EXISTS ops (id INTEGER PRIMARY KEY, tipo TEXT, ticker TEXT, data TEXT, qtd INTEGER, preco REAL, taxas REAL DEFAULT 0)');
      $db->exec('CREATE TABLE IF NOT EXISTS ordens (id INTEGER PRIMARY KEY, tipo TEXT, ticker TEXT, qtd INTEGER, preco REAL)');
      $db->exec('CREATE TABLE IF NOT EXISTS regras (ticker TEXT PRIMARY KEY, compra REAL, alvo REAL, alvo2 REAL, limite REAL, prazo TEXT)');
      $db->exec('CREATE TABLE IF NOT EXISTS config (k TEXT PRIMARY KEY, v TEXT)');
      $db->exec('CREATE TABLE IF NOT EXISTS subs (endpoint TEXT PRIMARY KEY, criado TEXT)');
      $db->exec('CREATE TABLE IF NOT EXISTS avisos (id INTEGER PRIMARY KEY, chave TEXT UNIQUE, criado TEXT, texto TEXT)');
      $db->exec('CREATE TABLE IF NOT EXISTS envios (id INTEGER PRIMARY KEY, criado TEXT, titulo TEXT, texto TEXT, push INTEGER, email INTEGER)');
      if (!in_array('criado', pi_colunas($db, 'ordens'), true)) { $db->exec('ALTER TABLE ordens ADD COLUMN criado INTEGER'); $db->exec('UPDATE ordens SET criado=' . pi_agora()); }
      pi_coluna($db, 'ops', 'auto', 'INTEGER'); pi_coluna($db, 'ops', 'exato', 'INTEGER');
    }],
    2 => ['integridade', function (PDO $db): void {
      // ordens deixam de ser apagadas: ganham estado e validade
      foreach (['estado' => 'TEXT', 'validade_tipo' => 'TEXT', 'validade' => 'TEXT', 'provavel_em' => 'INTEGER', 'provavel_exato' => 'INTEGER', 'ignorar_ate' => 'INTEGER', 'fechada_em' => 'INTEGER', 'motivo' => 'TEXT'] as $c => $t) pi_coluna($db, 'ordens', $c, $t);
      // as que já existiam: continuam anotadas, sem validade conhecida (o dono confirma)
      $db->exec("UPDATE ordens SET estado='anotada', validade_tipo='desconhecida' WHERE estado IS NULL");
      // lançamentos deixam de ser apagados: estorno com motivo
      foreach (['origem' => 'TEXT', 'qualidade' => 'TEXT', 'ordem_id' => 'INTEGER', 'mexeu_caixa' => 'INTEGER', 'estornado_em' => 'INTEGER', 'estorno_motivo' => 'TEXT'] as $c => $t) pi_coluna($db, 'ops', $c, $t);
      // o preço ter sido atingido não prova que a corretora executou: fica marcado para conferir
      $db->exec("UPDATE ops SET origem=CASE WHEN auto IS NOT NULL THEN 'inferida_pelo_preco' ELSE 'legado' END, qualidade=CASE WHEN auto IS NOT NULL THEN 'a_conferir' ELSE NULL END, mexeu_caixa=CASE WHEN auto IS NOT NULL THEN 1 ELSE NULL END WHERE origem IS NULL");
      $db->exec('CREATE VIEW IF NOT EXISTS ops_validas AS SELECT * FROM ops WHERE estornado_em IS NULL');
      $db->exec('CREATE TABLE IF NOT EXISTS audit_events (id INTEGER PRIMARY KEY, quando TEXT NOT NULL, ator TEXT NOT NULL, acao TEXT NOT NULL, dados TEXT, hash_ant TEXT NOT NULL, hash TEXT NOT NULL UNIQUE)');
      $db->exec("CREATE TRIGGER IF NOT EXISTS audit_sem_alterar BEFORE UPDATE ON audit_events BEGIN SELECT RAISE(ABORT, 'a auditoria não se altera'); END");
      $db->exec("CREATE TRIGGER IF NOT EXISTS audit_sem_apagar BEFORE DELETE ON audit_events BEGIN SELECT RAISE(ABORT, 'a auditoria não se apaga'); END");
      // uma regra só é recomendação depois de aprovada por uma pessoa; o teste automático não aprova nada
      $db->exec('CREATE TABLE IF NOT EXISTS aprovacoes (id INTEGER PRIMARY KEY, chave TEXT NOT NULL, criada TEXT NOT NULL, por TEXT NOT NULL, motivo TEXT NOT NULL, validade TEXT, revogada TEXT)');
      $db->exec('CREATE TABLE IF NOT EXISTS job_runs (id INTEGER PRIMARY KEY, job TEXT NOT NULL, inicio TEXT NOT NULL, fim TEXT, ok INTEGER, resultado TEXT)');
    }],
    3 => ['carteiras e livro-caixa', 'pi_migra_carteiras'],
    4 => ['ordem cronológica de lançamentos corrigidos', function (PDO $db): void { pi_coluna($db, 'ops', 'ordem_original', 'INTEGER'); }],
  ];
}

// Carteiras A, B, C e sombra; tudo o que já existe é da carteira A (consultiva). O livro-caixa nasce do que está registrado.
function pi_migra_carteiras(PDO $db): void {
  $db->exec('CREATE TABLE portfolios (id TEXT PRIMARY KEY, mode TEXT NOT NULL, currency TEXT NOT NULL DEFAULT \'BRL\', environment TEXT NOT NULL, enabled INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL)');
  $s = $db->prepare('INSERT INTO portfolios (id,mode,environment,enabled,created_at) VALUES (?,?,?,?,?)');
  foreach ([['A', 'MANUAL', 'real', 1], ['B', 'DESLIGADO', 'real', 0], ['C', 'DESLIGADO', 'real', 0], ['S', 'VIRTUAL', 'virtual', 0]] as [$id, $modo, $amb, $on]) $s->execute([$id, $modo, $amb, $on, gmdate('Y-m-d\TH:i:s\Z', pi_agora())]);
  $db->exec('CREATE TABLE capital_allocations (id INTEGER PRIMARY KEY, portfolio_id TEXT NOT NULL REFERENCES portfolios(id), amount_minor INTEGER NOT NULL CHECK (amount_minor >= 0), effective_at TEXT NOT NULL, approved_by TEXT NOT NULL, reason TEXT NOT NULL)');
  $db->exec("CREATE TABLE ledger_entries (id INTEGER PRIMARY KEY, portfolio_id TEXT NOT NULL REFERENCES portfolios(id) CHECK (portfolio_id <> 'S'), event_id TEXT NOT NULL, seq INTEGER NOT NULL, account TEXT NOT NULL, ticker TEXT, quantity INTEGER NOT NULL DEFAULT 0, debit_minor INTEGER NOT NULL CHECK (debit_minor >= 0), credit_minor INTEGER NOT NULL CHECK (credit_minor >= 0), booked_at INTEGER NOT NULL, effective_at TEXT NOT NULL, source TEXT NOT NULL, UNIQUE (portfolio_id, event_id, seq))");
  $db->exec('CREATE INDEX ledger_conta ON ledger_entries (portfolio_id, account, booked_at)');
  $db->exec('CREATE INDEX ledger_evento ON ledger_entries (event_id)');
  foreach (['alterar' => 'UPDATE', 'apagar' => 'DELETE'] as $n => $op) $db->exec("CREATE TRIGGER ledger_sem_$n BEFORE $op ON ledger_entries BEGIN SELECT RAISE(ABORT, 'o livro-caixa só cresce: corrija com estorno'); END");
  $db->exec('CREATE TABLE daily_nav (portfolio_id TEXT NOT NULL REFERENCES portfolios(id), date TEXT NOT NULL, nav_minor INTEGER NOT NULL, quality TEXT NOT NULL, recorded_at INTEGER NOT NULL, PRIMARY KEY (portfolio_id, date))');
  pi_coluna($db, 'ops', 'portfolio_id', "TEXT NOT NULL DEFAULT 'A'"); pi_coluna($db, 'ordens', 'portfolio_id', "TEXT NOT NULL DEFAULT 'A'");
  $db->exec('DROP VIEW IF EXISTS ops_validas'); $db->exec('CREATE VIEW ops_validas AS SELECT * FROM ops WHERE estornado_em IS NULL');
  // abertura: os lançamentos válidos entram no livro; o saldo continua exatamente o que está registrado hoje
  $saldo = pi_centavos((float)($db->query("SELECT v FROM config WHERE k='caixa'")->fetchColumn() ?: 0));
  $efeito = 0; $linhas = [];
  foreach ($db->query('SELECT * FROM ops WHERE estornado_em IS NULL ORDER BY id') as $o) {
    $l = pi_linhas_op($o, (int)$o['mexeu_caixa'] === 1);
    foreach ($l as $x) if ($x[0] === 'caixa') $efeito += $x[3];
    $linhas[$o['id']] = [$l, $o['data'] ?: date('Y-m-d', pi_agora())];
  }
  if ($saldo - $efeito !== 0) pi_lanca_em($db, 'A', 'abertura:caixa', [['caixa', null, 0, $saldo - $efeito], ['abertura', null, 0, $efeito - $saldo]], date('Y-m-d', pi_agora()), 'migracao', pi_agora());
  foreach ($linhas as $id => [$l, $data]) pi_lanca_em($db, 'A', "op:$id", $l, $data, 'migracao', pi_agora());
  // fotos antigas não registravam aportes: ficam guardadas, mas fora das medidas de rendimento
  foreach ($db->query('SELECT * FROM historico') as $h) $db->prepare("INSERT OR IGNORE INTO daily_nav (portfolio_id,date,nav_minor,quality,recorded_at) VALUES ('A',?,?,'legado_sem_fluxos',?)")->execute([$h['data'], pi_centavos((float)$h['patrimonio']), (int)strtotime($h['data'] . ' 18:00')]);
}

// aplica o que falta, em ordem, cada versão dentro de uma transação; antes, se já há dados, exige uma cópia conferida
function pi_migra(PDO $db): void {
  $tem = fn(string $t) => (bool)$db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='$t'")->fetchColumn();
  $feitas = fn() => $tem('schema_migrations') ? array_map('intval', $db->query('SELECT versao FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN)) : [];
  $todas = pi_migracoes();
  if (!array_diff(array_keys($todas), $feitas())) return;
  $trava = fopen(PI_DADOS . '/migra.lock', 'c'); if (!$trava || !flock($trava, LOCK_EX)) throw new RuntimeException('não foi possível travar a atualização do banco');
  try {
    $faltam = array_diff(array_keys($todas), $feitas());
    if (!$faltam) return;
    $copia = $tem('ops') ? pi_backup($db, 'antes-v' . max($faltam)) : '';
    $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (versao INTEGER PRIMARY KEY, nome TEXT NOT NULL, aplicada TEXT NOT NULL, copia TEXT)');
    foreach ($todas as $v => [$nome, $faz]) {
      if (!in_array($v, $faltam, true)) continue;
      $db->beginTransaction();
      try {
        $faz($db);
        $db->prepare('INSERT INTO schema_migrations (versao,nome,aplicada,copia) VALUES (?,?,?,?)')->execute([$v, $nome, gmdate('Y-m-d\TH:i:s\Z', pi_agora()), basename($copia)]);
        $db->commit();
      } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
    }
    pi_audita_em($db, 'sistema', 'banco_atualizado', ['versoes' => array_values($faltam), 'copia' => basename($copia)]);
  } finally { flock($trava, LOCK_UN); fclose($trava); }
}
