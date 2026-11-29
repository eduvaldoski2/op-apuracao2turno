<?php // Tela Empresas. Incluída por index.php (acesso direto negado).
$meus = pi_tickers();
$todos = array_values(array_unique(array_merge(array_keys($uni), $meus)));
$lista = pi_serie($todos, '1d', '15m', 600, 'lista')['quotes'];
$dias = []; foreach ($todos as $t) { $q = $lista[$t] ?? null; $dias[$t] = $q && !empty($q['prev']) ? ($q['price'] / $q['prev'] - 1) * 100 : null; }
$v = in_array($_GET['v'] ?? '', ['suas', 'altas', 'setores'], true) ? $_GET['v'] : 'quedas';
$item = function (string $t, bool $comMini = true, string $sub = '') use ($lista, $dias): string {
  $q = $lista[$t] ?? null;
  return '<li data-busca="' . e(mb_strtolower(pi_nome($t) . ' ' . $t . ' ' . pi_setor($t))) . '"><a class="linha-acao" href="' . link_empresa($t) . '">'
    . linha_ativo($t, e($sub ?: $t), $q && $comMini ? pi_mini($q, $q['prev'] ?? null) : '', $q ? pi_brl($q['price']) : '—', pilula($dias[$t]), true) . '</a></li>';
};
$setores = []; foreach ($uni as $t => [$nome, $setor]) $setores[$setor][$t] = $nome;
$ordenadas = array_filter(array_intersect_key($dias, $uni), fn($d) => $d !== null && ($v === 'altas' ? $d > 0 : $d < 0));
$v === 'altas' ? arsort($ordenadas) : asort($ordenadas);
$horaLista = 0; foreach ($lista as $q) $horaLista = max($horaLista, (int)($q['time'] ?? 0)); ?>
<h1 class="titulo-tela">Empresas</h1>
<div class="so-cel">
<div class="procura"><?= icone('busca') ?><input type="search" id="procura" placeholder="Nome, código ou setor" aria-label="Procurar empresa" autocomplete="off" autocapitalize="off"<?= !empty($_GET['procurar']) ? ' autofocus' : '' ?>></div>
<nav class="filtros" aria-label="Filtros" id="filtros"><?php foreach (['suas' => 'Suas', 'quedas' => 'Maiores quedas', 'altas' => 'Maiores altas', 'setores' => 'Setores'] as $k => $n): ?><a href="./?aba=empresas&amp;v=<?= $k ?>"<?= $k === $v ? ' aria-current="page"' : '' ?>><?= $n ?></a><?php endforeach; ?></nav>

<div id="visao">
<?php if ($v === 'suas'): ?>
  <section class="cartao"><?php if (!$meus): ?><p class="vazio folga">As ações que você tem, quer comprar ou acompanha aparecem aqui.</p><?php endif; ?><ul class="lista grade-2"><?php foreach ($meus as $t) echo $item($t); ?></ul></section>
<?php elseif ($v === 'setores'): foreach ($setores as $setor => $acoes): asort($acoes); ?>
  <section class="cartao"><div class="titulo"><h2><?= e($setor) ?></h2></div><ul class="lista grade-2"><?php foreach (array_keys($acoes) as $t) echo $item($t); ?></ul></section>
<?php endforeach; else: ?>
  <section class="cartao"><?php if (!$ordenadas): ?><div class="titulo"><h2><?= $v === 'altas' ? 'Maiores altas' : 'Maiores quedas' ?></h2></div><p class="vazio">Sem cotações para montar a lista agora.</p><?php endif; ?><ul class="lista grade-2"><?php foreach (array_slice(array_keys($ordenadas), 0, 20) as $t) echo $item($t); ?></ul></section>
<?php endif; ?>
</div>

<div id="catalogo" hidden>
<?php foreach ($setores as $setor => $acoes): asort($acoes); ?>
  <section class="cartao" data-grupo><div class="titulo"><h2><?= e($setor) ?></h2></div><ul class="lista grade-2"><?php foreach (array_keys($acoes) as $t) echo $item($t, false); ?></ul></section>
<?php endforeach; ?>
</div>
<p class="nota" id="nada" hidden>Nenhuma empresa da lista com esse nome.</p>
<p id="abrir-codigo" hidden><a class="botao cheio" href="./?aba=empresas"></a></p>
<p class="nota"><?= $horaLista ? 'Preços de ' . date('d/m', $horaLista) . ' às ' . date('H:i', $horaLista) . ', com cerca de 15 minutos de atraso. ' : '' ?>A lista traz <?= count($uni) ?> papéis negociados com frequência; digite o código para abrir qualquer outro.</p>
</div>

