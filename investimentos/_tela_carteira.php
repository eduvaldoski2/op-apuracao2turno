<?php // Tela Carteira: posições, ordens e histórico. Incluída por index.php (acesso direto negado).
require __DIR__ . '/_posicoes.php';
$v = in_array($_GET['v'] ?? '', ['ordens', 'historico'], true) ? $_GET['v'] : 'posicoes';
$autos = pi_sql('SELECT * FROM ops WHERE auto IS NOT NULL AND auto >= ? ORDER BY auto DESC', [pi_agora() - 7 * 86400])->fetchAll(); ?>
<h1 class="titulo-tela">Carteira</h1>
<?php // computador: os números da visão numa faixa
$nums = match ($v) {
  'ordens' => [['Em ordens de compra', pi_brl($reservado), ''], ['Dinheiro disponível', pi_brl($caixa), ''], [$livre < 0 ? 'Falta se todas executarem' : 'Sobra se todas executarem', pi_brl(abs($livre)), $livre < 0 ? 'cai' : ''], ['Ordens em aberto', (string)count($ordens), '']],
  'historico' => [['Resultado já realizado', var_brl((float)$cart['realizado']), cor((float)$cart['realizado'])], ['Vendido no mês', pi_brl($cart['vendido_mes']), $cart['vendido_mes'] > 20000 ? 'cai' : ''], ['Isenção mensal', 'até R$ 20 mil', ''], ['Lançamentos', (string)(int)pi_sql('SELECT COUNT(*) FROM ops')->fetchColumn(), '']],
  default => [['Em ações', pi_brl($valorAcoes), ''], ['Resultado desde a compra', $custo > 0 ? var_brl($ganho) . ' (' . var_pct($ganho / $custo * 100) . ')' : '—', $custo > 0 ? cor($ganho) : ''], ['Variação no último pregão', $baseHoje > 0 ? var_brl($hojeRs) . ' (' . var_pct($hojeRs / $baseHoje * 100) . ')' : '—', $baseHoje > 0 ? cor($hojeRs) : ''], ['Em dinheiro', pi_brl($caixa), ''], ['Patrimônio', pi_brl($pat), '']],
}; ?>
<section class="heroi so-cel">
<?php if ($v === 'ordens'): ?>
  <p class="rotulo">Em ordens de compra</p>
  <p class="valor"><?= valor_grande($reservado) ?></p>
  <p class="variacao">Dinheiro disponível: <?= pi_brl($caixa) ?>. <?= $livre < 0 ? '<b class="cai">Faltam ' . pi_brl(-$livre) . '</b>' : 'Sobram ' . pi_brl($livre) ?></p>
<?php elseif ($v === 'historico'): ?>
  <p class="rotulo">Resultado já realizado</p>
  <p class="valor"><?= valor_grande((float)$cart['realizado']) ?></p>
  <p class="variacao"><?= $cart['vendido_mes'] > 20000 ? '<b class="cai">Vendas do mês passaram de R$ 20 mil: há imposto</b>' : 'Vendido no mês: ' . pi_brl($cart['vendido_mes']) . ' (isento até R$ 20 mil)' ?></p>
<?php else: ?>
  <p class="rotulo">Em ações</p>
  <p class="valor"><?= valor_grande($valorAcoes) ?></p>
  <?php if ($custo > 0): ?><p class="variacao"><b class="<?= cor($ganho) ?>"><?= var_brl($ganho) ?> (<?= number_format(abs($ganho / $custo * 100), 2, ',', '.') ?>%)</b> desde a compra</p><?php endif; ?>
  <?= mercado() ?>
<?php endif; ?>
</section>
<?= segmentos(['posicoes' => ['Posições', './?aba=carteira'], 'ordens' => ['Ordens' . ($ordens ? ' ' . count($ordens) : ''), './?aba=carteira&amp;v=ordens'], 'historico' => ['Histórico', './?aba=carteira&amp;v=historico']], $v, 'Visões da carteira') ?>
<section class="faixa-numeros so-pc"><?php foreach ($nums as [$n, $x, $c]): ?><div><span><?= e($n) ?></span><b class="<?= $c ?>"><?= e($x) ?></b></div><?php endforeach; ?></section>

