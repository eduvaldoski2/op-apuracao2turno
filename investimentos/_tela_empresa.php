<?php // Página de uma empresa. Incluída por index.php (acesso direto negado).
require_once __DIR__ . '/_comparativos_radar.php';
$t = $emp; $e = pi_empresa($t);
$c5 = pi_serie([$t], '5d', '5m', 15, "e5d-$t")['quotes'][$t] ?? [];
$c1 = pi_serie([$t], '1y', '1d', 60, "e1a-$t")['quotes'][$t] ?? [];
$cl = pi_serie([$t], '5y', '1wk', 21600, "e5a-$t")['quotes'][$t] ?? [];
$preco = $cot[$t]['preco'] ?? $c5['price'] ?? $c1['price'] ?? null;
if (!$preco && !$e && !isset($uni[$t])): ?>
<h1 class="titulo-tela"><?= e($t) ?></h1><section class="cartao"><p class="vazio folga">Não encontrei cotação nem demonstrações para este código. Confira se está certo.</p></section>
<?php return; endif;
$series = pi_periodos($c5, $c1, $cl, $preco);
$semNovo = $cot[$t]['cached'] ?? $c5['cached'] ?? false;   // a fonte não respondeu: o preço é o último guardado
$anterior = $series['hoje'][1] ?? null; $dia = $preco && $anterior ? ($preco / $anterior - 1) * 100 : ($cot[$t]['dia'] ?? null);
$hora = (int)($cot[$t]['hora'] ?? $c5['time'] ?? $c1['time'] ?? 0);
$div = pi_dividendos($t); $i = pi_indices($t, $e, $preco, $div);
$pos = $cart['posicoes'][$t] ?? null; $r = $regras[$t] ?? null;
$minhas = array_values(array_filter($ordens, fn($o) => $o['ticker'] === $t));
$compras = array_column(array_filter($minhas, fn($o) => $o['tipo'] === 'C'), 'preco');
$irmas = array_values(array_filter(array_keys($uni), fn($x) => $x !== $t && substr($x, 0, 4) === substr($t, 0, 4)));
$banco = $e && ($e['ttm']['ebit'] ?? null) === null;
$prej = $e && ($e['ttm']['lucro_ctrl'] ?? 0) < 0;
$neg = $e && ($e['balanco']['pl'] ?? 1) <= 0;
$pl = $i['pl'] !== null ? pi_num_br($i['pl']) : ($prej ? 'prejuízo' : '—');
$pvp = $i['pvp'] !== null ? pi_num_br($i['pvp'], 2) : ($neg ? 'negativo' : '—');

// ---------- Resumo ----------
$resumo = '<h2 class="so-pc">Resumo</h2>';
if ($e && ($frases = pi_resumo_empresa($e, $i))) { $resumo .= '<ul class="frases">'; foreach ($frases as $f) $resumo .= '<li>' . e($f) . '</li>'; $resumo .= '</ul>'; }
if ($e) $resumo .= '<dl class="dados tres"><div><dt>P/L</dt><dd>' . e($pl) . '</dd></div><div><dt>P/VP</dt><dd>' . e($pvp) . '</dd></div><div><dt>Dividendos</dt><dd>' . e(pi_num_br($i['dy'], 1, '%')) . '</dd></div></dl>';
$faixa = $preco ? pi_faixa($c1['barras'] ?? [], (float)$preco) : '';
if ($faixa) $resumo .= '<h3 class="sub">Faixa em um ano</h3>' . $faixa;
if (!$e) $resumo .= '<p class="vazio">Não há demonstrações desta empresa na base da CVM carregada.</p>';
if ($e) {
  $site = pi_site($e['site'] ?? ''); $razao = $e['razao'] ?? '';
  $resumo .= '<details class="ajuste" id="sobre-' . e($t) . '"><summary>Sobre a empresa</summary>' . (!empty($e['atividade']) ? '<p class="fraco">' . e(mb_strimwidth($e['atividade'], 0, 600, '…', 'UTF-8')) . '</p>' : '') . '<dl class="ficha">'
    . ($razao ? '<dt>Razão social</dt><dd>' . e($razao) . '</dd>' : '') . (!empty($e['cnpj']) ? '<dt>CNPJ</dt><dd>' . e(pi_cnpj($e['cnpj'])) . '</dd>' : '') . (!empty($e['setor_cvm']) ? '<dt>Setor na CVM</dt><dd>' . e($e['setor_cvm']) . '</dd>' : '')
    . ($site ? '<dt>Site</dt><dd><a href="https://' . e($site) . '" target="_blank" rel="noopener noreferrer">' . e($site) . '</a></dd>' : '') . '</dl>'
    . '<p class="fraco">Demonstrações ' . (!empty($e['consolidado']) ? 'consolidadas' : 'individuais') . ' até ' . (!empty($e['ref']) ? date('d/m/Y', strtotime($e['ref'])) : '—') . ', dados abertos da CVM. Valores de 12 meses; indicadores calculados com o preço atual. Outros sites podem usar critérios diferentes. Leitura direta dos números, sem recomendação de compra ou venda.</p></details>';
}

