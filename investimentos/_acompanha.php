<?php
// Acompanhamento: o que cada carteira está fazendo, quanto um sinal rende acima da renda fixa (e com que incerteza),
// por que o painel não indica compra, comparação entre carteiras e alerta de piora de uma estratégia.
// Só lê (a suspensão por piora acontece no piloto da simulação). Nenhum dado pessoal neste arquivo.
declare(strict_types=1);
require_once __DIR__ . '/_lib.php';
require_once __DIR__ . '/_modelo.php';

const PI_DERIVA_OPS = 20;        // operações encerradas ao vivo a partir das quais um resultado negativo conta como piora
const PI_DERIVA_JANELA = 40;     // olha só as mais recentes
const PI_REAMOSTRAS = 2000;
const PI_BLOCO = 5;              // pregões por bloco na reamostragem (preserva a dependência de curto prazo)

// ---------- estado das carteiras ----------
function pi_modo_carteira(string $c): array {
  if (!is_file(PI_DADOS . '/paper.sqlite')) return ['Desligada', ''];
  require_once __DIR__ . '/_oms.php';
  return match (pi_estado($c)) { 'PAPER' => ['Ligada em simulação', 'bom'], 'PAUSED_NEW_RISK' => ['Suspensa: não compra', 'atencao'], 'INCIDENT_LOCKED' => ['Suspensa: incidente', 'ruim'], default => ['Desligada', ''] };
}
// resumo da simulação de uma carteira, sem consultar preços: usa o valor guardado no último pregão
function pi_resumo_simulada(string $c): ?array {
  if (!is_file(PI_DADOS . '/paper.sqlite')) return null;
  require_once __DIR__ . '/_piloto.php';
  return ['nav' => pi_sim('SELECT * FROM daily_nav WHERE portfolio_id=? ORDER BY date DESC LIMIT 1', [$c])->fetch() ?: null, 'caixa' => pi_sim_caixa($c), 'posicoes' => pi_sim_posicoes($c),
    'abertas' => (int)pi_sim('SELECT COUNT(*) FROM orders WHERE portfolio_id=? AND status NOT IN (' . implode(',', array_fill(0, count(PI_FINAIS), '?')) . ')', array_merge([$c], PI_FINAIS))->fetchColumn(),
    'estrategias' => count(pi_modelos_aprovados($c)), 'decisao' => pi_sim('SELECT * FROM decisions WHERE portfolio_id=? ORDER BY id DESC LIMIT 1', [$c])->fetch() ?: null,
    'conciliacao' => pi_sim('SELECT * FROM reconciliations WHERE portfolio_id=? ORDER BY id DESC LIMIT 1', [$c])->fetch() ?: null];
}
// três linhas para o Início: modo, estratégia, dados e última conferência de A, B e C
function pi_quadro_carteiras(int $horaCot): array {
  $quando = fn(?string $iso) => $iso ? date('d/m H:i', strtotime($iso)) : null;
  $a = pi_sql("SELECT fim, ok FROM job_runs WHERE job='conciliacao' ORDER BY id DESC LIMIT 1")->fetch() ?: null;
  $aprovadas = count(pi_aprovacoes_ativas());
  $linhas = ['A' => ['nome' => 'A, consultiva', 'modo' => 'Real: você decide', 'tom' => '',
    'modelo' => $aprovadas ? $aprovadas . ($aprovadas === 1 ? ' regra aprovada' : ' regras aprovadas') : 'nenhuma regra aprovada',
    'dados' => $horaCot ? 'preços de ' . date('d/m H:i', $horaCot) : 'sem cotação agora',
    'conferencia' => ($a ? ((int)$a['ok'] ? 'contas conferidas em ' : 'as contas não conferem em ') . $quando($a['fim']) : 'contas ainda não conferidas')
      . (pi_get('abertura_conferida') !== '' ? '; extrato conferido por você em ' . date('d/m', strtotime(pi_get('abertura_conferida'))) : '; extrato da corretora ainda não conferido'), 'ruim' => $a && !(int)$a['ok']]];
  $sim = is_file(PI_DADOS . '/paper.sqlite');
  if ($sim) require_once __DIR__ . '/_piloto.php';
  $bat = $sim ? (pi_sim("SELECT fim FROM job_runs WHERE job='piloto' ORDER BY id DESC LIMIT 1")->fetchColumn() ?: null) : null;
  foreach (['B' => 'B, automática', 'C' => 'C, adaptativa'] as $c => $nome) {
    [$modo, $tom] = pi_modo_carteira($c); $r = pi_resumo_simulada($c);
    $linhas[$c] = ['nome' => $nome, 'modo' => $modo . ($r ? '' : ' (não preparada)'), 'tom' => $tom,
      'modelo' => $r && $r['estrategias'] ? $r['estrategias'] . ($r['estrategias'] === 1 ? ' estratégia aprovada' : ' estratégias aprovadas') : 'nenhuma estratégia aprovada',
      'dados' => $bat ? 'rodou em ' . $quando($bat) : 'ainda não rodou',
      'conferencia' => $r && $r['conciliacao'] ? ((int)$r['conciliacao']['ok'] ? 'conferida em ' : 'divergência em ') . $quando($r['conciliacao']['at']) : 'sem conferência', 'ruim' => $r && $r['conciliacao'] && !(int)$r['conciliacao']['ok']];
  }
  return $linhas;
}