<?php if ($autos && $v !== 'historico'): ?>
<section class="cartao"><div class="titulo"><h2>Confirmadas pelo preço</h2></div><ul class="lista">
<?php foreach ($autos as $o): ?><li class="lanc"><a class="ativo" href="<?= link_empresa($o['ticker']) ?>"><?= selo_acao($o['ticker']) ?><span><b><?= e(pi_nome($o['ticker'])) ?></b><small><?= $o['tipo'] === 'C' ? 'Compra' : 'Venda' ?> de <?= (int)$o['qtd'] ?> <?= e($o['ticker']) ?> a <?= pi_brl((float)$o['preco']) ?>, <?= date('d/m', (int)$o['auto']) ?> às <?= date('H:i', (int)$o['auto']) ?></small><?php if ($o['exato']): ?><span class="selo atencao">só encostou no preço: confira</span><?php endif; ?></span></a><span class="botoes"><?= form('desfaz', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'ordens') ?><button class="mini leve">Não executou</button></form></span></li><?php endforeach; ?>
</ul><p class="vazio">A confirmação é pela cotação. Se a corretora mostrar outra coisa, toque em “Não executou” ou envie o print.</p></section>
<?php endif; ?>

<?php if ($v === 'posicoes'): ?>
<section class="cartao posicoes">
<?php if (!$valores): ?><div class="titulo"><h2>Posições</h2></div><p class="vazio">Nenhuma ação em carteira. Quando uma ordem executar, ela aparece aqui.</p><?php else: ?><h2 class="so-leitor">Posições</h2><?php endif; ?>
<?php if ($valores): ?><div class="grade-pos cab-pos so-pc" aria-hidden="true"><span>Empresa</span><span>Cotação</span><span>Dia</span><span>Qtd.</span><span>Preço médio</span><span>Valor</span><span>Resultado</span><span>%</span><span class="larga">Médio, agora e alvo</span><span></span></div><?php endif; ?>
<ul class="lista"><?php foreach ($valores as $t => $val): $p = $cart['posicoes'][$t]; $q = $cot[$t] ?? null; $medio = $p['custo'] / $p['qtd']; $r = $regras[$t] ?? []; $gr = $q ? $val - $p['custo'] : null; $gp = $q ? ($val / $p['custo'] - 1) * 100 : null; $alvo = !empty($r['alvo']) ? (float)$r['alvo'] : null; ?>
<li><details class="posicao" id="pos-<?= e($t) ?>">
  <summary>
    <span class="grade-pos so-pc"><span><?= pi_celula($t) ?></span><span><?= $q ? pi_brl($q['preco']) : '—' ?></span><span class="<?= cor($q['dia'] ?? null) ?>"><?= var_pct($q['dia'] ?? null) ?></span><span><?= (int)$p['qtd'] ?></span><span><?= pi_brl($medio) ?></span><span><b><?= pi_brl($val) ?></b></span><span class="<?= cor($gr) ?>"><?= $gr === null ? '—' : var_brl($gr) ?></span><span class="<?= cor($gp) ?>"><?= var_pct($gp) ?></span><span class="larga alvo-col"><?= regua_posicao($medio, (float)($q['preco'] ?? $medio), $alvo) ?><small><?= $alvo ? 'Alvo ' . pi_brl($alvo) : 'Sem alvo' ?></small></span><span class="abre"><?= icone('seta') ?></span></span>
    <span class="so-cel">
    <span class="cab ativo"><?= selo_acao($t) ?><span class="nm"><b><?= e(pi_nome($t)) ?></b><small><?= e($t) ?>, <?= (int)$p['qtd'] ?> <?= (int)$p['qtd'] === 1 ? 'ação' : 'ações' ?></small></span><span class="fim"><b><?= pi_brl($val) ?></b><?= pilula($gp) ?></span></span>
    <?= regua_posicao($medio, (float)($q['preco'] ?? $medio), $alvo) ?>
    <span class="regua-l"><span>Médio <?= pi_brl($medio) ?></span><span>Agora <?= $q ? pi_brl($q['preco']) : '—' ?></span><span<?= $alvo ? ' class="sobe"' : '' ?>><?= $alvo ? 'Alvo ' . pi_brl($alvo) : 'Sem alvo' ?></span></span>
    </span>
  </summary>
  <div class="detalhe duas-det">
    <div class="det-lado">
    <?php if ($q): ?><dl class="dados"><div><dt>Resultado</dt><dd class="<?= cor($gr) ?>"><?= var_brl($gr) ?></dd></div><div><dt>Variação do dia</dt><dd class="<?= cor($q['dia']) ?>"><?= var_pct($q['dia']) ?></dd><?php if ($q['cached']): ?><small>dado anterior</small><?php endif; ?></div><div><dt>Peso no patrimônio</dt><dd><?= $pat > 0 ? round(100 * $val / $pat) . '%' : '—' ?></dd></div><div><dt><?= !empty($r['prazo']) ? 'Vender até' : 'Falta para o alvo' ?></dt><dd><?= !empty($r['prazo']) ? date('d/m', strtotime($r['prazo'])) : ($alvo ? pi_pct(($alvo / $q['preco'] - 1) * 100) : '—') ?></dd></div></dl><?php endif; ?>
    </div>
    <div class="det-graf"><?= grafico_preco($t, $periodos($t), ['medio' => $medio, 'alvo' => $alvo, 'sair' => !empty($r['limite']) ? (float)$r['limite'] : null]) ?></div>
    <div class="det-plano">
    <details class="ajuste" id="plano-<?= e($t) ?>"><summary><?= $alvo ? 'Editar alvo e limite' : 'Definir alvo de venda e limite' ?></summary><?= form('regra', 'carteira') . oculto('ticker', $t) . oculto('compra', nbr(isset($r['compra']) ? (float)$r['compra'] : null)) ?><div class="campos"><?= campo('Vender em (R$)', 'alvo', nbr($alvo), 'inputmode="decimal"') ?><?= campo('Sair se cair a (R$)', 'limite', nbr(isset($r['limite']) ? (float)$r['limite'] : null), 'inputmode="decimal"') ?><?= campo('Vender até', 'prazo', $r['prazo'] ?? '', 'type="date"') ?></div><button>Salvar</button></form></details>
    <p class="ligacoes"><a href="<?= link_empresa($t) ?>">Ver a empresa</a><a href="./?aba=registrar&amp;ticker=<?= e($t) ?>#compra">Registrar venda ou compra</a></p>
    </div>
  </div>
