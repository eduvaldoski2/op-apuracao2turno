<?php
// Biblioteca do painel pessoal de ações. Usada por index.php e cron/vigia.php. Nenhum dado pessoal neste arquivo.
declare(strict_types=1);

defined('PI_DADOS') || define('PI_DADOS', __DIR__ . '/dados');   // os testes apontam para uma pasta temporária
require_once __DIR__ . '/_migra.php';
require_once __DIR__ . '/_livro.php';
require_once __DIR__ . '/_email_painel.php';

function pi_db(): PDO {
  static $db = null; if ($db) return $db;
  if (!is_dir(PI_DADOS)) @mkdir(PI_DADOS, 0700, true);
  if (!is_file(PI_DADOS . '/.htaccess')) @file_put_contents(PI_DADOS . '/.htaccess', "Require all denied\n");
  $novo = pi_abre_arquivo(PI_DADOS . '/painel.sqlite');
  $novo->exec('PRAGMA busy_timeout=5000');
  pi_migra($novo);   // se a cópia de segurança ou a mudança falhar, o erro sobe e nada é usado pela metade
  return $db = $novo;
}
function pi_audita(string $ator, string $acao, array $dados = []): void { pi_audita_em(pi_db(), $ator, $acao, $dados); }
// tudo ou nada; se já houver uma transação aberta, quem a abriu decide
function pi_atomico(callable $faz) {
  $db = pi_db(); if ($db->inTransaction()) return $faz();
  $db->beginTransaction();
  try { $r = $faz(); $db->commit(); return $r; }
  catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
}
function pi_agora(): int { return (int)($GLOBALS['PI_AGORA_TESTE'] ?? time()); }
function pi_sql(string $sql, array $p = []): PDOStatement { $s = pi_db()->prepare($sql); $s->execute($p); return $s; }
function pi_get(string $k, string $pad = ''): string { $v = pi_sql('SELECT v FROM config WHERE k=?', [$k])->fetchColumn(); return $v === false ? $pad : (string)$v; }
function pi_set(string $k, string $v): void { pi_sql('INSERT INTO config (k,v) VALUES (?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v', [$k, $v]); }

// "1.535,46" ou "1535.46" -> 1535.46; vazio/inválido -> null
function pi_num($s): ?float {
  $s = trim(str_replace(['R$', ' '], '', (string)$s)); if ($s === '') return null;
  if (str_contains($s, ',')) $s = str_replace(',', '.', str_replace('.', '', $s));
  return is_numeric($s) && is_finite((float)$s) && (float)$s >= 0 ? (float)$s : null;
}
// aceita o código do fracionário (VALE3F -> VALE3)
function pi_ticker($s): ?string {
  $t = strtoupper(trim((string)$s)); if (preg_match('/^([A-Z][A-Z0-9]{3}\d{1,2})F?$/', $t, $m)) return $m[1]; return null;
}
function pi_data($s): ?string {
  $s = trim((string)$s); if ($s === '') return '';
  if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $s, $m)) $s = "$m[3]-$m[2]-$m[1]";
  return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $s : null;
}

// posições por preço médio; ganho realizado; vendas do mês; proventos recebidos
function pi_carteira(): array {
  $pos = []; $realizado = 0.0; $vendidoMes = 0.0; $proventos = 0.0; $mes = date('Y-m');
  foreach (pi_sql("SELECT * FROM ops_validas WHERE portfolio_id='A' ORDER BY data, COALESCE(ordem_original,id), id") as $o) {
    $t = $o['ticker']; $pos[$t] ??= ['qtd' => 0, 'custo' => 0.0]; $q = (int)$o['qtd']; $v = $q * (float)$o['preco'];
    if ($o['tipo'] === 'D') { $proventos += (float)$o['preco']; continue; }
    if ($o['tipo'] === 'A') { $pos[$t]['qtd'] += $q; if ($o['origem'] === 'conciliacao_print') $pos[$t]['custo'] += (float)$o['preco']; continue; }   // desdobramento ou grupamento: muda a quantidade, não o custo
    if ($o['tipo'] === 'C') { $pos[$t]['qtd'] += $q; $pos[$t]['custo'] += $v + (float)$o['taxas']; continue; }
    $medio = $pos[$t]['qtd'] > 0 ? $pos[$t]['custo'] / $pos[$t]['qtd'] : 0;
    $realizado += $v - (float)$o['taxas'] - $medio * $q; $pos[$t]['qtd'] -= $q; $pos[$t]['custo'] -= $medio * $q;
    if (str_starts_with((string)$o['data'], $mes)) $vendidoMes += $v;
  }
  $abertas = array_filter($pos, fn($p) => $p['qtd'] > 0); ksort($abertas);
  return ['posicoes' => $abertas, 'realizado' => $realizado, 'vendido_mes' => $vendidoMes, 'proventos' => $proventos];
}
function pi_qtd(string $t): int { return (int)pi_sql("SELECT COALESCE(SUM(CASE tipo WHEN 'C' THEN qtd WHEN 'V' THEN -qtd WHEN 'A' THEN qtd ELSE 0 END),0) FROM ops_validas WHERE portfolio_id='A' AND ticker=?", [$t])->fetchColumn(); }

// registra compra/venda; $mexeCaixa ajusta o saldo. Devolve mensagem de erro ou null.
function pi_operacao(string $tipo, ?string $t, ?int $q, ?float $preco, float $taxas, ?string $data, bool $mexeCaixa, string $origem = 'manual', ?int $ordemId = null): ?string {
  if (!in_array($tipo, ['C', 'V'], true) || !$t || !$q || $q < 1 || !$preco) return 'Preencha ação, quantidade e preço.';
  return pi_atomico(function () use ($tipo, $t, $q, $preco, $taxas, $data, $mexeCaixa, $origem, $ordemId) {
  if ($tipo === 'V' && pi_qtd($t) < $q) return "Não há $q $t registradas para vender.";
  pi_sql('INSERT INTO ops (tipo,ticker,data,qtd,preco,taxas,origem,ordem_id,mexeu_caixa) VALUES (?,?,?,?,?,?,?,?,?)', [$tipo, $t, $data, $q, $preco, $taxas, $origem, $ordemId, (int)$mexeCaixa]);
  $id = (int)pi_db()->lastInsertId();
  pi_lanca("op:$id", pi_linhas_op(['tipo' => $tipo, 'ticker' => $t, 'qtd' => $q, 'preco' => $preco, 'taxas' => $taxas], $mexeCaixa), $origem, $data ?: null);
  pi_sql('INSERT OR IGNORE INTO regras (ticker) VALUES (?)', [$t]);
  // vendeu tudo e não há compra em aberto: o alvo daquela posição não vale para a próxima
  if ($tipo === 'V' && pi_qtd($t) === 0 && !array_filter(pi_ordens_abertas(), fn($o) => $o['ticker'] === $t && $o['tipo'] === 'C')) pi_sql('UPDATE regras SET alvo=NULL, alvo2=NULL, limite=NULL, prazo=NULL WHERE ticker=?', [$t]);
  pi_audita('dono', 'lancamento', ['id' => $id, 'tipo' => $tipo, 'ticker' => $t, 'qtd' => $q, 'preco' => $preco, 'taxas' => $taxas, 'origem' => $origem, 'ordem' => $ordemId, 'saldo' => pi_caixa()]);
  return null;
  });
}
// provento (dividendo, juros sobre capital): entra no caixa e conta como rendimento
function pi_provento(?string $t, ?float $valor, ?string $data, bool $mexeCaixa): ?string {
  if (!$t || !$valor || $data === null) return 'Preencha a ação e o valor recebido.';
  return pi_atomico(function () use ($t, $valor, $data, $mexeCaixa) {
    $data = $data ?: pi_hoje();
    pi_sql("INSERT INTO ops (tipo,ticker,data,qtd,preco,taxas,origem,mexeu_caixa) VALUES ('D',?,?,0,?,0,'manual',?)", [$t, $data, $valor, (int)$mexeCaixa]);
    $id = (int)pi_db()->lastInsertId();
    pi_lanca("op:$id", pi_linhas_op(['tipo' => 'D', 'ticker' => $t, 'qtd' => 0, 'preco' => $valor, 'taxas' => 0], $mexeCaixa), 'manual', $data);
    pi_audita('dono', 'provento', ['id' => $id, 'ticker' => $t, 'valor' => $valor]);
    return null;
  });
}
// desdobramento, grupamento ou bonificação: informe quantas ações entraram (ou, com sinal de menos, saíram)
function pi_ajusta_qtd(?string $t, int $dif, ?string $data): ?string {
  if (!$t || !$dif || $data === null) return 'Informe a ação e quantas ações entraram ou saíram.';
  return pi_atomico(function () use ($t, $dif, $data) {
    $tem = pi_qtd($t);
    if ($tem <= 0) return "Não há $t registradas.";
    if ($tem + $dif < 0) return 'A quantidade ficaria negativa.';
    $data = $data ?: pi_hoje();
    pi_sql("INSERT INTO ops (tipo,ticker,data,qtd,preco,taxas,origem,mexeu_caixa) VALUES ('A',?,?,?,0,0,'manual',0)", [$t, $data, $dif]);
    $id = (int)pi_db()->lastInsertId();
    pi_lanca("op:$id", pi_linhas_op(['tipo' => 'A', 'ticker' => $t, 'qtd' => $dif, 'preco' => 0, 'taxas' => 0], false), 'manual', $data);
    pi_audita('dono', 'ajuste_de_quantidade', ['id' => $id, 'ticker' => $t, 'diferenca' => $dif]);
    return null;
  });
}
// Um lançamento errado não é apagado: é estornado, com o motivo. Se ele mexeu no saldo, o saldo volta.
function pi_estorna(int $id, string $motivo): ?string {
  return pi_atomico(function () use ($id, $motivo) {
  $o = pi_sql('SELECT * FROM ops_validas WHERE id=?', [$id])->fetch(); if (!$o) return 'Lançamento não encontrado.';
  if (($o['tipo'] === 'C' || ($o['tipo'] === 'A' && $o['qtd'] > 0)) && pi_qtd($o['ticker']) < $o['qtd']) return 'Estorne antes a venda que depende deste lançamento.';
  pi_sql('UPDATE ops SET estornado_em=?, estorno_motivo=? WHERE id=?', [pi_agora(), mb_substr($motivo, 0, 200), $id]);
  pi_estorna_livro("op:$id");
  pi_audita('dono', 'estorno', ['id' => $id, 'ticker' => $o['ticker'], 'motivo' => $motivo, 'saldo_devolvido' => (int)$o['mexeu_caixa'] === 1, 'saldo' => pi_caixa()]);
  return null;
  });
}

