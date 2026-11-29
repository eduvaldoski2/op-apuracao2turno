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

function faisca(array $pontos): string {
  $v = array_column($pontos, 1); if (count($v) < 3) return '<span class="faisca"></span>';
  $min = min($v); $amp = (max($v) - $min) ?: 1; $n = count($v) - 1; $d = [];
  foreach ($v as $i => $y) $d[] = round($i / $n * 94 + 3, 1) . ',' . round(31 - ($y - $min) / $amp * 28, 1);
  [$x, $y] = explode(',', end($d));
  return '<svg class="faisca ' . (end($v) >= $v[0] ? 'sobe' : 'cai') . '" viewBox="0 0 100 34" role="img" aria-label="Preço no último mês: ' . var_pct((end($v) / $v[0] - 1) * 100) . '"><polyline points="' . implode(' ', $d) . '"/><circle cx="' . $x . '" cy="' . $y . '" r="2.6"/></svg>';
}

// A régua: onde o preço de agora está entre o limite de saída, o preço médio e o alvo.
function regua(float $medio, float $agora, ?float $sair, ?float $alvo): string {
  $v = array_filter([$medio, $agora, $sair, $alvo]); $min = min($v); $max = max($v); $folga = ($max - $min) * 0.07 ?: $medio * 0.05; $min -= $folga; $max += $folga;
  $x = fn(float $p) => round(($p - $min) / ($max - $min) * 100, 2) . '%';
  $a = min($medio, $agora); $b = max($medio, $agora); $larg = round(($b - $a) / ($max - $min) * 100, 2);
  $s = '<svg class="regua" width="100%" height="22" role="img" aria-label="Preço médio ' . e(pi_brl($medio)) . ', agora ' . e(pi_brl($agora)) . ($sair ? ', sair em ' . e(pi_brl($sair)) : '') . ($alvo ? ', alvo ' . e(pi_brl($alvo)) : '') . '">';
  $s .= '<line class="trilho" x1="1%" x2="99%" y1="11" y2="11"/><rect class="' . ($agora >= $medio ? 'ganho' : 'perda') . '" x="' . $x($a) . '" y="8" width="' . $larg . '%" height="6" rx="3"/>';
  if ($sair) $s .= '<line class="sair" x1="' . $x($sair) . '" x2="' . $x($sair) . '" y1="3" y2="19"/>';
  if ($alvo) $s .= '<line class="alvo" x1="' . $x($alvo) . '" x2="' . $x($alvo) . '" y1="3" y2="19"/>';
  $s .= '<line class="medio" x1="' . $x($medio) . '" x2="' . $x($medio) . '" y1="4" y2="18"/><circle class="agora" cx="' . $x($agora) . '" cy="11" r="6"/></svg><div class="legenda">';
  if ($sair) $s .= '<span><i class="k sair"></i>Sair ' . pi_brl($sair) . '</span>';
  $s .= '<span><i class="k medio"></i>Médio ' . pi_brl($medio) . '</span><span><i class="k agora"></i>Agora ' . pi_brl($agora) . '</span>';
  $s .= $alvo ? '<span><i class="k alvo"></i>Alvo ' . pi_brl($alvo) . '</span>' : '<span class="fraco">sem alvo definido</span>';
  return $s . '</div>';
}

// resultado acumulado dia a dia (uma linha; o zero é a referência)
function curva_resultado(array $h): string {
  if (count($h) < 2) return '<p class="curva-vazia">O gráfico do resultado aparece a partir do segundo dia com posições registradas.</p>';
  $v = array_map(fn($l) => (float)$l['resultado'], $h); $min = min(0, min($v)); $max = max(0, max($v)); $amp = ($max - $min) ?: 1; $n = count($v) - 1; $d = []; $pts = [];
  foreach ($v as $i => $y) {
    $px = round($i / $n * 596 + 2, 1); $py = round(112 - ($y - $min) / $amp * 104, 1); $d[] = "$px,$py";
    $pts[] = [$px, $py, date('d/m', strtotime($h[$i]['data'])) . ' · ' . var_brl($y)];
  }
  $zero = round(112 - (0 - $min) / $amp * 104, 1);
  return '<figure class="curva" data-pontos="' . e(json_encode($pts, JSON_UNESCAPED_UNICODE)) . '"><figcaption>Resultado desde ' . date('d/m', strtotime($h[0]['data'])) . ' <b class="dica">' . var_brl(end($v)) . '</b></figcaption>'
    . '<svg viewBox="0 0 600 120" preserveAspectRatio="none" role="img" aria-label="Resultado acumulado, hoje ' . e(var_brl(end($v))) . '"><line class="zero" x1="0" x2="600" y1="' . $zero . '" y2="' . $zero . '"/>'
    . '<polygon class="area" points="2,' . $zero . ' ' . implode(' ', $d) . ' 598,' . $zero . '"/><polyline points="' . implode(' ', $d) . '"/><line class="mira" x1="-9" x2="-9" y1="0" y2="120"/></svg></figure>';
}

// barras horizontais "onde está o dinheiro" (uma só cor: é quantidade)
function barras(array $linhas, float $total): string {
  if ($total <= 0 || !$linhas) return ''; $max = max(array_column($linhas, 1)) ?: 1; $h = '<ul class="barras">';
  foreach ($linhas as [$nome, $v, $tipo]) {
    $h .= '<li title="' . e($nome . ': ' . pi_brl($v)) . '"><span class="nome">' . e($nome) . '</span><svg width="100%" height="10" aria-hidden="true"><rect class="' . $tipo . '" x="0" y="0" height="10" rx="3" width="' . round(max(0.8, $v / $max * 100), 1) . '%"/></svg><span class="val">' . round(100 * $v / $total) . '%</span></li>';
  }
  return $h . '</ul>';
}

function icone(string $n): string {
  $d = [
    'inicio' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>', 'oportunidades' => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
    'registrar' => '<path d="M12 5v14M5 12h14"/>', 'desempenho' => '<path d="M5 20V10M12 20V4M19 20v-7"/>', 'avisos' => '<path d="M6 16V11a6 6 0 1 1 12 0v5l2 2H4z"/><path d="M10 21h4"/>',
    'modelo' => '<path d="M5 4h14v16H5zM9 9h6M9 13h6M9 17h3"/>', 'camera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
  ];
  return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">' . ($d[$n] ?? '') . '</svg>';
}
