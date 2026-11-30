<?php
// Metas de venda tiradas do histórico de preços: até onde a ação costumou chegar em 2 dias, 1 semana, 2 semanas e 1 mês.
// Mede quanto a ação costuma balançar. Não é previsão, não é recomendação e não muda ordem, saldo nem alvo sozinha.
if (!defined('PI_DADOS')) { http_response_code(403); exit; }

const PI_REF_PRAZOS = [2 => '2 dias', 5 => '1 semana', 10 => '2 semanas', 20 => '1 mês']; // em pregões
const PI_REF_CUSTO = 0.003;    // taxas e diferença de preço, ida e volta (estimativa para ações muito negociadas)
const PI_REF_ESPERA = 10;      // quantos pregões se espera uma ordem de compra executar
const PI_REF_HISTORICO = 1245; // cerca de cinco anos de pregões
const PI_REF_MINIMO = 250;     // abaixo disso não há referência

function pi_quantil(array $v, float $p): float { sort($v); return $v[(int)floor($p * (count($v) - 1))]; }

// $barras: [hora, abertura, máxima, mínima, fechamento, ...] em ordem de data.
// $compra: preço de uma ordem de compra em aberto; null para ação já em carteira (parte do último fechamento).
function pi_referencia(array $barras, ?float $compra = null, ?int $agora = null, int $pregoes = 20): ?array {
  $ate = pi_ultimo_fechamento($agora ?? pi_agora());
  $b = array_slice(array_values(array_filter($barras, fn($x) => date('Y-m-d', $x[0]) <= $ate)), -PI_REF_HISTORICO);
  $n = count($b); if ($n < PI_REF_MINIMO) return null;
  $ultimo = (float)$b[$n - 1][4];
  $razao = $compra !== null ? min(1.0, $compra / $ultimo) : 1.0;
  $entradas = [];
  foreach ($b as $i => $x) {
    if ($razao > 0.9999) { $entradas[] = [$i, (float)$x[4]]; continue; }
    // ordem abaixo do preço: só contam as vezes em que ela teria executado
    $limite = $x[4] * $razao;
    for ($k = $i + 1; $k <= $i + PI_REF_ESPERA && $k < $n; $k++) if ($b[$k][3] <= $limite) { $entradas[] = [$k, $limite]; break; }
  }
  $max = []; $min = []; $fim = [];
  foreach ($entradas as [$i, $p]) {
    if ($i + $pregoes >= $n) continue;
    $j = array_slice($b, $i + 1, $pregoes);
    $max[] = max(array_column($j, 2)) / $p - 1; $min[] = min(array_column($j, 3)) / $p - 1; $fim[] = $j[$pregoes - 1][4] / $p - 1;
  }
  $q = count($max); if ($q < 100) return null;
  $metade = pi_quantil($max, 0.5); $um4 = pi_quantil($max, 0.75); if ($metade < 0.001) return null;
  $nao = []; $comAlvo = 0.0;
  foreach ($max as $i => $m) { if ($m >= $metade) $comAlvo += $metade; else { $comAlvo += $fim[$i]; $nao[] = $fim[$i]; } }
  $base = $compra ?? $ultimo; $queda = min(0.0, pi_quantil($min, 0.5));
  return ['pregoes' => $pregoes, 'queda' => $queda, 'preco_queda' => round($base * (1 + $queda), 2), 'base' => $base, 'preco' => round($base * (1 + $metade), 2), 'alta' => $metade, 'preco4' => round($base * (1 + $um4), 2), 'alta4' => $um4,
    'caiu10' => count(array_filter($min, fn($v) => $v <= -0.10)) / $q, 'nao' => $nao ? array_sum($nao) / count($nao) : null,
    'com_alvo' => $comAlvo / $q, 'segurando' => array_sum($fim) / $q,
    'de' => date('Y-m-d', $b[0][0]), 'ate' => date('Y-m-d', $b[$n - 1][0]), 'vezes' => $q];
}

// [pregões => referência] só dos prazos que têm conta; null se nenhum tiver
function pi_metas(array $barras, ?float $compra = null, ?int $agora = null): ?array {
  $m = [];
  foreach (PI_REF_PRAZOS as $pregoes => $nome) if ($r = pi_referencia($barras, $compra, $agora, $pregoes)) $m[$pregoes] = $r;
  return $m ?: null;
}

function pi_ref_pct(float $v): string { return ($v > 0.0005 ? '+' : ($v < -0.0005 ? '−' : '')) . number_format(abs($v) * 100, 1, ',', '.') . '%'; }
// a meta de prazo mais curto, em uma frase
function pi_ref_curta(array $metas): string { $r = reset($metas); return 'Meta de ' . PI_REF_PRAZOS[$r['pregoes']] . ': ' . pi_brl($r['preco']); }