// Corrige o preço de uma compra existente, sem simular nova negociação.
function pi_corrige_compra(int $id, ?float $preco): ?string {
  if ($preco === null || !is_finite($preco) || $preco <= 0 || $preco > 1000000) return 'Informe um preço de compra válido.';
  return pi_atomico(function () use ($id, $preco) {
    $o = pi_sql("SELECT * FROM ops_validas WHERE id=? AND tipo='C' AND portfolio_id='A'", [$id])->fetch();
    if (!$o) return 'Compra não encontrada ou já corrigida. Atualize a carteira.';
    if (abs((float)$o['preco'] - $preco) < 0.00000001) return null;
    if (!pi_sql('SELECT 1 FROM ledger_entries WHERE event_id=? AND portfolio_id=? LIMIT 1', ["op:$id", 'A'])->fetchColumn()) return 'Compra sem lançamento no livro. Não foi alterada.';
    // A quantidade e a data permanecem iguais, inclusive quando já houve vendas parciais.
    if (!pi_sql("UPDATE ops SET estornado_em=?, estorno_motivo='preço corrigido pelo dono' WHERE id=? AND estornado_em IS NULL", [pi_agora(), $id])->rowCount()) return 'Compra já corrigida. Atualize a carteira.';
    pi_estorna_livro("op:$id", 'correcao');
    pi_sql("INSERT INTO ops (tipo,ticker,data,qtd,preco,taxas,origem,qualidade,ordem_id,mexeu_caixa,portfolio_id,ordem_original,auto,exato) VALUES ('C',?,?,?,?,?,?,?,?,?,'A',?,?,?)",
      [$o['ticker'], $o['data'], $o['qtd'], $preco, $o['taxas'], $o['origem'], $o['qualidade'], $o['ordem_id'], $o['mexeu_caixa'], $o['ordem_original'] ?? $id, $o['auto'], $o['exato']]);
    $novo = (int)pi_db()->lastInsertId();
    $ajustada = $o; $ajustada['preco'] = $preco;
    pi_lanca("op:$novo", pi_linhas_op($ajustada, (int)$o['mexeu_caixa'] === 1), 'correcao', $o['data'] ?: null);
    pi_audita('dono', 'preco_compra_corrigido', ['anterior' => $id, 'novo' => $novo, 'ticker' => $o['ticker'], 'preco_anterior' => (float)$o['preco'], 'preco_novo' => $preco, 'qtd' => (int)$o['qtd'], 'saldo' => pi_caixa()]);
    return null;
  });
}

// ---------- ordens anotadas ----------
// Estados: anotada, provavel (o preço foi atingido; falta o dono confirmar), executada, cancelada, expirada. Nada é apagado.
// Validade: 'cancelar' (até o dono cancelar), 'data' (até o dia informado) ou 'desconhecida' (ordem antiga, ainda não conferida).
const PI_ABERTA_SQL = "(estado='provavel' OR (estado='anotada' AND (validade IS NULL OR validade >= ?)))";
function pi_hoje(): string { return date('Y-m-d', pi_agora()); }
function pi_ordens_abertas(): array { return pi_sql('SELECT * FROM ordens WHERE ' . PI_ABERTA_SQL . ' ORDER BY tipo, ticker, preco DESC', [pi_hoje()])->fetchAll(); }
// vencidas nos últimos 30 dias, só para mostrar
function pi_ordens_vencidas(): array {
  return pi_sql("SELECT * FROM ordens WHERE validade IS NOT NULL AND validade < ? AND validade >= ? AND estado IN ('anotada','expirada') ORDER BY validade DESC", [pi_hoje(), date('Y-m-d', pi_agora() - 30 * 86400)])->fetchAll();
}
function pi_reservado(): float { $r = 0.0; foreach (pi_ordens_abertas() as $o) if ($o['tipo'] === 'C') $r += $o['qtd'] * $o['preco']; return $r; }

function pi_nova_ordem(string $tipo, string $t, int $q, float $preco, ?string $validade = null): int {
  $tipo = $tipo === 'V' ? 'V' : 'C'; $validade = $validade ?: null;
  pi_sql("INSERT INTO ordens (tipo,ticker,qtd,preco,criado,estado,validade_tipo,validade) VALUES (?,?,?,?,?,'anotada',?,?)", [$tipo, $t, $q, $preco, pi_agora(), $validade ? 'data' : 'cancelar', $validade]);
  $id = (int)pi_db()->lastInsertId();
  pi_sql('INSERT OR IGNORE INTO regras (ticker) VALUES (?)', [$t]);
  pi_audita('dono', 'ordem_anotada', ['id' => $id, 'tipo' => $tipo, 'ticker' => $t, 'qtd' => $q, 'preco' => $preco, 'validade' => $validade ?? 'até cancelar']);
  return $id;
}
function pi_fecha_ordem(int $id, string $estado, string $motivo): bool {
  $n = pi_sql("UPDATE ordens SET estado=?, fechada_em=?, motivo=? WHERE id=? AND estado IN ('anotada','provavel','expirada')", [$estado, pi_agora(), $motivo, $id])->rowCount();
  if ($n) pi_audita('dono', "ordem_$estado", ['id' => $id, 'motivo' => $motivo]);
  return $n === 1;
}
// uma operação registrada (à mão ou por print) encerra a ordem igual a ela, se houver
function pi_fecha_ordem_igual(string $tipo, string $t, int $q, float $preco): void {
  $o = pi_sql('SELECT id FROM ordens WHERE tipo=? AND ticker=? AND qtd=? AND ABS(preco-?)<0.005 AND ' . PI_ABERTA_SQL . ' ORDER BY id LIMIT 1', [$tipo, $t, $q, $preco, pi_hoje()])->fetch();
  if ($o) pi_fecha_ordem((int)$o['id'], 'executada', 'operação registrada');
}
// o dono confirma que a corretora executou (preço e quantidade reais). Só aqui a ordem mexe no saldo.
function pi_confirma_ordem(int $id, ?float $preco, ?int $qtd, ?string $data, bool $mexeCaixa): ?string {
  return pi_atomico(function () use ($id, $preco, $qtd, $data, $mexeCaixa) {
    $o = pi_sql("SELECT * FROM ordens WHERE id=? AND estado IN ('anotada','provavel')", [$id])->fetch();
    if (!$o) return 'Ordem não encontrada ou já encerrada.';
    $preco = $preco ?: (float)$o['preco']; $qtd = $qtd ?: (int)$o['qtd'];
    if ($qtd < 1 || $qtd > (int)$o['qtd']) return 'A quantidade executada não pode passar da quantidade da ordem.';
    $data = $data ?: date('Y-m-d', (int)($o['provavel_em'] ?: pi_agora()));
    $err = pi_operacao($o['tipo'], $o['ticker'], $qtd, $preco, 0.0, $data, $mexeCaixa, 'confirmada', $id);
    if ($err) return $err;
    if ($qtd === (int)$o['qtd']) pi_fecha_ordem($id, 'executada', 'confirmada pelo dono');
    else {   // execução parcial: o que falta continua anotado
      pi_sql("UPDATE ordens SET qtd=qtd-?, estado='anotada', provavel_em=NULL, provavel_exato=NULL, ignorar_ate=? WHERE id=?", [$qtd, pi_agora(), $id]);
      pi_audita('dono', 'ordem_parcial', ['id' => $id, 'executada' => $qtd]);
    }
    return null;
  });
}
// o preço foi atingido, mas a corretora não executou: a ordem volta a "anotada" e só vale o que vier depois
function pi_nao_executou(int $id): ?string {
  $n = pi_sql("UPDATE ordens SET estado='anotada', provavel_em=NULL, provavel_exato=NULL, ignorar_ate=? WHERE id=? AND estado='provavel'", [pi_agora(), $id])->rowCount();
  if (!$n) return 'Ordem não encontrada.';
  pi_audita('dono', 'ordem_nao_executou', ['id' => $id]); return null;
}
// o dono informa que as ordens antigas, sem validade, continuam valendo até cancelar
function pi_valem_ate_cancelar(): int {
  $n = pi_sql("UPDATE ordens SET validade_tipo='cancelar', ignorar_ate=? WHERE validade_tipo='desconhecida' AND estado='anotada'", [pi_agora()])->rowCount();
  if ($n) pi_audita('dono', 'validade_informada', ['ordens' => $n, 'validade' => 'até cancelar']);
  return $n;
}

// Marca como "provável" a ordem anotada cujo preço foi atingido. NÃO lança operação nem mexe no saldo.
// Só valem negócios depois de a ordem ser anotada e dentro da validade. Ordem sem validade conhecida não é marcada.
// $curtas: barras de 5 minutos dos últimos pregões; $diarias: barras diárias, para dias mais antigos. Devolve os textos de aviso.
function pi_confere_ordens(array $curtas, array $diarias = []): array {
  $avisos = [];
  foreach (pi_sql("SELECT * FROM ordens WHERE estado='anotada' AND validade_tipo IN ('cancelar','data') ORDER BY id")->fetchAll() as $o) {
    $t = $o['ticker']; $ini = max((int)$o['criado'], (int)$o['ignorar_ate']); if (!$ini) continue;
    $recentes = $curtas[$t]['barras'] ?? []; $corte = date('Y-m-d', $recentes ? $recentes[0][0] : pi_agora()); $barras = [];
    foreach ($diarias[$t]['barras'] ?? [] as $b) { $d = date('Y-m-d', $b[0]); if ($d > date('Y-m-d', $ini) && $d < $corte) $barras[] = $b; }
    foreach ($recentes as $b) if ($b[0] >= $ini) $barras[] = $b;
    $preco = (float)$o['preco']; $compra = $o['tipo'] === 'C'; $quando = null; $passou = false;
    foreach ($barras as [$ts, , $alta, $baixa, $fim]) {
      if ($o['validade'] && date('Y-m-d', $ts) > $o['validade']) continue;   // depois de vencida, não conta
      if ($baixa < 0.8 * $fim || $alta > 1.25 * $fim) continue;   // ponto absurdo da fonte
      if ($compra ? $baixa > $preco + 0.0001 : $alta < $preco - 0.0001) continue;
      $quando ??= (int)$ts;
      if ($compra ? $baixa < $preco - 0.005 : $alta > $preco + 0.005) { $passou = true; break; }
    }
    if ($quando === null) continue;
    if (pi_sql("UPDATE ordens SET estado='provavel', provavel_em=?, provavel_exato=? WHERE id=? AND estado='anotada'", [$quando, $passou ? 0 : 1, $o['id']])->rowCount() !== 1) continue;
    pi_audita('sistema', 'ordem_provavel', ['id' => (int)$o['id'], 'quando' => $quando, 'so_encostou' => !$passou]);
    $nome = ($compra ? 'compra' : 'venda') . " de {$o['qtd']} $t a " . pi_brl($preco);
    $avisos[] = "Provável execução: $nome." . ($passou ? '' : ' O preço só encostou no seu.') . ' Confira na corretora e confirme na Carteira. O saldo não mudou.';
  }
  return $avisos;
}
// ordens com data de validade vencida passam a "expirada" (só a tarefa automática chama)
function pi_expira_ordens(): array {
  $avisos = [];
  foreach (pi_sql("SELECT * FROM ordens WHERE estado='anotada' AND validade IS NOT NULL AND validade < ?", [pi_hoje()])->fetchAll() as $o) {
    pi_sql("UPDATE ordens SET estado='expirada', fechada_em=? WHERE id=?", [pi_agora(), $o['id']]);
    pi_audita('sistema', 'ordem_expirada', ['id' => (int)$o['id']]);
    $avisos[] = 'Ordem vencida: ' . ($o['tipo'] === 'C' ? 'compra' : 'venda') . " de {$o['qtd']} {$o['ticker']} a " . pi_brl((float)$o['preco']) . ' valia até ' . date('d/m', strtotime($o['validade'])) . '.';
  }
  return $avisos;
}
// lançamentos que o painel antigo fez sozinho, pelo preço: o dono confirma ou desfaz
function pi_a_conferir(): array { return pi_sql("SELECT * FROM ops_validas WHERE qualidade='a_conferir' ORDER BY id DESC")->fetchAll(); }
function pi_conferido(int $id): ?string {
  if (!pi_sql("UPDATE ops SET qualidade='confirmada' WHERE id=? AND qualidade='a_conferir' AND estornado_em IS NULL", [$id])->rowCount()) return 'Lançamento não encontrado.';
  pi_audita('dono', 'lancamento_conferido', ['id' => $id]); return null;
}
// a corretora não executou: estorna o lançamento, devolve o saldo e reabre a ordem (sem validade até o dono informar)
function pi_desfaz(int $id): ?string {
  return pi_atomico(function () use ($id) {
    $o = pi_sql("SELECT * FROM ops_validas WHERE id=? AND qualidade='a_conferir'", [$id])->fetch(); if (!$o) return 'Lançamento não encontrado.';
    $err = pi_estorna($id, 'a corretora não executou'); if ($err) return $err;
    $nova = pi_nova_ordem($o['tipo'], $o['ticker'], (int)$o['qtd'], (float)$o['preco']);
    pi_sql("UPDATE ordens SET validade_tipo='desconhecida' WHERE id=?", [$nova]);
    return null;
  });
}

