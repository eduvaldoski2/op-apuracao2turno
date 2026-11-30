<?php // Tela Desempenho das indicações. Incluída por index.php (acesso direto negado).
$des = pi_desempenho((float)pi_get('sim_capital', '8000')); $a = $des['aprovadas']; $pc = fn($x) => $x === null ? '—' : round($x) . '%'; ?>
<h1 class="titulo-tela">Sinais</h1>
<?php require __DIR__ . '/_seg_sinais.php'; ?>
<?php if ($des['inicio']): ?><section class="heroi">
  <p class="rotulo">Carteira simulada desde <?= date('d/m/Y', strtotime($des['inicio'])) ?></p>
  <p class="valor"><?= pi_pct($des['sim']['total'] ?? null) ?></p>
  <p class="variacao">CDB líquido <?= pi_pct($des['sim']['cdb_total'] ?? null) ?>, Ibovespa <?= pi_pct($des['ibov']) ?></p>
</section><?php endif; ?>
<p class="aviso"><b><?= $des['liberado'] ? 'Critério atingido.' : 'Ainda em teste.' ?></b> Só vale pensar em dinheiro real com <?= PI_MIN_OPS ?> operações simuladas concluídas, <?= PI_MIN_DIAS ?> pregões de acompanhamento, média positiva e carteira simulada acima do CDB líquido.</p>
<?php if (!$des['inicio']): ?><section class="cartao"><p class="vazio folga">Nenhuma recomendação registrada ainda. O registro começa no primeiro cálculo com sinal, feito fora do horário do pregão.</p></section><?php else: ?>
<section class="cartao"><dl class="dados"><div><dt>Operações concluídas</dt><dd><?= (int)$a['encerradas'] ?></dd></div><div><dt>Taxa de acerto</dt><dd><?= $pc($a['acerto']) ?></dd></div><div><dt>Média por operação</dt><dd><?= pi_pct($a['media']) ?></dd></div><div><dt>Pior queda da simulada</dt><dd><?= isset($des['sim']['queda']) ? number_format($des['sim']['queda'], 1, ',', '.') . '%' : '—' ?></dd></div><div><dt>Ganho médio quando acerta</dt><dd><?= pi_pct($a['ganho_medio']) ?></dd></div><div><dt>Perda média quando erra</dt><dd><?= pi_pct($a['perda_media']) ?></dd></div></dl></section>
<p class="nota">Regras sem aprovação, só para comparação: <?= (int)$des['reprovadas']['encerradas'] ?> concluídas, <?= $pc($des['reprovadas']['acerto']) ?> de acerto, média <?= pi_pct($des['reprovadas']['media']) ?>.</p>
<div class="duas">
<?php if ($des['faixas']): ?><section class="cartao"><div class="titulo"><h2>As probabilidades estão certas?</h2></div><div class="rolagem"><table><tr><th>Faixa</th><th>Casos</th><th>Prometido</th><th>Aconteceu</th></tr><?php foreach ($des['faixas'] as $k => $x): ?><tr><td><?= e($k) ?></td><td><?= (int)$x['n'] ?></td><td><?= round($x['prometido']) ?>%</td><td><?= round($x['real']) ?>%</td></tr><?php endforeach; ?></table></div></section><?php endif; ?>
<section class="cartao"><div class="titulo"><h2>Últimas recomendações</h2></div><ul class="lista"><?php foreach ($des['recs'] as $r): ?><li class="lanc"><a class="ativo" href="<?= link_empresa($r['ticker']) ?>"><?= selo_acao($r['ticker']) ?><span><b><?= e(pi_nome($r['ticker'])) ?></b><small><?= e($r['ticker']) ?>, <?= date('d/m', strtotime($r['data'])) ?>, <?= e($r['nome']) ?></small></span></a><span class="fim"><b class="<?= $r['resultado'] !== null ? cor((float)$r['resultado']) : 'zero' ?>"><?= $r['resultado'] !== null ? pi_pct((float)$r['resultado']) : e($r['status']) ?></b><small><?= $r['aprovada'] ? 'aprovada' : 'sem aprovação' ?><?= $r['resultado'] !== null ? ', ' . e($r['status']) : '' ?></small></span></li><?php endforeach; ?></ul></section>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/_acompanha.php'; $cmp = is_file(PI_DADOS . '/paper.sqlite') ? pi_compara_simuladas(pi_cdi()) : null;
if ($cmp): $aa = fn(?float $x) => $x === null ? '—' : pi_pct($x * 100); $faixa = fn(?array $f, int $n) => $f ? $aa($f[0]) . ' ao ano, entre ' . $aa($f[1]) . ' e ' . $aa($f[2]) : "ainda não dá para medir ($n de " . PI_AMOSTRA_MINIMA . ' pregões)'; ?>
<section class="cartao folga" id="b-e-c"><h2>Simulações B e C</h2><p class="fraco">Dinheiro inventado. A faixa mostra onde o rendimento acima do CDI provavelmente está; se ela passa pelo zero, não dá para dizer que ganha da renda fixa.</p>
<dl class="ficha texto"><?php foreach (['B' => 'B, automática', 'C' => 'C, adaptativa'] as $c => $nome): $x = $cmp[$c]; ?><dt><?= $nome ?></dt><dd><?= $x['retorno'] === null ? 'sem histórico' : $aa($x['retorno']) . ' no período' ?>. Acima do CDI: <?= $faixa($x['faixa'], $x['pregoes']) ?>.</dd><?php endforeach; ?>
<dt>B menos C</dt><dd><?= $faixa($cmp['diferenca']['faixa'], $cmp['diferenca']['pregoes']) ?><?php $f = $cmp['diferenca']['faixa']; if ($f && $f[1] <= 0 && $f[2] >= 0): ?>. Não dá para dizer qual é melhor<?php endif; ?>.</dd></dl></section><?php endif; ?>
<?php require __DIR__ . '/_quadro_papel.php';
