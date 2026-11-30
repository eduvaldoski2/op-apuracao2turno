<?php
// Desenhos do painel (SVG gerado no servidor). Sem dados fixos.
declare(strict_types=1);

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function cor(?float $v): string { return $v === null || abs($v) < 0.005 ? 'zero' : ($v > 0 ? 'sobe' : 'cai'); }
function sinal(?float $v): string { return $v === null || abs($v) < 0.005 ? '' : ($v > 0 ? '+' : '−'); }
function var_pct(?float $v): string { return $v === null ? '—' : sinal($v) . number_format(abs($v), 2, ',', '.') . '%'; }
function var_brl(float $v): string { return sinal($v) . 'R$ ' . number_format(abs($v), 2, ',', '.'); }
// número principal de uma tela: os centavos ficam menores
function valor_grande(float $v): string { [$i, $c] = explode(',', number_format(abs($v), 2, ',', '.')); return ($v < -0.004 ? '−' : '') . 'R$ ' . $i . '<i>,' . $c . '</i>'; }
function dec(float $v, int $casas = 2): string { return ($v < -1e-9 ? '−' : '') . number_format(abs($v), $casas, ',', '.'); }

// identificação da ação: logo da empresa; sem logo disponível, as iniciais sobre um tom fixo por código.
// Em listas longas o logo só é buscado quando a linha aparece (o script troca pelas iniciais se não houver).
function selo_acao(string $t, string $classe = '', bool $preguica = false): string {
  $ini = e(substr($t, 0, 2)); $tom = 't' . (crc32(substr($t, 0, 4)) % 6); $c = $classe === '' ? '' : " $classe";
  if ($preguica) {
    $dir = PI_DADOS . '/logos'; $tem = is_file("$dir/$t.png") || is_file("$dir/$t.svg");
    if (!$tem && is_file("$dir/$t.nao") && time() - filemtime("$dir/$t.nao") < 3 * 86400) return '<span class="avatar ' . $tom . $c . '" aria-hidden="true">' . $ini . '</span>';
    return '<img class="avatar logo' . $c . '" src="./?logo=' . e($t) . '" alt="" loading="lazy" data-ini="' . $ini . '" data-tom="' . $tom . '">';
  }
  if (pi_logo($t)) return '<img class="avatar logo' . $c . '" src="./?logo=' . e($t) . '" alt="" data-ini="' . $ini . '" data-tom="' . $tom . '">';
  return '<span class="avatar ' . $tom . $c . '" aria-hidden="true">' . $ini . '</span>';
}

function link_empresa(string $t): string { return './?aba=empresa&amp;t=' . e($t); }
// variação em destaque (verde ou vermelho)
function pilula(?float $v, string $extra = ''): string { return '<span class="pilula ' . cor($v) . '">' . var_pct($v) . $extra . '</span>'; }

// linha de lista: logo, nome em destaque e um subtítulo; à direita o mini-gráfico, o valor e a variação
function linha_ativo(string $t, string $sub, string $mini, string $valor, string $abaixo, bool $preguica = false): string {
  return '<span class="ativo">' . selo_acao($t, '', $preguica) . '<span><b>' . e(pi_nome($t)) . '</b><small>' . $sub . '</small></span></span>'
    . '<span class="meio">' . $mini . '</span><span class="fim"><b>' . $valor . '</b>' . $abaixo . '</span>';
}

// divisões "redondas" para o eixo de valores
function marcas(float $min, float $max): array {
  if ($max - $min < 1e-9) { $f = max(1, abs($max) * 0.05); $min -= $f; $max += $f; }
  $bruto = ($max - $min) / 3; $base = 10 ** floor(log10($bruto)); $passo = 10 * $base;
  foreach ([1, 2, 2.5, 5] as $m) if ($m * $base >= $bruto) { $passo = $m * $base; break; }
  $t = []; $fim = ceil($max / $passo - 1e-9) * $passo;
  for ($v = floor($min / $passo + 1e-9) * $passo; $v <= $fim + $passo / 2; $v += $passo) $t[] = round($v, 6);
  return $t;
}
function data_curta(int $ts, string $modo): string {
  if ($modo === 'hora') return date('H:i', $ts);
  $m = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'][(int)date('n', $ts) - 1];
  return $modo === 'mes' ? $m . ' ' . date('y', $ts) : date('d/m', $ts);
}

