<?php // Tela Carteira: posições, ordens e histórico. Incluída por index.php (acesso direto negado).
require __DIR__ . '/_posicoes.php';
$v = in_array($_GET['v'] ?? '', ['dashboard', 'ordens', 'historico', 'rendimento'], true) ? $_GET['v'] : 'posicoes';
$autos = pi_a_conferir();
$provaveis = array_values(array_filter($ordens, fn($o) => $o['estado'] === 'provavel'));
$semValidade = count(array_filter($ordens, fn($o) => $o['validade_tipo'] === 'desconhecida' && $o['estado'] === 'anotada'));
$vencidas = pi_ordens_vencidas(); ?>
<h1 class="titulo-tela"><?= $v === 'dashboard' ? 'Dashboard' : ($v === 'ordens' ? 'Ordens' : ($v === 'historico' ? 'Histórico' : ($v === 'rendimento' ? 'Rendimento' : 'Carteira de ações'))) ?></h1>
<?php // computador: os números da visão numa faixa
$nums = match ($v) {
  'ordens' => [['Em ordens de compra', pi_brl($reservado), ''], ['Dinheiro disponível', pi_brl($caixa), ''], [$livre < 0 ? 'Falta se todas executarem' : 'Sobra se todas executarem', pi_brl(abs($livre)), $livre < 0 ? 'cai' : ''], ['Ordens em aberto', (string)count($ordens), '']],
  'rendimento', 'dashboard' => [],
  'historico' => [['Resultado já realizado', var_brl((float)$cart['realizado']), cor((float)$cart['realizado'])], ['Vendido no mês', pi_brl($cart['vendido_mes']), $cart['vendido_mes'] > 20000 ? 'cai' : ''], ['Isenção mensal', 'até R$ 20 mil', ''], ['Lançamentos', (string)(int)pi_sql('SELECT COUNT(*) FROM ops_validas')->fetchColumn(), '']],
  default => [['Em ações', pi_brl($valorAcoes), ''], ['Resultado desde a compra', $custo > 0 ? var_brl($ganho) . ' (' . var_pct($ganho / $custo * 100) . ')' : '—', $custo > 0 ? cor($ganho) : ''], ['Variação no último pregão', $baseHoje > 0 ? var_brl($hojeRs) . ' (' . var_pct($hojeRs / $baseHoje * 100) . ')' : '—', $baseHoje > 0 ? cor($hojeRs) : ''], ['Em dinheiro', pi_brl($caixa), ''], ['Patrimônio', pi_brl($pat), '']],
}; ?>
<?php if (!in_array($v,['rendimento','dashboard'],true)): ?><section class="heroi so-cel">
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
</section><?php endif; ?>
<?= segmentos(['posicoes' => ['Posições', './?aba=carteira'], 'dashboard' => ['Dashboard', './?aba=carteira&amp;v=dashboard'], 'ordens' => ['Ordens' . ($ordens ? ' ' . count($ordens) : ''), './?aba=carteira&amp;v=ordens'], 'historico' => ['Histórico', './?aba=carteira&amp;v=historico'], 'rendimento' => ['Rendimento', './?aba=carteira&amp;v=rendimento']], $v, 'Visões da carteira') ?>
<?php if ($nums): ?><section class="faixa-numeros so-pc"><?php foreach ($nums as [$n, $x, $c]): ?><div><span><?= e($n) ?></span><b class="<?= $c ?>"><?= e($x) ?></b></div><?php endforeach; ?></section><?php endif; ?>