<section class="cartao tabela-empresas so-pc" id="tabela-empresas" data-inicial="<?= $v === 'suas' ? 'suas' : ($v === 'altas' ? 'altas' : ($v === 'setores' ? 'todas' : 'todas')) ?>">
<div class="ferramentas">
  <div class="filtros" role="group" aria-label="Mostrar"><?php foreach (['todas' => 'Todas', 'suas' => 'Suas', 'quedas' => 'Em queda', 'altas' => 'Em alta'] as $k => $n): ?><button type="button" data-filtro="<?= $k ?>"><?= $n ?></button><?php endforeach; ?></div>
  <select id="setor-pc" aria-label="Setor"><option value="">Todos os setores</option><?php foreach (array_keys($setores) as $setor): ?><option><?= e($setor) ?></option><?php endforeach; ?></select>
  <input type="search" id="procura-pc" value="<?= e($procura) ?>" placeholder="Nome, código ou setor" aria-label="Procurar empresa" autocomplete="off">
</div>
<table class="tabela"><thead><tr>
  <th data-ordem="texto"><button type="button">Empresa</button></th><th class="larga" data-ordem="texto"><button type="button">Setor</button></th><th data-ordem="num"><button type="button">Cotação</button></th><th data-ordem="num" aria-sort="ascending"><button type="button">Dia</button></th><th class="larga">Último pregão</th>
  <th data-ordem="num" title="Preço sobre lucro"><button type="button">P/L</button></th><th data-ordem="num" title="Preço sobre valor patrimonial"><button type="button">P/VP</button></th><th data-ordem="num" title="Retorno sobre o patrimônio"><button type="button">ROE</button></th><th data-ordem="num"><button type="button">Valor de mercado</button></th>
</tr></thead><tbody>
<?php // uma linha por papel, da maior queda para a maior alta
$porDia = $todos; usort($porDia, fn($a, $b) => ($dias[$a] ?? 1e9) <=> ($dias[$b] ?? 1e9));
foreach ($porDia as $t): $q = $lista[$t] ?? null; $i = pi_indices($t, pi_empresa($t), $q['price'] ?? null, null); $setor = pi_setor($t); ?>
<tr data-busca="<?= e(mb_strtolower(pi_nome($t) . ' ' . $t . ' ' . $setor)) ?>" data-setor="<?= e($setor) ?>" data-dia="<?= $dias[$t] === null ? '' : round($dias[$t], 4) ?>"<?= in_array($t, $meus, true) ? ' data-minha' : '' ?>>
  <td data-v="<?= e(pi_nome($t)) ?>"><?= pi_celula($t, '', true) ?></td><td class="larga setor" data-v="<?= e($setor) ?>"><?= e($setor ?: '—') ?></td>
  <td data-v="<?= $q['price'] ?? '' ?>"><?= $q ? pi_brl($q['price']) : '—' ?></td><td data-v="<?= $dias[$t] ?? '' ?>" class="<?= cor($dias[$t]) ?>"><?= var_pct($dias[$t]) ?></td><td class="larga mini"><?= $q ? pi_mini($q, $q['prev'] ?? null) : '' ?></td>
  <td data-v="<?= $i['pl'] ?? '' ?>"><?= pi_num_br($i['pl']) ?></td><td data-v="<?= $i['pvp'] ?? '' ?>"><?= pi_num_br($i['pvp'], 2) ?></td><td data-v="<?= $i['roe'] ?? '' ?>"><?= pi_num_br($i['roe'], 1, '%') ?></td><td data-v="<?= $i['mercado'] ?? '' ?>"><?= pi_grande($i['mercado']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<p class="vazio" id="nada-pc" hidden>Nenhuma empresa com esse filtro.</p>
<p class="vazio">Clique no título de uma coluna para ordenar. Indicadores calculados com o preço atual e as demonstrações da CVM; “—” quer dizer que não se aplica ou falta o dado.<?= $horaLista ? ' Preços de ' . date('d/m', $horaLista) . ' às ' . date('H:i', $horaLista) . ', cerca de 15 minutos de atraso.' : '' ?></p>
</section>
