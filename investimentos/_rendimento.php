<?php // Carteira, Rendimento: quanto a carteira consultiva (A) rendeu, descontando aportes e retiradas. Incluído por _tela_carteira.php.
if (!defined('PI_DADOS')) exit;
require_once __DIR__ . '/_acompanha.php';
$serie = pi_serie_nav(); $cdi = $serie ? pi_cdi() : []; $med = pi_medidas($serie, $cdi, $serie && ($ib = pi_hist('^BVSP')) ? array_combine($ib['d'], $ib['c']) : []);
$gc = pi_giro_custos($serie);
$p = fn(?float $x) => $x === null ? '—' : pi_pct($x * 100);
$num = fn(?float $x) => $x === null ? '—' : number_format($x, 2, ',', '.');
$exposicao = $pat > 0 ? $valorAcoes / $pat : null; ?>
<?php if (!$med['pregoes']): ?>
<section class="cartao folga"><h2>Rendimento</h2><p class="vazio">Ainda não há dias suficientes. A partir de agora o painel guarda o valor da carteira a cada pregão; em dois pregões os primeiros números aparecem. O histórico anterior não registrava aportes, por isso não entra na conta.</p></section>
<?php else: ?>
<section class="cartao"><div class="titulo"><h2>Rendimento desde <?= date('d/m/Y', strtotime($med['inicio'])) ?></h2><span class="fraco"><?= (int)$med['pregoes'] ?> <?= $med['pregoes'] === 1 ? 'pregão' : 'pregões' ?></span></div>
<?php if ($med['amostra_pequena']): ?><p class="aviso"><b>Pouco tempo ainda.</b> Com menos de <?= PI_AMOSTRA_MINIMA ?> pregões, estes números dizem pouco sobre o que vem pela frente.</p><?php endif; ?>
<dl class="dados">
  <div><dt>Carteira (sem contar aportes)</dt><dd class="<?= cor($med['twr']) ?>"><?= $p($med['twr']) ?></dd></div>
  <div><dt>Ganho do seu dinheiro</dt><dd class="<?= cor($med['mwr']) ?>"><?= $p($med['mwr']) ?></dd></div>
  <div><dt>CDI no período</dt><dd><?= $p($med['cdi']) ?></dd></div>
  <div><dt>Ibovespa no período</dt><dd><?= $p($med['ibov']) ?></dd></div>
  <div><dt>Maior queda</dt><dd><?= $med['queda'] === null ? '—' : number_format($med['queda'] * 100, 1, ',', '.') . '%' ?></dd></div>
  <div><dt>Parte em ações hoje</dt><dd><?= $exposicao === null ? '—' : round($exposicao * 100) . '%' ?></dd></div>
</dl>
<?php $f = $cdi ? pi_faixa_anual(pi_excessos($serie, $cdi)) : null; if ($f): ?><p class="fraco">Acima do CDI: <?= $p($f[0]) ?> ao ano, provavelmente entre <?= $p($f[1]) ?> e <?= $p($f[2]) ?><?= $f[1] <= 0 && $f[2] >= 0 ? ' (não dá para dizer que ganha da renda fixa)' : '' ?>.</p><?php else: ?><p class="fraco">A faixa de rendimento acima do CDI aparece a partir de <?= PI_AMOSTRA_MINIMA ?> pregões.</p><?php endif; ?></section>
<section class="cartao"><details class="ajuste" id="medidas-tecnicas"><summary>Medidas técnicas e custos</summary>
<dl class="dados">
  <div><dt>Sharpe</dt><dd><?= $num($med['sharpe']) ?></dd></div>
  <div><dt>Sortino</dt><dd><?= $num($med['sortino']) ?></dd></div>
  <div><dt>Beta (Ibovespa)</dt><dd><?= $num($med['beta']) ?></dd></div>
  <div><dt>Giro no período</dt><dd><?= $gc['giro'] === null ? '—' : round($gc['giro'] * 100) . '%' ?></dd></div>
  <div><dt>Taxas registradas</dt><dd><?= pi_brl($gc['taxas']) ?></dd></div>
  <div><dt>Proventos recebidos</dt><dd><?= pi_brl($gc['proventos']) ?></dd></div>
</dl>
<p class="fraco">Sharpe, Sortino e beta só aparecem a partir de <?= PI_AMOSTRA_MINIMA ?> pregões. “Carteira” é o retorno ponderado pelo tempo; “ganho do seu dinheiro” leva em conta quando cada aporte entrou. Imposto de renda não está descontado.</p></details></section>
<?php endif; ?>