<?php if ($provaveis && !in_array($v, ['historico', 'rendimento'], true)): ?>
<section class="cartao" id="confirmar"><div class="titulo"><h2>Confirme a execução<span class="conta"><?= count($provaveis) ?></span></h2></div>
<p class="vazio">O preço dessas ordens foi atingido. Isso não prova que a corretora executou. O saldo só muda quando você confirmar.</p><ul class="lista">
<?php foreach ($provaveis as $o): $t = $o['ticker']; ?><li class="confirma"><a class="ativo" href="<?= link_empresa($t) ?>"><?= selo_acao($t) ?><span><b><?= e(pi_nome($t)) ?></b><small><?= $o['tipo'] === 'C' ? 'Compra' : 'Venda' ?> de <?= (int)$o['qtd'] ?> <?= e($t) ?> a <?= pi_brl((float)$o['preco']) ?>, preço atingido em <?= date('d/m \\à\\s H:i', (int)$o['provavel_em']) ?></small><?php if ($o['provavel_exato']): ?><span class="selo atencao">só encostou no preço</span><?php endif; ?></span></a>
<details class="ajuste" id="conf-<?= (int)$o['id'] ?>"><summary>Executou: confirmar</summary><?= form('confirma_ordem', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'ordens') ?><div class="campos"><?= campo('Quantidade executada', 'qtd', (int)$o['qtd'], 'required inputmode="numeric"') ?><?= campo('Preço (R$)', 'preco', nbr((float)$o['preco']), 'required inputmode="decimal"') ?><?= campo('Data', 'data', date('Y-m-d', (int)$o['provavel_em']), 'type="date" required') ?></div><label class="marcar"><input type="checkbox" name="mexe" value="1" checked>Atualizar o saldo</label><button class="cheio">Registrar execução</button></form></details>
<span class="botoes"><?= form('nao_executou', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'ordens') ?><button class="mini leve">Não executou</button></form><?= form('del_ordem', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'ordens') ?><button class="mini leve">Cancelar ordem</button></form></span></li><?php endforeach; ?>
</ul></section>
<?php endif; ?>
<?php if ($autos && !in_array($v, ['historico', 'rendimento'], true)): ?>
<section class="cartao"><div class="titulo"><h2>Lançados só pelo preço: confira<span class="conta"><?= count($autos) ?></span></h2></div>
<p class="vazio">O painel registrou estes lançamentos sozinho, antes desta mudança. Compare com o extrato da corretora.</p><ul class="lista">
<?php foreach ($autos as $o): ?><li class="lanc"><a class="ativo" href="<?= link_empresa($o['ticker']) ?>"><?= selo_acao($o['ticker']) ?><span><b><?= e(pi_nome($o['ticker'])) ?></b><small><?= $o['tipo'] === 'C' ? 'Compra' : 'Venda' ?> de <?= (int)$o['qtd'] ?> <?= e($o['ticker']) ?> a <?= pi_brl((float)$o['preco']) ?><?= $o['auto'] ? ', ' . date('d/m \\à\\s H:i', (int)$o['auto']) : '' ?></small><?php if ($o['exato']): ?><span class="selo atencao">só encostou no preço</span><?php endif; ?></span></a><span class="botoes"><?= form('conferido', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'ordens') ?><button class="mini">Executou</button></form><?= form('desfaz', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'ordens') ?><button class="mini leve">Não executou</button></form></span></li><?php endforeach; ?>
</ul></section>
<?php endif; ?>

