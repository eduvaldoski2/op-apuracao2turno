<?php
// Controle de risco da operação automática SIMULADA. Determinístico e recusa por padrão: o que não estiver permitido é vetado.
// Não há código para ambiente real. Nenhum dado pessoal neste arquivo.
declare(strict_types=1);
require_once __DIR__ . '/_calendario.php';

// limites de teste do plano. Os quatro com null ainda não foram decididos pelo dono: sem eles, nenhuma compra passa.
const PI_POLITICA_TESTE = [
  'max_ativo' => 0.20, 'max_setor' => 0.35, 'reserva' => 0.25, 'risco_operacao' => 0.01, 'suspensao_queda' => 0.08, 'max_posicoes' => 5,
  'max_valor_ordem_centavos' => null, 'max_ordens_dia' => null, 'max_giro_dia_centavos' => null, 'max_perda_dia' => null,
  'banda_preco' => 0.05, 'cotacao_idade_max' => 1800, 'custo_lado' => 0.001, 'lote' => 1, 'validade_decisao' => 120, 'fontes' => ['yahoo_simulacao'],
];
const PI_LIMITES_DO_DONO = ['max_valor_ordem_centavos', 'max_ordens_dia', 'max_giro_dia_centavos', 'max_perda_dia'];

function pi_canonico($v): string {
  if (is_array($v) && !array_is_list($v)) ksort($v);
  if (is_array($v)) { $p = []; foreach ($v as $k => $x) $p[] = (array_is_list($v) ? '' : json_encode((string)$k) . ':') . pi_canonico($x); return array_is_list($v) ? '[' . implode(',', $p) . ']' : '{' . implode(',', $p) . '}'; }
  return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
}
// chave que assina políticas e autorizações: fica só no servidor; o programa de pesquisa não a alcança
function pi_chave_risco(string $ambiente = 'paper'): string {
  $arq = PI_DADOS . "/chave_risco_$ambiente";
  if (!is_file($arq)) { if (!is_dir(PI_DADOS)) @mkdir(PI_DADOS, 0700, true); file_put_contents($arq, bin2hex(random_bytes(32)), LOCK_EX); @chmod($arq, 0600); }
  return trim((string)file_get_contents($arq));
}
function pi_assina($dado, string $ambiente = 'paper'): string { return hash_hmac('sha256', pi_canonico($dado), pi_chave_risco($ambiente)); }

function pi_intencao_resumo(array $i): string { unset($i['body_hash']); $i['quantity'] = (int)$i['quantity']; $i['policy_version'] = (int)$i['policy_version']; return hash('sha256', pi_canonico($i)); }

