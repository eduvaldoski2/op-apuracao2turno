<?php
// Nota do método (0 a 100) e ficha de cada ação. Nenhum dado pessoal neste arquivo.
// Segue a mesma conta de scripts/modelo/modelos.py (pontua) nas partes que não dependem de modelo estatístico.
// Probabilidade (20 pontos) e retorno esperado (15 pontos) só podem ser calculados por um modelo aprovado:
// enquanto não houver, ficam sem valor e a nota é mostrada sobre os 65 pontos calculáveis.
declare(strict_types=1);

const PI_NOTA_VERSAO = 'ficha-1.1';
const PI_PESOS = ['saude' => 25, 'desconto' => 20, 'catalisadores' => 10, 'dividendos' => 5, 'liquidez' => 5];
const PI_PESOS_MODELO = ['probabilidade' => 20, 'retorno_risco' => 15];
const PI_NOMES_PARTE = ['saude' => 'Saúde financeira', 'desconto' => 'Desconto', 'probabilidade' => 'Probabilidade e prazo', 'retorno_risco' => 'Retorno esperado e risco',
  'catalisadores' => 'Gatilhos recentes', 'dividendos' => 'Proventos', 'liquidez' => 'Liquidez'];
const PI_SAUDE_MIN = 0.55;
const PI_MIN_PREGOES = 252;
const PI_BALANCO_MAX_DIAS = 400;
const PI_STATUS = ['comprar' => ['Comprar', 'bom'], 'aguardar_preco' => ['Aguardar preço', ''], 'monitorar' => ['Monitorar', ''], 'manter' => ['Manter', ''],
  'revisar' => ['Revisar', 'ruim'], 'realizar_lucro' => ['Realizar lucro', 'bom'], 'encerrar' => ['Encerrar', 'ruim'], 'dados_insuficientes' => ['Dados insuficientes', '']];

function pi_lim01(float $x): float { return max(0.0, min(1.0, $x)); }
function pi_mediana(array $v): ?float {
  if (!$v) return null; sort($v); $n = count($v); return $n % 2 ? (float)$v[intdiv($n, 2)] : ($v[intdiv($n, 2) - 1] + $v[intdiv($n, 2)]) / 2;
}
function pi_num1(float $v, int $casas = 0): string { return number_format(abs($v), $casas, ',', '.'); }

// números que saem do histórico de preços de uma ação
function pi_nota_precos(array $h): array {
  $c = $h['c']; $n = count($c); $u = $n - 1; $liq = array_slice($h['v'], -60);   // v já é o volume em reais
  $ano = array_slice($c, -252); $ret = fn(int $k) => $n > $k ? $c[$u] / $c[$u - $k] - 1 : null;
  return ['pregoes' => $n, 'data' => $h['d'][$u], 'preco' => (float)$h['ult'], 'liq' => pi_mediana($liq), 'queda252' => $c[$u] / max($ano) - 1,
    'acima_min' => $c[$u] / min($ano) - 1, 'r2' => $ret(2), 'r5' => $ret(5), 'r20' => $ret(20), 'dy' => pi_dy($h)];
}