<?php if ($v === 'posicoes'): ?>
<section class="cartao posicoes">
<?php if (!$valores): ?><div class="titulo"><h2>Posições</h2></div><p class="vazio">Nenhuma ação em carteira. Quando uma ordem executar, ela aparece aqui.<?php if (array_filter($ordens, fn($o) => $o['tipo'] === 'C')): ?> O preço de venda de cada compra em aberto pode ser anotado desde já, em <a href="./?aba=carteira&amp;v=ordens">Ordens</a>.<?php endif; ?></p><?php else: ?><h2 class="so-leitor">Posições</h2><?php endif; ?>
<?php if ($valores): ?><div class="grade-pos cab-pos so-pc" aria-hidden="true"><span>Empresa</span><span>Cotação</span><span>Dia</span><span>Qtd.</span><span>Preço médio</span><span>Valor</span><span>Resultado</span><span>%</span><span class="larga">Médio, agora e alvo</span><span></span></div><?php endif; ?>
<ul class="lista"><?php foreach ($valores as $t => $val): $p = $cart['posicoes'][$t]; $q = $cot[$t] ?? null; $medio = $p['custo'] / $p['qtd']; $r = $regras[$t] ?? []; $gr = $q ? $val - $p['custo'] : null; $gp = $q ? ($val / $p['custo'] - 1) * 100 : null; $plano = !empty($r['alvo']) ? (float)$r['alvo'] : null; [$alvo, $origemAlvo] = pi_alvo_venda($t, $regras, $ordens); $ref = $referencia($t); $semAlvo = !$alvo && $ref ? pi_ref_curta($ref) : null; ?>
<li><details class="posicao" id="pos-<?= e($t) ?>">
  <summary>
    <span class="grade-pos so-pc"><span><?= pi_celula($t) ?></span><span><?= $q ? pi_brl($q['preco']) : '—' ?></span><span class="<?= cor($q['dia'] ?? null) ?>"><?= var_pct($q['dia'] ?? null) ?></span><span><?= (int)$p['qtd'] ?></span><span><?= pi_brl($medio) ?><?php if ($alvo || $semAlvo): ?><small class="alvo-mini"><?= $semAlvo ?? pi_alvo_texto($alvo, $origemAlvo) ?></small><?php endif; ?></span><span><b><?= pi_brl($val) ?></b></span><span class="<?= cor($gr) ?>"><?= $gr === null ? '—' : var_brl($gr) ?></span><span class="<?= cor($gp) ?>"><?= var_pct($gp) ?></span><span class="larga alvo-col"><?= regua_posicao($medio, (float)($q['preco'] ?? $medio), $alvo) ?><small><?= $semAlvo ?? pi_alvo_texto($alvo, $origemAlvo) ?></small></span><span class="abre"><?= icone('seta') ?></span></span>
    <span class="so-cel">
    <span class="cab ativo"><?= selo_acao($t) ?><span class="nm"><b><?= e(pi_nome($t)) ?></b><small><?= e($t) ?>, <?= (int)$p['qtd'] ?> <?= (int)$p['qtd'] === 1 ? 'ação' : 'ações' ?></small></span><span class="fim"><b><?= pi_brl($val) ?></b><?= pilula($gp) ?></span></span>
    <?= regua_posicao($medio, (float)($q['preco'] ?? $medio), $alvo) ?>
    <span class="regua-l"><span>Médio <?= pi_brl($medio) ?></span><span>Agora <?= $q ? pi_brl($q['preco']) : '—' ?></span><span<?= $alvo ? ' class="sobe"' : '' ?>><?= $semAlvo ?? pi_alvo_texto($alvo, $origemAlvo) ?></span></span>
    </span>
  </summary>
  <div class="detalhe duas-det">
    <div class="det-lado">
    <?php if ($q): ?><dl class="dados"><div><dt><?= $origemAlvo === 'ordem' ? 'Ordem de venda' : 'Alvo de venda' ?></dt><dd<?= $alvo ? ' class="sobe"' : '' ?>><?= $alvo ? pi_brl($alvo) : '—' ?></dd><?php if ($origemAlvo === 'ordem' && $plano && abs($plano - $alvo) >= 0.005): ?><small>alvo anotado: <?= pi_brl($plano) ?></small><?php endif; ?></div><div><dt>Resultado</dt><dd class="<?= cor($gr) ?>"><?= var_brl($gr) ?></dd></div><div><dt>Variação do dia</dt><dd class="<?= cor($q['dia']) ?>"><?= var_pct($q['dia']) ?></dd><?php if ($q['cached']): ?><small>dado anterior</small><?php endif; ?></div><div><dt>Peso no patrimônio</dt><dd><?= $pat > 0 ? round(100 * $val / $pat) . '%' : '—' ?></dd></div><div><dt><?= !empty($r['prazo']) ? 'Vender até' : ($origemAlvo === 'ordem' ? 'Falta para a venda' : 'Falta para o alvo') ?></dt><dd><?= !empty($r['prazo']) ? date('d/m', strtotime($r['prazo'])) : (!$alvo ? '—' : ($q['preco'] >= $alvo ? 'Já chegou' : pi_pct(($alvo / $q['preco'] - 1) * 100))) ?></dd></div></dl><?php endif; ?>
    <?php if ($ref) echo pi_ref_posicao($ref, $t, (int)$p['qtd'], $medio, $regras); ?>
    </div>
    <div class="det-graf"><?= grafico_preco($t, $periodos($t), ['medio' => $medio, 'alvo' => $alvo, 'sair' => !empty($r['limite']) ? (float)$r['limite'] : null]) ?></div>
    <div class="det-plano">
    <details class="ajuste" id="plano-<?= e($t) ?>"><summary><?= $plano ? 'Editar alvo e limite' : 'Definir alvo de venda e limite' ?></summary><?= form('regra', 'carteira') . oculto('ticker', $t) . oculto('compra', nbr(isset($r['compra']) ? (float)$r['compra'] : null)) ?><div class="campos"><?= campo('Vender em (R$)', 'alvo', nbr($plano), 'inputmode="decimal"') ?><?= campo('Sair se cair a (R$)', 'limite', nbr(isset($r['limite']) ? (float)$r['limite'] : null), 'inputmode="decimal"') ?><?= campo('Vender até', 'prazo', $r['prazo'] ?? '', 'type="date"') ?></div><button>Salvar</button></form></details>
    <details class="ajuste executou" id="editar-pos-<?= e($t) ?>"><summary>Editar posição / preço de compra</summary>
    <p class="fraco">Escolha a compra que foi registrada com preço incorreto. A quantidade, a data e as ordens da corretora não mudam. O preço médio e o resultado são recalculados; se a compra mexeu no saldo, a diferença é ajustada no caixa do painel.</p>
    <?php $compras = pi_sql("SELECT * FROM ops_validas WHERE portfolio_id='A' AND ticker=? AND tipo='C' ORDER BY data DESC, COALESCE(ordem_original,id) DESC", [$t])->fetchAll(); ?>
    <?php if (!$compras): ?><p class="fraco">Nenhuma compra para corrigir.</p><?php endif; ?>
    <?php foreach ($compras as $compra): ?>
      <details class="ajuste" id="editar-compra-<?= (int)$compra['id'] ?>"><summary><?= $compra['data'] ? e(date('d/m/Y', strtotime($compra['data']))) : 'Posição inicial (sem data)' ?> · <?= (int)$compra['qtd'] ?> ações a <?= pi_brl((float)$compra['preco']) ?></summary>
      <?= form('corrige_compra', 'carteira') . oculto('id', (int)$compra['id']) . oculto('ticker', $t) ?>
      <div class="campos"><?= campo('Preço correto por ação (R$)', 'preco', str_replace('.', ',', (string)$compra['preco']), 'required inputmode="decimal"') ?></div>
      <p class="fraco">O lançamento anterior ficará no histórico como estornado. Nenhuma ordem será enviada.</p><button>Salvar correção</button></form></details>
    <?php endforeach; ?></details>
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

