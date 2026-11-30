<?php
// Empresas: nome, fundamentos (CVM, gerados por scripts/fundamentos_cvm.py), proventos, indicadores e desenhos da página.
declare(strict_types=1);

// ações que representam um pacote de ações da empresa (units)
const PI_UNITS = ['TAEE11' => 3, 'SANB11' => 2, 'ENGI11' => 5, 'BPAC11' => 3, 'KLBN11' => 5, 'SAPR11' => 5, 'IGTI11' => 3];

function pi_fundamentos(): array {
  static $f = null; if ($f !== null) return $f;
  $arq = $GLOBALS['PI_FUND_TESTE'] ?? __DIR__ . '/_fundamentos.json';
  $j = is_file($arq) ? json_decode((string)file_get_contents($arq), true) : null;
  return $f = is_array($j) && !empty($j['empresas']) ? $j : ['gerado' => null, 'empresas' => []];
}
function pi_empresa(string $t): ?array { return pi_fundamentos()['empresas'][$t] ?? null; }

// nome pelo qual a empresa é conhecida; fora da lista, a razão social; sem nada disso, o próprio código
function pi_nome(string $t): string {
  static $u = null; $u ??= pi_universo();
  if (isset($u[$t])) return $u[$t][0];
  foreach ($u as $k => [$n]) if (substr($k, 0, 4) === substr($t, 0, 4)) return $n;
  $r = pi_empresa($t)['razao'] ?? '';
  if ($r !== '') return mb_convert_case(trim(preg_replace('/\s+(S\.?\s?A\.?|S\/A)\.?\s*$/iu', '', $r)), MB_CASE_TITLE, 'UTF-8');
  return $t;
}
function pi_setor(string $t): string {
  static $u = null; $u ??= pi_universo();
  if (isset($u[$t])) return $u[$t][1];
  foreach ($u as $k => $x) if (substr($k, 0, 4) === substr($t, 0, 4)) return $x[1];
  return '';
}

// valores grandes em linguagem de gente
function pi_grande(?float $v): string {
  if ($v === null) return '—';
  $a = abs($v); $s = $v < 0 ? '−' : '';
  if ($a >= 1e12) return $s . 'R$ ' . number_format($a / 1e12, 2, ',', '.') . ' tri';
  if ($a >= 1e9) return $s . 'R$ ' . number_format($a / 1e9, $a >= 1e11 ? 0 : 1, ',', '.') . ' bi';
  if ($a >= 1e6) return $s . 'R$ ' . number_format($a / 1e6, $a >= 1e8 ? 0 : 1, ',', '.') . ' mi';
  return $s . 'R$ ' . number_format($a, 0, ',', '.');
}
function pi_num_br(?float $v, int $casas = 1, string $sufixo = ''): string { return $v === null ? '—' : ($v < -1e-9 ? '−' : '') . number_format(abs($v), $casas, ',', '.') . $sufixo; }

// proventos por ação pagos (Yahoo Finance, evento "dividends"; inclui juros sobre capital próprio)
function pi_dividendos(string $t): ?array {
  if (!preg_match('/^[A-Z][A-Z0-9]{3}\d{1,2}$/', $t)) return null;
  $dir = PI_DADOS . '/div'; if (!is_dir($dir)) @mkdir($dir, 0700, true);
  $arq = "$dir/$t.json"; $old = is_file($arq) ? json_decode((string)file_get_contents($arq), true) : null;
  if (is_array($old) && time() - filemtime($arq) < 43200) return $old;
  $busca = $GLOBALS['PI_DIV_TESTE'] ?? function (string $t): ?string {
    $h = curl_init('https://query1.finance.yahoo.com/v8/finance/chart/' . rawurlencode($t) . '.SA?range=6y&interval=1mo&events=div');
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_USERAGENT => 'Mozilla/5.0']);
    $r = curl_exec($h); $ok = curl_getinfo($h, CURLINFO_HTTP_CODE) === 200; curl_close($h); return $ok ? (string)$r : null;
  };
  $res = json_decode((string)$busca($t), true)['chart']['result'][0] ?? null;
  if (!$res) return is_array($old) ? $old : null;
  $l = [];
  foreach ($res['events']['dividends'] ?? [] as $d) if (!empty($d['amount']) && !empty($d['date'])) $l[] = [(int)$d['date'], (float)$d['amount']];
  usort($l, fn($a, $b) => $a[0] <=> $b[0]);
  file_put_contents($arq, json_encode($l), LOCK_EX); return $l;
}
function pi_div_12m(?array $div): ?float {
  if ($div === null) return null; $lim = pi_agora() - 365 * 86400; $s = 0.0; foreach ($div as [$d, $v]) if ($d >= $lim) $s += $v; return $s;
}

