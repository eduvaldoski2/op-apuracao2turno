<?php
// Contrato de corretora e duas implementações de mentira: a simulada (paper) e a que falha de propósito (testes).
// Não existe corretora real neste código. Dinheiro em centavos.
declare(strict_types=1);

class PiTimeout extends RuntimeException {}   // não se sabe se a corretora recebeu
class PiForaDoAr extends RuntimeException {}  // nada foi enviado

interface PiCorretora {
  public function ambiente(): string;
  public function capabilities(): array;
  public function health(): bool;
  public function market_clock(): array;
  public function get_account(): array;
  public function get_positions(): array;
  public function get_orders(): array;
  public function get_fills(): array;
  public function submit(array $ordem): array;               // ordem: client_order_id, instrument_id, side, quantity, limit_minor, time_in_force
  public function cancel(string $clientId): array;
  public function query_by_client_id(string $clientId): ?array;
  public function subscribe_events(int $desde): array;       // eventos com sequência maior que $desde
}

// Corretora simulada, com registro próprio (como se fosse um sistema de fora). Executa contra barras de preço posteriores ao envio.
class PiCorretoraSimulada implements PiCorretora {
  protected PDO $db;
  public function __construct(string $arquivo, protected string $conta = 'SIM', protected float $custoLado = 0.001, protected ?int $relogio = null) {
    $this->db = new PDO('sqlite:' . $arquivo, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $this->db->exec('PRAGMA busy_timeout=5000');
    $this->db->exec('CREATE TABLE IF NOT EXISTS ordens (client_order_id TEXT PRIMARY KEY, broker_order_id TEXT, conta TEXT, instrument_id TEXT, side TEXT, quantity INTEGER, limit_minor INTEGER, filled INTEGER DEFAULT 0, status TEXT, enviado INTEGER, ultima_barra INTEGER DEFAULT 0)');
    if (!in_array('ultima_barra', array_column($this->db->query('PRAGMA table_info(ordens)')->fetchAll(), 'name'), true)) $this->db->exec('ALTER TABLE ordens ADD COLUMN ultima_barra INTEGER DEFAULT 0');
    $this->db->exec('CREATE TABLE IF NOT EXISTS eventos (seq INTEGER PRIMARY KEY AUTOINCREMENT, conta TEXT, corpo TEXT)');
    $this->db->exec('CREATE TABLE IF NOT EXISTS contas (conta TEXT PRIMARY KEY, caixa INTEGER)');
    $this->db->prepare('INSERT OR IGNORE INTO contas VALUES (?,0)')->execute([$conta]);
  }
  public function relogio(int $t): void { $this->relogio = $t; }
  protected function agora(): int { return $this->relogio ?? time(); }
  protected function q(string $sql, array $p = []): PDOStatement { $s = $this->db->prepare($sql); $s->execute($p); return $s; }
  protected function evento(array $e): void {
    $this->q('INSERT INTO eventos (conta,corpo) VALUES (?,?)', [$this->conta, '{}']); $seq = (int)$this->db->lastInsertId();
    $this->q('UPDATE eventos SET corpo=? WHERE seq=?', [json_encode($e + ['event_id' => "{$this->conta}-$seq", 'account' => $this->conta, 'at' => $this->agora(), 'seq' => $seq]), $seq]);
  }
  public function deposita(int $centavos): void { $this->q('UPDATE contas SET caixa=caixa+? WHERE conta=?', [$centavos, $this->conta]); }
  public function ambiente(): string { return 'paper'; }
  public function capabilities(): array { return ['tipos' => ['limitada'], 'validade' => ['DAY'], 'fracionario' => true, 'cancelamento' => true, 'id_do_cliente' => true]; }
  public function health(): bool { return true; }
  public function market_clock(): array { return ['agora' => $this->agora()]; }
  public function get_account(): array { return ['conta' => $this->conta, 'caixa' => (int)$this->q('SELECT caixa FROM contas WHERE conta=?', [$this->conta])->fetchColumn()]; }
  public function get_positions(): array {
    $p = []; foreach ($this->q("SELECT instrument_id t, SUM(CASE side WHEN 'buy' THEN filled ELSE -filled END) q FROM ordens WHERE conta=? GROUP BY instrument_id", [$this->conta]) as $r) if ((int)$r['q']) $p[$r['t']] = (int)$r['q'];
    return $p;
  }
  public function get_orders(): array { return $this->q('SELECT * FROM ordens WHERE conta=?', [$this->conta])->fetchAll(); }
  public function get_fills(): array {
    $f = []; foreach ($this->subscribe_events(0) as $e) if ($e['tipo'] === 'execucao') $f[$e['exec_id']] = $e;
    return array_values($f);
  }
  public function query_by_client_id(string $clientId): ?array { $o = $this->q('SELECT * FROM ordens WHERE client_order_id=? AND conta=?', [$clientId, $this->conta])->fetch(); return $o ?: null; }
  public function subscribe_events(int $desde): array {
    $l = []; foreach ($this->q('SELECT corpo FROM eventos WHERE conta=? AND seq>? ORDER BY seq', [$this->conta, $desde]) as $r) $l[] = json_decode($r['corpo'], true);
    return $l;
  }
  public function submit(array $o): array {
    // o mesmo identificador do cliente nunca cria uma segunda ordem
    if ($ja = $this->query_by_client_id($o['client_order_id'])) return $ja;
    $bid = 'B-' . substr(hash('sha256', $this->conta . $o['client_order_id']), 0, 12);
    $this->q("INSERT INTO ordens (client_order_id,broker_order_id,conta,instrument_id,side,quantity,limit_minor,status,enviado) VALUES (?,?,?,?,?,?,?,'aberta',?)",
      [$o['client_order_id'], $bid, $this->conta, $o['instrument_id'], $o['side'], (int)$o['quantity'], (int)$o['limit_minor'], $this->agora()]);
    $this->evento(['tipo' => 'aceito', 'client_order_id' => $o['client_order_id'], 'broker_order_id' => $bid]);
    return $this->query_by_client_id($o['client_order_id']);
  }
  public function cancel(string $clientId): array {
    $o = $this->query_by_client_id($clientId);
    if (!$o || $o['status'] !== 'aberta') { if ($o) $this->evento(['tipo' => 'cancel_recusado', 'client_order_id' => $clientId]); return ['ok' => false]; }
    $this->q("UPDATE ordens SET status='cancelada' WHERE client_order_id=?", [$clientId]);
    $this->evento(['tipo' => 'cancelado', 'client_order_id' => $clientId]);
    return ['ok' => true];
  }
  // $barras: [ação => [[hora, abertura, alta, baixa, fechamento, volume?]]]. Só valem barras que começaram depois do envio,
  // e cada barra executa uma vez só por ordem (os ciclos seguintes recebem as mesmas barras de novo).
  public function simula(array $barras, float $parteDoVolume = 0.01): void {
    foreach ($this->q("SELECT * FROM ordens WHERE conta=? AND status='aberta' ORDER BY enviado", [$this->conta])->fetchAll() as $o) {
      foreach ($barras[$o['instrument_id']] ?? [] as $b) {
        [$ts, $ab, $alta, $baixa] = $b; $vol = $b[5] ?? null;
        if ($ts < (int)$o['enviado'] || $ts <= (int)$o['ultima_barra'] || date('Y-m-d', $ts) !== date('Y-m-d', (int)$o['enviado'])) continue;
        $compra = $o['side'] === 'buy'; $lim = (int)$o['limit_minor'];
        if ($compra ? (int)round($baixa * 100) > $lim : (int)round($alta * 100) < $lim) continue;   // preço não chegou
        $resto = (int)$o['quantity'] - (int)$o['filled'];
        $q = $vol === null ? $resto : min($resto, (int)floor($vol * $parteDoVolume)); if ($q < 1) continue;   // sem liquidez
        $preco = $compra ? min((int)round($ab * 100), $lim) : max((int)round($ab * 100), $lim);
        $this->executa($o, $q, $preco, (int)$ts);
        $o = $this->query_by_client_id($o['client_order_id']);
        if ($o['status'] !== 'aberta') break;
      }
    }
  }
  protected function executa(array $o, int $q, int $preco, int $ts): void {
    $total = (int)$o['filled'] + $q; $taxas = (int)ceil($q * $preco * $this->custoLado);
    $this->q('UPDATE ordens SET filled=?, status=?, ultima_barra=? WHERE client_order_id=?', [$total, $total >= (int)$o['quantity'] ? 'executada' : 'aberta', $ts, $o['client_order_id']]);
    $this->q('UPDATE contas SET caixa=caixa+? WHERE conta=?', [($o['side'] === 'buy' ? -1 : 1) * $q * $preco - $taxas, $this->conta]);
    $this->evento(['tipo' => 'execucao', 'client_order_id' => $o['client_order_id'], 'exec_id' => $o['broker_order_id'] . "-$total", 'qty' => $q, 'price_minor' => $preco, 'fees_minor' => $taxas, 'negocio' => $ts]);
  }
  // fim do pregão: o que sobrou de ordens do dia expira
  public function encerra_dia(string $dia): void {
    foreach ($this->q("SELECT * FROM ordens WHERE conta=? AND status='aberta'", [$this->conta])->fetchAll() as $o) {
      if (date('Y-m-d', (int)$o['enviado']) > $dia) continue;
      $this->q("UPDATE ordens SET status='expirada' WHERE client_order_id=?", [$o['client_order_id']]);
      $this->evento(['tipo' => 'expirado', 'client_order_id' => $o['client_order_id']]);
    }
  }
}

// Falhas injetáveis, para os testes. $falha: [submit => timeout_recebeu|timeout_sem_receber|rejeita|fora, duplica => bool, embaralha => bool, fora => bool]
class PiCorretoraFalha extends PiCorretoraSimulada {
  public array $falha = [];
  public int $envios = 0;
  public function health(): bool { return empty($this->falha['fora']); }
  public function submit(array $o): array {
    if (!empty($this->falha['fora'])) throw new PiForaDoAr('fora do ar');
    $this->envios++;
    switch ($this->falha['submit'] ?? '') {
      case 'timeout_recebeu': parent::submit($o); throw new PiTimeout('sem resposta');
      case 'timeout_sem_receber': throw new PiTimeout('sem resposta');
      case 'rejeita': $this->evento(['tipo' => 'rejeitado', 'client_order_id' => $o['client_order_id']]); return ['status' => 'rejeitada'];
    }
    return parent::submit($o);
  }
  public function query_by_client_id(string $clientId): ?array { if (!empty($this->falha['fora'])) throw new PiForaDoAr('fora do ar'); return parent::query_by_client_id($clientId); }
  public function subscribe_events(int $desde): array {
    if (!empty($this->falha['fora'])) throw new PiForaDoAr('fora do ar');
    $l = parent::subscribe_events(!empty($this->falha['duplica']) ? 0 : $desde);
    if (!empty($this->falha['duplica'])) $l = array_merge($l, $l);
    if (!empty($this->falha['embaralha'])) $l = array_reverse($l);
    return $l;
  }
  // injeta um evento qualquer (execução a mais, ordem desconhecida etc.)
  public function injeta(array $e): void { $this->evento($e); }
}