// importação por texto: tudo ou nada
function pi_importar(string $texto, bool $substituir): array {
  $db = pi_db(); $n = 0;
  if ($substituir) {
    try { pi_backup($db, 'antes-de-substituir'); }   // sem cópia conferida, nada é substituído
    catch (RuntimeException $e) { error_log('painel: ' . $e->getMessage()); return [false, 'A cópia de segurança falhou. Nada foi alterado.']; }
  }
  $db->beginTransaction();
  try {
    if ($substituir) {
      $antes = pi_caixa();
      $velhas = pi_sql('SELECT id FROM ops_validas')->fetchAll(PDO::FETCH_COLUMN);
      pi_sql("UPDATE ops SET estornado_em=?, estorno_motivo='substituído por importação' WHERE estornado_em IS NULL", [pi_agora()]);
      foreach ($velhas as $v) pi_estorna_livro("op:$v", 'importacao');
      pi_define_caixa($antes, 'importacao');   // substituir os lançamentos não muda o saldo; use a linha SALDO para mudar
      pi_sql("UPDATE ordens SET estado='cancelada', fechada_em=?, motivo='substituída por importação' WHERE estado IN ('anotada','provavel')", [pi_agora()]);
      pi_audita('dono', 'substituicao_por_importacao');
    }
    foreach (preg_split('/\R/', $texto) as $i => $linha) {
      $linha = trim($linha); if ($linha === '' || $linha[0] === '#') continue;
      $c = array_map('trim', explode(';', $linha)); $tipo = strtoupper($c[0]); $erro = null;
      if ($tipo === 'SALDO') { $v = pi_num($c[1] ?? ''); if ($v === null) $erro = 'saldo inválido'; else { pi_audita('dono', 'saldo_importado', ['antes' => pi_caixa(), 'depois' => $v]); pi_define_caixa($v, 'importacao'); } }
      elseif ($tipo === 'COMPRA' || $tipo === 'VENDA') {
        $erro = pi_operacao($tipo[0], pi_ticker($c[1] ?? ''), (int)($c[2] ?? 0), pi_num($c[3] ?? ''), 0.0, pi_data($c[4] ?? ''), false);
      } elseif ($tipo === 'ORDEM') {
        $o = strtoupper($c[1] ?? ''); $t = pi_ticker($c[2] ?? ''); $q = (int)($c[3] ?? 0); $p = pi_num($c[4] ?? '');
        $v = pi_data($c[5] ?? '');
        if (!in_array($o, ['COMPRA', 'VENDA'], true) || !$t || $q < 1 || !$p || $v === null) $erro = 'ordem inválida';
        else pi_nova_ordem($o[0], $t, $q, $p, $v);
      } else $erro = 'comando desconhecido';
      if ($erro) throw new RuntimeException('Linha ' . ($i + 1) . ': ' . $erro);
      $n++;
    }
    $db->commit(); return [true, "$n linhas importadas."];
  } catch (RuntimeException $e) { $db->rollBack(); return [false, $e->getMessage() . ' Nada foi importado.']; }
}

// ---------- cotações (Yahoo Finance, gratuito, não oficial e com atraso) ----------
function pi_baixa(array $tickers, string $range, string $interval): array {
  if (isset($GLOBALS['PI_FONTE_TESTE'])) return $GLOBALS['PI_FONTE_TESTE']($tickers, $range, $interval);   // só em testes locais
  $raw = []; $m = curl_multi_init(); $hs = [];
  curl_multi_setopt($m, CURLMOPT_MAX_TOTAL_CONNECTIONS, 12);   // a lista de empresas pede mais de cem de uma vez
  foreach ($tickers as $t) {
    $h = curl_init('https://query1.finance.yahoo.com/v8/finance/chart/' . rawurlencode(preg_match('/^[A-Z][A-Z0-9]{3}\d{1,2}$/', $t) ? "$t.SA" : $t) . '?' . http_build_query(['range' => $range, 'interval' => $interval, 'includePrePost' => 'false']));
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 12, CURLOPT_USERAGENT => 'Mozilla/5.0', CURLOPT_HTTPHEADER => ['Accept: application/json']]);
    curl_multi_add_handle($m, $h); $hs[$t] = $h;
  }
  do { $st = curl_multi_exec($m, $rodando); if ($rodando && curl_multi_select($m, 1) === -1) usleep(10000); } while ($rodando && $st === CURLM_OK);
  foreach ($hs as $t => $h) { $raw[$t] = curl_getinfo($h, CURLINFO_HTTP_CODE) === 200 ? curl_multi_getcontent($h) : false; curl_multi_remove_handle($m, $h); curl_close($h); }
  curl_multi_close($m);
  $out = [];
  foreach ($raw as $t => $body) {
    $j = $body ? json_decode($body, true) : null; $r = $j['chart']['result'][0] ?? null; if (!$r) continue;
    $meta = $r['meta'] ?? []; $pts = []; $cl = $r['indicators']['quote'][0]['close'] ?? [];
    foreach (($r['timestamp'] ?? []) as $i => $ts) { $v = $cl[$i] ?? null; if (is_numeric($v) && $v > 0) $pts[] = [(int)$ts, (float)$v]; }
    $barras = []; $q = $r['indicators']['quote'][0] ?? [];
    foreach (($r['timestamp'] ?? []) as $i => $ts) {
      $b = [$q['open'][$i] ?? null, $q['high'][$i] ?? null, $q['low'][$i] ?? null, $q['close'][$i] ?? null];
      if (count(array_filter($b, fn($v) => is_numeric($v) && $v > 0)) === 4) $barras[] = [(int)$ts, (float)$b[0], (float)$b[1], (float)$b[2], (float)$b[3]];
    }
    $preco = $meta['regularMarketPrice'] ?? null; if (!is_numeric($preco) || $preco <= 0) continue;
    $prev = $meta['previousClose'] ?? ($range === '1d' ? ($meta['chartPreviousClose'] ?? null) : null);
    $out[$t] = ['price' => (float)$preco, 'time' => (int)($meta['regularMarketTime'] ?? 0), 'prev' => is_numeric($prev) ? (float)$prev : null, 'points' => $pts, 'barras' => $barras];
  }
  return $out;
}
// série com cache em arquivo; se a fonte falhar, devolve o último dado marcado como "cached"
function pi_serie(array $tickers, string $range, string $interval, int $validade = 120, string $nome = ''): array {
  sort($tickers); if (!$tickers) return ['fetched' => time(), 'quotes' => []];
  if (!is_dir(PI_DADOS)) @mkdir(PI_DADOS, 0700, true);
  $nome = preg_replace('/[^A-Za-z0-9-]/', '', $nome !== '' ? $nome : $range);   // consultas avulsas não apagam o cache da carteira
  $arq = PI_DADOS . "/cot-$nome.json"; $lock = fopen(PI_DADOS . "/cot-$nome.lock", 'c'); if ($lock) flock($lock, LOCK_EX);
  $old = is_file($arq) ? json_decode((string)file_get_contents($arq), true) : null;
  if ($old && time() - ($old['fetched'] ?? 0) < $validade && ($old['pedidos'] ?? []) === $tickers) { if ($lock) fclose($lock); return $old; }
  $novo = pi_baixa($tickers, $range, $interval); $res = ['fetched' => time(), 'pedidos' => $tickers, 'quotes' => []];
  foreach ($tickers as $t) {
    if (isset($novo[$t])) $res['quotes'][$t] = $novo[$t] + ['cached' => false];
    elseif (isset($old['quotes'][$t])) $res['quotes'][$t] = array_merge($old['quotes'][$t], ['cached' => true]);
  }
  file_put_contents($arq, json_encode($res), LOCK_EX); if ($lock) fclose($lock); return $res;
}
// preço atual e variação no dia e em dois pregões
function pi_cotacoes(array $tickers, int $validade = 120, string $nome = ''): array {
  $out = [];
  foreach (pi_serie($tickers, '1mo', '1d', $validade, $nome)['quotes'] as $t => $q) {
    $dia = date('Y-m-d', $q['time'] ?: time()); $ant = [];
    foreach ($q['points'] as [$ts, $v]) if (date('Y-m-d', $ts) < $dia) $ant[] = $v;
    $n = count($ant);
    $out[$t] = ['preco' => $q['price'], 'hora' => $q['time'], 'cached' => $q['cached'],
      'dia' => $n >= 1 ? ($q['price'] / $ant[$n - 1] - 1) * 100 : null,
      'dois' => $n >= 2 ? ($q['price'] / $ant[$n - 2] - 1) * 100 : null];
  }
  return $out;
}
// séries de cada período do gráfico de uma ação: [pontos [hora, preço], fechamento anterior (só "hoje")]
function pi_periodos(array $curtas, array $ano, array $longo, ?float $preco): array {
  $diario = $ano['points'] ?? []; $barras = $curtas['barras'] ?? []; $hoje = []; $anterior = null;
  if ($barras) {
    $dia = date('Y-m-d', end($barras)[0]);
    foreach ($barras as $b) if (date('Y-m-d', $b[0]) === $dia) $hoje[] = [$b[0], $b[4]];
    foreach ($diario as [$ts, $v]) if (date('Y-m-d', $ts) < $dia) $anterior = $v;
  }
  // o último ponto acompanha a cotação mais recente
  if ($preco && $diario) $diario[count($diario) - 1][1] = $preco;
  return ['hoje' => [$hoje, $anterior], '1s' => [array_slice($diario, -6), null], '1m' => [array_slice($diario, -22), null],
    '3m' => [array_slice($diario, -64), null], '6m' => [array_slice($diario, -127), null], '1a' => [$diario, null], '5a' => [$longo['points'] ?? [], null]];
}
// guarda o patrimônio e o resultado (realizado + não realizado) do dia; só quando todas as posições têm cotação
function pi_foto(array $cot): void {
  $c = pi_carteira(); $valor = 0.0; $custo = 0.0; $hora = 0;
  foreach ($c['posicoes'] as $t => $p) { if (!isset($cot[$t]) || !empty($cot[$t]['cached'])) return; $valor += $p['qtd'] * $cot[$t]['preco']; $custo += $p['custo']; $hora = max($hora, (int)($cot[$t]['hora'] ?? 0)); }
  if (!$c['posicoes'] && !pi_sql('SELECT 1 FROM ops_validas LIMIT 1')->fetch()) return;
  $hora = $hora ?: time(); if ((int)date('N', $hora) > 5) return;   // o dia é o do último negócio, não o de quem abriu a página
  pi_sql('INSERT INTO historico (data,patrimonio,resultado) VALUES (?,?,?) ON CONFLICT(data) DO UPDATE SET patrimonio=excluded.patrimonio, resultado=excluded.resultado',
    [date('Y-m-d', $hora), round($valor + pi_caixa(), 2), round($c['realizado'] + $c['proventos'] + $valor - $custo, 2)]);
  pi_grava_nav(date('Y-m-d', $hora), pi_centavos($valor) + pi_saldo_centavos());
}