<?php elseif ($v === 'dashboard'): require __DIR__ . '/_dashboard_posicoes.php'; ?>
<?php elseif ($v === 'ordens'): ?>
<?php
$ladoUx = is_string($_GET['lado'] ?? null) ? $_GET['lado'] : 'todos'; if (!in_array($ladoUx,['todos','C','V'],true)) $ladoUx='todos';
$comprasUx = array_values(array_filter($ordens,fn($o)=>$o['tipo']==='C'));
$vendasUx = array_values(array_filter($ordens,fn($o)=>$o['tipo']==='V'));
$ordensUx = $ladoUx==='C' ? $comprasUx : ($ladoUx==='V' ? $vendasUx : $ordens);
?>
<div class="ux-ordens-top"><nav class="ux-filtros" aria-label="Filtrar ordens"><?php foreach (['todos'=>['Todas',count($ordens)],'C'=>['Compras',count($comprasUx)],'V'=>['Vendas',count($vendasUx)]] as $k=>[$n,$num]): ?><a href="./?aba=carteira&amp;v=ordens&amp;lado=<?= e($k) ?>"<?= $ladoUx===$k ? ' aria-current="true"' : '' ?>><?= e($n) ?> <small><?= $num ?></small></a><?php endforeach; ?></nav><a class="botao leve" href="./?aba=registrar#print"><?= icone('camera') ?> Sincronizar Clear</a></div>
<?php if ($semValidade): ?><section class="cartao folga"><h2>Ordens sem validade</h2><p class="fraco"><?= $semValidade === 1 ? 'Uma ordem foi anotada' : "$semValidade ordens foram anotadas" ?> sem validade. Enquanto não for informada, o painel não avisa quando o preço for atingido.</p><?= form('valem_cancelar', 'carteira') . oculto('v', 'ordens') ?><button class="cheio">Todas valem até eu cancelar</button></form></section><?php endif; ?>
<section class="cartao" id="ordens">
<?php if (!$ordensUx): ?><div class="titulo"><h2>Ordens em aberto</h2></div><p class="vazio"><?= $ordens ? 'Nenhuma ordem neste filtro.' : 'Nenhuma ordem em aberto. Anote as que você deixou na corretora para o painel acompanhar.' ?></p><?php else:
  $dist = fn($o) => falta_ordem($o, $cot[$o['ticker']]['preco'] ?? null) ?? 1e9;
  $lista = $ordensUx; usort($lista, fn($a, $b) => $dist($a) <=> $dist($b)); $voltaOrdem = 'carteira'; ?>