</details></li>
<?php endforeach; ?></ul>
</section>

<div class="duas">
<?php if ($fatias): ?>
<section class="cartao folga"><h2>Onde está o dinheiro</h2><?= alocacao($fatias) ?>
<?php if ($conc): ?><details class="ajuste" id="concentracao"><summary>Concentração acima do sugerido (<?= count($conc) ?>)</summary><p class="fraco">Somando posições e ordens de compra, sobre o patrimônio de hoje:</p><ul class="frases"><?php foreach ($conc as $c) echo '<li>' . e($c) . '</li>'; ?></ul></details><?php endif; ?></section>
<?php endif; ?>

<?php $so = array_diff(array_keys($regras), array_keys($cart['posicoes'])); if ($so): ?>
<section class="cartao"><div class="titulo"><h2>Acompanhadas<span class="conta"><?= count($so) ?></span></h2></div><ul class="lista">
<?php foreach ($so as $t): $r = $regras[$t]; $q = $cot[$t] ?? null; ?>
<li><details class="posicao" id="obs-<?= e($t) ?>"><summary><span class="linha-acao"><?= linha_ativo($t, e($t) . (!empty($r['compra']) ? ', avisar em ' . pi_brl((float)$r['compra']) : ''), pi_mini($curtas[$t] ?? [], $periodos($t)['hoje'][1]), $q ? pi_brl($q['preco']) : '—', pilula($q['dia'] ?? null)) ?></span></summary>
<div class="detalhe"><?= grafico_preco($t, $periodos($t), ['compra' => !empty($r['compra']) ? (float)$r['compra'] : null]) ?>
<?= form('regra', 'carteira') . oculto('ticker', $t) ?><div class="lado"><?= campo('Avisar quando chegar a (R$)', 'compra', nbr(isset($r['compra']) ? (float)$r['compra'] : null), 'inputmode="decimal"') ?><button>Salvar</button></div></form>
<?= form('del_regra', 'carteira') . oculto('ticker', $t) ?><button class="mini leve">Deixar de acompanhar</button></form>
<p class="ligacoes"><a href="<?= link_empresa($t) ?>">Ver a empresa</a></p></div></details></li>
<?php endforeach; ?></ul></section>
<?php endif; ?>
</div>

