<?php // Tela Sinais: oportunidades do modelo. Incluída por index.php (acesso direto negado).
$sin = pi_json('sinais'); $mod = pi_modelo(); $not = pi_json('noticias');
$boas = $mod ? array_values(array_filter($sin['itens'] ?? [], fn($s) => $s['aprovada'])) : [];
$ruins = $mod ? array_values(array_filter($sin['itens'] ?? [], fn($s) => !$s['aprovada'])) : [];
$des = $mod ? pi_desempenho((float)pi_get('sim_capital', '8000')) : null; ?>
<h1 class="titulo-tela">Sinais</h1>
<?php require __DIR__ . '/_seg_sinais.php'; ?>
<?php if ($desligado): ?><p class="aviso"><b>Os sinais estão desligados.</b> Falta ligar a tarefa automática na hospedagem: é ela que testa as regras e calcula as oportunidades. Até lá o painel não indica compras.</p>
<?php endif; ?>
<?php if (!$mod): if (!$desligado): ?><p class="aviso">O modelo ainda não fez o primeiro teste. Ele leva alguns minutos.</p><?php endif; ?>
<?php else: ?>
<section class="heroi">
  <p class="rotulo">Oportunidades no fechamento de <?= !empty($sin['data']) ? date('d/m', strtotime($sin['data'])) : '—' ?></p>
  <p class="valor"><?= count($boas) ?></p>
  <p class="variacao">A compra vale para o pregão seguinte.</p>