<h2 class="so-leitor">Ordens em aberto</h2><div class="so-cel"><?php require __DIR__ . '/_ordens.php'; ?></div><div class="so-pc rolagem"><?= pi_tabela_ordens($lista, $cot, 'carteira', false, $regras, $referencia) ?></div><?php endif; ?>
</section>
<p class="dupla acoes-pc"><a class="botao" href="./?aba=registrar&amp;ordem=1#nova-ordem">Anotar ordem</a><a class="botao leve" href="./?aba=registrar">Enviar print</a></p>
<?php if ($ordens): ?><p class="nota">As mais perto de executar vêm primeiro. Quando o preço é atingido, o painel avisa e você confirma. O saldo só muda com a sua confirmação.</p><?php endif; ?>

<?php if ($vencidas): ?><section class="cartao"><div class="titulo"><h2>Vencidas</h2></div><ul class="lista"><?php foreach ($vencidas as $o): ?><li class="lanc"><a class="ativo" href="<?= link_empresa($o['ticker']) ?>"><?= selo_acao($o['ticker']) ?><span><b><?= e(pi_nome($o['ticker'])) ?></b><small><?= $o['tipo'] === 'C' ? 'Compra' : 'Venda' ?> de <?= (int)$o['qtd'] ?> <?= e($o['ticker']) ?> a <?= pi_brl((float)$o['preco']) ?>, valia até <?= date('d/m', strtotime($o['validade'])) ?></small></span></a></li><?php endforeach; ?></ul></section><?php endif; ?>

