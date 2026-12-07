<?php // Tela Início: quanto tenho, o que pede ação, como estão as ações. Incluída por index.php (acesso direto negado).
require __DIR__ . '/_posicoes.php';
require_once __DIR__ . '/_comparativos_radar.php';
$mod = pi_modelo(); $sin = $mod ? pi_json('sinais') : []; $boas = array_values(array_filter($sin['itens'] ?? [], fn($x) => $x['aprovada']));
$emTeste = $mod && !pi_desempenho((float)pi_get('sim_capital', '8000'))['liberado'];
$alertas = pi_alertas($cot, pi_json('noticias') ?? []);
if ($desligado) $alertas[] = ['tom' => 'aviso', 'ticker' => null, 'titulo' => 'Ligar os avisos automáticos', 'texto' => 'A tarefa automática da hospedagem ainda não está rodando', 'aba' => 'avisos', 'ic' => 'relogio'];
$vazio = !$cart['posicoes'] && !$ordens && $caixa <= 0 && !pi_sql('SELECT 1 FROM ops_validas LIMIT 1')->fetch();
$historia = array_reverse(pi_sql('SELECT data, resultado FROM historico ORDER BY data DESC LIMIT 750')->fetchAll());
$quando = $horaCot && date('Y-m-d', $horaCot) === date('Y-m-d') ? 'hoje' : 'no último pregão';
$perto = $ordens; $dist = fn($o) => falta_ordem($o, $cot[$o['ticker']]['preco'] ?? null) ?? 1e9; usort($perto, fn($a, $b) => $dist($a) <=> $dist($b));
$curva = pi_curva_carteira($cart['posicoes'], $ano, $cot); $indices = pi_indices_mercado(); ?>
<h1 class="titulo-tela">Visão geral</h1>
<?php $syncUx = pi_sql("SELECT quando FROM audit_events WHERE acao IN ('posicao_conciliada','saldo_do_print','informacoes_clear') ORDER BY id DESC LIMIT 1")->fetchColumn(); ?>
<div class="ux-resumo" aria-label="Atalhos operacionais">
  <a class="ux-atalho" href="./?aba=carteira&amp;v=dashboard"><?= icone('sinais') ?><span><small>Carteira</small><b><?= count($cart['posicoes']) ?> posições</b><small>Ver gráficos e alvos</small></span></a>
  <a class="ux-atalho" href="./?aba=carteira&amp;v=ordens"><?= icone('carteira') ?><span><small>Ordens</small><b><?= count($ordens) ?> em aberto</b><small>Reservado: <?= pi_brl($reservado) ?></small></span></a>
  <a class="ux-atalho" href="./?aba=carteira&amp;v=ordens"><?= icone('carteira') ?><span><small>Caixa após ordens</small><b class="<?= cor($livre) ?>"><?= pi_brl($livre) ?></b><small>Estimativa do painel</small></span></a>
  <a class="ux-atalho ux-sync" href="./?aba=registrar#print"><?= icone('camera') ?><span><small>Clear</small><b>Sincronizar</b><small><?= $syncUx ? 'Último ajuste: ' . e(date('d/m H:i',strtotime($syncUx))) : 'Importar posições, ordens e saldo' ?></small></span></a>
</div>
<nav class="ux-links" aria-label="Outras análises"><a href="./?aba=proventos">Dividendos e JCP</a><a href="./?aba=carteira&amp;v=rendimento">Rentabilidade</a><a href="./?aba=oportunidades">Radar de oportunidades</a></nav>
<?php if ($vazio): ?><section class="cartao folga"><h2>Comece pelo print</h2><p class="vazio">Envie as telas da sua corretora com a posição, as ordens e o saldo. O painel lê, você confere e confirma.</p><a class="botao grande cheio" href="./?aba=registrar"><?= icone('camera') ?>Enviar prints</a></section><?php endif; ?>
<?php if ($indices): ?>
<section class="indices so-pc" aria-label="Mercado"><?php foreach ($indices as $x): ?><div><span><?= e($x['nome']) ?></span><b><?= e($x['valor']) ?></b><em class="<?= cor($x['dia']) ?>"><?= var_pct($x['dia']) ?></em><?= pi_linhazinha($x['serie']) ?></div><?php endforeach; ?></section>
<?php endif; ?>