// ---------- Indicadores ----------
$grupos = [
  'Preço' => [
    ['P/L', $pl, 'Anos de lucro atual para pagar o preço da empresa. Menor pode indicar preço baixo ou lucro em risco.'],
    ['P/VP', $pvp, 'Preço sobre o patrimônio contábil. 1 significa preço igual ao patrimônio.'],
    $banco ? null : ['EV/EBITDA', pi_num_br($i['evebitda']), 'Preço da empresa, somada a dívida, sobre a geração de caixa operacional de um ano.'],
    ['Valor de mercado', pi_grande($i['mercado']), 'Quanto a bolsa paga pela empresa inteira, ao preço de hoje.'],
  ],
  'Rentabilidade' => [
    ['ROE', pi_num_br($i['roe'], 1, '%'), 'Lucro de 12 meses sobre o patrimônio dos sócios. Quanto maior, mais o capital rende.'],
    ['Margem líquida', pi_num_br($i['margem'], 1, '%'), 'Quanto da receita vira lucro.'],
    $banco ? null : ['Margem EBITDA', pi_num_br($i['margem_ebitda'], 1, '%'), 'Quanto da receita vira caixa operacional, antes de juros, impostos e depreciação.'],
    ['Lucro por ação', $i['lpa'] !== null ? pi_brl((float)$i['lpa']) : '—', 'Lucro de 12 meses dividido pelo número de ações.'],
  ],
  'Dívida' => $banco ? null : [
    ['Dívida líquida', pi_grande($i['divida_liquida']), 'Empréstimos e títulos menos o dinheiro em caixa. Negativo quer dizer que sobra caixa.'],
    ['Dívida líquida / EBITDA', pi_num_br($i['div_ebitda']), 'Anos de geração de caixa para quitar a dívida. Acima de 3 costuma pedir atenção.'],
    ['Dívida líquida / patrimônio', pi_num_br($i['div_pl'], 2), 'Tamanho da dívida em relação ao capital dos sócios.'],
  ],
  'Proventos' => [
    ['Rendimento em 12 meses', pi_num_br($i['dy'], 1, '%'), 'Dividendos e juros sobre capital próprio dos últimos 12 meses sobre o preço atual.'],
    ['Pago por ação', $div === null ? '—' : pi_brl((float)pi_div_12m($div)), 'Soma por ação no mesmo período.'],
  ],
];
if (!$e) $grupos = ['Proventos' => $grupos['Proventos']];
$ind = '<h2 class="so-pc">Indicadores</h2><input type="checkbox" class="explica" id="explica"><label for="explica">Mostrar ou ocultar explicações</label>';
foreach ($grupos as $nome => $itens) {
  if (!$itens) continue;
  $ind .= '<div class="grupo-ind"><h3 class="sub">' . e($nome) . '</h3><dl class="indicadores">';
  foreach (array_filter($itens) as [$rot, $val, $exp]) $ind .= '<div><dt>' . e($rot) . '</dt><dd>' . e($val) . '</dd><p>' . e($exp) . '</p></div>';
  $ind .= '</dl></div>';
}
if ($banco) $ind .= '<p class="vazio nota-ind">Para bancos e seguradoras, dívida e EBITDA não se aplicam.</p>';