<?php elseif ($v === 'rendimento'): require __DIR__ . '/_rendimento.php'; else: ?>
<section class="cartao"><div class="titulo"><h2>Ganhos e perdas</h2></div><?= curva_resultado(array_reverse(pi_sql('SELECT data, resultado FROM historico ORDER BY data DESC LIMIT 750')->fetchAll())) ?></section>
<?php $ops = pi_sql('SELECT * FROM ops ORDER BY id DESC LIMIT 60')->fetchAll();
$comoVeio = fn($o) => $o['estornado_em'] ? 'estornado em ' . date('d/m', (int)$o['estornado_em']) . ': ' . $o['estorno_motivo'] : ($o['origem'] === 'conciliacao_print' ? 'Conciliação Clear: ajuste de quantidade e custo, sem venda ou compra' : ($o['qualidade'] === 'a_conferir' ? 'lançado pelo preço, a conferir' : ($o['origem'] === 'confirmada' ? 'ordem confirmada por você' : '')));
$tipos = ['C' => ['Compra', 'compra'], 'V' => ['Venda', 'venda'], 'D' => ['Provento', 'compra'], 'A' => ['Quantidade', 'venda']];
$frase = fn($o) => match ($o['tipo']) { 'D' => 'Provento de ' . pi_brl((float)$o['preco']), 'A' => ($o['origem'] === 'conciliacao_print' ? 'Conciliação Clear: diferença de custo ' . var_brl((float)$o['preco']) . '; quantidade ' : 'Quantidade ajustada em ') . ($o['qtd'] > 0 ? '+' : '−') . abs((int)$o['qtd']) . ' ' . $o['ticker'], default => ($o['tipo'] === 'C' ? 'Compra' : 'Venda') . ' de ' . (int)$o['qtd'] . ' ' . $o['ticker'] . ' a ' . pi_brl((float)$o['preco']) }; ?>
<section class="cartao"><div class="titulo"><h2>Lançamentos</h2></div>
<?php if (!$ops): ?><p class="vazio">Nenhum lançamento ainda.</p><?php else: ?>
<div class="so-pc rolagem"><table class="tabela"><thead><tr><th>Empresa</th><th>Data</th><th>Operação</th><th>Qtd.</th><th>Preço</th><th>Total</th><th></th></tr></thead><tbody>
<?php foreach ($ops as $o): ?><tr<?= $o['estornado_em'] ? ' class="estornado"' : '' ?>><td><?= pi_celula($o['ticker']) ?></td><td><?= $o['data'] ? date('d/m/Y', strtotime($o['data'])) : 'sem data' ?></td><td><span class="selo <?= $tipos[$o['tipo']][1] ?>"><?= $tipos[$o['tipo']][0] ?></span><small class="fraco bloco"><?= e($comoVeio($o)) ?></small></td><td><?= $o['tipo'] === 'D' ? '—' : (int)$o['qtd'] ?></td><td><?= in_array($o['tipo'], ['C', 'V'], true) ? pi_brl((float)$o['preco']) : '—' ?></td><td><?= $o['tipo'] === 'D' ? pi_brl((float)$o['preco']) : ($o['tipo'] === 'A' ? '—' : pi_brl($o['qtd'] * $o['preco'])) ?></td><td><?php if (!$o['estornado_em']): ?><?= form('estorna', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'historico') ?><button class="link">Estornar</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<ul class="lista so-cel"><?php foreach ($ops as $o): ?>
<li class="lanc<?= $o['estornado_em'] ? ' estornado' : '' ?>"><a class="ativo" href="<?= link_empresa($o['ticker']) ?>"><?= selo_acao($o['ticker']) ?><span><b><?= e(pi_nome($o['ticker'])) ?></b><small><?= e($frase($o)) ?>, <?= $o['data'] ? date('d/m/Y', strtotime($o['data'])) : 'sem data' ?></small><?php if ($comoVeio($o)): ?><small><?= e($comoVeio($o)) ?></small><?php endif; ?></span></a>
<?php if (!$o['estornado_em']): ?><span class="botoes"><?= form('estorna', 'carteira') . oculto('id', (int)$o['id']) . oculto('v', 'historico') ?><button class="mini leve">Estornar</button></form></span><?php endif; ?></li>
<?php endforeach; ?></ul><p class="vazio">Lançamento errado não é apagado: é estornado e continua aqui, riscado.</p><?php endif; ?></section>
<?php endif; ?>
