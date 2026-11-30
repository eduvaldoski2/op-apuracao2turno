<?php // Tela Sinais: oportunidades do modelo. Incluída por index.php (acesso direto negado).
$sin = pi_json('sinais'); $mod = pi_modelo(); $not = pi_json('noticias');
$boas = $mod ? array_values(array_filter($sin['itens'] ?? [], fn($s) => $s['aprovada'])) : [];
$ruins = $mod ? array_values(array_filter($sin['itens'] ?? [], fn($s) => !$s['aprovada'])) : [];
require_once __DIR__ . '/_acompanha.php';
$des = $mod ? pi_desempenho((float)pi_get('sim_capital', '8000')) : null;
$cdi = $mod && !empty($sin['itens']) ? pi_cdi() : []; $motivo = pi_motivo_abstencao($mod, $sin);
$regraDe = []; foreach (array_merge($mod['regras'] ?? [], $mod['curtas'] ?? []) as $r) $regraDe[pi_regra_chave($r)] ??= $r; ?>
<h1 class="titulo-tela">Sinais</h1>
<?php require __DIR__ . '/_seg_sinais.php'; ?>
<?php $emPregao = pi_pregao_em_andamento(pi_agora());
if (!$mod): ?><section class="cartao"><p class="vazio folga">O primeiro cálculo está em andamento: ele baixa o histórico desde 2012 e testa as regras. Esta página se atualiza sozinha quando terminar.</p></section>
<?php else: ?>
<section class="heroi">
  <p class="rotulo">Oportunidades para <?= $emPregao ? 'o pregão de hoje' : 'o próximo pregão' ?></p>
  <p class="valor"><?= count($boas) ?></p>
  <p class="variacao">Calculadas com os fechamentos até <?= !empty($sin['data']) ? date('d/m', strtotime($sin['data'])) : '—' ?>. A compra vale a partir da abertura.</p>
  <?php if ($desligado): ?><p class="fraco">O cálculo é feito quando você abre o painel. Para receber o aviso antes da abertura, a tarefa automática precisa estar rodando.</p><?php endif; ?>