// ---------- Resultados e proventos ----------
$res = '<h2 class="so-pc">Resultados e proventos</h2>';
if ($e) {
  $monta = function (array $linhas, callable $rot) use ($banco): string {
    $h = '';
    foreach (['receita' => $banco ? 'Receitas' : 'Receita', 'lucro' => 'Lucro'] as $k => $nome) {
      $vals = array_column($linhas, $k); if (!array_filter($vals, fn($x) => $x !== null)) continue;
      [$un, $texto] = pi_unidade($vals);
      $itens = array_map(fn($x) => [$rot($x), ($x[$k] ?? null) === null ? null : $x[$k] / $un], $linhas);
      $h .= pi_barras($itens, "$nome ($texto)", fn($n) => number_format($n, abs($n) >= 100 ? 0 : 1, ',', '.'));
    }
    return $h ?: '<p class="vazio">Sem números para mostrar.</p>';
  };
  $anos = array_slice($e['anos'] ?? [], -6); $tris = array_slice($e['trimestres'] ?? [], -8);
  $partes = [];
  if ($anos) $partes['ano'] = ['Por ano', $monta($anos, fn($x) => substr($x['ref'], 0, 4))];
  if ($tris) $partes['tri'] = ['Por trimestre', $monta($tris, fn($x) => (int)ceil((int)substr($x['ref'], 5, 2) / 3) . 'T' . substr($x['ref'], 2, 2))];
  if ($partes) $res .= periodos("res-$t", $partes, 'ano');
}
if ($div) {
  $porAno = []; $anoAtual = (int)date('Y', pi_agora()); for ($a = $anoAtual - 5; $a <= $anoAtual; $a++) $porAno[$a] = 0.0;
  foreach ($div as [$d, $n]) if (isset($porAno[(int)date('Y', $d)])) $porAno[(int)date('Y', $d)] += $n;
  $barras = []; foreach ($porAno as $a => $n) $barras[] = [$a === $anoAtual ? "$a até agora" : (string)$a, $n];
  $res .= '<h3 class="sub">Proventos por ação</h3>' . pi_barras($barras, 'Pago em cada ano (R$ por ação)', fn($n) => number_format($n, 2, ',', '.')) . '<table><tr><th>Data de corte</th><th>Valor por ação</th></tr>';
  foreach (array_reverse(array_slice($div, -5)) as [$d, $n]) $res .= '<tr><td>' . date('d/m/Y', $d) . '</td><td>R$ ' . number_format($n, $n < 0.1 ? 4 : 2, ',', '.') . '</td></tr>';
  $res .= '</table><p class="vazio">Só recebe quem tinha a ação antes da data de corte. Fonte: Yahoo Finance.</p>';
}
if ($res === '<h2 class="so-pc">Resultados e proventos</h2>') $res .= '<p class="vazio">Sem resultados carregados para esta empresa.</p>';
$not = '<h2 class="so-pc">Notícias</h2>' . noticias(pi_noticias_empresa($t, 300)) . '<p class="vazio">Manchetes do Google Notícias. A marca “atenção” ou “favorável” é uma triagem pelo título e pode errar.</p>';
?>
<header class="empresa-topo">
  <?= selo_acao($t, 'grande') ?>
  <div><h1><?= e(pi_nome($t)) ?></h1><p><?= e($t) ?><?= pi_setor($t) !== '' ? ', ' . e(pi_setor($t)) : '' ?><?php foreach ($irmas as $x): ?> <a href="<?= link_empresa($x) ?>">ver <?= e($x) ?></a><?php endforeach; ?></p></div>
</header>
<section class="heroi">
  <p class="valor"><?= $preco ? valor_grande((float)$preco) : '—' ?></p>
  <?php if ($dia !== null): ?><p class="variacao"><b class="<?= cor($dia) ?>"><?= $anterior && $preco ? var_brl($preco - $anterior) . ' (' . number_format(abs($dia), 2, ',', '.') . '%)' : var_pct($dia) ?></b><?= $hora ? ' em ' . date('d/m', $hora) . ' às ' . date('H:i', $hora) : '' ?></p><?php endif; ?>
  <?php if ($preco): ?><p class="fraco atraso"><?= $semNovo ? 'Não consegui buscar um preço novo agora. Este é o último guardado.' : (!$aberto ? 'Pregão fechado: este é o último preço da fonte.' : ($hora && date('Ymd', $hora) === date('Ymd') ? 'Preço com cerca de 15 minutos de atraso. Antes de mandar uma ordem, confira na Clear.' : 'A fonte ainda não tem negócio de hoje. Antes de mandar uma ordem, confira na Clear.')) ?></p><?php endif; ?>