// Conciliação de posição: ajuste de quantidade e custo, não compra/venda.
function pi_concilia_posicao(string $t, int $q, float $medio): bool {
  $antes = pi_carteira()['posicoes'][$t] ?? ['qtd'=>0,'custo'=>0.0];
  $dif = $q - (int)$antes['qtd']; $custo = round($q*$medio,2); $delta = round($custo-(float)$antes['custo'],2);
  if (!$dif && abs($delta) < 0.005) return false;
  pi_sql("INSERT INTO ops (tipo,ticker,data,qtd,preco,taxas,origem,mexeu_caixa) VALUES ('A',?,?,?,?,0,'conciliacao_print',0)",[$t,pi_hoje(),$dif,$delta]);
  $id = (int)pi_db()->lastInsertId();
  pi_lanca("op:$id",pi_linhas_op(['tipo'=>'A','ticker'=>$t,'qtd'=>$dif,'preco'=>$delta,'taxas'=>0,'origem'=>'conciliacao_print'],false),'conciliacao_print');
  pi_sql('INSERT OR IGNORE INTO regras (ticker) VALUES (?)',[$t]);
  pi_audita('dono','posicao_conciliada',['id'=>$id,'ticker'=>$t,'antes'=>$antes,'depois'=>['qtd'=>$q,'custo'=>$custo]]);
  return true;
}
function pi_concilia_ordens(array $lidas, bool $completa): array {
  $existentes = array_values(array_filter(pi_ordens_abertas(),fn($o)=>($o['portfolio_id'] ?? 'A')==='A'));
  $novas = 0; $retiradas = 0; $iguais = 0;
  foreach ($lidas as $o) {
    $achou = null;
    foreach ($existentes as $k=>$x) if ($x['tipo']===$o['tipo'] && $x['ticker']===$o['ticker'] && (int)$x['qtd']===$o['qtd'] && abs((float)$x['preco']-$o['preco'])<0.005) { $achou=$k; break; }
    if ($achou !== null) { unset($existentes[$achou]); $iguais++; }
    else { pi_nova_ordem($o['tipo'],$o['ticker'],$o['qtd'],$o['preco']); $novas++; }
  }
  if ($completa) foreach ($existentes as $x) if (pi_fecha_ordem((int)$x['id'],'cancelada','ausente da lista completa da Clear; execução não confirmada')) $retiradas++;
  return [$novas,$retiradas,$iguais];
}
function pi_campos_clear(): array { return ['patrimonio'=>'Patrimônio','saldo_atual'=>'Saldo em conta','garantia_livre'=>'Garantia livre','garantia_usada'=>'Garantia usada','disponivel_negociar'=>'Disponível para negociar','proventos_receber'=>'Proventos a receber']; }

// itens conferidos na tela depois da leitura de um print: tudo ou nada
function pi_importar_print(array $itens, bool $mexeCaixa, bool $posCompleta = false, bool $ordCompleta = false): array {
  if (!$itens || count($itens) > 200) return [false, 'Nada para registrar.'];
  $db = pi_db(); $db->beginTransaction(); $n = 0; $repetidos = 0; $saldo = null;
  $posLidas = []; $ordLidas = []; $mudancas = []; $metricas = [];
  try {
    // compras, vendas, posições, ordens e, por último, o saldo: a ordem em que os prints chegam não muda o resultado
    $peso = fn($x) => match (is_array($x) ? ($x['tipo'] ?? '') : '') { 'operacao' => ($x['lado'] ?? '') === 'V' ? 1 : 0, 'posicao' => 2, 'ordem' => 3, default => 4 };
    usort($itens, fn($a, $b) => $peso($a) <=> $peso($b));
    foreach ($itens as $x) {
      if (!is_array($x)) throw new RuntimeException('item inválido');
      $tipo = (string)($x['tipo'] ?? ''); $lado = ($x['lado'] ?? '') === 'V' ? 'V' : 'C'; $t = pi_ticker($x['ticker'] ?? '');
      $q = (int)($x['qtd'] ?? 0); $p = pi_num((string)($x['preco'] ?? '')); $d = pi_data((string)($x['data'] ?? '')) ?: date('Y-m-d');
      if (in_array($tipo,['saldo','info_clear'],true) && $p === null) { $raw = trim(str_replace(['R throw new RuntimeException('saldo inválido'); if ($saldo !== null && abs($saldo - $p) >= 0.005) throw new RuntimeException('Há saldos diferentes. Selecione somente o mais recente.'); $saldo = $p; continue; }
      if ($tipo === 'info_clear') { $campo = (string)($x['campo'] ?? ''); if (!isset(pi_campos_clear()[$campo]) || $p === null) throw new RuntimeException('Informação da Clear inválida.'); if (isset($metricas[$campo]) && abs($metricas[$campo] - $p) >= 0.005) throw new RuntimeException('Há valores diferentes para a mesma informação. Selecione o mais recente.'); $metricas[$campo] = $p; continue; }
      if (!$t || $q < 1 || $q > 1000000 || !$p || $p > 1000000) throw new RuntimeException('Confira código, quantidade e preço de ' . ($t ?: 'um dos itens') . '.');
      if ($tipo === 'ordem') {
        $ordLidas[] = ['tipo'=>$lado,'ticker'=>$t,'qtd'=>$q,'preco'=>$p]; continue;
      } elseif ($tipo === 'operacao') {
        // o painel já tinha confirmado pelo preço: o print só acerta o preço real, sem duplicar
        $ja = pi_sql("SELECT * FROM ops_validas WHERE qualidade='a_conferir' AND tipo=? AND ticker=? AND qtd=? AND ABS(preco-?)<=? ORDER BY id LIMIT 1", [$lado, $t, $q, $p, $p * 0.02])->fetch();
        if ($ja) {   // ajuste por estorno: sai o lançamento inferido, entra o do print; o saldo acompanha a diferença
          pi_sql("UPDATE ops SET estornado_em=?, estorno_motivo='ajustado pelo print' WHERE id=?", [pi_agora(), $ja['id']]);
          pi_sql("INSERT INTO ops (tipo,ticker,data,qtd,preco,taxas,origem,qualidade,mexeu_caixa) VALUES (?,?,?,?,?,0,'print','confirmada',1)", [$lado, $t, $d, $q, $p]);
          $novo = (int)pi_db()->lastInsertId();
          pi_estorna_livro("op:{$ja['id']}", 'print');
          pi_lanca("op:$novo", pi_linhas_op(['tipo' => $lado, 'ticker' => $t, 'qtd' => $q, 'preco' => $p, 'taxas' => 0], true), 'print', $d);
          pi_audita('dono', 'ajuste_pelo_print', ['estornado' => (int)$ja['id'], 'ticker' => $t, 'preco' => $p, 'saldo' => pi_caixa()]); $n++; continue;
        }
        if (pi_sql("SELECT 1 FROM ops_validas WHERE portfolio_id='A' AND tipo=? AND ticker=? AND qtd=? AND data=? AND ABS(preco-?)<0.005 LIMIT 1", [$lado,$t,$q,$d,$p])->fetchColumn()) { $repetidos++; continue; }
        $err = pi_operacao($lado, $t, $q, $p, 0.0, $d, $mexeCaixa, 'print'); if ($err) throw new RuntimeException($err);
        pi_fecha_ordem_igual($lado, $t, $q, $p);   // a ordem executada sai da lista
      } elseif ($tipo === 'posicao') {
        if (isset($posLidas[$t]) && ($posLidas[$t][0] !== $q || abs($posLidas[$t][1] - $p) >= 0.005)) throw new RuntimeException("$t aparece com posições diferentes. Selecione só a mais recente.");
        $posLidas[$t] = [$q,$p]; continue;
      } else throw new RuntimeException('tipo desconhecido');
      $n++;
    }
    if ($posCompleta && !$posLidas) throw new RuntimeException('Não há posições selecionadas: a lista completa não pode estar vazia.');
    if ($ordCompleta && !$ordLidas) throw new RuntimeException('Não há ordens abertas selecionadas: a lista completa não pode estar vazia.');
    foreach ($posLidas as $t => [$q,$p]) { if (pi_concilia_posicao($t,$q,$p)) { $mudancas[] = "$t atualizado"; $n++; } else $repetidos++; }
    if ($posCompleta) foreach (array_diff(array_keys(pi_carteira()['posicoes']),array_keys($posLidas)) as $t) { if (pi_concilia_posicao($t,0,0.0)) { $mudancas[] = "$t retirado da posição"; $n++; } }
    [$novas,$retiradas,$iguais] = pi_concilia_ordens($ordLidas,$ordCompleta); $n += $novas + $retiradas; $repetidos += $iguais;
    if ($novas || $retiradas) $mudancas[] = "$novas ordem(ns) incluída(s), $retiradas retirada(s) da lista";
    if ($metricas) { $anteriores = json_decode(pi_get('clear_info','{}'),true) ?: []; foreach ($metricas as $k=>$v) $anteriores[$k] = ['valor'=>$v,'quando'=>pi_agora()]; pi_set('clear_info',json_encode($anteriores,JSON_UNESCAPED_UNICODE)); pi_audita('dono','informacoes_clear',$metricas); $n += count($metricas); }
    if ($saldo !== null && abs(pi_caixa()-$saldo)>=0.005) { pi_audita('dono', 'saldo_do_print', ['antes' => pi_caixa(), 'depois' => round($saldo, 2)]); pi_define_caixa($saldo, 'print'); $n++; }
    $db->commit(); return [true, $n . ($n === 1 ? ' item registrado.' : ' itens registrados.') . ($repetidos ? " $repetidos já estavam." : '') . ($mudancas ? ' ' . implode('; ',$mudancas) . '.' : '')];
  } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); if (!$e instanceof RuntimeException || $e instanceof PDOException) { error_log('conciliação: '.$e->getMessage()); return [false,'Falha na conciliação. Nada foi registrado.']; } return [false, $e->getMessage() . ' Nada foi registrado.']; }
}

function pi_tickers(): array {
  $t = [];
  foreach (pi_sql('SELECT ticker FROM regras') as $r) $t[$r['ticker']] = 1;
  foreach (pi_ordens_abertas() as $r) $t[$r['ticker']] = 1;
  foreach (array_keys(pi_carteira()['posicoes']) as $k) $t[$k] = 1;
  $t = array_keys($t); sort($t); return array_slice($t, 0, 40);
}

// ---------- logos das empresas ----------
// Baixados uma vez de fontes públicas e guardados só no servidor (dados/logos/). Devolve [arquivo, tipo] ou null.
function pi_logo(string $t): ?array {
  static $mem = []; if (array_key_exists($t, $mem)) return $mem[$t];
  if (!preg_match('/^[A-Z][A-Z0-9]{3}\d{1,2}$/', $t)) return null;
  $dir = PI_DADOS . '/logos'; if (!is_dir($dir)) @mkdir($dir, 0700, true);
  foreach (['png' => 'image/png', 'svg' => 'image/svg+xml'] as $ext => $tipo) if (is_file("$dir/$t.$ext")) return $mem[$t] = ["$dir/$t.$ext", $tipo];
  if (is_file("$dir/$t.nao") && time() - filemtime("$dir/$t.nao") < 3 * 86400) return $mem[$t] = null;
  $busca = $GLOBALS['PI_LOGO_TESTE'] ?? function (string $url): string {
    $h = curl_init($url); curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5, CURLOPT_USERAGENT => 'Mozilla/5.0']);
    $r = curl_exec($h); $ok = curl_getinfo($h, CURLINFO_HTTP_CODE) === 200; curl_close($h); return $ok && is_string($r) && strlen($r) < 300000 ? $r : '';
  };
  $png = $busca("https://raw.githubusercontent.com/thefintz/icones-b3/main/icones/$t.png");
  if (str_starts_with($png, "\x89PNG")) { file_put_contents("$dir/$t.png", $png, LOCK_EX); return $mem[$t] = ["$dir/$t.png", 'image/png']; }
  $svg = $busca("https://icons.brapi.dev/icons/$t.svg");
  // SVG pode carregar script: só entra o que for desenho puro
  if (preg_match('/^\s*(<\?xml[^>]*>\s*)?(<!--.*?-->\s*)*<svg[\s>]/s', $svg) && !preg_match('/<script|<foreignObject|<!ENTITY|javascript:|\son\w+\s*=/i', $svg)) {
    file_put_contents("$dir/$t.svg", $svg, LOCK_EX); return $mem[$t] = ["$dir/$t.svg", 'image/svg+xml'];
  }
  @touch("$dir/$t.nao"); return $mem[$t] = null;
}