// Gráfico de linha: eixo de valores à esquerda, datas embaixo e etiqueta do último valor à direita.
// $datas: timestamps; $refs: [classe => valor] viram linhas horizontais.
// $op: titulo, alt, modo (hora|dia|mes), tom (sobe|cai|neutro), base (null = área até o rodapé; número = até esse valor), nota
function grafico(array $datas, array $valores, array $refs, array $op): string {
  static $serial = 0; $id = 'g' . (++$serial);
  $alt = $op['alt'] ?? 180; $modo = $op['modo'] ?? 'dia'; $n = count($valores) - 1;
  $todos = array_merge($valores, array_values($refs)); if (isset($op['base'])) $todos[] = $op['base'];
  $t = marcas((float)min($todos), (float)max($todos)); $lo = $t[0]; $hi = end($t); $passo = $t[1] - $t[0];
  $casas = abs($passo - round($passo)) < 1e-9 ? 0 : (abs($passo * 10 - round($passo * 10)) < 1e-9 ? 1 : 2);
  $y = fn(float $x) => round(10 + ($hi - $x) / ($hi - $lo) * ($alt - 16), 1);
  $px = fn(int $i) => round($i / max(1, $n) * 596 + 2, 1);
  $d = []; $pts = [];
  foreach ($valores as $i => $x) {
    $d[] = $px($i) . ',' . $y((float)$x);
    $quando = $modo === 'hora' ? date('d/m H:i', $datas[$i]) : date($modo === 'mes' ? 'd/m/y' : 'd/m', $datas[$i]);
    $pts[] = [$px($i), $y((float)$x), $quando . ' · R$ ' . dec((float)$x)];
  }
  $fim = (float)end($valores); $fy = $y($fim);
  $h = '<figure class="grafico tom-' . ($op['tom'] ?? 'neutro') . '" data-pontos="' . e(json_encode($pts, JSON_UNESCAPED_UNICODE)) . '">';
  $h .= '<figcaption><span>' . e($op['titulo']) . (empty($op['nota']) ? '' : ' <em class="' . cor($op['nota'][0]) . '">' . e($op['nota'][1]) . '</em>') . '</span><b class="dica">' . e(end($pts)[2]) . '</b></figcaption><div class="quadro">';
  $h .= '<svg class="plano" viewBox="0 0 600 ' . ($alt + 2) . '" width="100%" height="' . ($alt + 2) . '" preserveAspectRatio="none" role="img" aria-label="' . e($op['titulo'] . ', de ' . data_curta($datas[0], $modo) . ' a ' . data_curta(end($datas), $modo) . '. Último: R$ ' . dec($fim)) . '">';
  $h .= '<defs><linearGradient id="' . $id . '" x1="0" x2="0" y1="0" y2="1"><stop class="p0" offset="0"/><stop class="p1" offset="1"/></linearGradient></defs>';
  foreach ($t as $m) $h .= '<line class="grade' . (abs($m) < 1e-9 ? ' zero-g' : '') . '" x1="0" x2="600" y1="' . $y($m) . '" y2="' . $y($m) . '"/>';
  $chao = isset($op['base']) ? $y((float)$op['base']) : $y($lo);
  $h .= '<polygon class="area" fill="url(#' . $id . ')" points="2,' . $chao . ' ' . implode(' ', $d) . ' ' . $px($n) . ',' . $chao . '"/>';
  foreach ($refs as $c => $x) $h .= '<line class="ref ' . $c . '" x1="0" x2="600" y1="' . $y((float)$x) . '" y2="' . $y((float)$x) . '"/>';
  $h .= '<polyline points="' . implode(' ', $d) . '"/>';
  foreach (['halo', 'ponto'] as $c) $h .= '<line class="' . $c . '" x1="' . $px($n) . '" x2="' . $px($n) . '" y1="' . $fy . '" y2="' . $fy . '"/>';
  $h .= '<line class="mira" x1="-9" x2="-9" y1="0" y2="' . $alt . '"/></svg>';
  $h .= '<svg class="eixo-y" width="44" height="' . ($alt + 2) . '" aria-hidden="true">';
  foreach ($t as $m) $h .= '<text x="44" y="' . round($y($m) / ($alt + 2) * 100, 2) . '%" dy="4" text-anchor="end">' . e(dec($m, $casas)) . '</text>';
  $h .= '</svg>';
  // datas: no máximo quatro, nas posições reais
  $k = min(4, $n + 1); $h .= '<svg class="eixo-x" width="100%" height="18" aria-hidden="true">'; $feitos = [];
  for ($j = 0; $j < $k; $j++) {
    $i = $k > 1 ? (int)round($j * $n / ($k - 1)) : 0; if (isset($feitos[$i])) continue; $feitos[$i] = 1;
    $h .= '<text x="' . round($px($i) / 6, 2) . '%" y="13" text-anchor="' . ($i === 0 ? 'start' : ($i === $n ? 'end' : 'middle')) . '">' . e(data_curta($datas[$i], $modo)) . '</text>';
  }
  return $h . '</svg><span></span></div></figure>';
}