// indicadores calculados com o preço atual; null = não se aplica ou falta o número
function pi_indices(string $t, ?array $e, ?float $preco, ?array $div): array {
  $r = array_fill_keys(['mercado', 'pl', 'pvp', 'evebitda', 'dy', 'roe', 'margem', 'margem_ebitda', 'divida_liquida', 'div_ebitda', 'div_pl', 'ebitda', 'lpa', 'vpa'], null);
  $d12 = pi_div_12m($div);
  if ($preco && $d12 !== null) $r['dy'] = 100 * $d12 / $preco;
  if (!$e) return $r;
  $ttm = $e['ttm'] ?? []; $b = $e['balanco'] ?? []; $a = $e['acoes'] ?? null;
  $lucro = $ttm['lucro_ctrl'] ?? null; $receita = $ttm['receita'] ?? null; $pl = $b['pl'] ?? null;
  $plc = $pl === null ? null : $pl - ($b['minoritarios'] ?? 0);
  $banco = ($ttm['ebit'] ?? null) === null;   // bancos e seguradoras não têm EBIT: dívida e EBITDA não se aplicam
  if (!$banco && ($ttm['da'] ?? null) !== null) $r['ebitda'] = $ttm['ebit'] + $ttm['da'];
  if ($lucro !== null && $plc !== null && $plc > 0) $r['roe'] = 100 * $lucro / $plc;
  if ($lucro !== null && $receita !== null && $receita > 0) $r['margem'] = 100 * $lucro / $receita;
  if ($r['ebitda'] !== null && $receita > 0) $r['margem_ebitda'] = 100 * $r['ebitda'] / $receita;
  if (!$banco && ($b['divida'] ?? null) !== null) {
    $r['divida_liquida'] = $b['divida'] - ($b['caixa'] ?? 0);
    if ($r['ebitda'] !== null && $r['ebitda'] > 0) $r['div_ebitda'] = $r['divida_liquida'] / $r['ebitda'];
    if ($plc !== null && $pl > 0) $r['div_pl'] = $r['divida_liquida'] / $pl;
  }
  $acoes = $a ? $a['total'] - $a['tesouro'] : 0; $k = PI_UNITS[$t] ?? 1;
  if ($preco && $acoes > 0) {
    $r['mercado'] = $preco / $k * $acoes;
    if ($lucro !== null) { $r['lpa'] = $lucro / $acoes * $k; if ($lucro > 0) $r['pl'] = $preco / $r['lpa']; }
    if ($plc !== null) { $r['vpa'] = $plc / $acoes * $k; if ($plc > 0) $r['pvp'] = $preco / $r['vpa']; }
    if ($r['ebitda'] !== null && $r['ebitda'] > 0 && $r['divida_liquida'] !== null) $r['evebitda'] = ($r['mercado'] + $r['divida_liquida'] + ($b['minoritarios'] ?? 0)) / $r['ebitda'];
  }
  return $r;
}

