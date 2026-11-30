<?php
// Peças da versão de computador: menu lateral, índices, tabelas e o valor das ações atuais no tempo.
declare(strict_types=1);

// preço de índices e de ações: os índices não levam o sufixo da bolsa brasileira
const PI_INDICES = ['^BVSP' => ['Ibovespa', 0, ''], 'BRL=X' => ['Dólar', 3, 'R$ '], 'BZ=F' => ['Petróleo Brent', 2, 'US$ '], '^GSPC' => ['S&P 500', 0, '']];

function pi_indices_mercado(): array {
  $q = pi_serie(array_keys(PI_INDICES), '1mo', '1d', 600, 'indices')['quotes']; $out = [];
  foreach (PI_INDICES as $s => [$nome, $casas, $pre]) {
    $x = $q[$s] ?? null; if (!$x) continue;
    $dia = date('Y-m-d', $x['time'] ?: time()); $v = []; $ant = null;
    foreach ($x['points'] as [$ts, $p]) { $v[] = $p; if (date('Y-m-d', $ts) < $dia) $ant = $p; }
    if ($v) $v[count($v) - 1] = $x['price'];
    $out[] = ['nome' => $nome, 'valor' => $pre . number_format($x['price'], $casas, ',', '.'), 'dia' => $ant ? ($x['price'] / $ant - 1) * 100 : null, 'serie' => $v];
  }
  return $out;
}
function pi_linhazinha(array $v): string {
  if (count($v) < 2) return '';
  $lo = min($v); $hi = max($v); $alc = ($hi - $lo) ?: 1; $n = count($v) - 1; $p = [];
  foreach ($v as $i => $x) $p[] = round($i / $n * 100, 1) . ',' . round(2 + ($hi - $x) / $alc * 28, 1);
  return '<svg class="mini-g ' . (end($v) >= $v[0] ? 'sobe' : 'cai') . '" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true"><polyline points="' . implode(' ', $p) . '"/></svg>';
}

// quanto as ações que estão na carteira hoje (com a quantidade de hoje) valiam em cada data
function pi_curva_carteira(array $posicoes, array $ano, array $cot): array {
  if (!$posicoes) return [];
  $mapa = []; $datas = [];
  foreach ($posicoes as $t => $p) {
    $m = []; foreach ($ano[$t]['points'] ?? [] as [$ts, $v]) { $d = date('Y-m-d', $ts); $m[$d] = $v; $datas[$d] = $ts; }
    if (!$m) return [];
    if (!empty($cot[$t]['preco'])) $m[array_key_last($m)] = $cot[$t]['preco'];
    $mapa[$t] = $m;
  }
  ksort($datas); $ult = []; $out = [];
  foreach ($datas as $d => $ts) {
    $s = 0.0;
    foreach ($posicoes as $t => $p) { if (isset($mapa[$t][$d])) $ult[$t] = $mapa[$t][$d]; if (!isset($ult[$t])) continue 2; $s += $p['qtd'] * $ult[$t]; }
    $out[] = [$ts, round($s, 2)];
  }
  return $out;
}
function pi_grafico_carteira(array $curva, string $chave): string {
  if (count($curva) < 2) return '<p class="vazio">O gráfico aparece quando houver ações na carteira.</p>';
  $itens = [];
  foreach (['1m' => ['1M', 22], '3m' => ['3M', 64], '6m' => ['6M', 127], '1a' => ['1A', 260]] as $k => [$rot, $n]) {
    $l = array_slice($curva, -$n); $v = array_column($l, 1); $var = $v[0] > 0 ? (end($v) / $v[0] - 1) * 100 : 0.0;
    $itens[$k] = [$rot, grafico(array_column($l, 0), $v, [], ['titulo' => 'Suas ações de hoje, a preços de cada data (R$)', 'alt' => 236,
      'modo' => $k === '1a' ? 'mes' : 'dia', 'tom' => $var >= 0 ? 'sobe' : 'cai', 'nota' => [$var, var_pct($var) . ' no período']])];
  }
  return periodos($chave, $itens, '3m');
}

// célula com logo, nome e código (leva à página da empresa)
function pi_celula(string $t, string $sub = '', bool $preguica = false): string {
  return '<a class="ativo" href="' . link_empresa($t) . '">' . selo_acao($t, 'peq', $preguica) . '<span><b>' . e(pi_nome($t)) . '</b><small>' . e($sub ?: $t) . '</small></span></a>';
}
function pi_cel_var(?float $v): string { return '<td class="' . cor($v) . '">' . var_pct($v) . '</td>'; }

