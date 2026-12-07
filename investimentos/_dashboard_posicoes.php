<?php
require_once __DIR__ . '/_dashboard_graficos.php';
$itensDash = []; $acimaMedio = 0; $noAlvo = 0; $comCotacao = 0; $semVenda = 0;
foreach ($cart['posicoes'] as $t => $p) {
  if ((int)$p['qtd'] <= 0) continue;
  $medio = (float)$p['custo'] / (int)$p['qtd']; $q = $cot[$t] ?? null;
  $atual = isset($q['preco']) && (float)$q['preco'] > 0 ? (float)$q['preco'] : null;
  $val = $atual === null ? null : $atual * (int)$p['qtd'];
  $gr = $val === null ? null : $val - (float)$p['custo'];
  $gp = $gr !== null && $p['custo'] > 0 ? $gr / (float)$p['custo'] * 100 : null;
  $niveis = pi_dashboard_niveis($t, $medio, $regras, $ordens);
  $primeira = pi_dashboard_primeira_venda($niveis);
  $dist = $atual !== null && $primeira !== null ? ($primeira / $atual - 1) * 100 : null;
  if ($atual !== null) { $comCotacao++; if ($atual >= $medio) $acimaMedio++; if ($dist !== null && $dist <= 0) $noAlvo++; }
  if ($primeira === null) $semVenda++;
  $itensDash[] = compact('t', 'p', 'medio', 'q', 'atual', 'val', 'gr', 'gp', 'niveis', 'primeira', 'dist');
}
$opcoesDash = ['perto'=>'Mais perto da venda','peso'=>'Maior posição','ganho'=>'Maior ganho %','perda'=>'Maior perda %','az'=>'A–Z'];
$ordDash = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'peso'; if (!isset($opcoesDash[$ordDash])) $ordDash = 'peso';
usort($itensDash, function ($a, $b) use ($ordDash) {
  $c = match ($ordDash) {
    'perto' => ($a['dist'] === null ? INF : max(0, $a['dist'])) <=> ($b['dist'] === null ? INF : max(0, $b['dist'])),
    'ganho' => ($b['gp'] ?? -INF) <=> ($a['gp'] ?? -INF),
    'perda' => ($a['gp'] ?? INF) <=> ($b['gp'] ?? INF),
    'az' => strcmp($a['t'], $b['t']),
    default => ($b['val'] ?? $b['p']['custo']) <=> ($a['val'] ?? $a['p']['custo']),
  };
  return $c ?: strcmp($a['t'], $b['t']);
});
$filtrosDash = ['todos'=>'Todas','perda'=>'No prejuízo','perto'=>'Até 3% da venda','atingiu'=>'Preço de venda atingido','sem'=>'Sem alvo'];
$filtroDash = is_string($_GET['filtro'] ?? null) ? $_GET['filtro'] : 'todos'; if (!isset($filtrosDash[$filtroDash])) $filtroDash='todos';
$filtradosDash = array_values(array_filter($itensDash,fn($i)=>match($filtroDash){
  'perda'=>$i['gp'] !== null && $i['gp'] < 0,
  'perto'=>$i['dist'] !== null && $i['dist'] > 0 && $i['dist'] <= 3,
  'atingiu'=>$i['dist'] !== null && $i['dist'] <= 0,
  'sem'=>$i['primeira'] === null,
  default=>true,
}));
?>
<section class="dashboard-pos" aria-label="Dashboard de posições">
  <div class="dashboard-top"><h2>Dashboard de posições</h2>
  <p class="fraco">Preço histórico e referências atuais de compra e venda. As linhas horizontais representam os valores cadastrados hoje, não os alvos de cada data histórica.</p>
  <div class="dashboard-kpis">
    <div><span>Em ações<?= $comCotacao < count($itensDash) ? ' (estimado)' : '' ?></span><b><?= pi_brl($valorAcoes) ?></b><small><?= count($itensDash) ?> posições</small></div>
    <div><span>Custo de aquisição</span><b><?= pi_brl($custo) ?></b></div>
    <div><span>Resultado em aberto<?= $comCotacao < count($itensDash) ? ' (estimado)' : '' ?></span><b class="<?= cor($ganho) ?>"><?= var_brl($ganho) ?></b><small><?= $custo > 0 ? var_pct($ganho / $custo * 100) : '—' ?></small></div>
    <div><span>Resultado realizado</span><b class="<?= cor((float)$cart['realizado']) ?>"><?= var_brl((float)$cart['realizado']) ?></b></div>
    <div><span>No médio ou acima</span><b><?= $acimaMedio ?> / <?= $comCotacao ?></b><small>posições com cotação</small></div>
    <div><span>Na primeira venda ou acima</span><b><?= $noAlvo ?></b><small><?= $semVenda ?> sem preço de venda</small></div>
  </div>
  <?php if ($comCotacao < count($itensDash)): ?><p class="fraco">Sem cotação para <?= count($itensDash) - $comCotacao ?> posição(ões). No resumo, o valor dessas posições é estimado pelo custo.</p><?php endif; ?>
  <nav class="ux-filtros" aria-label="Filtrar posições"><?php foreach ($filtrosDash as $k=>$n): ?><a href="./?aba=carteira&amp;v=dashboard&amp;sort=<?= e($ordDash) ?>&amp;filtro=<?= e($k) ?>"<?= $filtroDash === $k ? ' aria-current="true"' : '' ?>><?= e($n) ?></a><?php endforeach; ?></nav>
  <nav class="dashboard-ordem" aria-label="Ordenar gráficos"><span class="fraco">Ordenar:</span><?php foreach ($opcoesDash as $k => $nome): ?><a href="./?aba=carteira&amp;v=dashboard&amp;sort=<?= e($k) ?>&amp;filtro=<?= e($filtroDash) ?>"<?= $ordDash === $k ? ' aria-current="true"' : '' ?>><?= e($nome) ?></a><?php endforeach; ?></nav>
  </div>
  <?php if (!$itensDash): ?><section class="cartao"><p class="vazio">Nenhuma posição cadastrada. Registre uma compra para visualizar o gráfico.</p></section><?php endif; ?>
  <p class="ux-contagem"><?= count($filtradosDash) ?> de <?= count($itensDash) ?> posições</p>
  <?php if (!$filtradosDash && $itensDash): ?><p class="vazio">Nenhuma posição neste filtro. <a href="./?aba=carteira&amp;v=dashboard">Ver todas</a></p><?php endif; ?>
  <div class="dashboard-grade">
  <?php foreach ($filtradosDash as $item): extract($item, EXTR_OVERWRITE); ?>
    <article class="cartao" id="dashboard-pos-<?= e($t) ?>">
      <header class="dashboard-cab"><a class="ativo" href="<?= link_empresa($t) ?>"><?= selo_acao($t, '', true) ?><span><b><?= e($t) ?> · <?= e(pi_nome($t)) ?></b><small><?= (int)$p['qtd'] ?> ações<?= $atual !== null && !empty($q['cached']) ? ' · cotação anterior' : '' ?></small></span></a><?= pilula($gp) ?></header>
      <div class="ux-pos-status"><span class="<?= $atual === null ? 'zero' : ($dist !== null && $dist <= 0 ? 'sobe' : ($gp !== null && $gp < 0 ? 'cai' : 'zero')) ?>"><?= $atual === null ? 'Sem cotação' : ($dist !== null && $dist <= 0 ? 'Preço de venda atingido · confira execução' : ($dist !== null && $dist <= 3 ? 'Próxima da venda' : ($gp !== null && $gp < 0 ? 'Abaixo do preço médio' : 'No médio ou acima'))) ?></span></div>
      <dl class="dados tres">
        <div><dt>Preço atual</dt><dd><?= $atual !== null ? pi_brl($atual) : '—' ?></dd><?php if (!empty($q['hora'])): ?><small><?= e(date('d/m H:i', (int)$q['hora'])) ?></small><?php endif; ?></div>
        <div><dt>Preço médio</dt><dd><?= pi_brl($medio) ?></dd></div>
        <div><dt>Valor da posição</dt><dd><?= $val !== null ? pi_brl($val) : '—' ?></dd></div>
        <div><dt>Resultado em aberto</dt><dd class="<?= cor($gr) ?>"><?= $gr !== null ? var_brl($gr) : '—' ?></dd></div>
        <div><dt>Primeira venda</dt><dd><?= $primeira !== null ? pi_brl($primeira) : '—' ?></dd><small><?= $dist === null ? 'Sem referência' : ($dist <= 0 ? 'Preço alcançado (não confirma execução)' : 'Falta ' . dec($dist) . '%') ?></small></div>
        <div><dt>Peso no patrimônio</dt><dd><?= $val !== null && $pat > 0 ? dec(100 * $val / $pat, 1) . '%' : '—' ?></dd></div>
      </dl>
      <?= pi_dashboard_grafico($t, $periodos($t), $niveis) ?>
      <ul class="dashboard-niveis">
      <?php foreach ($niveis as $nivel): if ($nivel['classe'] === 'medio') continue; $d = $atual !== null ? ($nivel['preco'] / $atual - 1) * 100 : null; ?>
        <li><span><?= e($nivel['rotulo']) ?> · <b><?= pi_brl($nivel['preco']) ?></b></span><small><?= $d !== null ? var_pct($d) . ' vs. cotação' : 'Sem cotação' ?></small></li>
      <?php endforeach; ?>
      <?php if ($primeira === null): ?><li><small>Sem preço de venda registrado. Defina o alvo ou anote uma ordem de venda.</small></li><?php endif; ?>
      </ul>
      <footer class="dashboard-rodape"><a href="./?aba=carteira#pos-<?= e($t) ?>">Editar posição / plano</a><a href="./?aba=carteira&amp;v=ordens">Ver ordens</a></footer>
    </article>
  <?php endforeach; ?>
  </div>
</section>