// $i: intenção (order_intent.v1). $c: contexto observado. Devolve ['decision' => ALLOW|DENY, 'codes' => [], 'observed' => []].
function pi_avalia_risco(array $i, array $c): array {
  $cod = []; $obs = []; $pol = $c['politica'] ?? null; $veta = function (string $k) use (&$cod) { if (!in_array($k, $cod, true)) $cod[] = $k; };
  if (($i['environment'] ?? '') !== 'paper' || ($c['ambiente'] ?? '') !== 'paper') $veta('AMBIENTE_NAO_PAPER');
  $estado = $c['estado'] ?? 'OFF'; $venda = ($i['side'] ?? '') === 'sell';
  if ($estado === 'INCIDENT_LOCKED') $veta('INCIDENTE');
  elseif ($estado === 'PAUSED_NEW_RISK') { if (!$venda) $veta('PAUSADO_RISCO_NOVO'); }
  elseif ($estado !== 'PAPER') $veta('CHAVE_DESLIGADA');
  if (!$pol || !($c['politica_assinada'] ?? false)) { $veta('POLITICA_INVALIDA'); return ['decision' => 'DENY', 'codes' => $cod, 'observed' => $obs]; }
  if ((int)($i['policy_version'] ?? -1) !== (int)($c['politica_versao'] ?? -2)) $veta('POLITICA_DIFERENTE');
  foreach (array_keys(PI_POLITICA_TESTE) as $k) if (!array_key_exists($k, $pol) || $pol[$k] === null) { if (!$venda || !in_array($k, PI_LIMITES_DO_DONO, true)) $veta('LIMITE_NAO_DEFINIDO'); }
  $modelo = $c['modelos'][$i['model_version'] ?? ''] ?? null;
  // para vender (reduzir risco) não se exige que a versão continue aprovada; para comprar, sim
  if (!$venda) { if ($modelo === null) $veta('MODELO_NAO_APROVADO'); elseif ($modelo !== '' && $modelo < date('Y-m-d', $c['agora'])) $veta('MODELO_VENCIDO'); }
  if (strtotime((string)($i['expires_at'] ?? '')) <= $c['agora']) $veta('INTENCAO_VENCIDA');
  if (($i['data_manifest'] ?? '') === '' || ($i['data_manifest'] ?? '') !== ($c['manifesto_atual'] ?? null)) $veta('DADOS_MUDARAM');
  $pregao = pi_pregao(date('Y-m-d', $c['agora'])); $hm = (int)date('Hi', $c['agora']);
  if ($pregao === null) $veta('CALENDARIO_NAO_CONFIRMADO'); elseif (!$pregao || $hm < 1000 || $hm >= 1755) $veta('SEM_PREGAO');
  if (!($c['corretora_ok'] ?? false)) $veta('CORRETORA_FORA');
  if (!($c['saude_ok'] ?? false)) $veta('SAUDE');

  $t = (string)($i['instrument_id'] ?? ''); $q = (int)($i['quantity'] ?? 0); $preco = (int)round(((float)($i['limit_price'] ?? 0)) * 100);
  if (!in_array($t, $c['instrumentos'] ?? [], true)) $veta('INSTRUMENTO_DESCONHECIDO');
  if (($i['currency'] ?? '') !== 'BRL' || !in_array($i['side'] ?? '', ['buy', 'sell'], true) || ($i['time_in_force'] ?? '') !== 'DAY') $veta('INTENCAO_INVALIDA');
  if ($q < 1 || $q % max(1, (int)($pol['lote'] ?? 1)) !== 0) $veta('LOTE');
  if ($preco < 1 || abs(((float)($i['limit_price'] ?? 0)) * 100 - $preco) > 1e-6) $veta('TICK');
  $cot = $c['cotacao'] ?? null;
  if (!$cot || ($cot['preco_centavos'] ?? 0) < 1) $veta('COTACAO_AUSENTE');
  else {
    if ($c['agora'] - (int)$cot['hora'] > (int)($pol['cotacao_idade_max'] ?? 0) || !empty($cot['guardada'])) $veta('COTACAO_VELHA');
    if (!in_array($cot['fonte'] ?? '', $pol['fontes'] ?? [], true)) $veta('FONTE_NAO_AUTORIZADA');
    $obs['distancia_preco'] = abs($preco / $cot['preco_centavos'] - 1);
    if ($obs['distancia_preco'] > (float)($pol['banda_preco'] ?? 0)) $veta('PRECO_FORA_DA_BANDA');
  }
  foreach ($c['abertas'] ?? [] as $o) if ($o['instrument_id'] === $t && $o['side'] === $i['side']) $veta('ORDEM_DUPLICADA');

  if ($venda) {
    $livre = (int)($c['posicoes'][$t] ?? 0) - (int)($c['reservado_qtd'][$t] ?? 0); $obs['posicao_livre'] = $livre;
    if ($q > $livre) $veta('SEM_POSICAO');
  } else {
    $valor = $q * $preco; $custos = (int)ceil($valor * 2 * (float)($pol['custo_lado'] ?? 0)); $nav = (int)($c['nav'] ?? 0);
    $total = $valor + (int)ceil($valor * (float)($pol['custo_lado'] ?? 0));
    $obs['valor'] = $valor; $obs['nav'] = $nav; $obs['caixa_livre'] = (int)($c['caixa_livre'] ?? 0);
    if ($total > (int)($c['caixa_livre'] ?? 0)) $veta('SEM_CAIXA');
    if ($nav <= 0) $veta('SEM_CAIXA');
    else {
      $porAtivo = (int)($c['exposicao'][$t] ?? 0) + $valor; $setor = $c['setores'][$t] ?? null; $porSetor = $valor; $tudo = $valor;
      foreach ($c['exposicao'] ?? [] as $x => $v) { $tudo += $v; if ($setor !== null && ($c['setores'][$x] ?? null) === $setor) $porSetor += $v; }
      $obs['peso_ativo'] = $porAtivo / $nav; $obs['peso_setor'] = $porSetor / $nav; $obs['peso_total'] = $tudo / $nav;
      if ($obs['peso_ativo'] > (float)($pol['max_ativo'] ?? 0) + 1e-9) $veta('CONCENTRACAO_ATIVO');
      if ($setor === null || $setor === '') $veta('SETOR_DESCONHECIDO');
      elseif ($obs['peso_setor'] > (float)($pol['max_setor'] ?? 0) + 1e-9) $veta('CONCENTRACAO_SETOR');
      if ($obs['peso_total'] > 1 - (float)($pol['reserva'] ?? 1) + 1e-9) $veta('EXPOSICAO_TOTAL');
      if (!isset($c['exposicao'][$t]) && count($c['exposicao'] ?? []) >= (int)($pol['max_posicoes'] ?? 0)) $veta('MAXIMO_POSICOES');
      // perda possível até a saída, com custos, não passa do orçamento de risco
      $stop = (int)($c['stop_centavos'] ?? 0);
      if ($stop < 1 || $stop >= $preco) $veta('SEM_STOP');
      else { $obs['perda_possivel'] = $q * ($preco - $stop) + $custos; if ($obs['perda_possivel'] > (float)($pol['risco_operacao'] ?? 0) * $nav) $veta('RISCO_POR_OPERACAO'); }
      $pico = max((int)($c['pico'] ?? $nav), $nav); $obs['queda'] = $pico > 0 ? 1 - $nav / $pico : 1;
      if ($obs['queda'] >= (float)($pol['suspensao_queda'] ?? 0)) $veta('QUEDA_MAXIMA');
      if (($pol['max_perda_dia'] ?? null) !== null) { $ini = (int)($c['nav_inicio_dia'] ?? $nav); $obs['perda_dia'] = $ini > 0 ? max(0, 1 - $nav / $ini) : 1; if ($obs['perda_dia'] >= (float)$pol['max_perda_dia']) $veta('PERDA_DO_DIA'); }
    }
    if (($pol['max_valor_ordem_centavos'] ?? null) !== null && $valor > (int)$pol['max_valor_ordem_centavos']) $veta('VALOR_DA_ORDEM');
    if (($pol['max_ordens_dia'] ?? null) !== null && (int)($c['ordens_hoje'] ?? 0) >= (int)$pol['max_ordens_dia']) $veta('ORDENS_DO_DIA');
    if (($pol['max_giro_dia_centavos'] ?? null) !== null && (int)($c['giro_hoje'] ?? 0) + $valor > (int)$pol['max_giro_dia_centavos']) $veta('GIRO_DO_DIA');
  }
  return ['decision' => $cod ? 'DENY' : 'ALLOW', 'codes' => $cod, 'observed' => $obs];
}