function pi_brl(float $v): string { return ($v < 0 ? '−' : '') . 'R$ ' . number_format(abs($v), 2, ',', '.'); }
function pi_pct(?float $v): string { return $v === null ? '—' : ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs($v), 2, ',', '.') . '%'; }

// ---------- avisos ----------
// Compara cotações com as regras. Cada (ação, tipo) avisa no máximo uma vez por dia. Devolve os textos novos.
function pi_avaliar(array $cot): array {
  $hoje = date('Y-m-d'); $pos = pi_carteira()['posicoes']; $lim1 = (float)pi_get('mov1', '3'); $lim2 = (float)pi_get('mov2', '5'); $novos = [];
  $regras = []; foreach (pi_sql('SELECT * FROM regras') as $r) $regras[$r['ticker']] = $r;
  $avisa = function (string $chave, string $texto) use ($hoje, &$novos) {
    $s = pi_sql('INSERT OR IGNORE INTO avisos (chave,criado,texto) VALUES (?,?,?)', ["$chave|$hoje", date('c'), $texto]);
    if ($s->rowCount()) $novos[] = $texto;
  };
  foreach ($cot as $t => $q) {
    if (date('Y-m-d', $q['hora']) !== $hoje || $q['cached']) continue;   // sem negócio hoje (feriado, fim de semana) ou dado velho
    $p = $q['preco']; $r = $regras[$t] ?? []; $tem = isset($pos[$t]); $agora = pi_brl($p);
    if ($tem && !empty($r['alvo']) && $p >= $r['alvo']) $avisa("$t|alvo", "$t chegou ao alvo de venda: $agora (alvo " . pi_brl((float)$r['alvo']) . ')');
    if ($tem && !empty($r['alvo2']) && $p >= $r['alvo2']) $avisa("$t|alvo2", "$t chegou ao segundo alvo: $agora (alvo " . pi_brl((float)$r['alvo2']) . ')');
    if ($tem && !empty($r['limite']) && $p <= $r['limite']) $avisa("$t|limite", "$t caiu ao limite de revisão: $agora (limite " . pi_brl((float)$r['limite']) . ')');
    if ($tem && !empty($r['prazo']) && $hoje >= $r['prazo']) $avisa("$t|prazo", "$t: o prazo planejado venceu em " . date('d/m', strtotime($r['prazo'])) . ". Preço agora: $agora. Venda ou refaça o plano.");
    if (!empty($r['compra']) && $p <= $r['compra']) $avisa("$t|compra", "$t está no seu preço de compra: $agora (até " . pi_brl((float)$r['compra']) . ')');
    // movimento forte: uma linha por ação, juntando o dia e os dois pregões
    $m1 = $lim1 > 0 && $q['dia'] !== null && abs($q['dia']) >= $lim1; $m2 = $lim2 > 0 && $q['dois'] !== null && abs($q['dois']) >= $lim2;
    if ($m1 || $m2) {
      $f = fn(float $v) => ($v > 0 ? 'sobe ' : 'cai ') . number_format(abs($v), 1, ',', '.') . '%';
      $partes = []; if ($m1) $partes[] = $f($q['dia']) . ' hoje'; if ($m2) $partes[] = $f($q['dois']) . ' em 2 pregões';
      $sinal = ($m1 ? ($q['dia'] > 0 ? 'd+' : 'd-') : '') . ($m2 ? ($q['dois'] > 0 ? 'p+' : 'p-') : '');
      $avisa("$t|mov$sinal", "$t " . implode(' e ', $partes) . ": $agora");
    }
  }
  return $novos;
}
// o que pede atenção agora, para o Início. Cada item: tom (bom|ruim|aviso|info), ticker, titulo, texto, aba
function pi_alertas(array $cot, array $noticias = []): array {
  $a = []; $add = function (string $tom, ?string $t, string $titulo, string $texto, string $aba = 'carteira', string $ic = 'alvo') use (&$a) { $a[] = ['tom' => $tom, 'ticker' => $t, 'titulo' => $titulo, 'texto' => $texto, 'aba' => $aba, 'ic' => $ic]; };
  $nm = fn(string $t) => function_exists('pi_nome') ? pi_nome($t) : $t;   // na tela, o nome da empresa vem antes do código
  $cart = pi_carteira(); $pos = $cart['posicoes']; $hoje = date('Y-m-d', pi_agora()); $mov = (float)pi_get('mov1', '3');
  $regras = []; foreach (pi_sql('SELECT * FROM regras') as $r) $regras[$r['ticker']] = $r;
  $ordens = pi_ordens_abertas();
  // 0) o que só o dono pode resolver: prováveis execuções, lançamentos antigos a conferir, ordens sem validade
  foreach ($ordens as $o) if ($o['estado'] === 'provavel')
    $add('aviso', $o['ticker'], 'Confirme: ' . ($o['tipo'] === 'C' ? 'compra' : 'venda') . ' de ' . $nm($o['ticker']) . ' pode ter executado', $o['qtd'] . ' ' . $o['ticker'] . ' a ' . pi_brl((float)$o['preco']) . ', preço atingido em ' . date('d/m H:i', (int)$o['provavel_em']), 'ordens', 'relogio');
  if ($n = count(pi_a_conferir())) $add('aviso', null, $n === 1 ? 'Um lançamento a conferir' : "$n lançamentos a conferir", 'O painel os registrou só pelo preço', 'ordens', 'relogio');
  if ($n = count(array_filter($ordens, fn($o) => $o['validade_tipo'] === 'desconhecida'))) $add('aviso', null, $n === 1 ? 'Uma ordem sem validade' : "$n ordens sem validade", 'Informe se continuam valendo', 'ordens', 'relogio');
  // 1) o plano de venda ou de compra foi alcançado
  foreach ($regras as $t => $r) {
    $p = $cot[$t]['preco'] ?? null; if (!$p) continue;
    if (isset($pos[$t])) {
      if (!empty($r['limite']) && $p <= $r['limite']) $add('ruim', $t, $nm($t) . ' caiu ao limite de saída', 'Agora ' . pi_brl($p) . ', limite ' . pi_brl((float)$r['limite']));
      elseif (!empty($r['alvo']) && $p >= $r['alvo']) $add('bom', $t, $nm($t) . ' chegou ao alvo de venda', 'Agora ' . pi_brl($p) . ', alvo ' . pi_brl((float)$r['alvo']));
      if (!empty($r['prazo']) && $hoje >= $r['prazo']) $add('aviso', $t, $nm($t) . ': prazo vencido', 'O plano era vender até ' . date('d/m', strtotime($r['prazo'])));
    }
    if (!empty($r['compra']) && $p <= $r['compra']) $add('bom', $t, $nm($t) . ' no seu preço de compra', 'Agora ' . pi_brl($p) . ', você queria até ' . pi_brl((float)$r['compra']));
  }
  // 2) dinheiro
  if (pi_caixa() < 0) $add('ruim', null, 'Saldo negativo no painel', 'Faltam ' . pi_brl(-pi_caixa()) . '. Confira o aporte antes da liquidação', 'saldo', 'saldo');
  // 3) movimento forte no dia, no que você tem ou quer comprar
  $meus = array_unique(array_merge(array_keys($pos), array_column($ordens, 'ticker')));
  foreach ($meus as $t) { $d = $cot[$t]['dia'] ?? null; if ($mov > 0 && $d !== null && abs($d) >= $mov) $add($d > 0 ? 'bom' : 'ruim', $t, $nm($t) . ($d > 0 ? ' sobe ' : ' cai ') . number_format(abs($d), 1, ',', '.') . '% no dia', $t . ' a ' . pi_brl($cot[$t]['preco']), 'empresa', $d > 0 ? 'subiu' : 'caiu'); }
  // 4) ordens a até 2% de executar, da mais perto para a mais longe
  $perto = [];
  foreach ($ordens as $o) {
    $p = $cot[$o['ticker']]['preco'] ?? null; if (!$p || $o['estado'] === 'provavel') continue;
    $falta = ($o['tipo'] === 'C' ? $p - $o['preco'] : $o['preco'] - $p) / $p * 100;
    if ($falta <= 2) $perto[] = [$falta, $o, $p];
  }
  usort($perto, fn($x, $y) => $x[0] <=> $y[0]);
  foreach (array_slice($perto, 0, 3) as [$falta, $o, $p]) {
    $verbo = $o['tipo'] === 'C' ? 'comprar' : 'vender';
    $titulo = $falta < 0.05 ? $nm($o['ticker']) . ' está no preço da sua ordem' : 'Falta ' . number_format($falta, 1, ',', '.') . '% para ' . $verbo . ' ' . $nm($o['ticker']);
    $add('info', $o['ticker'], $titulo, ($o['tipo'] === 'C' ? 'Compra de ' : 'Venda de ') . $o['qtd'] . ' ' . $o['ticker'] . ' a ' . pi_brl((float)$o['preco']) . ', agora ' . pi_brl($p), 'ordens', 'relogio');
  }
  // 5) manchete que merece leitura (triagem por palavras do título)
  $ler = [];
  foreach ($meus as $t) foreach ($noticias['acoes'][$t] ?? [] as $n) if ($n['tom'] === 'atenção' && $n['quando'] >= pi_agora() - 4 * 86400) { $ler[$t] = $n['titulo']; break; }
  if (count($ler) === 1) $add('aviso', array_key_first($ler), $nm(array_key_first($ler)) . ': notícia para ler', reset($ler), 'empresa', 'noticia');
  elseif ($ler) $add('aviso', array_key_first($ler), 'Notícias para ler em ' . count($ler) . ' ações', implode(', ', array_map($nm, array_slice(array_keys($ler), 0, 5))) . (count($ler) > 5 ? ' e outras' : ''), 'oportunidades', 'noticia');
  $reservado = 0.0; foreach ($ordens as $o) if ($o['tipo'] === 'C') $reservado += $o['qtd'] * $o['preco'];
  if ($reservado > max(0, pi_caixa())) $add('aviso', null, 'Faltam ' . pi_brl($reservado - max(0, pi_caixa())) . ' para as ordens', 'O saldo não cobre se todas executarem', 'saldo', 'saldo');
  return $a;
}

