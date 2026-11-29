<?php // Quadro "Teste sem dinheiro" da tela Desempenho. Incluído pelas telas (acesso direto negado).
$papel = pi_papel(); if (!$papel) return;
$pct = fn($x) => $x === null ? '—' : pi_pct(100 * (float)$x);
$lista = fn($l) => implode(', ', array_map(fn($t) => (string)$t, (array)$l)); ?>
<section class="cartao"><div class="titulo"><h2>Teste sem dinheiro</h2></div>
<p class="fraco">Cada estratégia decide antes de a bolsa abrir e a decisão fica gravada. Nada aqui usa dinheiro nem é indicação de compra. Preços até <?= date('d/m/Y', strtotime((string)($papel['dados_ate'] ?? 'now'))) ?>.</p>
<ul class="lista papel"><?php foreach ($papel['estrategias'] as $s): $comecou = (int)($s['pregoes'] ?? 0) > 0; ?>
<li><div class="papel-topo"><h3><?= e($s['nome'] ?? '') ?></h3><?php if ($comecou): ?><b class="<?= cor(100 * (float)$s['retorno']) ?>"><?= $pct($s['retorno']) ?></b><?php endif; ?></div>
<p class="fraco"><?= !empty($s['origem']) ? e(ucfirst((string)$s['origem'])) . '. ' : '' ?><?= e(ucfirst((string)($s['estado'] ?? ''))) ?>.<?php if ($comecou): ?> CDI no mesmo período: <?= $pct($s['cdi']) ?>.<?php endif; ?></p>
<?php if (!empty($s['proximas'])): ?><p class="papel-lista">Compraria no próximo pregão: <?= e($lista($s['proximas'])) ?></p><?php elseif (!empty($s['proximas_fora_do_mercado'])): ?><p class="papel-lista">No próximo pregão, ficaria fora da bolsa.</p><?php endif; ?>
<?php if (!empty($s['posicoes'])): ?><p class="papel-lista">Teria em carteira: <?= e($lista($s['posicoes'])) ?></p><?php endif; ?>
<?php if (!empty($s['fora_de_hora'])): ?><p class="papel-lista"><?php $n = (int)$s['fora_de_hora']; echo $n === 1 ? '1 decisão gravada depois da abertura ficou fora da conta.' : $n . ' decisões gravadas depois da abertura ficaram fora da conta.'; ?></p><?php endif; ?>
</li><?php endforeach; ?></ul>
<p class="fraco papel-regra">Para uma delas valer: <?= e($papel['regra'] ?? '') ?>.</p></section>
