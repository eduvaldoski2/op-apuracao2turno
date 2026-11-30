<?php // Lista de ordens em aberto. Usa $lista (ordens), $cot e $voltaOrdem ('' = sem o botão de cancelar). Incluído pelas telas (acesso direto negado). ?>
<ul class="lista">
<?php foreach ($lista as $o): $preco = $cot[$o['ticker']]['preco'] ?? null; $compra = $o['tipo'] === 'C'; $f = falta_ordem($o, $preco); ?>
<li class="ordem">
  <a class="cab ativo" href="<?= link_empresa($o['ticker']) ?>"><?= selo_acao($o['ticker']) ?><span class="nm"><b><?= e(pi_nome($o['ticker'])) ?></b><small><?= $compra ? 'Compra' : 'Venda' ?> de <?= (int)$o['qtd'] ?> <?= e($o['ticker']) ?>, <?= pi_brl($o['qtd'] * $o['preco']) ?></small><small><?= validade_texto($o) ?></small><?= selo_ordem($o) ?></span><span class="fim"><b><?= $f === null ? '—' : ($f <= 0 ? 'No preço' : number_format($f, 1, ',', '.') . '%') ?></b><small><?= $f === null ? 'sem cotação' : ($f <= 0 ? 'no preço agora' : ($compra ? 'falta cair' : 'falta subir')) ?></small></span></a>
  <?= regua_ordem($f) ?>
  <div class="regua-l"><span>Ordem <?= pi_brl((float)$o['preco']) ?></span><span>Agora <?= $preco ? pi_brl((float)$preco) : '—' ?></span><?php if ($voltaOrdem !== ''): ?><?= form('del_ordem', $voltaOrdem) . oculto('id', (int)$o['id']) . oculto('ticker', $o['ticker']) . oculto('v', 'ordens') ?><button>Cancelar</button></form><?php endif; ?></div>
  <?php if ($voltaOrdem !== '') echo pi_form_executou($o, $voltaOrdem); ?>
  <?php if ($compra): $ref = isset($referencia) ? $referencia($o['ticker'], (float)$o['preco']) : null; if (!$ref || !empty($regras[$o['ticker']]['alvo'])): ?><p class="alvo-linha"><?= pi_alvo_compra($o, $regras) ?></p><?php endif; if ($ref) echo pi_ref_compra($ref, $o['ticker'], $regras, $voltaOrdem); if ($voltaOrdem !== ''): ?><?= pi_form_alvo($o['ticker'], $regras, $voltaOrdem) ?><?php endif; endif; ?>
</li>
<?php endforeach; ?>
</ul>