</section>

<?php $ult = !empty($c1['barras']) ? end($c1['barras']) : null; $ants = $c1['points'] ?? []; $fechAnt = null;
if ($ult) foreach ($ants as [$ts, $x]) if (date('Y-m-d', $ts) < date('Y-m-d', $ult[0])) $fechAnt = $x;
$max52 = !empty($c1['barras']) ? max(array_column($c1['barras'], 2)) : null; $min52 = !empty($c1['barras']) ? min(array_column($c1['barras'], 3)) : null; ?>
<?php if ($ult): ?><section class="faixa-numeros so-pc"><?php foreach (['Abertura' => $ult[1], 'Máxima do dia' => $ult[2], 'Mínima do dia' => $ult[3], 'Fechamento anterior' => $fechAnt, 'Mínima em 1 ano' => $min52, 'Máxima em 1 ano' => $max52] as $n => $x): ?><div><span><?= $n ?></span><b><?= $x ? pi_brl((float)$x) : '—' ?></b></div><?php endforeach; ?></section><?php endif; ?>
<div class="colunas">
<div class="principal">
  <section class="cartao folga o1"><?= pi_cmp_empresa($t, $c5) ?><?php if (!in_array($_GET['cmp'] ?? '', ['b3', 'setor', 'ambos'], true)): ?><?= grafico_preco($t, $series, ['medio' => $pos ? $pos['custo'] / $pos['qtd'] : null, 'alvo' => !empty($r['alvo']) ? (float)$r['alvo'] : null, 'sair' => !empty($r['limite']) ? (float)$r['limite'] : null, 'compra' => $compras ? (float)max($compras) : (!empty($r['compra']) ? (float)$r['compra'] : null)], '-emp') ?><?php endif; ?></section>
  <?php require __DIR__ . '/_nota_empresa.php'; ?>
  <section class="cartao folga o5"><h2 class="so-leitor">Sobre os números</h2><?= periodos("emp-$t", ['resumo' => ['Resumo', $resumo], 'ind' => ['Indicadores', $ind], 'res' => ['Resultados', $res], 'not' => ['Notícias', $not]], 'resumo', 'segmentado') ?></section>
</div>
<div class="lateral">
  <p class="dupla o2"><a class="botao" href="./?aba=registrar&amp;ordem=1&amp;ticker=<?= e($t) ?>#nova-ordem">Anotar ordem</a><a class="botao leve" href="./?aba=registrar&amp;ticker=<?= e($t) ?>#compra">Registrar <?= $pos ? 'operação' : 'compra' ?></a></p>

  <?php if ($pos): $val = $pos['qtd'] * ($preco ?: $pos['custo'] / $pos['qtd']); $g = $val - $pos['custo']; ?>
  <section class="cartao o3"><div class="titulo"><h2>Sua posição</h2><a href="./?aba=carteira#pos-<?= e($t) ?>">Abrir na carteira</a></div>
    <dl class="dados"><div><dt>Valor</dt><dd><?= pi_brl($val) ?></dd></div><div><dt>Resultado</dt><dd class="<?= cor($g) ?>"><?= var_brl($g) ?></dd><small class="<?= cor($g) ?>"><?= var_pct($g / $pos['custo'] * 100) ?></small></div><div><dt>Preço médio</dt><dd><?= pi_brl($pos['custo'] / $pos['qtd']) ?></dd></div><div><dt>Quantidade</dt><dd><?= (int)$pos['qtd'] ?></dd></div></dl></section>
  <?php endif; ?>

  <?php if ($minhas): $lista = $minhas; $voltaOrdem = 'empresa'; ?>
  <section class="cartao o4"><div class="titulo"><h2>Suas ordens</h2></div><?php require __DIR__ . '/_ordens.php'; ?></section>
  <?php endif; ?>

  <?php // no computador, o resumo e as notícias ficam na coluna da direita ?>
  <section class="cartao folga so-pc"><?= str_replace('id="sobre-', 'id="sobre-pc-', $resumo) ?></section>
  <section class="cartao folga so-pc"><?= $not ?></section>
</div>
</div>