// por padrão, o que sai do servidor (celular e e-mail) não leva dados da carteira; o dono liga os detalhes em Ajustes
const PI_AVISO_DISCRETO = 'Há um aviso novo. Abra o painel para ver.';
function pi_com_detalhe(): bool { return pi_get('aviso_detalhe') === '1'; }
function pi_enviar(string $titulo, string $texto): array {
  // o texto é gravado antes do sinal, porque o celular o busca no servidor ao recebê-lo
  pi_sql('INSERT INTO envios (criado,titulo,texto,push,email) VALUES (?,?,?,0,0)', [date('c'), $titulo, $texto]); $id = pi_db()->lastInsertId();
  $push = pi_push_todos(); $email = pi_email_detalhe() ? pi_email(pi_assunto_avisos($titulo, $texto), pi_contexto_avisos($texto)) : pi_email('Aviso do painel', PI_AVISO_DISCRETO);
  pi_sql('UPDATE envios SET push=?, email=? WHERE id=?', [$push, (int)$email, $id]);
  return ['push' => $push, 'email' => $email];
}
// carrega a configuração e a biblioteca de contas da Oficina Política (api/); false se o site não estiver configurado
function pi_op(): bool {
  static $ok = null; if ($ok !== null) return $ok;
  $cfg = dirname(__DIR__) . '/api/config.php'; if (!is_file($cfg)) return $ok = false;
  // config.php define variáveis soltas; aqui elas precisam virar globais para cfg() enxergar
  (static function ($arq) { require $arq; foreach (get_defined_vars() as $k => $v) if ($k !== 'arq') $GLOBALS[$k] = $v; })($cfg);
  require_once dirname(__DIR__) . '/api/_conta.php';
  return $ok = true;
}
// O painel é de uma pessoa só: a conta da OP cujo e-mail CONFIRMADO tem este resumo (sha256).
const PI_DONO = '08570006fb29d7f99a7a417679744ec4a2d053a21ec2b1928b597a44ca960c78';
function pi_e_dono(?array $u): bool { return $u && ($u['canal'] ?? '') === 'email' && hash_equals(PI_DONO, hash('sha256', strtolower(trim((string)($u['contato'] ?? ''))))); }

function pi_email(string $titulo, string $texto): bool {
  $para = pi_get('email'); if ($para === '') return false;
  if (isset($GLOBALS['PI_EMAIL_TESTE'])) return $GLOBALS['PI_EMAIL_TESTE']($para, $titulo, $texto);
  if (!pi_op()) return false;
  return pi_manda($para, $titulo, $texto . "\n\nPainel: https://oficinapolitica.com.br/investimentos/\nCotações gratuitas, com atraso. Confira na corretora antes de negociar.");
}
// usa a caixa de envio da hospedagem, mas assina como o painel (página pessoal, sem a identidade do site)
function pi_manda(string $para, string $titulo, string $texto): bool {
  $c = cfg('CONTA', []); $de = $c['email_de'] ?? 'contato@oficinapolitica.com.br';
  if (!filter_var($de, FILTER_VALIDATE_EMAIL) || !filter_var($para, FILTER_VALIDATE_EMAIL)) return false;
  if (!empty($c['teste'])) return true;
  $limite = 'pi-' . bin2hex(random_bytes(16));
  $texto = pi_email_multipart($limite, $texto, pi_email_html($titulo, $texto));
  $h = 'From: ' . mb_encode_mimeheader('Minhas ações', 'UTF-8', 'B') . " <$de>\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$limite\"\r\nX-Auto-Response-Suppress: All\r\n";
  $assunto = mb_encode_mimeheader($titulo, 'UTF-8', 'B', "\r\n"); $sm = $c['smtp'] ?? [];
  if (!empty($sm['host']) && !empty($sm['user']) && !empty($sm['pass'])) return smtp_envia($sm, $de, $para, $assunto, $h, $texto);
  return @mail($para, $assunto, $texto, $h, '-f' . $de);
}

// ---------- notificação no celular (Web Push com VAPID, sem corpo) ----------
function pi_b64(string $b): string { return rtrim(strtr(base64_encode($b), '+/', '-_'), '='); }
function pi_vapid(): array {
  $pem = pi_get('vapid_pem'); $pub = pi_get('vapid_pub');
  if ($pem === '' || $pub === '') {
    $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$k || !openssl_pkey_export($k, $pem)) { error_log('painel: não foi possível gerar a chave de notificação'); return ['', '']; }
    $d = openssl_pkey_get_details($k)['ec'];
    $pub = pi_b64("\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT));
    pi_set('vapid_pem', $pem); pi_set('vapid_pub', $pub);
  }
  return [$pem, $pub];
}
// só serviços de push conhecidos (impede que o servidor seja usado para chamar outros endereços)
function pi_endpoint_ok(string $url): bool {
  $p = parse_url($url); if (($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['port']) || strlen($url) > 800) return false;
  return (bool)preg_match('/(^|\.)(fcm\.googleapis\.com|push\.apple\.com|push\.services\.mozilla\.com|notify\.windows\.com)$/', $p['host'] ?? '');
}
function pi_jwt(string $endpoint, string $pem): string {
  $p = parse_url($endpoint);
  $msg = pi_b64(json_encode(['typ' => 'JWT', 'alg' => 'ES256'])) . '.' . pi_b64(json_encode(['aud' => $p['scheme'] . '://' . $p['host'], 'exp' => time() + 43200, 'sub' => 'mailto:contato@oficinapolitica.com.br'], JSON_UNESCAPED_SLASHES));
  openssl_sign($msg, $der, $pem, OPENSSL_ALGO_SHA256);
  // assinatura DER -> r||s (64 bytes)
  $i = (ord($der[1]) & 0x80) ? 2 + (ord($der[1]) & 0x7f) : 2; $raw = '';
  for ($n = 0; $n < 2; $n++) { $len = ord($der[$i + 1]); $v = ltrim(substr($der, $i + 2, $len), "\0"); $raw .= str_pad($v, 32, "\0", STR_PAD_LEFT); $i += 2 + $len; }
  return $msg . '.' . pi_b64($raw);
}
function pi_push_todos(): int {
  [$pem, $pub] = pi_vapid(); $ok = 0; if ($pub === '') return 0;
  foreach (pi_sql('SELECT endpoint FROM subs')->fetchAll() as $s) {
    $url = $s['endpoint']; if (!pi_endpoint_ok($url)) continue;
    if (isset($GLOBALS['PI_PUSH_TESTE'])) { $cod = $GLOBALS['PI_PUSH_TESTE']($url, pi_jwt($url, $pem), $pub); }
    else {
      $h = curl_init($url);
      curl_setopt_array($h, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['TTL: 43200', 'Urgency: high', 'Content-Length: 0', 'Authorization: vapid t=' . pi_jwt($url, $pem) . ', k=' . $pub]]);
      curl_exec($h); $cod = (int)curl_getinfo($h, CURLINFO_HTTP_CODE); curl_close($h);
    }
    if ($cod >= 200 && $cod < 300) $ok++;
    elseif ($cod === 404 || $cod === 410) pi_sql('DELETE FROM subs WHERE endpoint=?', [$url]);
    else error_log("painel: push respondeu $cod");
  }
  return $ok;
}
,' '],'',(string)($x['preco'] ?? ''))); if (str_starts_with($raw,'-')) { $abs = pi_num(substr($raw,1)); if ($abs !== null) $p = -$abs; } }
      if ($tipo === 'saldo') { if ($p === null) throw new RuntimeException('saldo inválido'); if ($saldo !== null && abs($saldo - $p) >= 0.005) throw new RuntimeException('Há saldos diferentes. Selecione somente o mais recente.'); $saldo = $p; continue; }
      if ($tipo === 'info_clear') { $campo = (string)($x['campo'] ?? ''); if (!isset(pi_campos_clear()[$campo]) || $p === null) throw new RuntimeException('Informação da Clear inválida.'); if (isset($metricas[$campo]) && abs($metricas[$campo] - $p) >= 0.005) throw new RuntimeException('Há valores diferentes para a mesma informação. Selecione o mais recente.'); $metricas[$campo] = $p; continue; }
      if (!$t || $q < 1 || $q > 1000000 || !$p) throw new RuntimeException('Confira código, quantidade e preço de ' . ($t ?: 'um dos itens') . '.');
      if ($tipo === 'ordem') {
        $ordLidas[] = ['tipo'=>$lado,'ticker'=>$t,'qtd'=>$q,'preco'=>$p]; continue;
      } elseif ($tipo === 'operacao') {
        // o painel já tinha confirmado pelo preço: o print só acerta o preço real, sem duplicar
        $ja = pi_sql("SELECT * FROM ops_validas WHERE qualidade='a_conferir' AND tipo=? AND ticker=? AND qtd=? AND ABS(preco-?)<=? ORDER BY id LIMIT 1", [$lado, $t, $q, $p, $p * 0.02])->fetch();
        if ($ja) {   // ajuste por estorno: sai o lançamento inferido, entra o do print; o saldo acompanha a diferença
          pi_sql("UPDATE ops SET estornado_em=?, estorno_motivo='ajustado pelo print' WHERE id=?", [pi_agora(), $ja['id']]);
          pi_sql("INSERT INTO ops (tipo,ticker,data,qtd,preco,taxas,origem,qualidade,mexeu_caixa) VALUES (?,?,?,?,?,0,'print','confirmada',1)", [$lado, $t, $d, $q, $p]);
          $novo = (int)pi_db()->lastInsertId();
          pi_estorna_livro("op:{$ja['id']}", 'print');
          pi_lanca("op:$novo", pi_linhas_op(['tipo' => $lado, 'ticker' => $t, 'qtd' => $q, 'preco' => $p, 'taxas' => 0], true), 'print', $d);
          pi_audita('dono', 'ajuste_pelo_print', ['estornado' => (int)$ja['id'], 'ticker' => $t, 'preco' => $p, 'saldo' => pi_caixa()]); $n++; continue;
        }
        if (pi_sql("SELECT 1 FROM ops_validas WHERE portfolio_id='A' AND tipo=? AND ticker=? AND qtd=? AND data=? AND ABS(preco-?)<0.005 LIMIT 1", [$lado,$t,$q,$d,$p])->fetchColumn()) { $repetidos++; continue; }
        $err = pi_operacao($lado, $t, $q, $p, 0.0, $d, $mexeCaixa, 'print'); if ($err) throw new RuntimeException($err);
        pi_fecha_ordem_igual($lado, $t, $q, $p);   // a ordem executada sai da lista
      } elseif ($tipo === 'posicao') {
        if (isset($posLidas[$t]) && ($posLidas[$t][0] !== $q || abs($posLidas[$t][1] - $p) >= 0.005)) throw new RuntimeException("$t aparece com posições diferentes. Selecione só a mais recente.");
        $posLidas[$t] = [$q,$p]; continue;
      } else throw new RuntimeException('tipo desconhecido');
      $n++;
    }
    if ($posCompleta && !$posLidas) throw new RuntimeException('Não há posições selecionadas: a lista completa não pode estar vazia.');
    if ($ordCompleta && !$ordLidas) throw new RuntimeException('Não há ordens abertas selecionadas: a lista completa não pode estar vazia.');
    foreach ($posLidas as $t => [$q,$p]) { if (pi_concilia_posicao($t,$q,$p)) { $mudancas[] = "$t atualizado"; $n++; } else $repetidos++; }
    if ($posCompleta) foreach (array_diff(array_keys(pi_carteira()['posicoes']),array_keys($posLidas)) as $t) { if (pi_concilia_posicao($t,0,0.0)) { $mudancas[] = "$t retirado da posição"; $n++; } }
    [$novas,$retiradas,$iguais] = pi_concilia_ordens($ordLidas,$ordCompleta); $n += $novas + $retiradas; $repetidos += $iguais;
    if ($novas || $retiradas) $mudancas[] = "$novas ordem(ns) incluída(s), $retiradas retirada(s) da lista";
    if ($metricas) { $anteriores = json_decode(pi_get('clear_info','{}'),true) ?: []; foreach ($metricas as $k=>$v) $anteriores[$k] = ['valor'=>$v,'quando'=>pi_agora()]; pi_set('clear_info',json_encode($anteriores,JSON_UNESCAPED_UNICODE)); pi_audita('dono','informacoes_clear',$metricas); $n += count($metricas); }
    if ($saldo !== null) { pi_audita('dono', 'saldo_do_print', ['antes' => pi_caixa(), 'depois' => round($saldo, 2)]); pi_define_caixa($saldo, 'print'); $n++; }
    $db->commit(); return [true, $n . ($n === 1 ? ' item registrado.' : ' itens registrados.') . ($repetidos ? " $repetidos já estavam." : '') . ($mudancas ? ' ' . implode('; ',$mudancas) . '.' : '')];
  } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); if (!$e instanceof RuntimeException || $e instanceof PDOException) { error_log('conciliação: '.$e->getMessage()); return [false,'Falha na conciliação. Nada foi registrado.']; } return [false, $e->getMessage() . ' Nada foi registrado.']; }
}

