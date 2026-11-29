<?php
// Desenhos do painel (SVG gerado no servidor). Sem dados fixos.
declare(strict_types=1);

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function cor(?float $v): string { return $v === null || abs($v) < 0.005 ? 'zero' : ($v > 0 ? 'sobe' : 'cai'); }
function seta(?float $v): string { return $v === null || abs($v) < 0.005 ? '' : ($v > 0 ? '▲ ' : '▼ '); }
function var_pct(?float $v): string { return $v === null ? '—' : seta($v) . number_format(abs($v), 2, ',', '.') . '%'; }
function var_brl(float $v): string { return seta($v) . 'R$ ' . number_format(abs($v), 2, ',', '.'); }
function dec(float $v, int $casas = 2): string { return ($v < -1e-9 ? '−' : '') . number_format(abs($v), $casas, ',', '.'); }

// identificação da ação: logo da empresa; sem logo disponível, as iniciais sobre um tom fixo por código
function selo_acao(string $t): string {
  if (pi_logo($t)) return '<img class="avatar logo" src="./?logo=' . e($t) . '" width="36" height="36" alt="">';
  return '<span class="avatar t' . (crc32(substr($t, 0, 4)) % 6) . '" aria-hidden="true">' . e(substr($t, 0, 2)) . '</span>';
}

// divisões "redondas" para o eixo de valores
function marcas(float $min, float $max): array {
  if ($max - $min < 1e-9) { $f = max(1, abs($max) * 0.05); $min -= $f; $max += $f; }
  $bruto = ($max - $min) / 3; $base = 10 ** floor(log10($bruto)); $passo = 10 * $base;
  foreach ([1, 2, 2.5, 5] as $m) if ($m * $base >= $bruto) { $passo = $m * $base; break; }
  $t = []; $fim = ceil($max / $passo - 1e-9) * $passo;
  for ($v = floor($min / $passo + 1e-9) * $passo; $v <= $fim + $passo / 2; $v += $passo) $t[] = round($v, 6);
  return $t;
}
function data_curta(int $ts, string $modo): string {
  if ($modo === 'hora') return date('H:i', $ts);
  $m = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'][(int)date('n', $ts) - 1];
  return $modo === 'mes' ? $m . ' ' . date('y', $ts) : date('d/m', $ts);
}

// Gráfico de linha: eixo de valores à esquerda, datas embaixo e etiqueta do último valor à direita.
// $datas: timestamps; $refs: [classe => valor] viram linhas horizontais.
// $op: titulo, alt, modo (hora|dia|mes), tom (sobe|cai|neutro), base (null = área até o rodapé; número = até esse valor), nota
function grafico(array $datas, array $valores, array $refs, array $op): string {
  static $serial = 0; $id = 'g' . (++$serial);
  $alt = $op['alt'] ?? 180; $modo = $op['modo'] ?? 'dia'; $n = count($valores) - 1;
  $todos = array_merge($valores, array_values($refs)); if (isset($op['base'])) $todos[] = $op['base'];
  $t = marcas((float)min($todos), (float)max($todos)); $lo = $t[0]; $hi = end($t); $passo = $t[1] - $t[0];
  $casas = abs($passo - round($passo)) < 1e-9 ? 0 : (abs($passo * 10 - round($passo * 10)) < 1e-9 ? 1 : 2);
  $y = fn(float $x) => round(10 + ($hi - $x) / ($hi - $lo) * ($alt - 16), 1);
  $px = fn(int $i) => round($i / max(1, $n) * 596 + 2, 1);
  $d = []; $pts = [];
  foreach ($valores as $i => $x) {
    $d[] = $px($i) . ',' . $y((float)$x);
    $quando = $modo === 'hora' ? date('d/m H:i', $datas[$i]) : date($modo === 'mes' ? 'd/m/y' : 'd/m', $datas[$i]);
    $pts[] = [$px($i), $y((float)$x), $quando . ' · R$ ' . dec((float)$x)];
  }
  $fim = (float)end($valores); $fy = $y($fim);
  $h = '<figure class="grafico tom-' . ($op['tom'] ?? 'neutro') . '" data-pontos="' . e(json_encode($pts, JSON_UNESCAPED_UNICODE)) . '">';
  $h .= '<figcaption><span>' . e($op['titulo']) . (empty($op['nota']) ? '' : ' <em class="' . cor($op['nota'][0]) . '">' . e($op['nota'][1]) . '</em>') . '</span><b class="dica">' . e(end($pts)[2]) . '</b></figcaption><div class="quadro">';
  $h .= '<svg class="eixo-y" width="46" height="' . ($alt + 2) . '" aria-hidden="true">';
  foreach ($t as $m) $h .= '<text x="40" y="' . ($y($m) + 4) . '" text-anchor="end">' . e(dec($m, $casas)) . '</text>';
  $h .= '</svg><svg class="plano" viewBox="0 0 600 ' . ($alt + 2) . '" width="100%" height="' . ($alt + 2) . '" preserveAspectRatio="none" role="img" aria-label="' . e($op['titulo'] . ', de ' . data_curta($datas[0], $modo) . ' a ' . data_curta(end($datas), $modo) . '. Último: R$ ' . dec($fim)) . '">';
  $h .= '<defs><linearGradient id="' . $id . '" x1="0" x2="0" y1="0" y2="1"><stop class="p0" offset="0"/><stop class="p1" offset="1"/></linearGradient></defs>';
  foreach ($t as $m) $h .= '<line class="grade' . (abs($m) < 1e-9 ? ' zero-g' : '') . '" x1="0" x2="600" y1="' . $y($m) . '" y2="' . $y($m) . '"/>';
  $chao = isset($op['base']) ? $y((float)$op['base']) : $y($lo);
  $h .= '<polygon class="area" fill="url(#' . $id . ')" points="2,' . $chao . ' ' . implode(' ', $d) . ' ' . $px($n) . ',' . $chao . '"/>';
  foreach ($refs as $c => $x) $h .= '<line class="ref ' . $c . '" x1="0" x2="600" y1="' . $y((float)$x) . '" y2="' . $y((float)$x) . '"/>';
  $h .= '<polyline points="' . implode(' ', $d) . '"/><line class="ponto" x1="' . $px($n) . '" x2="' . $px($n) . '" y1="' . $fy . '" y2="' . $fy . '"/><line class="mira" x1="-9" x2="-9" y1="0" y2="' . $alt . '"/></svg>';
  $h .= '<svg class="etiqueta" width="58" height="' . ($alt + 2) . '" aria-hidden="true"><rect x="3" y="' . ($fy - 9) . '" width="55" height="18" rx="4"/><text x="30" y="' . ($fy + 4) . '" text-anchor="middle">' . e(dec($fim)) . '</text></svg>';
  // datas: no máximo quatro, nas posições reais
  $k = min(4, $n + 1); $h .= '<span></span><svg class="eixo-x" width="100%" height="18" aria-hidden="true">'; $feitos = [];
  for ($j = 0; $j < $k; $j++) {
    $i = $k > 1 ? (int)round($j * $n / ($k - 1)) : 0; if (isset($feitos[$i])) continue; $feitos[$i] = 1;
    $h .= '<text x="' . round($px($i) / 6, 2) . '%" y="13" text-anchor="' . ($i === 0 ? 'start' : ($i === $n ? 'end' : 'middle')) . '">' . e(data_curta($datas[$i], $modo)) . '</text>';
  }
  return $h . '</svg><span></span></div></figure>';
}

