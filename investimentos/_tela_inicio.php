<?php // Tela Início: quanto tenho, o que pede ação, como estão as ações. Incluída por index.php (acesso direto negado).
require __DIR__ . '/_posicoes.php';
require_once __DIR__ . '/_acompanha.php';
$mod = pi_modelo(); $sin = $mod ? pi_json('sinais') : []; $boas = array_values(array_filter($sin['itens'] ?? [], fn($x) => $x['aprovada']));
$emTeste = $mod && !pi_desempenho((float)pi_get('sim_capital', '8000'))['liberado'];
$alertas = pi_alertas($cot, pi_json('noticias') ?? []);
foreach (pi_deriva() as $x) $alertas[] = ['tom' => 'aviso', 'ticker' => null, 'titulo' => 'Uma estratégia aprovada piorou', 'texto' => $x['nome'] . ': ' . $x['motivos'][0], 'aba' => 'pesquisa', 'ic' => 'caiu'];
if ($desligado) $alertas[] = ['tom' => 'aviso', 'ticker' => null, 'titulo' => 'Ligar os avisos automáticos', 'texto' => 'A tarefa automática da hospedagem ainda não está rodando', 'aba' => 'avisos', 'ic' => 'relogio'];
$vazio = !$cart['posicoes'] && !$ordens && $caixa <= 0 && !pi_sql('SELECT 1 FROM ops_validas LIMIT 1')->fetch();
$historia = array_reverse(pi_sql('SELECT data, resultado FROM historico ORDER BY data DESC LIMIT 750')->fetchAll());
$quando = $horaCot && date('Y-m-d', $horaCot) === date('Y-m-d') ? 'hoje' : 'no último pregão';
$perto = $ordens; $dist = fn($o) => falta_ordem($o, $cot[$o['ticker']]['preco'] ?? null) ?? 1e9; usort($perto, fn($a, $b) => $dist($a) <=> $dist($b));
$curva = pi_curva_carteira($cart['posicoes'], $ano, $cot); $indices = pi_indices_mercado(); ?>
<h1 class="titulo-tela so-pc">Início</h1>
<h1 class="so-leitor so-cel">Início</h1>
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
    <p class="nota">Este é o dinheiro de verdade (carteira A). <a href="./?aba=carteira&amp;v=carteiras">Ver as carteiras A, B, C e S</a></p>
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
  <section class="cartao suas o3"><div class="titulo"><h2>Suas ações</h2><a href="./?aba=carteira">Ver carteira</a></div>
  <ul class="lista so-cel"><?php foreach ($valores as $t => $val): $p = $cart['posicoes'][$t]; $q = $cot[$t] ?? null; ?>
    <li><a class="linha-acao" href="<?= link_empresa($t) ?>"><?= linha_ativo($t, e($t) . ', ' . (int)$p['qtd'] . ((int)$p['qtd'] === 1 ? ' ação' : ' ações'), pi_mini($curtas[$t] ?? [], $periodos($t)['hoje'][1]), pi_brl($val), pilula($q['dia'] ?? null)) ?></a></li>
  <?php endforeach; ?></ul>
  <div class="so-pc rolagem"><?= pi_tabela_posicoes($valores, $cart, $cot, $curtas, $regras, $pat, $periodos) ?></div>
  </section>
  <?php endif; ?>

  <?php if ($perto): ?>
  <section class="cartao perto so-pc o4"><div class="titulo"><h2>Ordens mais perto de executar</h2><a href="./?aba=carteira&amp;v=ordens">Ver <?= count($ordens) === 1 ? 'a ordem' : 'as ' . count($ordens) . ' ordens' ?></a></div><div class="rolagem"><?= pi_tabela_ordens(array_slice($perto, 0, 6), $cot, '', true) ?></div></section>
  <?php endif; ?>

  <section class="cartao sinais-hoje o5<?= $perto ? '' : ' sozinho' ?>"><div class="titulo"><h2>Oportunidades<?php if ($boas): ?><span class="conta"><?= count($boas) ?></span><?php endif; ?></h2><a href="./?aba=oportunidades"><?= $boas ? 'Ver detalhes' : 'Como funcionam' ?></a></div>
  <?php if (!$mod): ?><p class="vazio">Calculando as oportunidades pela primeira vez.</p>
  <?php elseif (!$boas): $motivo = pi_motivo_abstencao($mod, $sin); ?><p class="vazio">Sem indicação de compra<?= !empty($sin['data']) ? ' com os fechamentos até ' . date('d/m', strtotime($sin['data'])) : '' ?>. <?= e($motivo ?? '') ?></p>
  <?php else: if ($emTeste): ?><p class="aviso"><b>Em teste: não use dinheiro real.</b> As indicações ainda estão sendo conferidas numa carteira simulada.</p><?php endif; ?>
  <ul class="lista"><?php foreach (array_slice($boas, 0, 3) as $x): ?>
    <li><a class="linha-acao" href="./?aba=oportunidades"><span class="ativo"><?= selo_acao($x['ticker']) ?><span><b><?= e(pi_nome($x['ticker'])) ?></b><small>Comprar até <?= pi_brl($x['preco'] * (1 + PI_GAP_MAX)) ?></small></span></span><span class="meio"></span><span class="fim"><b class="sobe"><?= pi_brl($x['alvo']) ?></b><small>vender em</small></span></a></li>
  <?php endforeach; ?></ul>
  <?php endif; ?>
  </section>

  <section class="cartao resumo-carteiras o7" aria-label="Carteiras"><div class="titulo"><h2>Carteiras</h2><a href="./?aba=carteira&amp;v=carteiras">Ver detalhes</a></div>
  <ul class="lista"><?php foreach (pi_quadro_carteiras($horaCot) as $c => $q): ?><li><div class="papel-topo"><h3><?= e($q['nome']) ?></h3><span class="selo <?= $q['tom'] ?>"><?= e($q['modo']) ?></span></div>
    <p class="fraco"><?= e(ucfirst($q['modelo'])) ?>. <?= $c === 'A' ? e(ucfirst($q['dados'])) : 'Piloto ' . e($q['dados']) ?>; <span<?= $q['ruim'] ? ' class="cai"' : '' ?>><?= e($q['conferencia']) ?></span>.</p></li><?php endforeach; ?></ul>
  <p class="fraco">B e C usam dinheiro inventado. Preços da fonte gratuita, com cerca de 15 minutos de atraso.</p></section>

  <section class="cartao so-cel o6"><div class="titulo"><h2>Ganhos e perdas</h2></div><?= curva_resultado($historia) ?></section>
</div>