<?php elseif ($v === 'ordens'): ?>
<section class="cartao" id="ordens">
<?php if (!$ordens): ?><div class="titulo"><h2>Ordens em aberto</h2></div><p class="vazio">Nenhuma ordem em aberto. Anote as que você deixou na corretora para o painel acompanhar.</p><?php else:
  $dist = fn($o) => falta_ordem($o, $cot[$o['ticker']]['preco'] ?? null) ?? 1e9;
  $lista = $ordens; usort($lista, fn($a, $b) => $dist($a) <=> $dist($b)); $voltaOrdem = 'carteira'; ?>
<h2 class="so-leitor">Ordens em aberto</h2><div class="so-cel"><?php require __DIR__ . '/_ordens.php'; ?></div><div class="so-pc rolagem"><?= pi_tabela_ordens($lista, $cot, 'carteira') ?></div><?php endif; ?>
</section>
<p class="dupla acoes-pc"><a class="botao" href="./?aba=registrar&amp;ordem=1#nova-ordem">Anotar ordem</a><a class="botao leve" href="./?aba=registrar">Enviar print</a></p>
<?php if ($ordens): ?><p class="nota">As mais perto de executar vêm primeiro. Quando o preço é atingido, o painel confirma sozinho e avisa.</p><?php endif; ?>

<?php else: ?>
<section class="cartao"><div class="titulo"><h2>Ganhos e perdas</h2></div><?= curva_resultado(array_reverse(pi_sql('SELECT data, resultado FROM historico ORDER BY data DESC LIMIT 750')->fetchAll())) ?></section>
<?php $ops = pi_sql('SELECT * FROM ops ORDER BY id DESC LIMIT 60')->fetchAll(); ?>
<section class="cartao"><div class="titulo"><h2>Lançamentos</h2></div>
<?php if (!$ops): ?><p class="vazio">Nenhum lançamento ainda.</p><?php else: ?>
<div class="so-pc rolagem"><table class="tabela"><thead><tr><th>Empresa</th><th>Data</th><th>Operação</th><th>Qtd.</th><th>Preço</th><th>Total</th><th></th></tr></thead><tbody>
<?php foreach ($ops as $o): ?><tr><td><?= pi_celula($o['ticker']) ?></td><td><?= $o['data'] ? date('d/m/Y', strtotime($o['data'])) : 'sem data' ?></td><td><span class="selo <?= $o['tipo'] === 'C' ? 'compra' : 'venda' ?>"><?= $o['tipo'] === 'C' ? 'Compra' : 'Venda' ?></span><?= $o['auto'] ? ' <small class="fraco">confirmada pelo preço</small>' : '' ?></td><td><?= (int)$o['qtd'] ?></td><td><?= pi_brl((float)$o['preco']) ?></td><td><?= pi_brl($o['qtd'] * $o['preco']) ?></td><td><span class="botoes"><?php if ($o['auto']): ?><?= form('desfaz', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'ordens') ?><button class="link">Não executou</button></form><?php endif; ?><?= form('del_op', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'historico') ?><button class="link">Excluir</button></form></span></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<ul class="lista so-cel"><?php foreach ($ops as $o): ?>
<li class="lanc"><a class="ativo" href="<?= link_empresa($o['ticker']) ?>"><?= selo_acao($o['ticker']) ?><span><b><?= e(pi_nome($o['ticker'])) ?></b><small><?= $o['tipo'] === 'C' ? 'Compra' : 'Venda' ?> de <?= (int)$o['qtd'] ?> <?= e($o['ticker']) ?> a <?= pi_brl((float)$o['preco']) ?>, <?= $o['data'] ? date('d/m/Y', strtotime($o['data'])) : 'sem data' ?><?= $o['auto'] ? ', confirmada pelo preço' : '' ?></small></span></a>
<span class="botoes"><?php if ($o['auto']): ?><?= form('desfaz', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'ordens') ?><button class="mini leve">Não executou</button></form><?php endif; ?><?= form('del_op', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'historico') ?><button class="mini leve">Excluir</button></form></span></li>
<?php endforeach; ?></ul></section>
<?php endif; ?>