// seletor de período sem script: um botão de opção por período e o desenho correspondente
function periodos(string $chave, array $itens, string $padrao): string {
  if (!isset($itens[$padrao])) $padrao = array_key_first($itens);
  $radios = ''; $chips = ''; $paineis = ''; $i = 0;
  foreach ($itens as $k => [$rotulo, $conteudo]) {
    $id = "p-$chave-$k"; $i++;
    $radios .= '<input class="op o' . $i . '" type="radio" name="p-' . e($chave) . '" id="' . e($id) . '" value="' . e($k) . '"' . ($k === $padrao ? ' checked' : '') . '>';
    $chips .= '<label class="r' . $i . '" for="' . e($id) . '">' . e($rotulo) . '</label>';
    $paineis .= '<div class="painel s' . $i . '">' . $conteudo . '</div>';
  }
  return '<div class="periodos">' . $radios . '<div class="chips">' . $chips . '</div>' . $paineis . '</div>';
}

// preço da ação por período, com preço médio, alvo, limite ou preço de compra desejado como linhas
function grafico_preco(string $t, array $series, array $refs, string $chave = ''): string {
  $refs = array_filter($refs);
  $nomes = ['medio' => 'Seu preço médio', 'alvo' => 'Alvo de venda', 'sair' => 'Sair se cair a', 'compra' => 'Comprar se chegar a'];
  $rotulos = ['hoje' => 'Hoje', '1s' => '1S', '1m' => '1M', '3m' => '3M', '6m' => '6M', '1a' => '1A', '5a' => '5A'];
  $itens = [];
  foreach ($rotulos as $k => $rotulo) {
    [$pontos, $anterior] = $series[$k] ?? [[], null];
    if (count($pontos) < 2) { $itens[$k] = [$rotulo, '<p class="sem-dados">Sem dados para este período.</p>']; continue; }
    $v = array_map('floatval', array_column($pontos, 1));
    $min = min($v); $max = max($v); $folga = 1.2 * max($max - $min, 0.02 * $max);
    // uma linha muito distante achataria o preço: fica só na legenda
    $perto = array_filter($refs, fn($x) => $x >= $min - $folga && $x <= $max + $folga);
    $base = $k === 'hoje' && $anterior ? $anterior : $v[0];
    if ($k === 'hoje' && $anterior) $perto['anterior'] = $anterior;
    $var = $base > 0 ? (end($v) / $base - 1) * 100 : 0.0;
    // a legenda de cada período diz o que ficou fora da escala
    $leg = '<div class="legenda"><span><i class="k preco"></i>Preço</span>';
    foreach ($refs as $c => $x) $leg .= '<span' . (isset($perto[$c]) ? '><i class="k ' . $c . '"></i>' : ' class="fora">') . $nomes[$c] . ' ' . pi_brl((float)$x) . (isset($perto[$c]) ? '' : ($x < $min ? ' (abaixo do gráfico)' : ' (acima do gráfico)')) . '</span>';
    if (isset($perto['anterior'])) $leg .= '<span><i class="k anterior"></i>Fechamento anterior ' . pi_brl((float)$anterior) . '</span>';
    $itens[$k] = [$rotulo, grafico(array_column($pontos, 0), $v, $perto, [
      'titulo' => $t . ' (R$)', 'alt' => 190, 'modo' => $k === 'hoje' ? 'hora' : (in_array($k, ['1a', '5a'], true) ? 'mes' : 'dia'),
      'tom' => $var >= 0 ? 'sobe' : 'cai', 'nota' => [$var, var_pct($var) . ($k === 'hoje' ? ' no dia' : ' no período')]]) . $leg . '</div>'];
  }
  return periodos($t . $chave, $itens, '1m');
}

