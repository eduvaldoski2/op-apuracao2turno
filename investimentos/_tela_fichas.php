<?php // Tela Notas: nota do método para as ações acompanhadas. Incluída por index.php (acesso direto negado).
$base = pi_notas(); $lista = [];
foreach (array_keys($uni) as $t) if ($f = pi_ficha_acao($t, $cart, $regras, $cot[$t]['preco'] ?? null)) $lista[$t] = $f;
uasort($lista, fn($a, $b) => [$b['total']] <=> [$a['total']]);
$passam = array_filter($lista, fn($f) => $f['passa']); $fora = array_filter($lista, fn($f) => !$f['passa'] && !$f['faltas']); $sem = array_filter($lista, fn($f) => (bool)$f['faltas']);
$max = array_sum(PI_PESOS);
$linha = function (array $f) use ($max): string {
  [$rot, $tom] = PI_STATUS[$f['status']];
  return '<li><a class="linha-acao" href="' . link_empresa($f['ticker']) . '#nota"><span class="ativo">' . selo_acao($f['ticker'], '', true) . '<span><b>' . e(pi_nome($f['ticker'])) . '</b><small>' . e($f['ticker']) . ', ' . number_format(abs($f['queda252']) * 100, 0, ',', '.') . '% abaixo do maior fechamento</small></span></span><span class="fim"><b>'
    . ($f['faltas'] ? '—' : number_format($f['total'], 0, ',', '.') . ' de ' . $max) . '</b><span class="selo' . ($tom ? " $tom" : '') . '">' . e($rot) . '</span></span></a></li>';
}; ?>
<h1 class="titulo-tela">Sinais</h1>
<?php require __DIR__ . '/_seg_sinais.php'; ?>
<?php if (!$base['data']): ?><section class="cartao"><p class="vazio folga">As notas aparecem depois que os preços forem baixados pela primeira vez.</p></section>
<?php else: ?>
<p class="nota">Nota do método com os fechamentos de <?= date('d/m', strtotime($base['data'])) ?>. Dá para calcular <?= $max ?> dos 100 pontos: os <?= array_sum(PI_PESOS_MODELO) ?> de probabilidade e retorno esperado só entram se um modelo for aprovado nos testes. Nota alta não é indicação de compra nem chance de alta: no teste com as 100 ações mais negociadas, até 27/11/2026, notas altas e baixas subiram quase o mesmo número de vezes.</p>
<section class="cartao"><div class="titulo"><h2>Passam nos filtros</h2><span class="fraco"><?= count($passam) ?></span></div>
<?php if (!$passam): ?><p class="vazio">Nenhuma ação passa em todos os filtros agora.</p><?php endif; ?>
<ul class="lista grade-2"><?php foreach (array_slice($passam, 0, 20) as $f) echo $linha($f); ?></ul>
<?php if (count($passam) > 20): ?><details class="ajuste" id="notas-mais"><summary>Ver mais <?= count($passam) - 20 ?></summary><ul class="lista grade-2"><?php foreach (array_slice($passam, 20) as $f) echo $linha($f); ?></ul></details><?php endif; ?></section>
<?php foreach ([['notas-fora', 'Não passam nos filtros', $fora], ['notas-sem', 'Sem dados suficientes', $sem]] as [$id, $titulo, $grupo]): if (!$grupo) continue; ?>
<section class="cartao"><details class="ajuste" id="<?= $id ?>"><summary><?= $titulo ?> (<?= count($grupo) ?>)</summary><ul class="lista grade-2"><?php foreach ($grupo as $f) echo $linha($f); ?></ul></details></section>
<?php endforeach; ?>
<p class="nota">Balanços da CVM gerados em <?= $base['fundamentos'] ? date('d/m/Y', strtotime($base['fundamentos'])) : '—' ?>; fatos relevantes conferidos até <?= !empty($base['fatos_ate']) ? date('d/m/Y', strtotime($base['fatos_ate'])) : '—' ?>. <a href="./?aba=fichas&amp;formato=json" download="fichas.json">Baixar as fichas (JSON)</a></p>
<?php endif; ?>
