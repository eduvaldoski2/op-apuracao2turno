<?php // Tela Pesquisa: o que foi testado e em que degrau está cada estratégia. Incluída por index.php. Abrir não altera nada.
require_once __DIR__ . '/_laboratorio.php';
require_once __DIR__ . '/_acompanha.php';
$rotulo = ['PROMOVIDA_B' => ['Na carteira B', 'bom'], 'ADMITIDA_C' => ['Na carteira C', 'bom'], 'CANDIDATA' => ['Candidata', 'atencao'], 'REPROVADA' => ['Reprovada', 'ruim'], 'INCONCLUSIVA' => ['Inconclusiva', ''], 'REGISTRADA' => ['Registrada', '']];
$pct = fn($v) => str_replace('.', ',', (string)round($v * 100, 1)) . '%';
$num = fn($v) => number_format((float)$v, 2, ',', '.'); ?>
<h1 class="titulo-tela">Pesquisa</h1>
<p class="aviso"><b>Nada aqui compra com dinheiro de verdade.</b> Cada estratégia sobe degrau por degrau, e só você faz subir: candidata, carteira C (simulação), carteira B (simulação).</p>
<?php foreach (pi_deriva() as $x): ?><p class="aviso" role="alert"><b>Piorou: <?= e($x['nome']) ?></b> (carteira <?= e(implode(', ', $x['onde'])) ?>). <?= e(ucfirst(implode('; ', $x['motivos']))) ?>. Na simulação, ela não faz compras novas.<?= in_array('A', $x['onde'], true) ? ' Na carteira A, a aprovação continua valendo até você decidir: confira antes de comprar.' : '' ?></p><?php endforeach; ?>
<?php $ex = pi_lab_existe() ? pi_lab('SELECT * FROM execucoes ORDER BY id DESC LIMIT 1')->fetch() : null; if (!$ex): ?>
<section class="cartao folga"><h2>Nenhum teste registrado ainda</h2><p class="fraco">O registro começa no próximo teste semanal das regras, feito pela tarefa automática.</p></section>
<?php return; endif;
$versoes = pi_lab('SELECT h.* FROM hipoteses h ORDER BY h.criada DESC')->fetchAll(); foreach ($versoes as &$h) $h['degrau'] = pi_lab_degrau($h['versao']); unset($h);
$peso = array_flip(['PROMOVIDA_B', 'ADMITIDA_C', 'CANDIDATA', 'INCONCLUSIVA', 'REPROVADA', 'REGISTRADA']); usort($versoes, fn($a, $b) => $peso[$a['degrau']] <=> $peso[$b['degrau']]);
$total = (int)pi_lab('SELECT SUM(n_tentativas) FROM execucoes')->fetchColumn(); ?>
<section class="cartao folga"><h2>Último teste</h2><dl class="dados"><div><dt>Quando</dt><dd><?= date('d/m H:i', strtotime($ex['quando'])) ?></dd></div><div><dt>Combinações tentadas</dt><dd><?= (int)$ex['n_tentativas'] ?></dd><small><?= $total ?> no total</small></div><div><dt>Versões registradas</dt><dd><?= count($versoes) ?></dd></div><div><dt>Marca dos dados</dt><dd><?= e(substr($ex['manifesto'], 0, 8)) ?></dd></div></dl>
<p class="fraco">Tentar muitas combinações aumenta a chance de achar uma boa por sorte. Por isso há sete portões e depois um período de prova na simulação.</p></section>
<section class="cartao"><div class="titulo"><h2>Estratégias</h2></div><ul class="lista">
<?php foreach ($versoes as $h): $v = $h['versao']; $s = json_decode($h['spec'], true); $u = pi_lab_ultimo($v); $m = $u ? json_decode($u['medidas'], true) : []; $d = $h['degrau']; $val = $m['validacao'] ?? []; ?>
<li><details class="posicao" id="v-<?= e(substr($v, 0, 8)) ?>"><summary><span class="linha-acao"><span class="ativo"><span><b><?= e($h['nome']) ?></b><small>+<?= $pct($s['alvo']) ?> ou -<?= $pct($s['perda']) ?>, <?= (int)$s['prazo'] ?> dias</small></span></span><span class="meio"></span><span class="fim"><span class="selo <?= $rotulo[$d][1] ?>"><?= $rotulo[$d][0] ?></span></span></span></summary>
<div class="detalhe">
  <p class="fraco">Vende com ganho de <?= $pct($s['alvo']) ?> ou perda de <?= $pct($s['perda']) ?>, ou depois de <?= (int)$s['prazo'] ?> pregões.</p>
  <p class="fraco">Último resultado: <?= e($u['motivo'] ?? 'sem teste') ?><?= $u ? ', em ' . date('d/m', strtotime($u['quando'])) : '' ?>.</p>
  <?php if ($val): ?><p class="fraco">Fora da amostra: <?= (int)($val['n'] ?? 0) ?> operações, média de <?= $num($val['media'] ?? 0) ?>% cada, <?= $num($val['anual'] ?? 0) ?>% ao ano contra <?= $num($val['cdb'] ?? 0) ?>% da renda fixa, queda máxima de <?= $num($val['queda'] ?? 0) ?>%.</p><?php endif; ?>
  <?php if ($d === 'ADMITIDA_C' || $d === 'PROMOVIDA_B'): $ev = pi_lab_evidencia($v); ?><p class="fraco">Na simulação: <?= $ev['ops'] ?> operações encerradas<?= $ev['media'] !== null ? ', média de ' . $num($ev['media']) . '% cada (no teste: ' . $num($val['media'] ?? 0) . '%)' : '' ?>.</p>
    <?php $porque = $d === 'ADMITIDA_C' ? pi_lab_impede_b($v) : null; if ($d === 'ADMITIDA_C' && $porque): ?><p class="fraco">Para ir à B: <?= e($porque) ?>.</p><?php elseif ($d === 'ADMITIDA_C'): ?><?= form('lab_promover', 'pesquisa') . oculto('versao', $v) . campo('Motivo', 'motivo', '', 'required maxlength="200"') . campo_fator() ?><button class="cheio">Promover para a carteira B (simulação)</button></form><?php endif; ?>
    <?= form('lab_retirar', 'pesquisa') . oculto('versao', $v) . campo('Motivo para retirar', 'motivo', '', 'required maxlength="200"') ?><button class="cheio leve">Retirar das carteiras</button></form>
  <?php elseif (!pi_lab_impede_c($v)): ?><?= form('lab_admitir', 'pesquisa') . oculto('versao', $v) . campo('Motivo', 'motivo', '', 'required maxlength="200"') . campo_fator() ?><button class="cheio">Admitir na carteira C (simulação)</button></form>
  <?php endif; ?>