// resultado acumulado dia a dia (o zero é a referência)
function curva_resultado(array $h): string {
  if (count($h) < 2) return '<p class="sem-dados">O gráfico aparece a partir do segundo dia com posições registradas.</p>';
  $faz = function (array $l): string {
    $v = array_map(fn($x) => (float)$x['resultado'], $l);
    return grafico(array_map(fn($x) => strtotime($x['data'] . ' 12:00'), $l), $v, [], ['titulo' => 'Ganhos e perdas (R$)', 'alt' => 236,
      'modo' => count($l) > 130 ? 'mes' : 'dia', 'tom' => end($v) >= 0 ? 'sobe' : 'cai', 'base' => 0.0]);
  };
  if (count($h) <= 22) return $faz($h);
  $itens = ['1m' => ['1M', $faz(array_slice($h, -22))], '3m' => ['3M', $faz(array_slice($h, -64))]];
  if (count($h) > 64) $itens['1a'] = ['1A', $faz(array_slice($h, -250))];
  $itens['tudo'] = ['Tudo', $faz($h)];
  return periodos('evolucao', $itens, 'tudo');
}

// rosca de distribuição: fatias [nome, valor, classe de cor], com a legenda ao lado
function rosca(array $fatias, string $centro): string {
  $total = array_sum(array_column($fatias, 1)); if ($total <= 0) return '<p class="sem-dados">Nada para distribuir ainda.</p>';
  $r = 56; $volta = 2 * M_PI * $r; $ini = 0.0; $vao = count($fatias) > 1 ? 2.0 : 0.0;
  $h = '<div class="rosca"><svg viewBox="0 0 140 140" width="150" height="150" role="img" aria-label="Distribuição do patrimônio">';
  foreach ($fatias as [$nome, $v, $c]) {
    $arco = $volta * $v / $total;
    $h .= '<circle class="' . $c . '" cx="70" cy="70" r="' . $r . '" stroke-dasharray="' . round(max(0.6, $arco - $vao), 2) . ' ' . round($volta, 2) . '" stroke-dashoffset="' . round(-$ini, 2) . '" transform="rotate(-90 70 70)"><title>' . e($nome . ': ' . pi_brl((float)$v)) . '</title></circle>';
    $ini += $arco;
  }
  $h .= '<text class="c1" x="70" y="66" text-anchor="middle">Total</text><text class="c2" x="70" y="85" text-anchor="middle">' . e($centro) . '</text></svg><ul>';
  foreach ($fatias as [$nome, $v, $c]) $h .= '<li><i class="' . $c . '"></i><span>' . e($nome) . '</span><span>' . pi_brl((float)$v) . '</span><b>' . round(100 * $v / $total) . '%</b></li>';
  return $h . '</ul></div>';
}

function icone(string $n): string {
  $d = [
    'inicio' => '<path d="M4 11l8-7 8 7v9h-5v-6H9v6H4z"/>', 'carteira' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>', 'oportunidades' => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
    'registrar' => '<path d="M12 5v14M5 12h14"/>', 'desempenho' => '<path d="M5 20V10M12 20V4M19 20v-7"/>', 'avisos' => '<path d="M6 16V11a6 6 0 1 1 12 0v5l2 2H4z"/><path d="M10 21h4"/>',
    'modelo' => '<path d="M5 4h14v16H5zM9 9h6M9 13h6M9 17h3"/>', 'camera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
    'seta' => '<path d="M6 9l6 6 6-6"/>',
  ];
  return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">' . ($d[$n] ?? '') . '</svg>';
}