// nota, filtros e motivos de uma ação. $exSetor: retorno de 20 pregões menos a mediana do setor
function pi_nota_monta(array $p, ?float $exSetor, ?array $e, ?array $fatos): array {
  $s = $e['saude'] ?? null; $nota = $s['nota'] ?? null; $cresc = $s['cresc_lucro'] ?? null;
  $entrega = $e['entrega'] ?? null; $idadeBalanco = $entrega ? (int)floor((strtotime($p['data']) - strtotime($entrega)) / 86400) : null;
  $balancoVelho = $idadeBalanco === null || $idadeBalanco > PI_BALANCO_MAX_DIAS;

  $faltas = [];
  if ($nota === null) $faltas[] = 'sem números da CVM suficientes para a nota de saúde';
  if ($p['pregoes'] < PI_MIN_PREGOES) $faltas[] = 'menos de um ano de histórico de preços';
  if ($balancoVelho && $nota !== null) $faltas[] = 'balanço antigo demais';

  $filtros = [
    ['Saúde financeira mínima', $nota !== null && $nota >= PI_SAUDE_MIN, $nota === null ? 'sem nota' : 'nota ' . pi_num1($nota * 100) . ' de 100; mínimo ' . pi_num1(PI_SAUDE_MIN * 100)],
    ['Patrimônio positivo', ($s['patrimonio'] ?? 0) > 0, ($s['patrimonio'] ?? null) === null ? 'sem dado' : (($s['patrimonio'] ?? 0) > 0 ? 'sim' : 'não')],
    ['Liquidez', ($p['liq'] ?? 0) >= PI_LIQUIDEZ, 'R$ ' . pi_num1(($p['liq'] ?? 0) / 1e6, 1) . ' milhões por dia; mínimo R$ 5 milhões'],
    ['Um ano de histórico', $p['pregoes'] >= PI_MIN_PREGOES, $p['pregoes'] . ' pregões'],
  ];

  // desconto: distância da máxima de um ano e atraso em relação ao setor; queda com piora forte de lucro vale pouco
  $d = [pi_lim01(-$p['queda252'] / 0.35)]; if ($exSetor !== null) $d[] = pi_lim01(-$exSetor / 0.10);
  $desconto = array_sum($d) / count($d); if ($cresc !== null && $cresc < -0.3) $desconto *= 0.3;

  $fato = null;
  if ($fatos !== null) { $ate = $p['data']; $desde = date('Y-m-d', strtotime("$ate -28 days")); foreach ($fatos as $dia => $assunto) if ($dia > $desde && $dia <= $ate && (!$fato || $dia > $fato[0])) $fato = [$dia, $assunto]; }
  $resultadoRecente = $idadeBalanco !== null && $idadeBalanco >= 0 && $idadeBalanco <= 20;
  $confirma = ($p['r2'] ?? 0) > 0;

  $partes = [
    'saude' => $nota ?? 0.0,
    'desconto' => $desconto,
    'catalisadores' => 0.5 * (int)$confirma + 0.5 * (int)($fato !== null || $resultadoRecente),
    'dividendos' => pi_lim01(($p['dy'] ?? 0) / 8),
    'liquidez' => $p['liq'] > 0 ? pi_lim01((log10($p['liq']) - 6.7) / 1.3) : 0.0,
  ];
  $pontos = []; foreach ($partes as $k => $v) $pontos[$k] = round($v * PI_PESOS[$k], 1);

  $favor = []; $contra = [];
  if ($p['queda252'] <= -0.15) $favor[] = 'Está ' . pi_num1($p['queda252'] * 100) . '% abaixo do maior fechamento em um ano.';
  if ($nota !== null && $nota >= 0.7) $favor[] = 'Saúde financeira forte pelos balanços da CVM.';
  if (($p['dy'] ?? 0) >= 5) $favor[] = 'Pagou ' . pi_num1($p['dy'], 1) . '% do preço em proventos em 12 meses (histórico, não garantido).';
  if ($confirma) $favor[] = 'Parou de cair: subiu nos dois últimos pregões.';
  if ($nota !== null && $nota < PI_SAUDE_MIN) $contra[] = 'Saúde financeira abaixo do mínimo do método.';
  if ($cresc !== null && $cresc < -0.3) $contra[] = 'O lucro caiu ' . pi_num1($cresc * 100) . '% em um ano: a queda do preço pode ter motivo.';
  if ($exSetor !== null && $exSetor <= -0.10) $contra[] = 'Caiu muito mais que o setor em 20 pregões: procure o motivo antes de comprar.';
  if ($p['queda252'] > -0.05) $contra[] = 'Está perto do maior fechamento em um ano: pouco desconto.';
  if ($fato) $contra[] = 'Há fato relevante de ' . date('d/m', strtotime($fato[0])) . ' para ler' . ($fato[1] !== '' ? ': ' . $fato[1] : '') . '.';
  if (!$confirma) $contra[] = 'Ainda não há sinal de que a queda parou.';
  if (($p['liq'] ?? 0) < PI_LIQUIDEZ) $contra[] = 'Negocia pouco: pode ser difícil vender no preço desejado.';

  return ['preco' => $p['preco'], 'data' => $p['data'], 'queda252' => $p['queda252'], 'acima_min' => $p['acima_min'], 'r5' => $p['r5'], 'r20' => $p['r20'], 'ex_setor' => $exSetor,
    'dy' => $p['dy'], 'liq' => $p['liq'], 'saude' => $nota, 'testes' => $s ? ['melhora' => $s['melhora'], 'niveis' => $s['niveis']] : null,
    'balanco' => $e['ref'] ?? null, 'entrega' => $entrega, 'pontos' => $pontos, 'total' => round(array_sum($pontos), 1), 'filtros' => $filtros, 'faltas' => $faltas,
    'passa' => !$faltas && !array_filter($filtros, fn($f) => !$f[1]), 'favor' => array_slice($favor, 0, 3), 'contra' => array_slice($contra, 0, 3), 'fato' => $fato];
}