// seletor de período sem script: um botão de opção por período e o desenho correspondente
function periodos(string $chave, array $itens, string $padrao, string $classe = ''): string {
  if (!isset($itens[$padrao])) $padrao = array_key_first($itens);
  $radios = ''; $chips = ''; $paineis = ''; $i = 0;
  foreach ($itens as $k => [$rotulo, $conteudo]) {
    $id = "p-$chave-$k"; $i++;
    $radios .= '<input class="op o' . $i . '" type="radio" name="p-' . e($chave) . '" id="' . e($id) . '" value="' . e($k) . '"' . ($k === $padrao ? ' checked' : '') . '>';
    $chips .= '<label class="r' . $i . '" for="' . e($id) . '">' . e($rotulo) . '</label>';
    $paineis .= '<div class="painel s' . $i . '">' . $conteudo . '</div>';
  }
  return '<div class="periodos' . ($classe ? " $classe" : '') . '">' . $radios . '<div class="chips">' . $chips . '</div>' . $paineis . '</div>';
}

// preço da ação por período, com preço médio, alvo, limite ou preço de compra desejado como linhas
function grafico_preco(string $t, array $series, array $refs, string $chave = ''): string {
  $refs = array_filter($refs);
  $nomes = ['medio' => 'Seu preço médio', 'alvo' => 'Alvo de venda', 'sair' => 'Sair se cair a', 'compra' => 'Comprar se chegar a'];
  $rotulos = ['hoje' => 'Hoje', '1s' => '1S', '1m' => '1M', '3m' => '3M', '6m' => '6M', '1a' => '1A', '5a' => '5A'];
  $itens = [];
  foreach ($rotulos as $k => $rotulo) {
    [$pontos, $anterior] = $series[$k] ?? [[], null];
    if (count($pontos) < 2) { $itens[$k] = [$rotulo, '<p class="vazio">Sem dados para este período.</p>']; continue; }
    $v = array_map('floatval', array_column($pontos, 1));
    $min = min($v); $max = max($v); $folga = 1.2 * max($max - $min, 0.02 * $max);
    // uma linha muito distante achataria o preço: fica só na legenda
    $perto = array_filter($refs, fn($x) => $x >= $min - $folga && $x <= $max + $folga);
    $base = $k === 'hoje' && $anterior ? $anterior : $v[0];
    if ($k === 'hoje' && $anterior) $perto['anterior'] = $anterior;
    $var = $base > 0 ? (end($v) / $base - 1) * 100 : 0.0;
    // a legenda de cada período diz o que ficou fora da escala
    $leg = '<div class="legenda"><span><i class="k preco"></i>Preço</span>';
    foreach ($refs as $c => $x) $leg .= '<span' . (isset($perto[$c]) ? '><i class="k ' . $c . '"></i>' : ' class="fora">') . $nomes[$c] . ' ' . pi_brl((float)$x) . (isset($perto[$c]) ? '' : ($x < $min ? ' (abaixo do gráfico)' : ' (acima do gráfico)')) . '</span>';
    if (isset($perto['anterior'])) $leg .= '<span><i class="k anterior"></i>Fechamento anterior ' . pi_brl((float)$anterior) . '</span>';
    $itens[$k] = [$rotulo, grafico(array_column($pontos, 0), $v, $perto, [
      'titulo' => $t . ' (R$)', 'alt' => 190, 'modo' => $k === 'hoje' ? 'hora' : (in_array($k, ['1a', '5a'], true) ? 'mes' : 'dia'),
      'tom' => $var >= 0 ? 'sobe' : 'cai', 'nota' => [$var, var_pct($var) . ($k === 'hoje' ? ' no dia' : ' no período')]]) . $leg . '</div>'];
  }
  return periodos($t . $chave, $itens, '1m');
}