// botão que grava a meta como alvo, sem mexer no resto do plano
function pi_ref_botao(array $r, string $t, array $regras, string $volta, string $aba = ''): string {
  $plano = $regras[$t] ?? []; $atual = !empty($plano['alvo']) ? (float)$plano['alvo'] : null;
  if ($volta === '') return '';
  if ($atual !== null && abs($atual - $r['preco']) < 0.005) return '<span class="usar-ref selo">seu alvo</span>';
  return form('regra', $volta, 'class="usar-ref"') . oculto('ticker', $t) . ($aba !== '' ? oculto('v', $aba) : '') . oculto('alvo', nbr($r['preco']))
    . oculto('compra', nbr(isset($plano['compra']) ? (float)$plano['compra'] : null)) . oculto('limite', nbr(isset($plano['limite']) ? (float)$plano['limite'] : null)) . oculto('prazo', $plano['prazo'] ?? '')
    . '<button class="mini" aria-label="Usar ' . pi_brl($r['preco']) . ' como alvo">Usar</button></form>';
}
// uma linha por prazo; $ganho = [preço médio, quantidade] para ação em carteira
function pi_ref_tabela(array $metas, string $t, array $regras, string $volta, string $aba = '', ?array $ganho = null): string {
  $h = '<ul class="metas">';
  foreach ($metas as $pregoes => $r) {
    $g = $ganho ? ($r['preco'] - $ganho[0]) * $ganho[1] : null;
    $h .= '<li><span class="meta-prazo">' . PI_REF_PRAZOS[$pregoes] . '</span><span class="meta-num"><span><b>' . pi_brl($r['preco']) . '</b> <small class="sobe">' . pi_ref_pct($r['alta']) . '</small></span>'
      . '<small class="fraco">se cair: ' . pi_brl($r['preco_queda']) . ' <span class="cai">' . pi_ref_pct($r['queda']) . '</span></small>'
      . ($g === null ? '' : '<small class="fraco">' . ($g >= 0 ? 'ganho de ' . pi_brl($g) . ' sobre o seu médio' : 'abaixo do seu médio: ' . pi_brl($g)) . '</small>')
      . '</span>' . pi_ref_botao($r, $t, $regras, $volta, $aba) . '</li>';
  }
  return $h . '</ul>';
}
// as explicações, em frases curtas
function pi_ref_lista(array $metas, bool $ordem = false): string {
  $u = end($metas);
  $media = fn(string $k) => implode('; ', array_map(fn($r) => PI_REF_PRAZOS[$r['pregoes']] . ' ' . pi_ref_pct($r[$k] - PI_REF_CUSTO), $metas));
  return '<ul class="frases"><li>Meta: preço que a ação alcançou em metade das vezes dentro do prazo. Na outra metade, não chegou.</li>'
    . '<li>Se cair: no mesmo prazo, em metade das vezes ela caiu pelo menos até esse preço. Subir e cair costumam ter tamanho parecido.</li>'
    . ($ordem ? '<li>Para a ordem de compra, só contam as vezes em que o preço dela teria sido atingido.</li>' : '')
    . '<li>Resultado médio vendendo na meta, já com ' . number_format(PI_REF_CUSTO * 100, 1, ',', '.') . '% de custos: ' . $media('com_alvo') . '.</li>'
    . '<li>Segurando até o fim do prazo, sem meta: ' . $media('segurando') . '.</li>'
    . '<li>Os prazos são em pregões e começam no dia seguinte: não há venda no mesmo dia. Preços de ' . date('d/m/Y', strtotime($u['de'])) . ' a ' . date('d/m/Y', strtotime($u['ate'])) . '. Não é previsão nem recomendação.</li></ul>';
}
// bloco aberto, para uma ação em carteira
function pi_ref_posicao(array $metas, string $t, int $qtd, float $medio, array $regras): string {
  return '<div class="referencia"><p class="ref-titulo">Metas de venda por prazo, a partir do fechamento de ' . pi_brl(reset($metas)['base']) . '</p>'
    . pi_ref_tabela($metas, $t, $regras, 'carteira', '', [$medio, $qtd])
    . '<p class="fraco">“Usar” anota a meta como alvo no painel. Não envia ordem à corretora.</p>'
    . '<details class="ajuste"><summary>De onde vêm esses números</summary>' . pi_ref_lista($metas) . '</details></div>';
}
// uma linha que abre, para uma ordem de compra. Na tabela do computador ($janela = id), abre por cima, sem alargar a tabela
function pi_ref_compra(array $metas, string $t, array $regras, string $volta, string $janela = ''): string {
  $linha = pi_ref_curta($metas) . ' <small class="sobe">' . pi_ref_pct(reset($metas)['alta']) . '</small>';
  $corpo = pi_ref_tabela($metas, $t, $regras, $volta, 'ordens') . ($volta !== '' ? '<p class="fraco">“Usar” anota a meta como alvo no painel. Não envia ordem à corretora.</p>' : '')
    . '<details class="ajuste"><summary>De onde vêm esses números</summary>' . pi_ref_lista($metas, true) . '</details>';
  if ($janela === '') return '<details class="ajuste ref-ordem"><summary>' . $linha . '</summary>' . $corpo . '</details>';
  return '<button type="button" class="link ref-link" popovertarget="' . $janela . '">' . $linha . '</button><div popover id="' . $janela . '" class="janela ref-ordem"><h3>Metas de venda de ' . e($t) . '</h3>' . $corpo
    . '<button type="button" class="link" popovertarget="' . $janela . '" popovertargetaction="hide">Fechar</button></div>';
}
