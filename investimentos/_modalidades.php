<?php // As quatro carteiras lado a lado: A (real), B e C (simulação) e S (só registro). Só lê. Incluído por _tela_carteira.php.
// A conta que vale: só a A tem dinheiro de verdade. Nada de B, C ou S entra no patrimônio.
if (!defined('PI_DADOS')) exit;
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
// carteira sombra: toda indicação registrada, seguida ou não, e o que teria acontecido
function pi_resumo_sombra(): array {
  $g = function (array $l): array {
    $f = array_values(array_filter($l, fn($r) => $r['status'] === 'encerrada')); $liq = array_map(fn($r) => $r['resultado'] - 200 * PI_CUSTO, $f);
    return ['total' => count($l), 'abertas' => count(array_filter($l, fn($r) => $r['status'] === 'aberta')), 'encerradas' => count($f), 'media' => $f ? array_sum($liq) / count($f) : null];
  };
  $recs = pi_sql('SELECT aprovada, status, resultado FROM recs')->fetchAll();
  return ['aprovadas' => $g(array_values(array_filter($recs, fn($r) => $r['aprovada']))), 'observacao' => $g(array_values(array_filter($recs, fn($r) => !$r['aprovada'])))];
}
$qual = in_array($_GET['c'] ?? '', ['A', 'B', 'C', 'S'], true) ? $_GET['c'] : '';
$nomes = ['A' => 'A. Consultiva', 'B' => 'B. Automática controlada', 'C' => 'C. Automática adaptativa', 'S' => 'S. Sombra'];
$link = fn(string $c) => './?aba=carteira&amp;v=carteiras' . ($c === '' ? '' : "&amp;c=$c");
$centavos = fn(int $v) => pi_brl($v / 100);
$linha = fn(string $r, string $x) => '<div><dt>' . e($r) . '</dt><dd>' . $x . '</dd></div>';
echo '<div class="modalidades">';
echo segmentos(['' => ['Todas', $link('')], 'A' => ['A', $link('A')], 'B' => ['B', $link('B')], 'C' => ['C', $link('C')], 'S' => ['S', $link('S')]], $qual, 'Escolher carteira'); ?>
<p class="aviso"><b>Dinheiro de verdade: só a carteira A, <?= pi_brl($pat) ?>.</b> B e C são simulação com dinheiro inventado e a S é só um registro. Nada delas entra no seu patrimônio.</p>
<?php foreach ($nomes as $c => $nome): if ($qual !== '' && $qual !== $c) continue;
  [$modo, $tom] = $c === 'A' ? ['Real, você decide', ''] : ($c === 'S' ? ['Virtual', ''] : pi_modo_carteira($c)); ?>
<section class="cartao folga" id="carteira-<?= $c ?>"><div class="titulo"><h2><?= e($nome) ?></h2><span class="selo <?= $tom ?>"><?= e($modo) ?></span></div>
<?php if ($c === 'A'): ?>
  <dl class="dados"><?= $linha('Patrimônio', pi_brl($pat)) . $linha('Em ações', pi_brl($valorAcoes)) . $linha('Em dinheiro', pi_brl($caixa)) . $linha('Reservado em ordens', pi_brl($reservado)) ?></dl>
  <p class="fraco">As ordens são suas, na corretora. O painel só registra o que você confirma. <a href="./?aba=carteira">Ver posições</a></p>
<?php elseif ($c === 'S'): $s = pi_resumo_sombra(); ?>
  <p class="fraco">Guarda toda indicação do modelo, seguida ou não, e confere o que teria acontecido, já com os custos. Não tem dinheiro.</p>
  <table><tr><th>Indicações</th><th>De regras aprovadas</th><th>Só para observar</th></tr>
  <?php foreach (['total' => 'Registradas', 'abertas' => 'Em andamento', 'encerradas' => 'Encerradas'] as $k => $r): ?><tr><td><?= $r ?></td><td><?= $s['aprovadas'][$k] ?></td><td><?= $s['observacao'][$k] ?></td></tr><?php endforeach; ?>
  <tr><td>Média por operação</td><td><?= $s['aprovadas']['media'] === null ? '—' : pi_pct($s['aprovadas']['media']) ?></td><td><?= $s['observacao']['media'] === null ? '—' : pi_pct($s['observacao']['media']) ?></td></tr></table>
  <p class="fraco"><a href="./?aba=desempenho">Ver o desempenho das indicações</a></p>
<?php else: $r = pi_resumo_simulada($c); if (!$r): ?>
  <p class="vazio">A simulação ainda não foi preparada. <a href="./?aba=automacao">Abrir a simulação</a></p>
<?php else: ?>
  <dl class="dados"><?= $linha('Valor fictício', $r['nav'] ? $centavos((int)$r['nav']['nav_minor']) : $centavos($r['caixa'])) . $linha('Dinheiro fictício', $centavos($r['caixa'])) . $linha('Ordens abertas', (string)$r['abertas']) . $linha('Estratégias admitidas', (string)$r['estrategias']) ?></dl>
  <?php if ($r['posicoes']): ?><p class="fraco">Ações simuladas: <?= e(implode(', ', array_map(fn($t, $q) => "$q $t", array_keys($r['posicoes']), $r['posicoes']))) ?>.</p><?php else: ?><p class="fraco">Nenhuma ação simulada.</p><?php endif; ?>
  <?php if ($r['decisao']): ?><p class="fraco">Última decisão, em <?= date('d/m', strtotime($r['decisao']['date'])) ?>: <?= $r['decisao']['kind'] === 'ABSTEVE' ? 'não fez nada, ' : '' ?><?= e($r['decisao']['reason']) ?><?= $r['decisao']['ticker'] ? ' (' . e($r['decisao']['ticker']) . ')' : '' ?>.</p><?php endif; ?>
  <p class="fraco">Última conferência com a corretora simulada: <?= $r['conciliacao'] ? date('d/m H:i', strtotime($r['conciliacao']['at'])) . ($r['conciliacao']['ok'] ? ', sem diferença' : ', com diferença') : 'ainda não houve' ?>. <a href="./?aba=automacao">Abrir a simulação</a></p>
<?php endif; endif; ?>
</section>
<?php endforeach; echo '</div>';
