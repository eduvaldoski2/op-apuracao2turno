<?php
// Referência de venda tirada do histórico de preços: até onde a ação costumou chegar em um mês.
// Mede quanto a ação costuma balançar. Não é previsão, não é recomendação e não muda ordem, saldo nem alvo sozinha.
if (!defined('PI_DADOS')) { http_response_code(403); exit; }

const PI_REF_PREGOES = 20;     // prazo olhado, cerca de um mês
const PI_REF_ESPERA = 10;      // quantos pregões se espera uma ordem de compra executar
const PI_REF_HISTORICO = 1245; // cerca de cinco anos de pregões
const PI_REF_MINIMO = 250;     // abaixo disso não há referência

function pi_quantil(array $v, float $p): float { sort($v); return $v[(int)floor($p * (count($v) - 1))]; }

// $barras: [hora, abertura, máxima, mínima, fechamento, ...] em ordem de data.
// $compra: preço de uma ordem de compra em aberto; null para ação já em carteira (parte do último fechamento).
function pi_referencia(array $barras, ?float $compra = null, ?int $agora = null): ?array {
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
    if ($i + PI_REF_PREGOES >= $n) continue;
    $j = array_slice($b, $i + 1, PI_REF_PREGOES);
    $max[] = max(array_column($j, 2)) / $p - 1; $min[] = min(array_column($j, 3)) / $p - 1; $fim[] = $j[PI_REF_PREGOES - 1][4] / $p - 1;
  }
  $q = count($max); if ($q < 100) return null;
  $metade = pi_quantil($max, 0.5); $um4 = pi_quantil($max, 0.75); if ($metade < 0.001) return null;
  $nao = []; $comAlvo = 0.0;
  foreach ($max as $i => $m) { if ($m >= $metade) $comAlvo += $metade; else { $comAlvo += $fim[$i]; $nao[] = $fim[$i]; } }
  $base = $compra ?? $ultimo;
  return ['base' => $base, 'preco' => round($base * (1 + $metade), 2), 'alta' => $metade, 'preco4' => round($base * (1 + $um4), 2), 'alta4' => $um4,
    'caiu10' => count(array_filter($min, fn($v) => $v <= -0.10)) / $q, 'nao' => $nao ? array_sum($nao) / count($nao) : null,
    'com_alvo' => $comAlvo / $q, 'segurando' => array_sum($fim) / $q,
    'de' => date('Y-m-d', $b[0][0]), 'ate' => date('Y-m-d', $b[$n - 1][0]), 'vezes' => $q];
}

function pi_ref_pct(float $v): string { return ($v > 0.0005 ? '+' : ($v < -0.0005 ? '−' : '')) . number_format(abs($v) * 100, 1, ',', '.') . '%'; }

// as explicações, em frases curtas
function pi_ref_lista(array $r): string {
  $queda = $r['nao'] === null ? '' : '<li>Quando não chegou, a ação terminou o mês em média ' . number_format(abs($r['nao']) * 100, 1, ',', '.') . ($r['nao'] < 0 ? '% abaixo' : '% acima') . ' de onde começou.</li>';
  return '<ul class="frases"><li>Em metade das vezes a ação chegou pelo menos a esse preço em ' . PI_REF_PREGOES . ' pregões. Na outra metade, não chegou.</li>'
    . '<li>Em 1 de cada 4 vezes chegou a ' . pi_brl($r['preco4']) . ' (' . pi_ref_pct($r['alta4']) . ').</li>'
    . '<li>No mesmo mês, caiu 10% ou mais em ' . round($r['caiu10'] * 100) . '% das vezes.</li>' . $queda
    . '<li>Em média por mês: vendendo nesse alvo, ' . pi_ref_pct($r['com_alvo']) . '; segurando sem alvo, ' . pi_ref_pct($r['segurando']) . '.</li>'
    . '<li>Preços de ' . date('d/m/Y', strtotime($r['de'])) . ' a ' . date('d/m/Y', strtotime($r['ate'])) . '. Mostra quanto a ação costuma balançar. Não é previsão nem recomendação.</li></ul>';
}
// botão que grava a referência como alvo, sem mexer no resto do plano
function pi_ref_botao(array $r, string $t, array $regras, string $volta, string $aba = ''): string {
  $plano = $regras[$t] ?? []; $atual = !empty($plano['alvo']) ? (float)$plano['alvo'] : null;
  if ($volta === '' || ($atual !== null && abs($atual - $r['preco']) < 0.005)) return '';
  return form('regra', $volta, 'class="usar-ref"') . oculto('ticker', $t) . ($aba !== '' ? oculto('v', $aba) : '') . oculto('alvo', nbr($r['preco']))
    . oculto('compra', nbr(isset($plano['compra']) ? (float)$plano['compra'] : null)) . oculto('limite', nbr(isset($plano['limite']) ? (float)$plano['limite'] : null)) . oculto('prazo', $plano['prazo'] ?? '')
    . '<button class="mini">Usar ' . pi_brl($r['preco']) . ' como alvo</button></form>';
}
// bloco aberto, para uma ação em carteira
function pi_ref_posicao(array $r, string $t, int $qtd, float $medio, array $regras): string {
  $g = ($r['preco'] - $medio) * $qtd;
  return '<div class="referencia"><p class="ref-titulo">Referência de venda em 1 mês</p><p class="ref-preco"><b>' . pi_brl($r['preco']) . '</b> <small class="sobe">' . pi_ref_pct($r['alta']) . ' sobre o fechamento de ' . pi_brl($r['base']) . '</small></p>'
    . '<p class="fraco">' . ($g >= 0 ? 'Vendendo nesse preço, o ganho sobre o seu preço médio seria de ' . pi_brl($g) . '.' : 'Esse preço ainda fica abaixo do seu preço médio: a venda daria ' . pi_brl($g) . '.') . '</p>'
    . pi_ref_botao($r, $t, $regras, 'carteira')
    . '<details class="ajuste"><summary>De onde vem esse número</summary>' . pi_ref_lista($r) . '</details></div>';
}
// uma linha que abre, para uma ordem de compra
function pi_ref_compra(array $r, string $t, array $regras, string $volta): string {
  return '<details class="ajuste ref-ordem"><summary>Referência de venda: <b>' . pi_brl($r['preco']) . '</b> <small class="sobe">' . pi_ref_pct($r['alta']) . '</small></summary>' . pi_ref_botao($r, $t, $regras, $volta, 'ordens') . pi_ref_lista($r) . '</details>';
}
