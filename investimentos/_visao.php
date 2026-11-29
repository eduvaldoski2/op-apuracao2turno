<?php
// Desenhos do painel (SVG gerado no servidor). Sem dados fixos.
declare(strict_types=1);

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function cor(?float $v): string { return $v === null || abs($v) < 0.005 ? 'zero' : ($v > 0 ? 'sobe' : 'cai'); }
function seta(?float $v): string { return $v === null || abs($v) < 0.005 ? '' : ($v > 0 ? '▲ ' : '▼ '); }
function var_pct(?float $v): string { return $v === null ? '—' : seta($v) . number_format(abs($v), 2, ',', '.') . '%'; }
function var_brl(float $v): string { return seta($v) . 'R$ ' . number_format(abs($v), 2, ',', '.'); }

// marca da ação: iniciais sobre um tom fixo por código
function selo_acao(string $t): string { return '<span class="avatar t' . (crc32(substr($t, 0, 4)) % 6) . '" aria-hidden="true">' . e(substr($t, 0, 2)) . '</span>'; }

// divisões "redondas" para o eixo de valores
function marcas(float $min, float $max): array {
  if ($max - $min < 1e-9) { $f = max(1, abs($max) * 0.05); $min -= $f; $max += $f; }
  $bruto = ($max - $min) / 3; $base = 10 ** floor(log10($bruto)); $passo = 10 * $base;
  foreach ([1, 2, 2.5, 5] as $m) if ($m * $base >= $bruto) { $passo = $m * $base; break; }
  $t = []; $fim = ceil($max / $passo - 1e-9) * $passo;
  for ($v = floor($min / $passo + 1e-9) * $passo; $v <= $fim + $passo / 2; $v += $passo) $t[] = round($v, 6);
  return $t;
}
function rotulo_brl(float $v, float $passo): string { return ($v < -1e-9 ? '−' : '') . 'R$ ' . number_format(abs($v), abs($passo - round($passo)) > 1e-9 ? 2 : 0, ',', '.'); }

// gráfico de linha com eixo de valores à esquerda e eixo de datas embaixo
// $datas: timestamps; $refs: [classe => valor] viram linhas horizontais; $dica(valor) é o texto de leitura
function grafico(array $datas, array $valores, array $refs, callable $dica, string $titulo, int $alt, bool $area = false): string {
  $n = count($valores) - 1; $todos = array_merge($valores, array_values($refs)); $t = marcas((float)min($todos), (float)max($todos));
  $lo = $t[0]; $hi = end($t); $passo = $t[1] - $t[0];
  $y = fn(float $x) => round(8 + ($hi - $x) / ($hi - $lo) * ($alt - 16), 1);
  $px = fn(int $i) => round($i / max(1, $n) * 596 + 2, 1);
  $d = []; $pts = [];
  foreach ($valores as $i => $x) { $d[] = $px($i) . ',' . $y((float)$x); $pts[] = [$px($i), $y((float)$x), date('d/m', $datas[$i]) . ' · ' . $dica((float)$x)]; }
  $ultimo = end($pts)[2];
  $h = '<figure class="grafico" data-pontos="' . e(json_encode($pts, JSON_UNESCAPED_UNICODE)) . '"><figcaption><span>' . e($titulo) . '</span><b class="dica">' . e($ultimo) . '</b></figcaption><div class="quadro">';
  $h .= '<svg class="eixo-y" width="64" height="' . $alt . '" aria-hidden="true">';
  foreach ($t as $m) $h .= '<text x="58" y="' . ($y($m) + 4) . '" text-anchor="end">' . e(rotulo_brl($m, $passo)) . '</text>';
  $h .= '</svg><svg class="plano" viewBox="0 0 600 ' . $alt . '" width="100%" height="' . $alt . '" preserveAspectRatio="none" role="img" aria-label="' . e($titulo . ', de ' . date('d/m', $datas[0]) . ' a ' . date('d/m', end($datas)) . '. Último: ' . $ultimo) . '">';
  foreach ($t as $m) $h .= '<line class="grade' . (abs($m) < 1e-9 ? ' zero-g' : '') . '" x1="0" x2="600" y1="' . $y($m) . '" y2="' . $y($m) . '"/>';
  if ($area) $h .= '<polygon class="area" points="2,' . $y(max($lo, min($hi, 0))) . ' ' . implode(' ', $d) . ' ' . $px($n) . ',' . $y(max($lo, min($hi, 0))) . '"/>';
  foreach ($refs as $c => $x) $h .= '<line class="ref ' . $c . '" x1="0" x2="600" y1="' . $y((float)$x) . '" y2="' . $y((float)$x) . '"/>';
  $fx = $px($n); $fy = $y((float)end($valores));
  $h .= '<polyline points="' . implode(' ', $d) . '"/><line class="ponto" x1="' . $fx . '" x2="' . $fx . '" y1="' . $fy . '" y2="' . $fy . '"/><line class="mira" x1="-9" x2="-9" y1="0" y2="' . $alt . '"/></svg>';
  // datas: no máximo quatro, nas posições reais
  $k = min(4, $n + 1); $h .= '<span></span><svg class="eixo-x" width="100%" height="18" aria-hidden="true">'; $feitos = [];
  for ($j = 0; $j < $k; $j++) {
    $i = $k > 1 ? (int)round($j * $n / ($k - 1)) : 0; if (isset($feitos[$i])) continue; $feitos[$i] = 1;
    $h .= '<text x="' . round($px($i) / 6, 2) . '%" y="13" text-anchor="' . ($i === 0 ? 'start' : ($i === $n ? 'end' : 'middle')) . '">' . date('d/m', $datas[$i]) . '</text>';
  }
  return $h . '</svg></div></figure>';
}