function pi_tickers(): array {
  $t = [];
  foreach (pi_sql('SELECT ticker FROM regras') as $r) $t[$r['ticker']] = 1;
  foreach (pi_ordens_abertas() as $r) $t[$r['ticker']] = 1;
  foreach (array_keys(pi_carteira()['posicoes']) as $k) $t[$k] = 1;
  $t = array_keys($t); sort($t); return array_slice($t, 0, 40);
}

// ---------- logos das empresas ----------
// Baixados uma vez de fontes públicas e guardados só no servidor (dados/logos/). Devolve [arquivo, tipo] ou null.
function pi_logo(string $t): ?array {
  static $mem = []; if (array_key_exists($t, $mem)) return $mem[$t];
  if (!preg_match('/^[A-Z][A-Z0-9]{3}\d{1,2}$/', $t)) return null;
  $dir = PI_DADOS . '/logos'; if (!is_dir($dir)) @mkdir($dir, 0700, true);
  foreach (['png' => 'image/png', 'svg' => 'image/svg+xml'] as $ext => $tipo) if (is_file("$dir/$t.$ext")) return $mem[$t] = ["$dir/$t.$ext", $tipo];
  if (is_file("$dir/$t.nao") && time() - filemtime("$dir/$t.nao") < 3 * 86400) return $mem[$t] = null;
  $busca = $GLOBALS['PI_LOGO_TESTE'] ?? function (string $url): string {
    $h = curl_init($url); curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5, CURLOPT_USERAGENT => 'Mozilla/5.0']);
    $r = curl_exec($h); $ok = curl_getinfo($h, CURLINFO_HTTP_CODE) === 200; curl_close($h); return $ok && is_string($r) && strlen($r) < 300000 ? $r : '';
  };
  $png = $busca("https://raw.githubusercontent.com/thefintz/icones-b3/main/icones/$t.png");
  if (str_starts_with($png, "\x89PNG")) { file_put_contents("$dir/$t.png", $png, LOCK_EX); return $mem[$t] = ["$dir/$t.png", 'image/png']; }
  $svg = $busca("https://icons.brapi.dev/icons/$t.svg");
  // SVG pode carregar script: só entra o que for desenho puro
  if (preg_match('/^\s*(<\?xml[^>]*>\s*)?(<!--.*?-->\s*)*<svg[\s>]/s', $svg) && !preg_match('/<script|<foreignObject|<!ENTITY|javascript:|\son\w+\s*=/i', $svg)) {
    file_put_contents("$dir/$t.svg", $svg, LOCK_EX); return $mem[$t] = ["$dir/$t.svg", 'image/svg+xml'];
  }
  @touch("$dir/$t.nao"); return $mem[$t] = null;
}

function pi_brl(float $v): string { return ($v < 0 ? '−' : '') . 'R$ ' . number_format(abs($v), 2, ',', '.'); }
function pi_pct(?float $v): string { return $v === null ? '—' : ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs($v), 2, ',', '.') . '%'; }

// ---------- avisos ----------
// Compara cotações com as regras. Cada (ação, tipo) avisa no máximo uma vez por dia. Devolve os textos novos.
function pi_avaliar(array $cot): array {
  $hoje = date('Y-m-d'); $pos = pi_carteira()['posicoes']; $lim1 = (float)pi_get('mov1', '3'); $lim2 = (float)pi_get('mov2', '5'); $novos = [];
  $regras = []; foreach (pi_sql('SELECT * FROM regras') as $r) $regras[$r['ticker']] = $r;
  $avisa = function (string $chave, string $texto) use ($hoje, &$novos) {
    $s = pi_sql('INSERT OR IGNORE INTO avisos (chave,criado,texto) VALUES (?,?,?)', ["$chave|$hoje", date('c'), $texto]);
    if ($s->rowCount()) $novos[] = $texto;
  };
  foreach ($cot as $t => $q) {
    if (date('Y-m-d', $q['hora']) !== $hoje || $q['cached']) continue;   // sem negócio hoje (feriado, fim de semana) ou dado velho
    $p = $q['preco']; $r = $regras[$t] ?? []; $tem = isset($pos[$t]); $agora = pi_brl($p);
    if ($tem && !empty($r['alvo']) && $p >= $r['alvo']) $avisa("$t|alvo", "$t chegou ao alvo de venda: $agora (alvo " . pi_brl((float)$r['alvo']) . ')');
    if ($tem && !empty($r['alvo2']) && $p >= $r['alvo2']) $avisa("$t|alvo2", "$t chegou ao segundo alvo: $agora (alvo " . pi_brl((float)$r['alvo2']) . ')');
    if ($tem && !empty($r['limite']) && $p <= $r['limite']) $avisa("$t|limite", "$t caiu ao limite de revisão: $agora (limite " . pi_brl((float)$r['limite']) . ')');
    if ($tem && !empty($r['prazo']) && $hoje >= $r['prazo']) $avisa("$t|prazo", "$t: o prazo planejado venceu em " . date('d/m', strtotime($r['prazo'])) . ". Preço agora: $agora. Venda ou refaça o plano.");
    if (!empty($r['compra']) && $p <= $r['compra']) $avisa("$t|compra", "$t está no seu preço de compra: $agora (até " . pi_brl((float)$r['compra']) . ')');
    // movimento forte: uma linha por ação, juntando o dia e os dois pregões
    $m1 = $lim1 > 0 && $q['dia'] !== null && abs($q['dia']) >= $lim1; $m2 = $lim2 > 0 && $q['dois'] !== null && abs($q['dois']) >= $lim2;
    if ($m1 || $m2) {
      $f = fn(float $v) => ($v > 0 ? 'sobe ' : 'cai ') . number_format(abs($v), 1, ',', '.') . '%';
      $partes = []; if ($m1) $partes[] = $f($q['dia']) . ' hoje'; if ($m2) $partes[] = $f($q['dois']) . ' em 2 pregões';
      $sinal = ($m1 ? ($q['dia'] > 0 ? 'd+' : 'd-') : '') . ($m2 ? ($q['dois'] > 0 ? 'p+' : 'p-') : '');
      $avisa("$t|mov$sinal", "$t " . implode(' e ', $partes) . ": $agora");
    }
  }
  return $novos;
}
// o que pede atenção agora, para o Início. Cada item: tom (bom|ruim|aviso|info), ticker, titulo, texto, aba
function pi_alertas(array $cot, array $noticias = []): array {
  $a = []; $add = function (string $tom, ?string $t, string $titulo, string $texto, string $aba = 'carteira', string $ic = 'alvo') use (&$a) { $a[] = ['tom' => $tom, 'ticker' => $t, 'titulo' => $titulo, 'texto' => $texto, 'aba' => $aba, 'ic' => $ic]; };
  $nm = fn(string $t) => function_exists('pi_nome') ? pi_nome($t) : $t;   // na tela, o nome da empresa vem antes do código
  $cart = pi_carteira(); $pos = $cart['posicoes']; $hoje = date('Y-m-d', pi_agora()); $mov = (float)pi_get('mov1', '3');
  $regras = []; foreach (pi_sql('SELECT * FROM regras') as $r) $regras[$r['ticker']] = $r;
  $ordens = pi_ordens_abertas();
  // 0) o que só o dono pode resolver: prováveis execuções, lançamentos antigos a conferir, ordens sem validade
  foreach ($ordens as $o) if ($o['estado'] === 'provavel')
    $add('aviso', $o['ticker'], 'Confirme: ' . ($o['tipo'] === 'C' ? 'compra' : 'venda') . ' de ' . $nm($o['ticker']) . ' pode ter executado', $o['qtd'] . ' ' . $o['ticker'] . ' a ' . pi_brl((float)$o['preco']) . ', preço atingido em ' . date('d/m H:i', (int)$o['provavel_em']), 'ordens', 'relogio');
  if ($n = count(pi_a_conferir())) $add('aviso', null, $n === 1 ? 'Um lançamento a conferir' : "$n lançamentos a conferir", 'O painel os registrou só pelo preço', 'ordens', 'relogio');
  if ($n = count(array_filter($ordens, fn($o) => $o['validade_tipo'] === 'desconhecida'))) $add('aviso', null, $n === 1 ? 'Uma ordem sem validade' : "$n ordens sem validade", 'Informe se continuam valendo', 'ordens', 'relogio');
  // 1) o plano de venda ou de compra foi alcançado
  foreach ($regras as $t => $r) {
    $p = $cot[$t]['preco'] ?? null; if (!$p) continue;
    if (isset($pos[$t])) {
      if (!empty($r['limite']) && $p <= $r['limite']) $add('ruim', $t, $nm($t) . ' caiu ao limite de saída', 'Agora ' . pi_brl($p) . ', limite ' . pi_brl((float)$r['limite']));
      elseif (!empty($r['alvo']) && $p >= $r['alvo']) $add('bom', $t, $nm($t) . ' chegou ao alvo de venda', 'Agora ' . pi_brl($p) . ', alvo ' . pi_brl((float)$r['alvo']));
      if (!empty($r['prazo']) && $hoje >= $r['prazo']) $add('aviso', $t, $nm($t) . ': prazo vencido', 'O plano era vender até ' . date('d/m', strtotime($r['prazo'])));
    }
    if (!empty($r['compra']) && $p <= $r['compra']) $add('bom', $t, $nm($t) . ' no seu preço de compra', 'Agora ' . pi_brl($p) . ', você queria até ' . pi_brl((float)$r['compra']));
  }
  // 2) dinheiro
  if (pi_caixa() < 0) $add('ruim', null, 'Saldo negativo no painel', 'Faltam ' . pi_brl(-pi_caixa()) . '. Confira o aporte antes da liquidação', 'saldo', 'saldo');
  // 3) movimento forte no dia, no que você tem ou quer comprar
  $meus = array_unique(array_merge(array_keys($pos), array_column($ordens, 'ticker')));
  foreach ($meus as $t) { $d = $cot[$t]['dia'] ?? null; if ($mov > 0 && $d !== null && abs($d) >= $mov) $add($d > 0 ? 'bom' : 'ruim', $t, $nm($t) . ($d > 0 ? ' sobe ' : ' cai ') . number_format(abs($d), 1, ',', '.') . '% no dia', $t . ' a ' . pi_brl($cot[$t]['preco']), 'empresa', $d > 0 ? 'subiu' : 'caiu'); }
  // 4) ordens a até 2% de executar, da mais perto para a mais longe
  $perto = [];
  foreach ($ordens as $o) {
    $p = $cot[$o['ticker']]['preco'] ?? null; if (!$p || $o['estado'] === 'provavel') continue;
    $falta = ($o['tipo'] === 'C' ? $p - $o['preco'] : $o['preco'] - $p) / $p * 100;
    if ($falta <= 2) $perto[] = [$falta, $o, $p];
  }
  usort($perto, fn($x, $y) => $x[0] <=> $y[0]);
  foreach (array_slice($perto, 0, 3) as [$falta, $o, $p]) {
    $verbo = $o['tipo'] === 'C' ? 'comprar' : 'vender';
    $titulo = $falta < 0.05 ? $nm($o['ticker']) . ' está no preço da sua ordem' : 'Falta ' . number_format($falta, 1, ',', '.') . '% para ' . $verbo . ' ' . $nm($o['ticker']);
    $add('info', $o['ticker'], $titulo, ($o['tipo'] === 'C' ? 'Compra de ' : 'Venda de ') . $o['qtd'] . ' ' . $o['ticker'] . ' a ' . pi_brl((float)$o['preco']) . ', agora ' . pi_brl($p), 'ordens', 'relogio');
  }
  // 5) manchete que merece leitura (triagem por palavras do título)
  $ler = [];
  foreach ($meus as $t) foreach ($noticias['acoes'][$t] ?? [] as $n) if ($n['tom'] === 'atenção' && $n['quando'] >= pi_agora() - 4 * 86400) { $ler[$t] = $n['titulo']; break; }
  if (count($ler) === 1) $add('aviso', array_key_first($ler), $nm(array_key_first($ler)) . ': notícia para ler', reset($ler), 'empresa', 'noticia');
  elseif ($ler) $add('aviso', array_key_first($ler), 'Notícias para ler em ' . count($ler) . ' ações', implode(', ', array_map($nm, array_slice(array_keys($ler), 0, 5))) . (count($ler) > 5 ? ' e outras' : ''), 'oportunidades', 'noticia');
  $reservado = 0.0; foreach ($ordens as $o) if ($o['tipo'] === 'C') $reservado += $o['qtd'] * $o['preco'];
  if ($reservado > max(0, pi_caixa())) $add('aviso', null, 'Faltam ' . pi_brl($reservado - max(0, pi_caixa())) . ' para as ordens', 'O saldo não cobre se todas executarem', 'saldo', 'saldo');
  return $a;
}