// resultado acumulado dia a dia (o zero é a referência)
function curva_resultado(array $h, string $chave = 'evolucao'): string {
  if (count($h) < 2) return '<p class="vazio">O gráfico aparece a partir do segundo dia com posições registradas.</p>';
  $faz = function (array $l): string {
    $v = array_map(fn($x) => (float)$x['resultado'], $l);
    return grafico(array_map(fn($x) => strtotime($x['data'] . ' 12:00'), $l), $v, [], ['titulo' => 'Ganhos e perdas (R$)', 'alt' => 236,
      'modo' => count($l) > 130 ? 'mes' : 'dia', 'tom' => end($v) >= 0 ? 'sobe' : 'cai', 'base' => 0.0]);
  };
  if (count($h) <= 22) return $faz($h);
  $itens = ['1m' => ['1M', $faz(array_slice($h, -22))], '3m' => ['3M', $faz(array_slice($h, -64))]];
  if (count($h) > 64) $itens['1a'] = ['1A', $faz(array_slice($h, -250))];
  $itens['tudo'] = ['Tudo', $faz($h)];
  return periodos($chave, $itens, 'tudo');
}

// distribuição do dinheiro: uma barra única e a lista. Fatias [nome, valor, classe de cor]
function alocacao(array $fatias): string {
  $total = array_sum(array_column($fatias, 1)); if ($total <= 0) return '<p class="vazio">Nada para distribuir ainda.</p>';
  $h = '<svg class="alocacao" aria-hidden="true">'; $x = 0.0; $vao = count($fatias) > 1 ? 0.4 : 0.0;
  foreach ($fatias as [$nome, $v, $c]) { $l = 100 * $v / $total; $h .= '<rect class="' . $c . '" x="' . round($x, 3) . '%" width="' . round(max(0.3, $l - $vao), 3) . '%" height="10"/>'; $x += $l; }
  $h .= '</svg><ul class="legenda-aloc">';
  foreach ($fatias as [$nome, $v, $c]) $h .= '<li><i class="' . $c . '"></i>' . (preg_match('/^[A-Z][A-Z0-9]{3}\d{1,2}$/', $nome) ? '<a class="nm" href="' . link_empresa($nome) . '">' . e(pi_nome($nome)) . '</a>' : '<span class="nm">' . e($nome) . '</span>') . '<span class="v">' . pi_brl((float)$v) . '</span><b>' . round(100 * $v / $total) . '%</b></li>';
  return $h . '</ul>';
}