// maior quantidade que respeita risco por operação, concentração, reserva e caixa livre
function pi_tamanho(array $pol, int $nav, int $caixaLivre, int $preco, int $stop, int $jaNoAtivo, int $jaTotal): int {
  if ($nav <= 0 || $preco <= 0 || $stop <= 0 || $stop >= $preco) return 0;
  $porUnidade = $preco - $stop + 2 * $preco * $pol['custo_lado'];
  $q = min(floor($pol['risco_operacao'] * $nav / $porUnidade), floor(($pol['max_ativo'] * $nav - $jaNoAtivo) / $preco),
    floor(((1 - $pol['reserva']) * $nav - $jaTotal) / $preco), floor($caixaLivre / ($preco * (1 + $pol['custo_lado']))));
  if (($pol['max_valor_ordem_centavos'] ?? null) !== null) $q = min($q, floor($pol['max_valor_ordem_centavos'] / $preco));
  $lote = max(1, (int)$pol['lote']);
  return (int)max(0, $q - fmod(max(0, $q), $lote));
}

// autorização de uso único e curta, presa ao conteúdo da intenção e à reserva
function pi_autoriza(array $intencao, string $reserva, int $agora, int $validade): array {
  $a = ['intent_hash' => pi_intencao_resumo($intencao), 'reservation_id' => $reserva, 'nonce' => bin2hex(random_bytes(16)), 'expiry' => $agora + $validade, 'environment' => 'paper'];
  return $a + ['signature' => pi_assina($a)];
}
// devolve o motivo da recusa, ou null se a autorização vale para esta intenção, agora
function pi_confere_autorizacao(array $intencao, array $a, int $agora): ?string {
  $s = $a['signature'] ?? ''; $corpo = array_intersect_key($a, array_flip(['intent_hash', 'reservation_id', 'nonce', 'expiry', 'environment']));
  if (!hash_equals(pi_assina($corpo), (string)$s)) return 'assinatura inválida';
  if ($corpo['environment'] !== 'paper') return 'ambiente inválido';
  if ((int)$corpo['expiry'] < $agora) return 'autorização vencida';
  if (!hash_equals($corpo['intent_hash'], pi_intencao_resumo($intencao))) return 'a intenção mudou depois de autorizada';
  return null;
}