// por padrão, o que sai do servidor (celular e e-mail) não leva dados da carteira; o dono liga os detalhes em Ajustes
const PI_AVISO_DISCRETO = 'Há um aviso novo. Abra o painel para ver.';
function pi_com_detalhe(): bool { return pi_get('aviso_detalhe') === '1'; }
function pi_enviar(string $titulo, string $texto): array {
  // o texto é gravado antes do sinal, porque o celular o busca no servidor ao recebê-lo
  pi_sql('INSERT INTO envios (criado,titulo,texto,push,email) VALUES (?,?,?,0,0)', [date('c'), $titulo, $texto]); $id = pi_db()->lastInsertId();
  $push = pi_push_todos(); $email = pi_email_detalhe() ? pi_email(pi_assunto_avisos($titulo, $texto), pi_contexto_avisos($texto)) : pi_email('Aviso do painel', PI_AVISO_DISCRETO);
  pi_sql('UPDATE envios SET push=?, email=? WHERE id=?', [$push, (int)$email, $id]);
  return ['push' => $push, 'email' => $email];
}
// carrega a configuração e a biblioteca de contas da Oficina Política (api/); false se o site não estiver configurado
function pi_op(): bool {
  static $ok = null; if ($ok !== null) return $ok;
  $cfg = dirname(__DIR__) . '/api/config.php'; if (!is_file($cfg)) return $ok = false;
  // config.php define variáveis soltas; aqui elas precisam virar globais para cfg() enxergar
  (static function ($arq) { require $arq; foreach (get_defined_vars() as $k => $v) if ($k !== 'arq') $GLOBALS[$k] = $v; })($cfg);
  require_once dirname(__DIR__) . '/api/_conta.php';
  return $ok = true;
}
// O painel é de uma pessoa só: a conta da OP cujo e-mail CONFIRMADO tem este resumo (sha256).
const PI_DONO = '08570006fb29d7f99a7a417679744ec4a2d053a21ec2b1928b597a44ca960c78';
function pi_e_dono(?array $u): bool { return $u && ($u['canal'] ?? '') === 'email' && hash_equals(PI_DONO, hash('sha256', strtolower(trim((string)($u['contato'] ?? ''))))); }

function pi_email(string $titulo, string $texto): bool {
  $para = pi_get('email'); if ($para === '') return false;
  if (isset($GLOBALS['PI_EMAIL_TESTE'])) return $GLOBALS['PI_EMAIL_TESTE']($para, $titulo, $texto);
  if (!pi_op()) return false;
  return pi_manda($para, $titulo, $texto . "\n\nPainel: https://oficinapolitica.com.br/investimentos/\nCotações gratuitas, com atraso. Confira na corretora antes de negociar.");
}
// usa a caixa de envio da hospedagem, mas assina como o painel (página pessoal, sem a identidade do site)
function pi_manda(string $para, string $titulo, string $texto): bool {
  $c = cfg('CONTA', []); $de = $c['email_de'] ?? 'contato@oficinapolitica.com.br';
  if (!filter_var($de, FILTER_VALIDATE_EMAIL) || !filter_var($para, FILTER_VALIDATE_EMAIL)) return false;
  if (!empty($c['teste'])) return true;
  $limite = 'pi-' . bin2hex(random_bytes(16));
  $texto = pi_email_multipart($limite, $texto, pi_email_html($titulo, $texto));
  $h = 'From: ' . mb_encode_mimeheader('Minhas ações', 'UTF-8', 'B') . " <$de>\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$limite\"\r\nX-Auto-Response-Suppress: All\r\n";
  $assunto = mb_encode_mimeheader($titulo, 'UTF-8', 'B', "\r\n"); $sm = $c['smtp'] ?? [];
  if (!empty($sm['host']) && !empty($sm['user']) && !empty($sm['pass'])) return smtp_envia($sm, $de, $para, $assunto, $h, $texto);
  return @mail($para, $assunto, $texto, $h, '-f' . $de);
}

// ---------- notificação no celular (Web Push com VAPID, sem corpo) ----------
function pi_b64(string $b): string { return rtrim(strtr(base64_encode($b), '+/', '-_'), '='); }
function pi_vapid(): array {
  $pem = pi_get('vapid_pem'); $pub = pi_get('vapid_pub');
  if ($pem === '' || $pub === '') {
    $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$k || !openssl_pkey_export($k, $pem)) { error_log('painel: não foi possível gerar a chave de notificação'); return ['', '']; }
    $d = openssl_pkey_get_details($k)['ec'];
    $pub = pi_b64("\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT));
    pi_set('vapid_pem', $pem); pi_set('vapid_pub', $pub);
  }
  return [$pem, $pub];
}
// só serviços de push conhecidos (impede que o servidor seja usado para chamar outros endereços)
function pi_endpoint_ok(string $url): bool {
  $p = parse_url($url); if (($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['port']) || strlen($url) > 800) return false;
  return (bool)preg_match('/(^|\.)(fcm\.googleapis\.com|push\.apple\.com|push\.services\.mozilla\.com|notify\.windows\.com)$/', $p['host'] ?? '');
}
function pi_jwt(string $endpoint, string $pem): string {
  $p = parse_url($endpoint);
  $msg = pi_b64(json_encode(['typ' => 'JWT', 'alg' => 'ES256'])) . '.' . pi_b64(json_encode(['aud' => $p['scheme'] . '://' . $p['host'], 'exp' => time() + 43200, 'sub' => 'mailto:contato@oficinapolitica.com.br'], JSON_UNESCAPED_SLASHES));
  openssl_sign($msg, $der, $pem, OPENSSL_ALGO_SHA256);
  // assinatura DER -> r||s (64 bytes)
  $i = (ord($der[1]) & 0x80) ? 2 + (ord($der[1]) & 0x7f) : 2; $raw = '';
  for ($n = 0; $n < 2; $n++) { $len = ord($der[$i + 1]); $v = ltrim(substr($der, $i + 2, $len), "\0"); $raw .= str_pad($v, 32, "\0", STR_PAD_LEFT); $i += 2 + $len; }
  return $msg . '.' . pi_b64($raw);
}
function pi_push_todos(): int {
  [$pem, $pub] = pi_vapid(); $ok = 0; if ($pub === '') return 0;
  foreach (pi_sql('SELECT endpoint FROM subs')->fetchAll() as $s) {
    $url = $s['endpoint']; if (!pi_endpoint_ok($url)) continue;
    if (isset($GLOBALS['PI_PUSH_TESTE'])) { $cod = $GLOBALS['PI_PUSH_TESTE']($url, pi_jwt($url, $pem), $pub); }
    else {
      $h = curl_init($url);
      curl_setopt_array($h, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['TTL: 43200', 'Urgency: high', 'Content-Length: 0', 'Authorization: vapid t=' . pi_jwt($url, $pem) . ', k=' . $pub]]);
      curl_exec($h); $cod = (int)curl_getinfo($h, CURLINFO_HTTP_CODE); curl_close($h);
    }
    if ($cod >= 200 && $cod < 300) $ok++;
    elseif ($cod === 404 || $cod === 410) pi_sql('DELETE FROM subs WHERE endpoint=?', [$url]);
    else error_log("painel: push respondeu $cod");
  }
  return $ok;
}