// frases simples sobre os números, sem recomendar compra ou venda
function pi_resumo_empresa(array $e, array $i): array {
  $f = []; $ttm = $e['ttm'] ?? []; $c = $e['comparacao'] ?? null;
  $per = $c && $c['rotulo'] === 'ano' ? 'no último ano fechado' : 'no acumulado do ano';
  if (($ttm['lucro_ctrl'] ?? null) !== null) $f[] = $ttm['lucro_ctrl'] >= 0 ? 'Lucrou ' . pi_grande((float)$ttm['lucro_ctrl']) . ' nos últimos 12 meses.' : 'Teve prejuízo de ' . pi_grande(abs((float)$ttm['lucro_ctrl'])) . ' nos últimos 12 meses.';
  foreach (['receita' => 'A receita', 'lucro_ctrl' => 'O lucro'] as $k => $nome) {
    $x = $c['atual'][$k] ?? null; $y = $c['anterior'][$k] ?? null; if ($x === null || $y === null || $y == 0) continue;
    if ($x < 0 && $y < 0) $f[] = 'Continuou no prejuízo ' . $per . '.';
    elseif ($y < 0) $f[] = 'Saiu do prejuízo para o lucro ' . $per . '.';
    elseif ($x < 0) $f[] = 'Passou do lucro para o prejuízo ' . $per . '.';
    else { $v = ($x / $y - 1) * 100; $f[] = abs($v) < 1 ? "$nome ficou estável $per." : "$nome " . ($v > 0 ? 'cresceu ' : 'caiu ') . number_format(abs($v), 0, ',', '.') . "% $per, na comparação com o mesmo período anterior."; }
  }
  if ($i['div_ebitda'] !== null) $f[] = $i['div_ebitda'] <= 0 ? 'Tem mais dinheiro em caixa do que dívidas financeiras.' : 'A dívida líquida equivale a ' . number_format($i['div_ebitda'], 1, ',', '.') . (round($i['div_ebitda'], 1) < 2 ? ' vez' : ' vezes') . ' a geração de caixa operacional de um ano (EBITDA).';
  if ($i['dy'] !== null) $f[] = $i['dy'] < 0.05 ? 'Não pagou proventos nos últimos 12 meses.' : 'Pagou em 12 meses proventos equivalentes a ' . number_format($i['dy'], 1, ',', '.') . '% do preço atual.';
  return $f;
}

// barras de uma série (anual ou trimestral): [[rótulo, valor|null], ...]; valores negativos descem
function pi_barras(array $itens, string $titulo, ?callable $fmt = null): string {
  $fmt ??= fn($v) => str_replace('R$ ', '', pi_grande($v));
  $vals = array_filter(array_column($itens, 1), fn($v) => $v !== null);
  if (!$vals) return '<p class="vazio">Sem números para mostrar.</p>';
  $max = max(0, max($vals)); $min = min(0, min($vals)); $alc = ($max - $min) ?: 1;
  $alt = 150; $topo = 18; $util = $alt - $topo - ($min < 0 ? 16 : 0); $zero = $topo + $max / $alc * $util;
  $n = count($itens); $passo = 100 / $n;
  $h = '<figure class="barras"><figcaption>' . e($titulo) . '</figcaption><svg width="100%" height="' . ($alt + 20) . '" role="img" aria-label="' . e($titulo . ': ' . implode('; ', array_map(fn($x) => $x[0] . ' ' . ($x[1] === null ? 'sem dado' : $fmt((float)$x[1])), $itens))) . '">';
  foreach ($itens as $j => [$rot, $v]) {
    $cx = round(($j + 0.5) * $passo, 2); $larg = round($passo * 0.56, 2);
    if ($v !== null) {
      $alturab = max(1, abs($v) / $alc * $util); $y = $v >= 0 ? $zero - $alturab : $zero;
      $h .= '<rect class="' . ($v < 0 ? 'neg' : ($j === $n - 1 ? 'ult' : 'pos')) . '" x="' . round($cx - $larg / 2, 2) . '%" y="' . round($y, 1) . '" width="' . $larg . '%" height="' . round($alturab, 1) . '" rx="3"/>';
      $h .= '<text class="v" x="' . $cx . '%" y="' . round($v >= 0 ? $y - 5 : $y + $alturab + 12, 1) . '" text-anchor="middle">' . e(preg_replace('/ (mi|bi|tri)$/', '', $fmt((float)$v))) . '</text>';
    }
    $h .= '<text x="' . $cx . '%" y="' . ($alt + 14) . '" text-anchor="middle">' . e($rot) . '</text>';
  }
  return $h . '<line class="zero-g" x1="0" x2="100%" y1="' . round($zero, 1) . '" y2="' . round($zero, 1) . '"/></svg></figure>';
}
// unidade comum de uma série (para o título do gráfico)
function pi_unidade(array $vals): array {
  $m = 0; foreach ($vals as $v) if ($v !== null) $m = max($m, abs($v));
  return $m >= 1e9 ? [1e9, 'R$ bilhões'] : [1e6, 'R$ milhões'];
}