</section>
<?php if (!$des['liberado']): ?><p class="aviso"><b>Em teste: não use dinheiro real.</b> As indicações estão numa carteira simulada (<?= (int)$des['aprovadas']['encerradas'] ?> de <?= PI_MIN_OPS ?> operações concluídas, <?= (int)$des['dias'] ?> de <?= PI_MIN_DIAS ?> pregões).</p><?php endif; ?>
<?php if (!array_filter(array_merge($mod['regras'], $mod['curtas'] ?? []), fn($r) => $r['aprovada'])): ?><section class="cartao"><p class="vazio folga"><b>Nenhuma regra está aprovada.</b> O painel não recomenda compras. <?= e($motivo ?? '') ?></p></section>
<?php elseif (!$boas): ?><section class="cartao"><p class="vazio folga"><?= e($motivo ?? 'Nenhuma oportunidade pelas regras aprovadas.') ?> Esperar também é uma decisão.</p></section>
<?php elseif ($motivo !== null): ?><p class="aviso"><?= e($motivo) ?> Confira antes de agir.</p><?php endif;
$cartaoSinal = function (array $s, bool $boa, array $series, int $n) use ($caixa, $reservado, $pat, $ano, $cdi, $regraDe): void { $qtd = (int)floor(max(0, min($caixa - $reservado, $pat / PI_VAGAS)) / $s['preco']); $rf = pi_sobre_rf($s, $cdi); $r = $regraDe[pi_regra_chave($s)] ?? null; ?>
<section class="cartao">
  <div class="cab-sinal"><a class="ativo" href="<?= link_empresa($s['ticker']) ?>"><?= selo_acao($s['ticker']) ?><span><b><?= e(pi_nome($s['ticker'])) ?></b><small><?= e($s['ticker']) ?>, <?= e($s['setor']) ?></small></span></a><span class="fim"><b class="<?= cor($s['dia']) ?>"><?= var_pct($s['dia']) ?></b><small>no dia</small></span></div>
  <p><span class="selo<?= $boa ? ' bom' : '' ?>"><?= e($s['regra']) ?></span> <span class="selo">sinal de <?= date('d/m', strtotime($s['data'])) ?><?= $s['idade'] ?? 0 ? ', ainda na faixa' : '' ?></span></p>
  <?php $ultimo = (float)($ano[$s['ticker']]['price'] ?? 0); if ($ultimo > $s['preco'] * (1 + PI_GAP_MAX)): ?><p class="aviso">Último preço: <?= pi_brl($ultimo) ?>, acima do limite de compra.</p><?php endif; ?>
  <dl class="dados"><div><dt>Comprar até</dt><dd><?= pi_brl($s['preco'] * (1 + PI_GAP_MAX)) ?></dd><small>referência <?= pi_brl($s['preco']) ?></small></div><div><dt>Vender em</dt><dd class="sobe"><?= pi_brl($s['alvo']) ?></dd><small><?= pi_pct(($s['alvo'] / $s['preco'] - 1) * 100) ?></small></div><div><dt>Sair se cair a</dt><dd class="cai"><?= pi_brl($s['perda']) ?></dd><small><?= pi_pct(($s['perda'] / $s['preco'] - 1) * 100) ?></small></div><div><dt>Prazo máximo</dt><dd><?= (int)$s['prazo'] - (int)($s['idade'] ?? 0) ?> pregões</dd><small><?= number_format($s['alvo_pct'] / $s['perda_pct'], 2, ',', '.') ?> de ganho por 1 de risco</small></div></dl>
  <?php if ($rf): ?><p class="fraco sobre-rf">No teste, cada operação rendeu <b class="<?= cor($rf['excesso']) ?>"><?= pi_pct($rf['excesso']) ?></b> <?= $rf['excesso'] < 0 ? 'em relação à' : 'acima da' ?> renda fixa (já sem custos).
    <?= $rf['de'] === null ? 'A margem de erro aparece depois do próximo teste semanal.' : 'Com a margem de erro, entre ' . pi_pct($rf['de']) . ' e ' . pi_pct($rf['ate']) . ($rf['de'] <= 0 && $rf['ate'] >= 0 ? ': <b>não dá para dizer que ganha</b>.' : '.') ?><?= $rf['n'] ? ' ' . (int)$rf['n'] . ' operações na conferência.' : '' ?></p><?php endif; ?>
  <?php if (!$boa && $r && ($porque = pi_porque_nao($r)) !== ''): ?><p class="fraco"><b>Não é recomendação:</b> <?= e($porque) ?>.</p><?php endif; ?>
  <?php if ($boa && $qtd): ?><p class="fraco">Quantidade sugerida (até 20% do patrimônio): <?= $qtd ?> ações, <?= pi_brl($qtd * $s['preco']) ?>.</p><?php endif; ?>
  <details class="ajuste" id="sinal-<?= e($s['ticker']) ?>-<?= $n ?>"><summary>Gráfico, riscos e notícias<?= !empty($s['fato']) ? ' (há fato relevante)' : '' ?></summary>
    <?= grafico_preco($s['ticker'], $series, ['alvo' => (float)$s['alvo'], 'sair' => (float)$s['perda']], "-op$n") ?>
    <?php if (!empty($s['fato'])): ?><p class="aviso">Fato relevante à CVM em <?= date('d/m', strtotime($s['fato'][0])) ?>: <?= e($s['fato'][1] ?: 'sem assunto informado') ?></p><?php elseif (!empty($s['fatos_ate'])): ?><p class="fraco">Sem fato relevante nos 5 dias anteriores (base da CVM conferida até <?= date('d/m', strtotime($s['fatos_ate'])) ?>; ela é semanal).</p><?php endif; ?>
    <p class="fraco"><b>Deixa de valer se:</b> abrir acima do limite de compra; cair até <?= pi_brl($s['perda']) ?>; a empresa publicar fato relevante ruim; passarem <?= (int)$s['prazo'] - (int)($s['idade'] ?? 0) ?> pregões sem chegar ao alvo.</p>
    <h3 class="sub">Números do teste</h3>
    <dl class="ficha"><dt>Situação da regra</dt><dd><?= $s['aprovada'] ? 'ativa: aprovada por você' : 'exploratória: sem aprovação' ?>; ainda sem prova com dados novos</dd><dt>Versão da regra</dt><dd><?= substr(pi_regra_chave($s), 0, 8) ?></dd><dt>Fonte dos preços</dt><dd>Yahoo, com atraso; fechamento de <?= date('d/m/Y', strtotime($s['data'])) ?></dd><dt>No teste de validação</dt><dd><?= round($s['acerto']) ?>% de acerto, média <?= pi_pct($s['media']) ?></dd><?php if (isset($s['ficha']['risco'])): ?><dt>Saiu pelo limite de perda</dt><dd><?= round($s['ficha']['risco']) ?>% das vezes</dd><?php endif; ?><?php if ($s['dy'] !== null): ?><dt>Dividendos em 12 meses</dt><dd><?= number_format($s['dy'], 1, ',', '.') ?>%</dd><?php endif; ?><?php foreach ($s['fatores'] as $nome => $x): ?><dt><?= e($nome) ?> em 5 pregões</dt><dd class="<?= cor($x) ?>"><?= pi_pct($x) ?></dd><?php endforeach; ?></dl>
    <table><tr><th>Depois de</th><th>No lucro</th><th>Retorno médio</th></tr><?php foreach ($s['ficha']['horizontes'] as $pz => $x): if (!$x) continue; ?><tr><td><?= (int)$pz ?> pregões</td><td><?= round($x['prob']) ?>%</td><td><?= pi_pct($x['media']) ?></td></tr><?php endforeach; ?></table><p class="fraco">Frequências do histórico, ainda não conferidas ao vivo.</p>
    <h3 class="sub">Notícias recentes (leia antes de comprar)</h3><?= noticias($s['noticias']) ?>
  </details>
  <?php if ($boa): ?><a class="botao cheio" href="./?aba=registrar&amp;ticker=<?= e($s['ticker']) ?>&amp;preco=<?= e(nbr((float)$s['preco'])) ?>&amp;qtd=<?= $qtd ?>&amp;alvo=<?= e(nbr((float)$s['alvo'])) ?>&amp;limite=<?= e(nbr((float)$s['perda'])) ?>&amp;n=<?= (int)$s['prazo'] - (int)($s['idade'] ?? 0) ?>#compra">Comprei: registrar</a><p></p><?php endif; ?>
</section>
<?php };
$n = 0; if ($boas): if ($caixa - $reservado <= 0): ?><p class="aviso"><b>Sem saldo livre.</b> As ordens em aberto já usam todo o dinheiro registrado. Para comprar uma indicação, é preciso aportar ou cancelar alguma ordem.</p><?php endif; ?>
<div class="duas"><?php foreach (array_slice($boas, 0, PI_VAGAS) as $s) $cartaoSinal($s, true, $periodos($s['ticker']), $n++); ?></div>
<?php if (count($boas) > PI_VAGAS): ?><details class="ajuste" id="mais-sinais"><summary>Ver mais <?= count($boas) - PI_VAGAS ?></summary><div class="duas"><?php foreach (array_slice($boas, PI_VAGAS) as $s) $cartaoSinal($s, true, $periodos($s['ticker']), $n++); ?></div></details><?php endif; endif;
if ($ruins): ?><details class="ajuste" id="reprovadas"<?= $boas ? '' : ' open' ?>><summary>Só para observar (<?= count($ruins) ?>): sinais de regras sem aprovação</summary><div class="duas"><?php foreach ($ruins as $s) $cartaoSinal($s, false, $periodos($s['ticker']), $n++); ?></div></details><?php endif;
if (!empty($sin['quedas'])): ?>
<section class="cartao quedas"><div class="titulo"><h2>O que mais caiu em 5 pregões</h2><span class="fraco">Ibovespa <?= pi_pct($sin['ibov5']) ?></span></div>
<p class="fraco">Só o que aconteceu, até <?= date('d/m', strtotime($sin['data'])) ?>. Queda sozinha não é motivo de compra.</p>
<ul class="lista"><?php foreach ($sin['quedas'] as $q): ?><li><a class="linha-acao" href="<?= link_empresa($q['ticker']) ?>"><span class="ativo"><?= selo_acao($q['ticker']) ?><span><b><?= e(pi_nome($q['ticker'])) ?></b><small><?= e($q['ticker']) ?>, <?= number_format(abs($q['topo']), 0, ',', '.') ?>% abaixo da máxima de 1 ano</small></span></span><span class="meio"></span><span class="fim"><b class="cai"><?= pi_pct($q['cinco']) ?></b><small><?= pi_brl($q['preco']) ?></small></span></a></li><?php endforeach; ?></ul></section>
<?php endif; endif; ?>
<?php if ($not): ?>
<div class="duas">
<section class="cartao"><div class="titulo"><h2>Cenário</h2></div><dl class="ficha"><?php foreach ($not['fatores'] as $nome => [$v5, $v1]): ?><dt><?= e($nome) ?></dt><dd><span class="<?= cor($v1) ?>"><?= pi_pct($v1) ?></span> no dia, <span class="<?= cor($v5) ?>"><?= pi_pct($v5) ?></span> em 5</dd><?php endforeach; ?></dl><details class="ajuste" id="not-geral"><summary>Notícias do mercado</summary><?= noticias($not['geral']) ?></details></section>
<section class="cartao sanfona"><div class="titulo"><h2>Notícias das suas ações</h2></div><?php foreach ($not['acoes'] as $t => $l): $at = count(array_filter($l, fn($x) => $x['tom'] === 'atenção')); ?><details id="not-<?= e($t) ?>"><summary><span class="ativo"><?= selo_acao($t) ?><span><b><?= e(pi_nome($t)) ?></b><small><?= e($t) ?>, <?= count($l) ?> <?= count($l) === 1 ? 'manchete' : 'manchetes' ?></small></span></span><?php if ($at): ?><span class="selo ruim">atenção</span><?php endif; ?></summary><?= noticias($l) ?></details><?php endforeach; ?></section>
</div>
<p class="nota">Atualizado em <?= date('d/m H:i', strtotime($not['quando'])) ?>. A marca “atenção” ou “favorável” é uma triagem por palavras do título e pode errar.</p>
<?php endif; ?>