// calcula a nota de todas as ações acompanhadas pelo modelo, com os fechamentos já baixados
function pi_notas_calcula(array $extras = []): array {
  $u = pi_universo(); $precos = [];
  foreach (array_unique(array_merge(array_keys($u), $extras)) as $t) { $h = pi_hist($t); if ($h && count($h['c']) > 30) $precos[$t] = pi_nota_precos($h); }
  if (!$precos) return ['data' => null, 'itens' => []];
  $dia = max(array_column($precos, 'data')); $porSetor = [];
  foreach ($precos as $t => $p) if (isset($u[$t]) && $p['r20'] !== null && $p['data'] === $dia) $porSetor[$u[$t][1]][] = $p['r20'];
  $medianas = array_map(fn($v) => count($v) >= 3 ? pi_mediana($v) : null, $porSetor);
  $fatos = pi_json('fatos'); $itens = [];
  foreach ($precos as $t => $p) {
    $m = $medianas[$u[$t][1] ?? ''] ?? null;
    $itens[$t] = pi_nota_monta($p, $m === null || $p['r20'] === null ? null : $p['r20'] - $m, pi_empresa($t), $fatos['t'][$t] ?? null);
    if ($p['data'] < date('Y-m-d', strtotime("$dia -10 days"))) { $itens[$t]['faltas'][] = 'preços desatualizados'; $itens[$t]['passa'] = false; }
  }
  return ['versao' => PI_NOTA_VERSAO, 'data' => $dia, 'fundamentos' => pi_fundamentos()['gerado'], 'fatos_ate' => $fatos['ate'] ?? null, 'quando' => date('c'), 'itens' => $itens];
}