// mini-gráfico das listas: preço do último pregão, com o fechamento anterior como linha de referência
function pi_mini(array $curta, ?float $anterior): string {
  $barras = $curta['barras'] ?? []; if (!$barras) return '<span class="mini-g"></span>';
  $dia = date('Y-m-d', end($barras)[0]); $v = [];
  foreach ($barras as $b) if (date('Y-m-d', $b[0]) === $dia) $v[] = $b[4];
  if (count($v) < 2) return '<span class="mini-g"></span>';
  $todos = $anterior ? array_merge($v, [$anterior]) : $v; $lo = min($todos); $hi = max($todos); $alc = ($hi - $lo) ?: 1;
  $y = fn($x) => round(2 + ($hi - $x) / $alc * 28, 1); $n = count($v) - 1; $p = [];
  foreach ($v as $i => $x) $p[] = round($i / $n * 100, 1) . ',' . $y($x);
  $tom = end($v) >= ($anterior ?: $v[0]) ? 'sobe' : 'cai';
  return '<svg class="mini-g ' . $tom . '" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true">' . ($anterior ? '<line x1="0" x2="100" y1="' . $y($anterior) . '" y2="' . $y($anterior) . '"/>' : '') . '<polyline points="' . implode(' ', $p) . '"/></svg>';
}

// notícias de uma empresa; a página dela pede com validade curta
function pi_noticias_empresa(string $t, int $validade = 10800): array {
  if (!preg_match('/^[A-Z][A-Z0-9]{3}\d{1,2}$/', $t)) return [];
  $dir = PI_DADOS . '/news'; if (!is_dir($dir)) @mkdir($dir, 0700, true);
  $arq = "$dir/$t.json"; $old = is_file($arq) ? json_decode((string)file_get_contents($arq), true) : null;
  if (is_array($old) && time() - filemtime($arq) < $validade) return $old;
  $l = pi_noticias('"' . pi_nome($t) . '" ações', 6);
  if (!$l) { if (is_array($old)) touch($arq); return is_array($old) ? $old : []; }   // falhou: guarda a lista e só tenta de novo depois
  file_put_contents($arq, json_encode($l, JSON_UNESCAPED_UNICODE), LOCK_EX); return $l;
}
function pi_cnpj(string $c): string { return preg_match('/^(\d{2})\.?(\d{3})\.?(\d{3})\/?(\d{4})-?(\d{2})$/', $c, $m) ? "$m[1].$m[2].$m[3]/$m[4]-$m[5]" : $c; }
// endereço do site informado à CVM, só se for um endereço comum
function pi_site(string $s): ?string {
  $s = preg_replace('#^https?://#i', '', trim(mb_strtolower($s))); $s = rtrim($s, '/');
  return preg_match('#^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+(/[a-z0-9._~/-]*)?$#', $s) ? $s : null;
}
// faixa de preços em 52 semanas com a posição de hoje
function pi_faixa(array $barras, float $preco): string {
  if (count($barras) < 30) return '';
  $min = min($preco, min(array_column($barras, 3))); $max = max($preco, max(array_column($barras, 2))); if ($max <= $min) return '';
  $p = round(2 + 96 * ($preco - $min) / ($max - $min), 1);
  $abaixo = (1 - $preco / $max) * 100;
  return '<div class="faixa52"><svg width="100%" height="16" role="img" aria-label="Preço atual entre a mínima de ' . pi_brl($min) . ' e a máxima de ' . pi_brl($max) . '"><rect class="fundo" x="0" y="6" width="100%" height="4" rx="2"/><circle cx="' . $p . '%" cy="8" r="7"/></svg>'
    . '<div><span><small>Mínima</small><b>' . pi_brl($min) . '</b></span><span><small>Máxima</small><b>' . pi_brl($max) . '</b></span></div>'
    . '<p class="fraco">' . ($abaixo < 0.5 ? 'Está no topo da faixa de um ano.' : 'Está ' . number_format($abaixo, 0, ',', '.') . '% abaixo da máxima de um ano.') . '</p></div>';
}