// ---------- quanto um sinal rende acima da renda fixa ----------
// Média por operação no teste (já sem custos) menos o que a renda fixa líquida renderia no prazo MÁXIMO (comparação dura).
// A faixa é a média mais ou menos dois erros-padrão, agrupando as operações do mesmo mês. Tudo em % por operação.
function pi_sobre_rf(array $s, array $cdi): ?array {
  if (!isset($s['media'], $s['prazo']) || !$cdi) return null;
  $dia = (float)end($cdi); $rf = (pow(1 + $dia * (1 - PI_IR_CDB), (int)$s['prazo']) - 1) * 100;
  $excesso = (float)$s['media'] - $rf; $erro = isset($s['erro']) ? (float)$s['erro'] : null;
  return ['rf' => $rf, 'excesso' => $excesso, 'de' => $erro === null ? null : $excesso - 2 * $erro, 'ate' => $erro === null ? null : $excesso + 2 * $erro, 'n' => $s['n'] ?? null];
}

// ---------- por que não há indicação de compra ----------
// por que uma regra testada não pode ser recomendada
function pi_porque_nao(array $r): string {
  $v = $r['validacao'] ?? []; $t = $r['treino'] ?? [];
  if (!empty($r['aprovada'])) return '';
  if (!empty($r['candidata'])) return 'passou no teste e espera a sua aprovação';
  $p = [];
  if (($v['n'] ?? 0) < 30) $p[] = 'poucas operações na conferência (' . (int)($v['n'] ?? 0) . ')';
  if (($v['media'] ?? 0) <= 0) $p[] = 'média por operação não foi positiva';
  if (($v['anual'] ?? 0) <= ($v['cdb'] ?? 0) + 2) $p[] = 'não rendeu 2 pontos ao ano acima da renda fixa';
  if (isset($t['anual'], $t['cdb']) && $t['anual'] <= $t['cdb']) $p[] = 'perdeu da renda fixa já no período de escolha';
  if (($v['queda'] ?? 0) >= 35) $p[] = 'chegou a cair ' . round($v['queda']) . '%';
  if (isset($r['acaso']) && $r['acaso'] !== null && $r['acaso'] > PI_P_MAX) $p[] = 'não foi melhor que compras ao acaso';
  return $p ? implode('; ', $p) : 'não passou no teste';
}
// frase curta: por que hoje o painel não indica compra (null: há indicação)
function pi_motivo_abstencao(?array $mod, ?array $sin): ?string {
  if (!$mod) return 'O primeiro cálculo ainda não terminou.';
  $regras = array_merge($mod['regras'] ?? [], $mod['curtas'] ?? []);
  $aprovadas = array_filter($regras, fn($r) => !empty($r['aprovada']));
  if (!$aprovadas) {
    $cand = count(array_filter($regras, fn($r) => !empty($r['candidata'])));
    return $cand ? "Há $cand regra(s) que passaram no teste, mas nenhuma foi aprovada por você." : (count($regras) === 1 ? 'A única regra testada não passou no teste.' : 'Nenhuma das ' . count($regras) . ' regras testadas passou no teste.') . ' Ficar na renda fixa é a indicação.';
  }
  if (($sin['data'] ?? '') !== pi_ultimo_fechamento(pi_agora())) return 'Os sinais estão desatualizados' . (!empty($sin['data']) ? ' (são de ' . date('d/m', strtotime($sin['data'])) . ')' : '') . '. Com dado velho, o painel não indica nada.';
  if (!array_filter($sin['itens'] ?? [], fn($s) => !empty($s['aprovada']))) return 'As regras aprovadas não deram sinal nos últimos pregões.';
  return null;
}