// notas guardadas; refaz quando mudam os preços, os balanços ou a versão
function pi_notas(): array {
  static $n = null; if ($n !== null) return $n;
  $ibov = PI_DADOS . '/hist/BVSP.json.gz'; $arq = PI_DADOS . '/notas.json'; $v = pi_json('notas');
  if ($v && ($v['versao'] ?? '') === PI_NOTA_VERSAO && ($v['fundamentos'] ?? null) === pi_fundamentos()['gerado'] && (!is_file($ibov) || filemtime($arq) >= filemtime($ibov))) return $n = $v;
  $n = pi_notas_calcula();
  if ($n['data']) file_put_contents($arq, json_encode($n, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX);
  return $n;
}

// status da ficha. $pos: posição na carteira; $regra: preços que o dono anotou; $sinal: indicação de regra aprovada
function pi_nota_status(array $n, ?array $pos, ?array $regra, ?float $preco, ?array $sinal, bool $liberado): array {
  $preco = $preco ?: $n['preco'];
  if ($pos) {
    if (!empty($regra['limite']) && $preco <= (float)$regra['limite']) return ['encerrar', 'O preço está no limite de saída que você anotou.'];
    if (!empty($regra['alvo']) && $preco >= (float)$regra['alvo']) return ['realizar_lucro', 'O preço chegou à meta que você anotou.'];
    if ($n['faltas']) return ['revisar', 'Faltam dados para acompanhar: ' . $n['faltas'][0] . '.'];
    if (!$n['passa']) return ['revisar', 'A ação deixou de passar nos filtros do método.'];
    return ['manter', 'Passa nos filtros e não chegou à meta nem ao limite que você anotou.'];
  }
  if ($n['faltas']) return ['dados_insuficientes', ucfirst($n['faltas'][0]) . '.'];
  if ($n['passa'] && $sinal && $liberado) {
    $teto = $sinal['preco'] * (1 + PI_GAP_MAX);
    return $preco <= $teto ? ['comprar', 'Regra aprovada nos testes e no acompanhamento ao vivo, dentro do preço máximo.'] : ['aguardar_preco', 'Há sinal, mas o preço passou do máximo de entrada.'];
  }
  if (!$n['passa']) return ['monitorar', 'Não passa nos filtros: ' . mb_strtolower(array_values(array_filter($n['filtros'], fn($f) => !$f[1]))[0][0]) . '.'];
  return ['monitorar', $sinal ? 'Há um sinal ainda em teste; não use dinheiro real.' : 'Passa nos filtros, mas não há regra comprovada que indique compra.'];
}

// o que o painel sabe sobre uma ação, com o status, para telas e para exportar
function pi_ficha_acao(string $t, array $cart, array $regras, ?float $preco): ?array {
  static $base = null, $sinais = null, $liberado = null;
  if ($base === null) {
    $base = pi_notas();
    $sinais = []; foreach (pi_json('sinais')['itens'] ?? [] as $s) if (!empty($s['aprovada'])) $sinais[$s['ticker']] = $s;
    $liberado = $sinais ? (bool)pi_desempenho((float)pi_get('sim_capital', '8000'))['liberado'] : false;
  }
  $n = $base['itens'][$t] ?? (pi_notas_calcula([$t])['itens'][$t] ?? null); if (!$n) return null;
  $pos = $cart['posicoes'][$t] ?? null; if ($pos && empty($pos['qtd'])) $pos = null;
  $sinal = $sinais[$t] ?? null;
  [$st, $motivo] = pi_nota_status($n, $pos, $regras[$t] ?? null, $preco, $sinal, $liberado);
  return $n + ['ticker' => $t, 'status' => $st, 'motivo' => $motivo, 'sinal' => $sinal];
}

// formato de saída do documento do método (seção 30). Campos sem cálculo comprovado saem nulos.
function pi_ficha_exporta(array $f): array {
  $s = $f['sinal'];
  $limites = ['Probabilidades, retorno esperado, quantidade e lucro projetado não são calculados: nenhum modelo foi aprovado para isso.',
    'Preços do Yahoo Finance (fechamento); balanços e fatos relevantes dos dados abertos da CVM.', 'A comparação com o histórico do próprio preço sobre patrimônio não entra no desconto do painel.'];
  return ['as_of' => $f['data'], 'ticker' => $f['ticker'], 'status' => $f['status'], 'status_reason' => $f['motivo'],
    'price' => $f['preco'], 'price_source' => 'Yahoo Finance, fechamento', 'max_entry' => $s ? round($s['preco'] * (1 + PI_GAP_MAX), 2) : null,
    'target' => $s['alvo'] ?? null, 'stop' => $s['perda'] ?? null, 'horizon_trading_days' => $s['prazo'] ?? null,
    'probability_target_before_stop' => null, 'probability_stop_first' => null, 'probability_timeout' => null, 'expected_net_return' => null,
    'potential_net_profit_brl' => null, 'benchmark_net_return' => null, 'dividends_confirmed_brl' => null, 'quantity' => null,
    'data_quality' => $f['faltas'] ? 'insuficiente' : 'parcial', 'model_version' => PI_NOTA_VERSAO,
    'score' => ['points' => $f['total'], 'computable_max' => array_sum(PI_PESOS), 'scale_max' => 100, 'parts' => $f['pontos']],
    'filters' => array_map(fn($x) => ['name' => $x[0], 'passed' => $x[1], 'detail' => $x[2]], $f['filtros']),
    'evidence' => ['favor' => $f['favor'], 'contra' => $f['contra'], 'balance_sheet_date' => $f['balanco'], 'balance_sheet_delivery' => $f['entrega'], 'material_fact' => $f['fato']],
    'limitations' => array_merge($f['faltas'], $limites)];
}
