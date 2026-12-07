<?php
// Livro-caixa em centavos, carteiras e medidas de rendimento. Nenhum dado pessoal neste arquivo.
// O livro só cresce: erro se corrige com estorno. Cada evento fecha (débitos = créditos).
// Contas: caixa, acoes (com quantidade), taxas, proventos e, de fora para dentro, aporte, ajuste, abertura, externo.
declare(strict_types=1);

const PI_CARTEIRAS = ['A' => 'Consultiva', 'B' => 'Automática controlada', 'C' => 'Automática adaptativa', 'S' => 'Sombra (virtual)'];
const PI_REAIS = ['A', 'B', 'C'];                    // S é virtual: nunca entra em soma de dinheiro
const PI_CONTAS_FORA = ['aporte', 'ajuste', 'abertura', 'externo'];   // dinheiro ou ações que entraram ou saíram da carteira
const PI_AMOSTRA_MINIMA = 60;                        // pregões para Sharpe, Sortino e beta

function pi_centavos(float $v): int { return (int)round($v * 100); }

// $linhas: [conta, ação, quantidade, centavos]; positivo é débito, negativo é crédito
function pi_lanca_em(PDO $db, string $carteira, string $evento, array $linhas, string $efetivo, string $origem, int $agora): void {
  if (!in_array($carteira, PI_REAIS, true)) throw new RuntimeException('carteira sem livro-caixa');
  if (array_sum(array_column($linhas, 3)) !== 0) throw new RuntimeException("o lançamento $evento não fecha");
  $s = $db->prepare('INSERT INTO ledger_entries (portfolio_id,event_id,seq,account,ticker,quantity,debit_minor,credit_minor,booked_at,effective_at,source) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
  foreach (array_values($linhas) as $i => [$conta, $t, $q, $v]) $s->execute([$carteira, $evento, $i, $conta, $t, $q, max(0, $v), max(0, -$v), $agora, $efetivo, $origem]);
}
function pi_lanca(string $evento, array $linhas, string $origem, ?string $efetivo = null, string $carteira = 'A'): void {
  pi_atomico(fn() => pi_lanca_em(pi_db(), $carteira, $evento, $linhas, $efetivo ?: pi_hoje(), $origem, pi_agora()));
}
function pi_evento(string $prefixo): string { return $prefixo . ':' . bin2hex(random_bytes(8)); }

// linhas de um lançamento da tabela ops: C compra, V venda, D provento, A ajuste de quantidade (desdobramento, grupamento, bonificação)
function pi_linhas_op(array $o, bool $mexeCaixa): array {
  $t = $o['ticker']; $q = (int)$o['qtd']; $taxas = pi_centavos((float)$o['taxas']); $contra = $mexeCaixa ? 'caixa' : 'externo';
  if ($o['tipo'] === 'A') { if (($o['origem'] ?? '') === 'conciliacao_print') { $v = pi_centavos((float)$o['preco']); return [['acoes',$t,$q,$v],['externo',null,0,-$v]]; } return [['acoes', $t, $q, 0]]; }
  if ($o['tipo'] === 'D') { $v = pi_centavos((float)$o['preco']); return [[$contra, null, 0, $v], ['proventos', $t, 0, -$v]]; }
  $bruto = pi_centavos($q * (float)$o['preco']); $compra = $o['tipo'] === 'C';
  $linhas = [['acoes', $t, $compra ? $q : -$q, $compra ? $bruto : -$bruto]];
  if ($taxas) $linhas[] = ['taxas', $t, 0, $taxas];
  $linhas[] = [$contra, null, 0, $compra ? -($bruto + $taxas) : $bruto - $taxas];
  return $linhas;
}
// desfaz um evento lançando o contrário; não faz nada se ele não existir
function pi_estorna_livro(string $evento, string $origem = 'estorno'): void {
  $l = pi_sql('SELECT * FROM ledger_entries WHERE event_id=? ORDER BY portfolio_id, seq', [$evento])->fetchAll();
  if (!$l) return;
  pi_lanca("estorno:$evento", array_map(fn($x) => [$x['account'], $x['ticker'], -(int)$x['quantity'], (int)$x['credit_minor'] - (int)$x['debit_minor']], $l), $origem, null, $l[0]['portfolio_id']);
}

function pi_saldo_centavos(string $conta = 'caixa', string $carteira = 'A'): int {
  return (int)pi_sql('SELECT COALESCE(SUM(debit_minor - credit_minor),0) FROM ledger_entries WHERE portfolio_id=? AND account=?', [$carteira, $conta])->fetchColumn();
}
function pi_caixa(string $carteira = 'A'): float { return pi_saldo_centavos('caixa', $carteira) / 100; }
function pi_qtd_livro(string $carteira = 'A'): array {
  $out = [];
  foreach (pi_sql("SELECT ticker, SUM(quantity) q FROM ledger_entries WHERE portfolio_id=? AND account='acoes' GROUP BY ticker HAVING SUM(quantity) <> 0 ORDER BY ticker", [$carteira]) as $r) $out[$r['ticker']] = (int)$r['q'];
  return $out;
}
// corrige o saldo para um valor informado (entra como ajuste, e conta como dinheiro de fora no rendimento)
function pi_define_caixa(float $novo, string $origem, string $carteira = 'A'): void {
  $d = pi_centavos($novo) - pi_saldo_centavos('caixa', $carteira);
  if ($d) pi_lanca(pi_evento('ajuste'), [['caixa', null, 0, $d], ['ajuste', null, 0, -$d]], $origem, null, $carteira);
}
// aporte (valor positivo) ou retirada (negativo)
function pi_aporte(float $valor, string $carteira = 'A'): ?string {
  return pi_atomico(function () use ($valor, $carteira) {
    $v = pi_centavos($valor);
    if (!$v) return 'Valor inválido.';
    if ($v < 0 && pi_saldo_centavos('caixa', $carteira) + $v < 0) return 'A retirada é maior que o saldo registrado.';
    pi_lanca(pi_evento($v > 0 ? 'aporte' : 'retirada'), [['caixa', null, 0, $v], ['aporte', null, 0, -$v]], 'dono', null, $carteira);
    pi_audita('dono', $v > 0 ? 'aporte' : 'retirada', ['carteira' => $carteira, 'centavos' => $v, 'saldo' => pi_caixa($carteira)]);
    return null;
  });
}

// Livro x lançamentos: devolve a lista de problemas (vazia: confere)
function pi_confere_livro(): array {
  $p = [];
  foreach (pi_sql('SELECT portfolio_id c, event_id e FROM ledger_entries GROUP BY portfolio_id, event_id HAVING SUM(debit_minor) <> SUM(credit_minor)') as $r) $p[] = "evento {$r['e']} da carteira {$r['c']} não fecha";
  foreach (pi_sql("SELECT id, estornado_em, portfolio_id FROM ops ORDER BY id")->fetchAll() as $o) {
    $tem = fn(string $e) => (bool)pi_sql('SELECT 1 FROM ledger_entries WHERE event_id=? LIMIT 1', [$e])->fetchColumn();
    if (!$o['estornado_em'] && (!$tem("op:{$o['id']}") || $tem("estorno:op:{$o['id']}"))) $p[] = "lançamento {$o['id']} sem registro correto no livro";
    if ($o['estornado_em'] && $tem("op:{$o['id']}") && !$tem("estorno:op:{$o['id']}")) $p[] = "estorno do lançamento {$o['id']} não está no livro";
  }
  $livro = pi_qtd_livro(); $ops = array_map(fn($x) => (int)$x['qtd'], pi_carteira()['posicoes']);
  foreach (array_keys($livro + $ops) as $t) if (($livro[$t] ?? 0) !== ($ops[$t] ?? 0)) $p[] = "$t: o livro tem " . ($livro[$t] ?? 0) . ' e os lançamentos somam ' . ($ops[$t] ?? 0);
  return $p;
}

// ---------- alocação entre carteiras ----------
// Regra do plano: o total T se divide em A, B (definida pelo dono) e C, que é 20% de B somados a ela; A fica com mais da metade.
function pi_valida_alocacao(int $total, int $b): array {
  if ($total < 0 || $b < 0) return ['ok' => false, 'motivo' => 'valores negativos'];
  $c = intdiv($b * 20, 100); $a = $total - $b - $c;
  if ($a < 0) return ['ok' => false, 'motivo' => 'B e C passam do total'];
  if ($total > 0 && $a * 2 <= $total) return ['ok' => false, 'motivo' => 'a carteira consultiva precisa ficar com mais da metade'];
  return ['ok' => true, 'A' => $a, 'B' => $b, 'C' => $c];
}
// Passar dinheiro de A para B ou C exige carteira habilitada e alocação aprovada pelo dono. Hoje as duas estão desligadas.
function pi_transfere(string $para, int $centavos, string $ator): ?string {
  return pi_atomico(function () use ($para, $centavos, $ator) {
    $nega = function (string $m) use ($para, $centavos, $ator) { pi_audita($ator, 'transferencia_negada', ['para' => $para, 'centavos' => $centavos, 'motivo' => $m]); return $m; };
    if ($ator !== 'dono') return $nega('só o dono transfere dinheiro entre carteiras');
    if (!in_array($para, ['B', 'C'], true) || $centavos <= 0) return $nega('transferência inválida');
    if (!(int)pi_sql('SELECT enabled FROM portfolios WHERE id=?', [$para])->fetchColumn()) return $nega("a carteira $para está desligada");
    $teto = (int)pi_sql('SELECT amount_minor FROM capital_allocations WHERE portfolio_id=? ORDER BY id DESC LIMIT 1', [$para])->fetchColumn();
    if (pi_saldo_centavos('caixa', $para) + $centavos > $teto) return $nega('passa da alocação aprovada');
    if (pi_saldo_centavos() - pi_centavos(pi_reservado()) < $centavos) return $nega('não há saldo livre na carteira A');
    $e = pi_evento('transferencia');
    pi_lanca("$e:sai", [['aporte', null, 0, $centavos], ['caixa', null, 0, -$centavos]], 'transferencia', null, 'A');
    pi_lanca("$e:entra", [['caixa', null, 0, $centavos], ['aporte', null, 0, -$centavos]], 'transferencia', null, $para);
    pi_audita('dono', 'transferencia', ['para' => $para, 'centavos' => $centavos]);
    return null;
  });
}

// dias úteis para trás (sem considerar feriados)
function pi_dias_uteis_atras(int $n): string {
  $d = pi_agora(); for ($i = 0; $i < $n;) { $d -= 86400; if ((int)date('N', $d) <= 5) $i++; } return date('Y-m-d', $d);
}
// quanto do saldo ainda vai entrar ou sair pela liquidação em dois pregões (D+2)
function pi_a_liquidar(string $carteira = 'A'): int {
  return (int)pi_sql("SELECT COALESCE(SUM(l.debit_minor - l.credit_minor),0) FROM ledger_entries l JOIN ops o ON l.event_id='op:'||o.id
    WHERE l.portfolio_id=? AND l.account='caixa' AND o.tipo IN ('C','V') AND o.estornado_em IS NULL AND o.data > ?", [$carteira, pi_dias_uteis_atras(2)])->fetchColumn();
}

// ---------- foto diária e rendimento ----------
function pi_grava_nav(string $data, int $nav, string $carteira = 'A'): void {
  pi_sql('INSERT INTO daily_nav (portfolio_id,date,nav_minor,quality,recorded_at) VALUES (?,?,?,\'ok\',?) ON CONFLICT(portfolio_id,date) DO UPDATE SET nav_minor=excluded.nav_minor, quality=excluded.quality, recorded_at=excluded.recorded_at', [$carteira, $data, $nav, pi_agora()]);
}
// fotos com o dinheiro que entrou ou saiu desde a foto anterior. As fotos antigas (sem esse registro) ficam de fora.
function pi_serie_nav(string $carteira = 'A'): array {
  $out = []; $antes = null;
  $contas = "'" . implode("','", PI_CONTAS_FORA) . "'";
  foreach (pi_sql("SELECT * FROM daily_nav WHERE portfolio_id=? AND quality='ok' ORDER BY date", [$carteira])->fetchAll() as $r) {
    $fluxo = $antes === null ? 0 : -(int)pi_sql("SELECT COALESCE(SUM(debit_minor - credit_minor),0) FROM ledger_entries WHERE portfolio_id=? AND account IN ($contas) AND booked_at > ? AND booked_at <= ?", [$carteira, $antes, $r['recorded_at']])->fetchColumn();
    $out[] = ['data' => $r['date'], 'nav' => (int)$r['nav_minor'], 'fluxo' => $fluxo];
    $antes = (int)$r['recorded_at'];
  }
  return $out;
}
// retorno por intervalo, descontando o dinheiro que entrou (conta no começo) ou saiu (conta no fim)
function pi_retornos(array $serie): array {
  $r = [];
  for ($i = 1; $i < count($serie); $i++) {
    $base = $serie[$i - 1]['nav'] + max(0, $serie[$i]['fluxo']);
    if ($base <= 0) continue;
    $r[$serie[$i]['data']] = ($serie[$i]['nav'] - $serie[$i - 1]['nav'] - $serie[$i]['fluxo']) / $base;
  }
  return $r;
}
// retorno ponderado pelo dinheiro no período (taxa interna de retorno), ou null se não houver como calcular
function pi_mwr(array $serie): ?float {
  if (count($serie) < 2 || $serie[0]['nav'] <= 0) return null;
  $t0 = strtotime($serie[0]['data']); $n = count($serie) - 1; $dias = (strtotime($serie[$n]['data']) - $t0) / 86400;
  if ($dias <= 0) return null;
  // taxa r do período inteiro: valor inicial e aportes crescem até o fim e igualam o valor final
  $f = function (float $r) use ($serie, $t0, $dias, $n): float {
    $v = $serie[0]['nav'] * (1 + $r);
    for ($i = 1; $i <= $n; $i++) if ($serie[$i]['fluxo']) $v += $serie[$i]['fluxo'] * pow(1 + $r, max(0, 1 - (strtotime($serie[$i]['data']) - $t0) / 86400 / $dias));
    return $v - $serie[$n]['nav'];
  };
  $lo = -0.9999; $hi = 10.0;
  if ($f($lo) * $f($hi) > 0) return null;
  for ($i = 0; $i < 200; $i++) { $m = ($lo + $hi) / 2; if ($f($lo) * $f($m) <= 0) $hi = $m; else $lo = $m; }
  return ($lo + $hi) / 2;
}
// $cdi: [data => taxa do dia]; $ibov: [data => fechamento]
function pi_medidas(array $serie, array $cdi = [], array $ibov = []): array {
  $r = pi_retornos($serie); $n = count($r);
  $m = ['inicio' => $serie[0]['data'] ?? null, 'fim' => $serie ? $serie[count($serie) - 1]['data'] : null, 'pregoes' => $n, 'amostra_pequena' => $n < PI_AMOSTRA_MINIMA,
    'twr' => null, 'mwr' => pi_mwr($serie), 'queda' => null, 'cdi' => null, 'ibov' => null, 'sharpe' => null, 'sortino' => null, 'beta' => null];
  if (!$n) return $m;
  $idx = 1.0; $pico = 1.0; $queda = 0.0;
  foreach ($r as $x) { $idx *= 1 + $x; $pico = max($pico, $idx); $queda = max($queda, 1 - $idx / $pico); }
  $m['twr'] = $idx - 1; $m['queda'] = $queda;
  // CDI e Ibovespa nos mesmos intervalos
  $datas = array_column($serie, 'data'); $cdiInt = [];
  if ($cdi) {
    ksort($cdi); $acum = 1.0;
    for ($i = 1; $i < count($datas); $i++) {
      $f = 1.0; foreach ($cdi as $d => $v) if ($d >= $datas[$i - 1] && $d < $datas[$i]) $f *= 1 + $v;
      $cdiInt[$datas[$i]] = $f - 1; $acum *= $f;
    }
    $m['cdi'] = $acum - 1;
  }
  $fech = function (string $d) use ($ibov): ?float { $v = null; foreach ($ibov as $k => $x) { if ($k > $d) break; $v = $x; } return $v; };
  if ($ibov) { ksort($ibov); $a = $fech($datas[0]); $b = $fech($datas[count($datas) - 1]); if ($a && $b) $m['ibov'] = $b / $a - 1; }
  if ($n < PI_AMOSTRA_MINIMA) return $m;
  $media = fn(array $v) => array_sum($v) / count($v);
  if ($cdiInt) {
    $exc = []; foreach ($r as $d => $x) $exc[] = $x - ($cdiInt[$d] ?? 0);
    $mu = $media($exc);
    $dp = sqrt(array_sum(array_map(fn($x) => ($x - $mu) ** 2, $exc)) / (count($exc) - 1));
    $neg = sqrt(array_sum(array_map(fn($x) => min(0, $x) ** 2, $exc)) / count($exc));
    if ($dp > 1e-12) $m['sharpe'] = $mu / $dp * sqrt(252);
    if ($neg > 1e-12) $m['sortino'] = $mu / $neg * sqrt(252);
  }
  if ($ibov) {
    $x = []; $y = [];
    for ($i = 1; $i < count($datas); $i++) { $a = $fech($datas[$i - 1]); $b = $fech($datas[$i]); if ($a && $b && isset($r[$datas[$i]])) { $x[] = $b / $a - 1; $y[] = $r[$datas[$i]]; } }
    if (count($x) >= PI_AMOSTRA_MINIMA) {
      $mx = $media($x); $my = $media($y); $cov = 0.0; $var = 0.0;
      foreach ($x as $i => $v) { $cov += ($v - $mx) * ($y[$i] - $my); $var += ($v - $mx) ** 2; }
      if ($var > 1e-12) $m['beta'] = $cov / $var;
    }
  }
  return $m;
}
// giro e custos desde uma data: quanto se negociou em relação ao patrimônio médio
function pi_giro_custos(array $serie, string $carteira = 'A'): array {
  if (!$serie) return ['giro' => null, 'taxas' => 0.0, 'proventos' => 0.0];
  $de = $serie[0]['data']; $medio = array_sum(array_column($serie, 'nav')) / count($serie);
  $neg = (float)pi_sql("SELECT COALESCE(SUM(qtd*preco),0) FROM ops_validas WHERE tipo IN ('C','V') AND portfolio_id=? AND data > ?", [$carteira, $de])->fetchColumn() * 100;
  $taxas = (float)pi_sql("SELECT COALESCE(SUM(taxas),0) FROM ops_validas WHERE portfolio_id=? AND data > ?", [$carteira, $de])->fetchColumn();
  $prov = (float)pi_sql("SELECT COALESCE(SUM(preco),0) FROM ops_validas WHERE tipo='D' AND portfolio_id=? AND data > ?", [$carteira, $de])->fetchColumn();
  return ['giro' => $medio > 0 ? $neg / 2 / $medio : null, 'taxas' => $taxas, 'proventos' => $prov];
}