// validade de uma ordem, como o dono a informou
function validade_texto(array $o): string {
  return match ($o['validade_tipo'] ?? '') { 'data' => 'vale até ' . date('d/m', strtotime($o['validade'])), 'cancelar' => 'vale até cancelar', default => 'validade não informada' };
}
function selo_ordem(array $o): string { return ($o['estado'] ?? '') === 'provavel' ? '<span class="selo atencao">provável: confirme</span>' : (($o['validade_tipo'] ?? '') === 'desconhecida' ? '<span class="selo atencao">sem validade</span>' : ''); }
// distância até uma ordem executar, em % do preço de agora (0 = no preço ou já passou)
function falta_ordem(array $o, ?float $preco): ?float {
  if (!$preco) return null;
  $f = ($o['tipo'] === 'C' ? $preco - $o['preco'] : $o['preco'] - $preco) / $preco * 100;
  return $f < 0.05 ? 0.0 : $f;
}
// régua de uma ordem: o ponto cheio é o preço de agora; o anel, o preço da ordem. Quanto menor o vão, mais perto.
function regua_ordem(?float $falta): string {
  $p = $falta === null ? 0 : round(99 - ($falta <= 0 ? 0 : max(3, min(96, $falta * 10))), 2);
  $h = '<svg class="regua" aria-hidden="true"><rect class="trilho" x="0" y="5" width="100%" height="4" rx="2"/>';
  if ($falta !== null) $h .= '<rect class="vao" x="' . $p . '%" y="5" width="' . round(99 - $p, 2) . '%" height="4"/><circle class="anel" cx="' . $p . '%" cy="7" r="5"/><circle class="agora" cx="99%" cy="7" r="' . ($falta <= 0 ? 3 : 5) . '"/>';
  return $h . '</svg>';
}
// preço de venda de uma ação em carteira: o da ordem de venda anotada (a mais baixa, que executa primeiro); sem ordem, o alvo que o dono escreveu
function pi_alvo_venda(string $t, array $regras, array $ordens): array {
  $v = []; foreach ($ordens as $o) if ($o['ticker'] === $t && $o['tipo'] === 'V') $v[] = (float)$o['preco'];
  if ($v) return [min($v), 'ordem'];
  return !empty($regras[$t]['alvo']) ? [(float)$regras[$t]['alvo'], 'plano'] : [null, ''];
}
function pi_alvo_texto(?float $alvo, string $origem): string { return $alvo === null ? 'Sem alvo' : ($origem === 'ordem' ? 'Venda ' : 'Alvo ') . pi_brl($alvo); }
// alvo de venda de uma compra ainda em aberto: o valor, a distância sobre o preço da ordem e o formulário para mudar
function pi_alvo_compra(array $o, array $regras): string {
  $alvo = !empty($regras[$o['ticker']]['alvo']) ? (float)$regras[$o['ticker']]['alvo'] : null;
  if ($alvo === null) return '<span class="fraco">Sem alvo de venda</span>';
  $p = ($alvo / (float)$o['preco'] - 1) * 100;
  return 'Vender em <b>' . pi_brl($alvo) . '</b> <small class="' . cor($p) . '">' . pi_pct($p) . ' sobre a compra</small>';
}
function pi_form_alvo(string $t, array $regras, string $volta): string {
  $r = $regras[$t] ?? []; $alvo = !empty($r['alvo']) ? (float)$r['alvo'] : null; $nota = '';
  foreach (pi_json('sinais')['itens'] ?? [] as $s) if ($s['ticker'] === $t) { $nota = '<p class="fraco">O sinal de ' . date('d/m', strtotime($s['data'])) . ' indicava vender em ' . pi_brl((float)$s['alvo']) . ($s['aprovada'] ? '.' : ' (regra sem aprovação).') . '</p>'; break; }
  return '<details class="ajuste alvo-ordem"><summary>' . ($alvo ? 'Mudar o alvo de venda' : 'Definir o alvo de venda') . '</summary>' . form('regra', $volta) . oculto('ticker', $t) . oculto('v', 'ordens')
    . oculto('compra', nbr(isset($r['compra']) ? (float)$r['compra'] : null)) . oculto('prazo', $r['prazo'] ?? '')
    . '<div class="campos">' . campo('Vender em (R$)', 'alvo', nbr($alvo), 'inputmode="decimal"') . campo('Sair se cair a (R$)', 'limite', nbr(isset($r['limite']) ? (float)$r['limite'] : null), 'inputmode="decimal"') . '</div><button>Salvar</button></form>' . $nota . '</details>';
}
// o dono diz que a corretora executou, em qualquer ordem aberta (não depende de o painel ter visto o preço)
function pi_form_executou(array $o, string $volta, bool $janela = false): string {
  $form = form('confirma_ordem', $volta) . oculto('id', (int)$o['id']) . oculto('ticker', $o['ticker']) . oculto('v', 'ordens')
    . '<div class="campos">' . campo('Quantidade executada', 'qtd', (int)$o['qtd'], 'required inputmode="numeric"') . campo('Preço (R$)', 'preco', nbr((float)$o['preco']), 'required inputmode="decimal"') . campo('Data', 'data', pi_hoje(), 'type="date" required') . '</div>'
    . '<label class="marcar"><input type="checkbox" name="mexe" value="1" checked>Atualizar o saldo</label><button class="cheio">Registrar execução</button></form>';
  if (!$janela) return '<details class="ajuste executou"><summary>Executou</summary>' . $form . '</details>';
  // na tabela do computador o formulário abre numa janela por cima, para não alargar a tabela
  $id = 'executou-' . (int)$o['id'];
  return '<button type="button" class="mini" popovertarget="' . $id . '">Executou</button><div popover id="' . $id . '" class="janela"><h3>' . ($o['tipo'] === 'C' ? 'Compra' : 'Venda') . ' de ' . e($o['ticker']) . ' executada</h3>' . $form
    . '<button type="button" class="link" popovertarget="' . $id . '" popovertargetaction="hide">Fechar</button></div>';
}
// régua de uma posição: traço no preço médio, ponto no preço de agora e traço verde no alvo (se houver)
function regua_posicao(float $medio, float $agora, ?float $alvo): string {
  $v = array_filter([$medio, $agora, $alvo]); $lo = min($v) * 0.97; $hi = max($v) * 1.03;
  $x = fn(float $p) => round(($p - $lo) / ($hi - $lo) * 100, 2);
  $h = '<svg class="regua" aria-hidden="true"><rect class="trilho" x="0" y="5" width="100%" height="4" rx="2"/>';
  $h .= '<rect class="' . ($agora >= $medio ? 'ganho' : 'perda') . '" x="' . $x(min($medio, $agora)) . '%" y="5" width="' . round(abs($x($agora) - $x($medio)), 2) . '%" height="4"/>';
  $h .= '<rect class="medio" x="' . ($x($medio) - 0.3) . '%" y="1" width="2" height="12" rx="1"/>';
  if ($alvo) $h .= '<rect class="alvo" x="' . ($x($alvo) - 0.3) . '%" y="1" width="2" height="12" rx="1"/>';
  return $h . '<circle class="agora" cx="' . $x($agora) . '%" cy="7" r="5"/></svg>';
}