</section>
<?php if (!$des['liberado']): ?><p class="aviso"><b>Em teste: não use dinheiro real.</b> As indicações estão numa carteira simulada (<?= (int)$des['aprovadas']['encerradas'] ?> de <?= PI_MIN_OPS ?> operações concluídas, <?= (int)$des['dias'] ?> de <?= PI_MIN_DIAS ?> pregões).</p><?php endif; ?>
<?php if (!array_filter($mod['regras'], fn($r) => $r['aprovada'])): ?><section class="cartao"><p class="vazio folga"><b>Nenhuma regra passou no teste.</b> Nos dados históricos, nenhuma superou o CDB com folga depois de custos e imposto. O painel não recomenda compras.</p></section>
<?php elseif (!$boas): ?><section class="cartao"><p class="vazio folga">Nenhuma oportunidade pelas regras aprovadas neste fechamento. Esperar também é uma decisão.</p></section><?php endif;
$cartaoSinal = function (array $s, bool $boa, array $series, int $n) use ($caixa, $reservado, $pat): void { $qtd = (int)floor(max(0, min($caixa - $reservado, $pat / PI_VAGAS)) / $s['preco']); ?>
<section class="cartao">
  <div class="cab-sinal"><a class="ativo" href="<?= link_empresa($s['ticker']) ?>"><?= selo_acao($s['ticker']) ?><span><b><?= e(pi_nome($s['ticker'])) ?></b><small><?= e($s['ticker']) ?>, <?= e($s['setor']) ?></small></span></a><span class="fim"><b class="<?= cor($s['dia']) ?>"><?= var_pct($s['dia']) ?></b><small>no dia</small></span></div>
  <p><span class="selo<?= $boa ? ' bom' : '' ?>"><?= e($s['regra']) ?></span></p>
  <dl class="dados"><div><dt>Comprar até</dt><dd><?= pi_brl($s['preco'] * (1 + PI_GAP_MAX)) ?></dd><small>referência <?= pi_brl($s['preco']) ?></small></div><div><dt>Vender em</dt><dd class="sobe"><?= pi_brl($s['alvo']) ?></dd><small><?= pi_pct(($s['alvo'] / $s['preco'] - 1) * 100) ?></small></div><div><dt>Sair se cair a</dt><dd class="cai"><?= pi_brl($s['perda']) ?></dd><small><?= pi_pct(($s['perda'] / $s['preco'] - 1) * 100) ?></small></div><div><dt>Prazo máximo</dt><dd><?= (int)$s['prazo'] ?> pregões</dd><small><?= number_format($s['alvo_pct'] / $s['perda_pct'], 2, ',', '.') ?> de ganho por 1 de risco</small></div></dl>
  <?php if ($boa): ?><p class="fraco"><?= $qtd ? 'Quantidade sugerida (até 20% do patrimônio): ' . $qtd . ' ações, ' . pi_brl($qtd * $s['preco']) . '.' : 'Sem saldo livre, já descontadas as ordens.' ?></p><?php endif; ?>
  <details class="ajuste" id="sinal-<?= e($s['ticker']) ?>-<?= $n ?>"><summary>Gráfico, riscos e notícias<?= !empty($s['fato']) ? ' (há fato relevante)' : '' ?></summary>
    <?= grafico_preco($s['ticker'], $series, ['alvo' => (float)$s['alvo'], 'sair' => (float)$s['perda']], "-op$n") ?>
    <?php if (!empty($s['fato'])): ?><p class="aviso">Fato relevante à CVM em <?= date('d/m', strtotime($s['fato'][0])) ?>: <?= e($s['fato'][1] ?: 'sem assunto informado') ?></p><?php elseif (!empty($s['fatos_ate'])): ?><p class="fraco">Sem fato relevante nos 5 dias anteriores (base da CVM conferida até <?= date('d/m', strtotime($s['fatos_ate'])) ?>; ela é semanal).</p><?php endif; ?>
    <p class="fraco"><b>Deixa de valer se:</b> abrir acima do limite de compra; cair até <?= pi_brl($s['perda']) ?>; a empresa publicar fato relevante ruim; passarem <?= (int)$s['prazo'] ?> pregões sem chegar ao alvo.</p>
    <h3 class="sub">Números do teste</h3>
    <dl class="ficha"><dt>No teste de validação</dt><dd><?= round($s['acerto']) ?>% de acerto, média <?= pi_pct($s['media']) ?></dd><?php if (isset($s['ficha']['risco'])): ?><dt>Saiu pelo limite de perda</dt><dd><?= round($s['ficha']['risco']) ?>% das vezes</dd><?php endif; ?><?php if ($s['dy'] !== null): ?><dt>Dividendos em 12 meses</dt><dd><?= number_format($s['dy'], 1, ',', '.') ?>%</dd><?php endif; ?><?php foreach ($s['fatores'] as $nome => $x): ?><dt><?= e($nome) ?> em 5 pregões</dt><dd class="<?= cor($x) ?>"><?= pi_pct($x) ?></dd><?php endforeach; ?></dl>
    <table><tr><th>Depois de</th><th>No lucro</th><th>Retorno médio</th></tr><?php foreach ($s['ficha']['horizontes'] as $pz => $x): if (!$x) continue; ?><tr><td><?= (int)$pz ?> pregões</td><td><?= round($x['prob']) ?>%</td><td><?= pi_pct($x['media']) ?></td></tr><?php endforeach; ?></table><p class="fraco">Frequências do histórico, ainda não conferidas ao vivo.</p>
    <h3 class="sub">Notícias recentes (leia antes de comprar)</h3><?= noticias($s['noticias']) ?>
  </details>
  <?php if ($boa): ?><a class="botao cheio" href="./?aba=registrar&amp;ticker=<?= e($s['ticker']) ?>&amp;preco=<?= e(nbr((float)$s['preco'])) ?>&amp;qtd=<?= $qtd ?>&amp;alvo=<?= e(nbr((float)$s['alvo'])) ?>&amp;limite=<?= e(nbr((float)$s['perda'])) ?>&amp;n=<?= (int)$s['prazo'] ?>#compra">Comprei: registrar</a><p></p><?php endif; ?>
</section>
<?php };
$n = 0; if ($boas): ?><div class="duas"><?php foreach ($boas as $s) $cartaoSinal($s, true, $periodos($s['ticker']), $n++); ?></div><?php endif;
if ($ruins): ?><details class="ajuste" id="reprovadas"><summary>Sinais de regras reprovadas (<?= count($ruins) ?>): não são recomendação</summary><?php foreach ($ruins as $s) $cartaoSinal($s, false, $periodos($s['ticker']), $n++); ?></details><?php endif; endif; ?>
<?php if ($not): ?>
<div class="duas">
<section class="cartao"><div class="titulo"><h2>Cenário</h2></div><dl class="ficha"><?php foreach ($not['fatores'] as $nome => [$v5, $v1]): ?><dt><?= e($nome) ?></dt><dd><span class="<?= cor($v1) ?>"><?= pi_pct($v1) ?></span> no dia, <span class="<?= cor($v5) ?>"><?= pi_pct($v5) ?></span> em 5</dd><?php endforeach; ?></dl><details class="ajuste" id="not-geral"><summary>Notícias do mercado</summary><?= noticias($not['geral']) ?></details></section>
<section class="cartao sanfona"><div class="titulo"><h2>Notícias das suas ações</h2></div><?php foreach ($not['acoes'] as $t => $l): $at = count(array_filter($l, fn($x) => $x['tom'] === 'atenção')); ?><details id="not-<?= e($t) ?>"><summary><span class="ativo"><?= selo_acao($t) ?><span><b><?= e(pi_nome($t)) ?></b><small><?= e($t) ?>, <?= count($l) ?> <?= count($l) === 1 ? 'manchete' : 'manchetes' ?></small></span></span><?php if ($at): ?><span class="selo ruim">atenção</span><?php endif; ?></summary><?= noticias($l) ?></details><?php endforeach; ?></section>
</div>
<p class="nota">Atualizado em <?= date('d/m H:i', strtotime($not['quando'])) ?>. A marca “atenção” ou “favorável” é uma triagem por palavras do título e pode errar.</p>
<?php endif; ?>