// preço do último mês, com o preço médio, o alvo e o limite (ou o preço de compra desejado) como linhas
function grafico_preco(array $pontos, array $refs): string {
  if (count($pontos) < 2) return '<p class="fraco">Ainda sem histórico de preço para o gráfico.</p>';
  $refs = array_filter($refs); $nomes = ['medio' => 'Seu preço médio', 'alvo' => 'Alvo de venda', 'sair' => 'Sair se cair a', 'compra' => 'Comprar se chegar a'];
  $h = grafico(array_column($pontos, 0), array_map('floatval', array_column($pontos, 1)), $refs, fn($x) => pi_brl($x), 'Preço no último mês', 136);
  $h .= '<div class="legenda"><span><i class="k preco"></i>Preço</span>';
  foreach ($refs as $c => $x) $h .= '<span><i class="k ' . $c . '"></i>' . $nomes[$c] . ' ' . pi_brl((float)$x) . '</span>';
  return $h . '</div>';
}

// resultado acumulado dia a dia (o zero é a referência)
function curva_resultado(array $h): string {
  if (count($h) < 2) return '<p class="curva-vazia">O gráfico do resultado aparece a partir do segundo dia com posições registradas.</p>';
  return grafico(array_map(fn($l) => strtotime($l['data'] . ' 12:00'), $h), array_map(fn($l) => (float)$l['resultado'], $h), [], fn($x) => var_brl($x), 'Resultado acumulado (ganhos e perdas)', 150, true);
}

// onde está o dinheiro: barras sobre uma escala de 0 a 100% do patrimônio (uma só cor: é quantidade)
function barras(array $linhas, float $total): string {
  if ($total <= 0 || !$linhas) return ''; $h = '<ul class="barras">';
  foreach ($linhas as [$nome, $v, $tipo]) {
    $p = max(0, min(100, 100 * $v / $total));
    $h .= '<li><span class="nome">' . e($nome) . '</span><svg width="100%" height="22" aria-hidden="true">';
    foreach ([0, 25, 50, 75, 100] as $m) $h .= '<line class="grade" x1="' . $m . '%" x2="' . $m . '%" y1="0" y2="22"/>';
    $h .= '<rect class="' . $tipo . '" x="0" y="6" height="10" rx="3" width="' . round(max(0.8, $p), 1) . '%"/></svg><span class="val">' . pi_brl((float)$v) . '<small>' . round($p) . '%</small></span></li>';
  }
  $h .= '<li class="escala" aria-hidden="true"><span></span><svg width="100%" height="16">';
  foreach ([0, 25, 50, 75, 100] as $m) $h .= '<text x="' . $m . '%" y="12" text-anchor="' . ($m === 0 ? 'start' : ($m === 100 ? 'end' : 'middle')) . '">' . $m . '%</text>';
  return $h . '</svg><span></span></li></ul>';
}

function icone(string $n): string {
  $d = [
    'inicio' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>', 'oportunidades' => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
    'registrar' => '<path d="M12 5v14M5 12h14"/>', 'desempenho' => '<path d="M5 20V10M12 20V4M19 20v-7"/>', 'avisos' => '<path d="M6 16V11a6 6 0 1 1 12 0v5l2 2H4z"/><path d="M10 21h4"/>',
    'modelo' => '<path d="M5 4h14v16H5zM9 9h6M9 13h6M9 17h3"/>', 'camera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
  ];
  return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">' . ($d[$n] ?? '') . '</svg>';
}
