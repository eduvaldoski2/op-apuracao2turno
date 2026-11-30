<?php // Cartão "Nota do método" na página de uma empresa. Incluído por _tela_empresa.php (acesso direto negado).
if ($ficha = pi_ficha_acao($t, $cart, $regras, $preco ? (float)$preco : null)): [$rot, $tom] = PI_STATUS[$ficha['status']]; $max = array_sum(PI_PESOS); ?>
<section class="cartao o4 nota-metodo" id="nota">
  <div class="titulo"><h2>Nota do método</h2><span class="selo<?= $tom ? " $tom" : '' ?>"><?= e($rot) ?></span></div>
  <p class="aviso">Esta nota <b>não indica chance de alta</b>. No teste com as 100 ações mais negociadas, até 27/11/2026, as de nota alta e as de nota baixa subiram quase o mesmo número de vezes em 2, 5 e 10 pregões.</p>
  <p class="fraco"><?= e($ficha['motivo']) ?></p>
  <?php if (!$ficha['faltas']): ?><p class="nota-total"><b><?= number_format($ficha['total'], 0, ',', '.') ?></b> de <?= $max ?> pontos calculáveis</p><?php endif; ?>
  <dl class="partes"><?php foreach (PI_PESOS as $k => $peso): ?><div><dt><?= PI_NOMES_PARTE[$k] ?></dt><dd><meter min="0" max="<?= $peso ?>" value="<?= $ficha['pontos'][$k] ?>" aria-hidden="true"></meter><span><?= $k === 'saude' && $ficha['saude'] === null ? '—' : number_format($ficha['pontos'][$k], 0, ',', '.') ?> de <?= $peso ?></span></dd></div><?php endforeach; ?>
  <?php foreach (PI_PESOS_MODELO as $k => $peso): ?><div class="sem"><dt><?= PI_NOMES_PARTE[$k] ?></dt><dd><span>sem modelo aprovado (vale <?= $peso ?>)</span></dd></div><?php endforeach; ?></dl>
  <?php if ($ficha['favor']): ?><h3 class="sub">A favor</h3><ul class="frases"><?php foreach ($ficha['favor'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
  <?php if ($ficha['contra']): ?><h3 class="sub">Contra ou a conferir</h3><ul class="frases"><?php foreach ($ficha['contra'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
  <details class="ajuste" id="nota-filtros-<?= e($t) ?>"><summary>Filtros e testes de saúde</summary>
    <dl class="ficha"><?php foreach ($ficha['filtros'] as [$nome, $ok, $det]): ?><dt><?= e($nome) ?></dt><dd class="<?= $ok ? 'sobe' : 'cai' ?>"><?= $ok ? 'passa' : 'não passa' ?>, <?= e($det) ?></dd><?php endforeach; ?></dl>
    <?php if ($ficha['testes']): foreach (['melhora' => 'Melhorou em um ano?', 'niveis' => 'Níveis mínimos'] as $g => $titulo): ?><h3 class="sub"><?= $titulo ?></h3><dl class="ficha"><?php foreach ($ficha['testes'][$g] as $nome => $x): ?><dt><?= e(ucfirst($nome)) ?></dt><dd class="<?= $x === null ? 'zero' : ($x ? 'sobe' : 'cai') ?>"><?= $x === null ? 'sem dado' : ($x ? 'sim' : 'não') ?></dd><?php endforeach; ?></dl><?php endforeach; endif; ?>
  </details>
  <p class="fraco">Preços até <?= date('d/m', strtotime($ficha['data'])) ?><?= $ficha['balanco'] ? '; balanço de ' . date('d/m/Y', strtotime($ficha['balanco'])) : '' ?>. <a href="./?aba=fichas">Ver todas</a></p>
</section>
<?php endif; ?>