function pi_tabela_posicoes(array $valores, array $cart, array $cot, array $curtas, array $regras, float $pat, callable $periodos): string {
  $h = '<table class="tabela"><thead><tr><th>Empresa</th><th>Cotação</th><th>Dia</th><th class="larga">Último pregão</th><th>Qtd.</th><th class="larga">Preço médio</th><th>Valor</th><th>Resultado</th><th>%</th><th class="larga">Peso</th></tr></thead><tbody>';
  foreach ($valores as $t => $val) {
    $p = $cart['posicoes'][$t]; $q = $cot[$t] ?? null; $g = $q ? $val - $p['custo'] : null; $gp = $q ? ($val / $p['custo'] - 1) * 100 : null;
    $h .= '<tr><td>' . pi_celula($t) . '</td><td>' . ($q ? pi_brl($q['preco']) : '—') . '</td>' . pi_cel_var($q['dia'] ?? null)
      . '<td class="larga mini">' . pi_mini($curtas[$t] ?? [], $periodos($t)['hoje'][1]) . '</td><td>' . (int)$p['qtd'] . '</td><td class="larga">' . pi_brl($p['custo'] / $p['qtd']) . '</td><td><b>' . pi_brl($val) . '</b></td>'
      . '<td class="' . cor($g) . '">' . ($g === null ? '—' : var_brl($g)) . '</td>' . pi_cel_var($gp) . '<td class="larga">' . ($pat > 0 ? round(100 * $val / $pat) . '%' : '—') . '</td></tr>';
  }
  return $h . '</tbody></table>';
}

// ordens em tabela; $volta '' = sem o botão de cancelar
function pi_tabela_ordens(array $lista, array $cot, string $volta = '', bool $curta = false, array $regras = [], ?callable $referencia = null): string {
  $h = '<table class="tabela"><thead><tr><th>Empresa</th><th>Ordem</th>' . ($curta ? '' : '<th>Qtd.</th>') . '<th>' . ($curta ? 'Preço da ordem' : 'Preço da ordem e alvo') . '</th><th>Agora</th><th>Falta</th><th class="larga col-regua"></th><th>Total</th>' . ($volta !== '' ? '<th></th>' : '') . '</tr></thead><tbody>';
  foreach ($lista as $o) {
    $preco = $cot[$o['ticker']]['preco'] ?? null; $compra = $o['tipo'] === 'C'; $f = falta_ordem($o, $preco);
    $ref = $compra && !$curta && $referencia ? $referencia($o['ticker'], (float)$o['preco']) : null;
    $h .= '<tr><td>' . pi_celula($o['ticker']) . '</td><td><span class="selo ' . ($compra ? 'compra' : 'venda') . '">' . ($compra ? 'Compra' : 'Venda') . ($curta ? ' de ' . (int)$o['qtd'] : '') . '</span> ' . selo_ordem($o) . ($curta ? '' : '<small class="fraco bloco">' . validade_texto($o) . '</small>') . '</td>' . ($curta ? '' : '<td>' . (int)$o['qtd'] . '</td>') . '<td' . ($curta ? '' : ' class="col-alvo"') . '>' . pi_brl((float)$o['preco']) . ($curta || !$compra ? '' : ($ref && empty($regras[$o['ticker']]['alvo']) ? '' : '<span class="bloco">' . pi_alvo_compra($o, $regras) . '</span>') . ($ref ? pi_ref_compra($ref, $o['ticker'], $regras, $volta, 'metas-' . (int)$o['id']) : '') . ($volta !== '' ? pi_form_alvo($o['ticker'], $regras, $volta) : '')) . '</td><td>' . ($preco ? pi_brl((float)$preco) : '—') . '</td>'
      . '<td><b>' . ($f === null ? '—' : ($f <= 0 ? 'No preço' : number_format($f, 1, ',', '.') . '%')) . '</b></td><td class="larga col-regua">' . regua_ordem($f) . '</td><td>' . pi_brl($o['qtd'] * $o['preco']) . '</td>';
    if ($volta !== '') $h .= '<td class="col-acoes">' . pi_form_executou($o, $volta, true) . form('del_ordem', $volta) . oculto('id', (int)$o['id']) . oculto('ticker', $o['ticker']) . oculto('v', 'ordens') . '<button class="link">Cancelar</button></form></td>';
    $h .= '</tr>';
  }
  return $h . '</tbody></table>';
}