<div class="inicio">
  <section class="patrimonio o1" aria-label="Resumo">
    <div class="heroi">
      <p class="rotulo">Patrimônio</p>
      <p class="valor"><?= valor_grande($pat) ?></p>
      <?php if ($baseHoje > 0): ?><p class="variacao"><b class="<?= cor($hojeRs) ?>"><?= var_brl($hojeRs) ?> (<?= number_format(abs($hojeRs / $baseHoje * 100), 2, ',', '.') ?>%)</b> <?= $quando ?></p><?php endif; ?>
      <div class="so-cel"><?= mercado() ?></div>
    </div>
    <div class="divisao">
      <div><span>Em ações</span><b><?= pi_brl($valorAcoes) ?></b></div>
      <div><span>Em dinheiro</span><b><?= pi_brl($caixa) ?></b></div>
      <div><span>Desde a compra</span><b class="<?= $custo > 0 ? cor($ganho) : 'zero' ?>"><?= $custo > 0 ? var_pct($ganho / $custo * 100) : '—' ?></b></div>
      <div class="so-pc"><span>Reservado em ordens</span><b><?= pi_brl($reservado) ?></b></div>
    </div>
    <?php $liquidar = pi_a_liquidar() / 100; if ($caixa > 0 || $reservado > 0 || $liquidar): ?><p class="nota dinheiro">Do dinheiro, <b><?= pi_brl(max(0, $caixa - $reservado - max(0, $liquidar))) ?></b> está livre<?= $reservado > 0 ? ', <b>' . pi_brl($reservado) . '</b> está reservado em ordens' : '' ?><?= $liquidar ? ($liquidar > 0 ? ' e <b>' . pi_brl($liquidar) . '</b> de vendas ainda vai cair na conta (2 pregões)' : ' e <b>' . pi_brl(-$liquidar) . '</b> de compras ainda vai ser debitado (2 pregões)') : '' ?>.</p><?php endif; ?>
    <div class="curva so-pc"><?= pi_grafico_carteira($curva, 'carteira-pc') ?></div>
  </section>

  <div class="coluna">
  <section class="cartao para-fazer o2"><div class="titulo"><h2>Para fazer<?php if ($alertas): ?><span class="conta"><?= count($alertas) ?></span><?php endif; ?></h2></div>
  <?php if (!$alertas): ?><p class="vazio">Nada pedindo atenção agora.</p><?php else: ?><ul class="fazer lista"><?php foreach (array_slice($alertas, 0, 3) as $a) echo item_fazer($a); ?></ul>
  <?php if (count($alertas) > 3): ?><details class="mais-itens" id="mais-alertas"><summary>Ver mais <?= count($alertas) - 3 ?></summary><ul class="fazer lista"><?php foreach (array_slice($alertas, 3) as $a) echo item_fazer($a); ?></ul></details><?php endif; endif; ?>
  </section>
  <?php if ($fatias): ?><section class="cartao folga so-pc"><h2>Onde está o dinheiro</h2><?= alocacao($fatias) ?></section><?php endif; ?>
  </div>

  <?php if ($valores): ?>
  <section class="cartao suas o3"><div class="titulo"><h2>Suas ações</h2><a href="./?aba=carteira&amp;v=dashboard">Ver gráficos</a></div>
  <ul class="lista so-cel"><?php foreach ($valores as $t => $val): $p = $cart['posicoes'][$t]; $q = $cot[$t] ?? null; ?>
    <li><a class="linha-acao" href="<?= link_empresa($t) ?>"><?= linha_ativo($t, e($t) . ', ' . (int)$p['qtd'] . ((int)$p['qtd'] === 1 ? ' ação' : ' ações'), pi_mini($curtas[$t] ?? [], $periodos($t)['hoje'][1]), pi_brl($val), pilula($q['dia'] ?? null)) ?></a></li>
  <?php endforeach; ?></ul>
  <div class="so-pc rolagem"><?= pi_tabela_posicoes($valores, $cart, $cot, $curtas, $regras, $pat, $periodos) ?></div>
  </section>
  <?php endif; ?>

  <?php if ($perto): ?>
  <section class="cartao perto so-pc o4"><div class="titulo"><h2>Ordens mais perto de executar</h2><a href="./?aba=carteira&amp;v=ordens">Ver <?= count($ordens) === 1 ? 'a ordem' : 'as ' . count($ordens) . ' ordens' ?></a></div><div class="rolagem"><?= pi_tabela_ordens(array_slice($perto, 0, 6), $cot, '', true) ?></div></section>
  <?php endif; ?>

  <section class="cartao sinais-hoje o5<?= $perto ? '' : ' sozinho' ?>"><div class="titulo"><h2>Oportunidades para acompanhar</h2><a href="./?aba=oportunidades">Ver análise completa</a></div>
  <div id="inicio-radar" aria-live="polite"><?= pi_inicio_radar() ?></div>
  <?php if ($boas): ?>
  <h3 class="sub">Sinais das regras aprovadas</h3>
  <p class="fraco">Calculados com os fechamentos até <?= !empty($sin['data']) ? date('d/m/Y', strtotime($sin['data'])) : '—' ?>.</p>
  <?php if ($emTeste): ?><p class="aviso">Em teste: confira os resultados em simulação.</p><?php endif; ?>
  <ul class="lista"><?php foreach (array_slice($boas, 0, 3) as $x): ?>
    <li><a class="linha-acao" href="./?aba=oportunidades"><span class="ativo"><span><b><?= e(pi_nome($x['ticker'])) ?></b><small>Comprar até <?= pi_brl($x['preco'] * (1 + PI_GAP_MAX)) ?></small></span></span><span class="fim"><b><?= pi_brl($x['alvo']) ?></b><small>referência de venda</small></span></a></li>
  <?php endforeach; ?></ul>
  <?php endif; ?>
  </section>

  <section class="cartao so-cel o6"><div class="titulo"><h2>Ganhos e perdas</h2></div><?= curva_resultado($historia) ?></section>
</div>