// ---------- rendimento acima do CDI, com faixa ----------
// $diarios: excesso de cada pregão (fração). Reamostragem em blocos, com semente fixa: o mesmo dado dá a mesma faixa.
// Devolve [média ao ano, de, até] em fração, ou null com menos de PI_AMOSTRA_MINIMA pregões.
function pi_faixa_anual(array $diarios, int $reamostras = PI_REAMOSTRAS): ?array {
  $x = array_values($diarios); $n = count($x);
  if ($n < PI_AMOSTRA_MINIMA) return null;
  mt_srand(7); $medias = []; $blocos = (int)ceil($n / PI_BLOCO);
  for ($r = 0; $r < $reamostras; $r++) {
    $s = 0.0; $k = 0;
    for ($b = 0; $b < $blocos; $b++) { $i = mt_rand(0, $n - PI_BLOCO); for ($j = 0; $j < PI_BLOCO && $k < $n; $j++, $k++) $s += $x[$i + $j]; }
    $medias[] = $s / $n;
  }
  mt_srand(); sort($medias);
  return [array_sum($x) / $n * 252, $medias[(int)floor(0.025 * ($reamostras - 1))] * 252, $medias[(int)ceil(0.975 * ($reamostras - 1))] * 252];
}
// retornos diários menos o CDI do mesmo intervalo. $serie como em pi_serie_nav: [['data','nav','fluxo'], ...]
function pi_excessos(array $serie, array $cdi): array {
  $r = pi_retornos($serie); $out = []; ksort($cdi);
  for ($i = 1; $i < count($serie); $i++) {
    $d = $serie[$i]['data']; if (!isset($r[$d])) continue;
    $f = 1.0; foreach ($cdi as $k => $v) { if ($k >= $d) break; if ($k >= $serie[$i - 1]['data']) $f *= 1 + $v; }
    $out[$d] = $r[$d] - ($f - 1);
  }
  return $out;
}
// B e C lado a lado e a diferença entre elas nos mesmos pregões
function pi_compara_simuladas(array $cdi): ?array {
  if (!is_file(PI_DADOS . '/paper.sqlite')) return null;
  require_once __DIR__ . '/_piloto.php';
  $r = [];
  foreach (['B', 'C'] as $c) {
    $serie = array_map(fn($x) => ['data' => $x['date'], 'nav' => (int)$x['nav_minor'], 'fluxo' => 0], pi_sim('SELECT date, nav_minor FROM daily_nav WHERE portfolio_id=? ORDER BY date', [$c])->fetchAll());
    $exc = pi_excessos($serie, $cdi); $n = count($serie);
    $r[$c] = ['pregoes' => count($exc), 'retorno' => $n > 1 ? $serie[$n - 1]['nav'] / $serie[0]['nav'] - 1 : null, 'excessos' => $exc, 'faixa' => pi_faixa_anual($exc)];
  }
  $comuns = array_intersect_key($r['B']['excessos'], $r['C']['excessos']);
  $dif = []; foreach ($comuns as $d => $v) $dif[$d] = $v - $r['C']['excessos'][$d];
  $r['diferenca'] = ['pregoes' => count($dif), 'faixa' => pi_faixa_anual($dif)];
  return $r;
}

// ---------- piora de uma estratégia aprovada ----------
function pi_media_liquida_recs(string $versao): array {
  $v = [];
  foreach (pi_sql("SELECT entrada, alvo, perda, prazo, resultado FROM recs WHERE status='encerrada' ORDER BY venda_em DESC, id DESC") as $r) {
    if (pi_regra_chave(['entrada' => $r['entrada'], 'alvo_pct' => $r['alvo'], 'perda_pct' => $r['perda'], 'prazo' => $r['prazo']]) !== $versao) continue;
    $v[] = (float)$r['resultado'] - 200 * PI_CUSTO; if (count($v) >= PI_DERIVA_JANELA) break;
  }
  return ['n' => count($v), 'media' => $v ? array_sum($v) / count($v) : null];
}
// estratégias aprovadas (em qualquer carteira) que pioraram: [versão => ['nome', 'onde' => [...], 'motivos' => [...]]]
function pi_deriva(): array {
  $onde = [];
  foreach (array_keys(pi_aprovacoes_ativas()) as $v) $onde[(string)$v][] = 'A';
  if (is_file(PI_DADOS . '/paper.sqlite')) { require_once __DIR__ . '/_piloto.php'; foreach (['B', 'C'] as $c) foreach (array_keys(pi_modelos_aprovados($c)) as $v) $onde[(string)$v][] = $c; }
  if (!$onde) return [];
  $lab = is_file(PI_DADOS . '/pesquisa.sqlite'); if ($lab) require_once __DIR__ . '/_laboratorio.php';
  $out = [];
  foreach ($onde as $versao => $carteiras) {
    $versao = (string)$versao; $m = [];
    if ($lab && ($u = pi_lab_ultimo($versao)) && $u['situacao'] !== 'CANDIDATA') $m[] = 'não passou no último teste semanal: ' . $u['motivo'];
    $s = pi_media_liquida_recs($versao);
    if ($s['n'] >= PI_DERIVA_OPS && $s['media'] < 0) $m[] = 'média negativa (' . pi_pct($s['media']) . ') nas últimas ' . $s['n'] . ' indicações encerradas';
    if ($lab && is_file(PI_DADOS . '/paper.sqlite')) { $e = pi_lab_evidencia($versao); if ($e['ops'] >= PI_DERIVA_OPS && $e['media'] < 0) $m[] = 'média negativa (' . pi_pct($e['media']) . ') em ' . $e['ops'] . ' operações na carteira C'; }
    if (!$m) continue;
    $nome = $lab ? (pi_lab('SELECT nome FROM hipoteses WHERE versao=?', [$versao])->fetchColumn() ?: null) : null;
    $out[$versao] = ['nome' => $nome ?: 'regra ' . substr($versao, 0, 8), 'onde' => $carteiras, 'motivos' => $m];
  }
  return $out;
}