</div></details></li>
<?php endforeach; ?></ul></section>
<?php $trilha = pi_lab('SELECT t.*, h.nome FROM trilha t LEFT JOIN hipoteses h USING (versao) ORDER BY t.id DESC LIMIT 20')->fetchAll(); $inc = pi_lab('SELECT * FROM incidentes ORDER BY id DESC LIMIT 10')->fetchAll(); ?>
<section class="cartao"><div class="titulo"><h2>Mudanças de degrau</h2></div><?php if (!$trilha): ?><p class="vazio">Nenhuma estratégia mudou de degrau.</p><?php else: ?><ul class="lista"><?php foreach ($trilha as $t): ?><li class="lanc"><span class="ativo"><span><b><?= e($t['nome']) ?>: <?= e($rotulo[$t['para']][0] ?? $t['para']) ?></b><small><?= date('d/m H:i', strtotime($t['quando'])) ?>, <?= e($t['motivo']) ?></small></span></span></li><?php endforeach; ?></ul><?php endif; ?></section>
<?php if ($inc): ?><section class="cartao"><div class="titulo"><h2>Entradas recusadas</h2></div><ul class="lista"><?php foreach ($inc as $i): ?><li class="lanc"><span class="ativo"><span><b><?= $i['tipo'] === 'hipotese_com_campo_proibido' ? 'Campo que não é permitido' : 'Valores fora do aceito' ?></b><small><?= date('d/m H:i', strtotime($i['quando'])) ?>, <?= e($i['detalhe']) ?></small></span></span></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php $lista = pi_lab('SELECT quando, manifesto, codigo, n_tentativas FROM execucoes ORDER BY id DESC LIMIT 12')->fetchAll(); ?>
<section class="cartao"><details class="ajuste" id="dados-dos-testes"><summary>Dados usados em cada teste (<?= count($lista) ?>)</summary><p class="fraco">A marca identifica exatamente os preços e o código usados. Marca igual, resultado igual.</p>
<div class="rolagem"><table><tr><th>Quando</th><th>Dados</th><th>Código</th><th>Tentativas</th></tr><?php foreach ($lista as $l): ?><tr><td><?= date('d/m/y H:i', strtotime($l['quando'])) ?></td><td><?= e(substr($l['manifesto'], 0, 8)) ?></td><td><?= e(substr($l['codigo'], 0, 8)) ?></td><td><?= (int)$l['n_tentativas'] ?></td></tr><?php endforeach; ?></table></div></details></section>
<p class="nota"><a href="./?aba=automacao">Ver a simulação automática</a></p>