function icone(string $n): string {
  $d = [
    'inicio' => '<path d="M4 11l8-7 8 7v9h-5v-6H9v6H4z"/>', 'carteira' => '<path d="M4 7h15v12H4zM4 7l11-3v3M15 13h1"/>', 'oportunidades' => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
    'registrar' => '<path d="M12 5v14M5 12h14"/>', 'desempenho' => '<path d="M5 20V10M12 20V4M19 20v-7"/>', 'avisos' => '<path d="M6 16V11a6 6 0 1 1 12 0v5l2 2H4z"/><path d="M10 21h4"/>',
    'modelo' => '<path d="M5 4h14v16H5zM9 9h6M9 13h6M9 17h3"/>', 'camera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
    'seta' => '<path d="M6 9l6 6 6-6"/>', 'chev' => '<path d="M9 6l6 6-6 6"/>', 'sinais' => '<path d="M3 15l5-6 4 4 8-9M15 4h5v5M3 20h18"/>', 'ajustes' => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
    'relogio' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>', 'saldo' => '<path d="M12 4v16M16 7.5c-1-1-2.4-1.5-4-1.5-2.5 0-4 1.2-4 3s1.500 2.500 4 3 4 1.200 4 3-1.500 3-4 3c-1.800 0-3.300-.600-4.300-1.700"/>', 'ok' => '<path d="M5 12.5l4.5 4.5L19 7"/>',
    'subiu' => '<path d="M6 18L18 6M9 6h9v9"/>', 'caiu' => '<path d="M6 6l12 12M18 9v9H9"/>', 'noticia' => '<path d="M5 5h14v14H5zM8 9h8M8 12h8M8 15h5"/>', 'estrela' => '<path d="M12 4l2.4 5 5.4.7-4 3.8 1 5.4-4.8-2.700-4.8 2.700 1-5.4-4-3.8 5.4-.700z"/>', 'alvo' => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/>', 'empresas' => '<path d="M4 20V5h10v15M14 10h6v10M3 20h18M7 8h4M7 12h4M7 16h4"/>', 'busca' => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>', 'volta' => '<path d="M15 5l-7 7 7 7"/>',
  ];
  return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">' . ($d[$n] ?? '') . '</svg>';
}
