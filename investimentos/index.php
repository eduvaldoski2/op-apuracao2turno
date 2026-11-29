<?php
// Painel pessoal de ações. Dados ficam só no servidor (investimentos/dados/). Nenhuma ordem é enviada à corretora.
declare(strict_types=1);
date_default_timezone_set('America/Sao_Paulo');
$https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443';
header('Cache-Control: private, no-store'); header('X-Robots-Tag: noindex, nofollow'); header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: no-referrer');
if (!$https) { http_response_code(403); exit('Acesse pelo HTTPS.'); }
require __DIR__ . '/_lib.php'; require __DIR__ . '/_modelo.php'; require __DIR__ . '/_visao.php';

function responde($v, int $cod = 200) { http_response_code($cod); header('Content-Type: application/json; charset=utf-8'); echo json_encode($v, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; }

// O celular busca o texto do aviso aqui. Só responde a um endereço de inscrição já registrado (que é secreto).
if (isset($_GET['push'])) {
  $j = json_decode((string)file_get_contents('php://input', false, null, 0, 2000), true); $ep = is_array($j) ? (string)($j['endpoint'] ?? '') : '';
  if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $ep === '' || !pi_sql('SELECT 1 FROM subs WHERE endpoint=?', [$ep])->fetch()) responde(['erro' => 'não autorizado'], 403);
  $u = pi_sql("SELECT titulo, texto FROM envios ORDER BY id DESC LIMIT 1")->fetch(); responde($u ?: new stdClass());
}

header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; font-src 'self'; connect-src 'self' data: blob:; img-src 'self' data: blob:; worker-src 'self'; manifest-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");

// Acesso: só o dono, conferido pelo login que já existe na hospedagem (e-mail confirmado). Página pessoal, com visual próprio.
$u = pi_op() ? usuario_atual() : null;
$auth = pi_e_dono($u);
$abas = ['inicio' => 'Carteira', 'oportunidades' => 'Oportunidades', 'registrar' => 'Registrar', 'desempenho' => 'Desempenho', 'avisos' => 'Avisos', 'modelo' => 'Modelo'];
$aba = isset($abas[$_GET['aba'] ?? '']) ? $_GET['aba'] : 'inicio';
$v = fn(string $a) => $a . '?v=' . (int)@filemtime(__DIR__ . '/' . $a);
$topo = '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0E1726"><meta name="apple-mobile-web-app-title" content="Ações"><title>Minhas ações</title><link rel="icon" href="icone.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="icone-180.png"><link rel="manifest" href="app.webmanifest"><link rel="preload" href="fontes/ibm-plex-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="' . $v('app.css') . '"></head>';

if (!$auth) {
  http_response_code($u ? 403 : 200);
  echo $topo; ?>
<body class="porta"><main class="entrada"><img src="icone.svg" width="56" height="56" alt=""><h1>Minhas ações</h1>
<?php if ($u): ?><p>Esta área não está liberada para a sua conta.</p><button type="button" id="sair-op">Entrar com outra conta</button>
<?php else: ?><p>Página pessoal. Entre para continuar.</p>
<form id="entrar"><label>E-mail<input name="contato" type="email" required autocomplete="username"></label><label>Senha<input name="senha" type="password" required autocomplete="current-password"></label><button>Entrar</button><p class="cai" id="erro" role="alert"></p></form>
<p class="fraco"><a href="/conta.html">Entrar com o Google ou recuperar a senha</a>. Depois volte para esta página.</p><?php endif; ?></main>
<?php if ($aba === 'registrar'): ?><script src="ocr/tesseract.min.js?v=5.1.1"></script><script src="<?= $v('ler.js') ?>"></script><?php endif; ?>
<script src="<?= $v('app.js') ?>"></script></body></html>
<?php exit; }

ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1');
session_name('PAINELB3SID'); session_set_cookie_params(['lifetime' => 0, 'path' => '/investimentos/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']); session_start();
if (empty($_SESSION['csrf']) || ($_SESSION['uid'] ?? null) !== (int)$u['id']) { $_SESSION['csrf'] = bin2hex(random_bytes(24)); $_SESSION['uid'] = (int)$u['id']; }
if (pi_get('email') === '' && pi_get('email_inicial') !== '1') { pi_set('email', (string)$u['contato']); pi_set('email_inicial', '1'); }   // avisos vão para o e-mail da conta
// ---------- ações ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Solicitação inválida.'); }
  $p = fn(string $k) => trim((string)($_POST[$k] ?? ''));
  $acao = $p('acao'); $msg = ''; $ok = true; $volta = isset($abas[$p('volta')]) ? $p('volta') : 'inicio';
  switch ($acao) {
    case 'sub':
      if (!pi_endpoint_ok($p('endpoint'))) responde(['erro' => 'serviço de notificação não reconhecido'], 400);
      pi_sql('INSERT OR IGNORE INTO subs (endpoint,criado) VALUES (?,?)', [$p('endpoint'), date('c')]); responde(['ok' => true]);
    case 'testar':
      $r = pi_enviar('Teste do painel', 'Se você está lendo isto, os avisos funcionam.');
      $msg = "Teste enviado. Celular: {$r['push']} aparelho(s). E-mail: " . ($r['email'] ? 'enviado' : 'não enviado') . '.'; break;
    case 'caixa': $v = pi_num($p('valor')); if ($v === null) { $ok = false; $msg = 'Valor inválido.'; } else { pi_set('caixa', (string)$v); $msg = 'Saldo atualizado.'; } break;
    case 'deposito': $v = pi_num($p('valor')); if (!$v) { $ok = false; $msg = 'Valor inválido.'; } else { pi_set('caixa', (string)round(pi_caixa() + $v, 2)); $msg = 'Aporte somado ao saldo.'; } break;
    case 'op':
      $t = pi_ticker($p('ticker')); $tipo = $p('tipo') === 'V' ? 'V' : 'C';
      $err = pi_operacao($tipo, $t, (int)$p('qtd'), pi_num($p('preco')), pi_num($p('taxas')) ?? 0.0, pi_data($p('data')) ?: date('Y-m-d'), $p('mexe') === '1');
      if ($err) { $ok = false; $msg = $err; break; }
      if ($tipo === 'C') pi_sql('UPDATE regras SET alvo=COALESCE(?,alvo), limite=COALESCE(?,limite), prazo=COALESCE(?,prazo) WHERE ticker=?', [pi_num($p('alvo')), pi_num($p('limite')), pi_data($p('prazo')) ?: null, $t]);
      elseif (pi_qtd($t) === 0) pi_sql('UPDATE regras SET alvo=NULL, alvo2=NULL, limite=NULL, prazo=NULL WHERE ticker=?', [$t]);
      $msg = ($tipo === 'C' ? 'Compra' : 'Venda') . " de $t registrada."; break;
    case 'del_op':
      $o = pi_sql('SELECT * FROM ops WHERE id=?', [(int)$p('id')])->fetch();
      if ($o && $o['tipo'] === 'C' && pi_qtd($o['ticker']) < $o['qtd']) { $ok = false; $msg = 'Exclua antes a venda que depende desta compra.'; break; }
      pi_sql('DELETE FROM ops WHERE id=?', [(int)$p('id')]); $msg = 'Lançamento excluído. O saldo não foi alterado; ajuste se precisar.'; $volta = 'registrar'; break;
    case 'ordem':
      $t = pi_ticker($p('ticker')); $q = (int)$p('qtd'); $v = pi_num($p('preco'));
      if (!$t || $q < 1 || !$v) { $ok = false; $msg = 'Preencha ação, quantidade e preço.'; break; }
      pi_sql('INSERT INTO ordens (tipo,ticker,qtd,preco) VALUES (?,?,?,?)', [$p('tipo') === 'V' ? 'V' : 'C', $t, $q, $v]); pi_sql('INSERT OR IGNORE INTO regras (ticker) VALUES (?)', [$t]); $msg = "Ordem de $t anotada."; break;
    case 'del_ordem': pi_sql('DELETE FROM ordens WHERE id=?', [(int)$p('id')]); $msg = 'Ordem removida do painel (na corretora nada muda).'; break;
    case 'exec_ordem':
      $o = pi_sql('SELECT * FROM ordens WHERE id=?', [(int)$p('id')])->fetch(); if (!$o) break;
      $err = pi_operacao($o['tipo'], $o['ticker'], (int)$o['qtd'], (float)$o['preco'], 0.0, date('Y-m-d'), true);
      if ($err) { $ok = false; $msg = $err; } else { pi_sql('DELETE FROM ordens WHERE id=?', [$o['id']]); $msg = "Execução de {$o['ticker']} registrada pelo preço da ordem."; } break;
    case 'regra':
      $t = pi_ticker($p('ticker')); if (!$t) { $ok = false; $msg = 'Código de ação inválido.'; break; }
      pi_sql('INSERT INTO regras (ticker,compra,alvo,limite,prazo) VALUES (?,?,?,?,?) ON CONFLICT(ticker) DO UPDATE SET compra=excluded.compra, alvo=excluded.alvo, alvo2=NULL, limite=excluded.limite, prazo=excluded.prazo',
        [$t, pi_num($p('compra')), pi_num($p('alvo')), pi_num($p('limite')), pi_data($p('prazo')) ?: null]); $msg = "Plano de $t salvo."; break;
    case 'del_regra':
      $t = (string)pi_ticker($p('ticker'));
      if (pi_qtd($t) > 0 || pi_sql('SELECT 1 FROM ordens WHERE ticker=?', [$t])->fetch()) { $ok = false; $msg = 'Há posição ou ordem nesta ação.'; } else { pi_sql('DELETE FROM regras WHERE ticker=?', [$t]); $msg = "$t deixou de ser acompanhada."; } break;
    case 'importar': [$ok, $msg] = pi_importar((string)($_POST['texto'] ?? ''), $p('substituir') === '1'); $volta = $ok ? 'inicio' : 'registrar'; break;
    case 'config':
      $m = $p('email'); if ($m !== '' && !filter_var($m, FILTER_VALIDATE_EMAIL)) { $ok = false; $msg = 'E-mail inválido.'; break; }
      pi_set('email', $m); pi_set('mov1', (string)(pi_num($p('mov1')) ?? 0)); pi_set('mov2', (string)(pi_num($p('mov2')) ?? 0)); $msg = 'Avisos salvos.'; break;
    case 'importar_print':
      $itens = json_decode((string)($_POST['itens'] ?? ''), true);
      [$ok, $msg] = pi_importar_print(is_array($itens) ? $itens : [], $p('mexe') === '1'); $volta = $ok ? 'inicio' : 'registrar'; break;
  }
  $_SESSION['flash'] = [$ok, $msg]; header('Location: ./?aba=' . $volta); exit;
}
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$csrf = $_SESSION['csrf']; session_write_close();

function form(string $acao, string $volta, string $extra = ''): string { global $csrf; return "<form method=\"post\" $extra><input type=\"hidden\" name=\"csrf\" value=\"" . e($csrf) . "\"><input type=\"hidden\" name=\"acao\" value=\"$acao\"><input type=\"hidden\" name=\"volta\" value=\"$volta\">"; }
function campo(string $rotulo, string $nome, $valor = '', string $extra = ''): string { return '<label>' . e($rotulo) . "<input name=\"$nome\" value=\"" . e($valor) . "\" $extra></label>"; }
function nbr(?float $v): string { return $v === null || $v == 0 ? '' : number_format($v, 2, ',', ''); }
function noticias(array $l): string {
  if (!$l) return '<p class="fraco">Sem manchetes recentes encontradas.</p>'; $h = '<ul class="noticias">';
  foreach ($l as $n) $h .= '<li>' . ($n['tom'] !== 'neutro' ? '<span class="selo ' . ($n['tom'] === 'atenção' ? 'ruim' : 'bom') . '">' . e($n['tom']) . '</span> ' : '') . '<a href="' . e($n['url']) . '" target="_blank" rel="noopener noreferrer">' . e($n['titulo']) . '</a> <span class="fraco">' . ($n['quando'] ? date('d/m', $n['quando']) : '') . '</span></li>';
  return $h . '</ul>';
}

$cart = pi_carteira(); $tickers = pi_tickers(); $cot = $tickers ? pi_cotacoes($tickers) : []; $series = $tickers ? pi_serie($tickers, '1mo', '1d')['quotes'] : [];
$regras = []; foreach (pi_sql('SELECT * FROM regras ORDER BY ticker') as $r) $regras[$r['ticker']] = $r;
$ordens = pi_sql('SELECT * FROM ordens ORDER BY tipo, ticker, preco DESC')->fetchAll(); $uni = pi_universo(); $caixa = pi_caixa();
$valorAcoes = 0.0; $custo = 0.0; $hojeRs = 0.0; $baseHoje = 0.0; $horaCot = 0;
foreach ($cart['posicoes'] as $t => $p) {
  $q = $cot[$t] ?? null; $val = $p['qtd'] * ($q['preco'] ?? $p['custo'] / $p['qtd']); $valorAcoes += $val; $custo += $p['custo'];
  if ($q && $q['dia'] !== null) { $ant = $val / (1 + $q['dia'] / 100); $hojeRs += $val - $ant; $baseHoje += $ant; }
}
foreach ($cot as $q) $horaCot = max($horaCot, (int)$q['hora']);
$pat = $valorAcoes + $caixa; $reservado = 0.0; foreach ($ordens as $o) if ($o['tipo'] === 'C') $reservado += $o['qtd'] * $o['preco'];
$livre = $caixa - $reservado; $status = pi_json('vigia_status');
$agora = time(); $aberto = (int)date('N', $agora) <= 5 && (int)date('Hi', $agora) >= 1000 && (int)date('Hi', $agora) < 1815;
if ($aba === 'inicio') pi_foto($cot);
echo $topo; ?>
<body data-aba="<?= e($aba) ?>">
<header class="barra"><a class="marca" href="./"><img src="icone.svg" width="30" height="30" alt=""><span>Minhas ações</span></a>
<nav class="abas"><?php foreach ($abas as $k => $n): ?><a class="a-<?= $k ?>" href="./?aba=<?= $k ?>"<?= $k === $aba ? ' aria-current="page"' : '' ?>><?= icone($k) ?><span><?= $n ?></span></a><?php endforeach; ?></nav></header>
<main id="vivo">
<p class="mercado<?= $aberto ? ' aberto' : '' ?>"><i></i><?= $aberto ? 'Pregão aberto' : 'Pregão fechado' ?><span><?= $horaCot ? 'preços de ' . date('d/m H:i', $horaCot) . ', com cerca de 15 min de atraso' : 'sem cotações no momento' ?></span></p>
<?php if ($flash && $flash[1] !== ''): ?><p class="flash<?= $flash[0] ? '' : ' nao' ?>" role="status"><?= e($flash[1]) ?></p><?php endif; ?>
<?php if (!$status || time() - strtotime($status['rodou']) > 4 * 86400): ?><p class="alerta"><b>Os avisos e as oportunidades ainda estão desligados.</b> Falta ligar a tarefa automática na hospedagem.</p><?php endif; ?>

<?php if ($aba === 'inicio'):
  if (!$cart['posicoes'] && !$ordens && $caixa <= 0): ?>
<section class="comeco"><h1>Comece pelo print</h1><p>Envie as telas da sua corretora com a posição, as ordens e o saldo. O painel lê, você confere e confirma.</p><a class="botao grande" href="./?aba=registrar"><?= icone('camera') ?>Enviar prints</a></section>
<?php else: ?>
<section class="heroi">
  <div class="total"><span>Patrimônio</span><strong><?= pi_brl($pat) ?></strong><em class="<?= cor($hojeRs) ?>"><?= var_brl($hojeRs) ?><?= $baseHoje > 0 ? ' (' . number_format(abs($hojeRs / $baseHoje * 100), 2, ',', '.') . '%)' : '' ?> no último pregão</em></div>
  <dl><div><dt>Nas ações</dt><dd class="<?= cor($valorAcoes - $custo) ?>"><?= var_brl($valorAcoes - $custo) ?><small><?= $custo > 0 ? var_pct(($valorAcoes / $custo - 1) * 100) : '' ?></small></dd></div>
  <div><dt>Já realizado</dt><dd class="<?= cor($cart['realizado']) ?>"><?= var_brl($cart['realizado']) ?></dd></div></dl>
  <?= curva_resultado(array_reverse(pi_sql('SELECT data, resultado FROM historico ORDER BY data DESC LIMIT 120')->fetchAll())) ?>
</section>
<section class="dinheiro">
  <div><span>Saldo na corretora</span><b><?= pi_brl($caixa) ?></b></div>
  <div><span>Em ordens de compra</span><b><?= pi_brl($reservado) ?></b></div>
  <div class="<?= $livre < 0 ? 'falta' : '' ?>"><span><?= $livre < 0 ? 'Falta para as ordens' : 'Livre' ?></span><b><?= pi_brl(abs($livre)) ?></b><?php if ($livre < 0): ?><small>se todas executarem: aporte ou cancele ordens</small><?php endif; ?></div>
  <div><span>Vendido no mês</span><b><?= pi_brl($cart['vendido_mes']) ?></b><svg width="100%" height="6" aria-hidden="true"><rect class="fundo" width="100%" height="6" rx="3"/><rect class="<?= $cart['vendido_mes'] > 20000 ? 'estourou' : 'cheio' ?>" width="<?= round(min(100, $cart['vendido_mes'] / 200), 1) ?>%" height="6" rx="3"/></svg><small><?= $cart['vendido_mes'] > 20000 ? 'passou de R$ 20 mil: há imposto' : 'isento de IR até R$ 20 mil' ?></small></div>
</section>
<?php
  $porAcao = []; $porSetor = []; $conc = [];
  foreach ($cart['posicoes'] as $t => $p) $porAcao[$t] = ($porAcao[$t] ?? 0) + $p['qtd'] * ($cot[$t]['preco'] ?? $p['custo'] / $p['qtd']);
  foreach ($ordens as $o) if ($o['tipo'] === 'C') $porAcao[$o['ticker']] = ($porAcao[$o['ticker']] ?? 0) + $o['qtd'] * $o['preco'];
  if ($pat > 0) {
    foreach ($porAcao as $t => $val) { if (isset($uni[$t])) $porSetor[$uni[$t][1]] = ($porSetor[$uni[$t][1]] ?? 0) + $val; if ($val / $pat > 0.2) $conc[] = e($t) . ' ' . round(100 * $val / $pat) . '% (sugerido até 20%)'; }
    foreach ($porSetor as $s => $val) if ($val / $pat > 0.35) $conc[] = e($s) . ' ' . round(100 * $val / $pat) . '% (sugerido até 35%)';
  }
?>
<?php if ($conc): ?><details class="alerta"><summary>Concentração alta em <?= count($conc) ?> <?= count($conc) === 1 ? 'ponto' : 'pontos' ?></summary><p>Somando posições e ordens, sobre o patrimônio de hoje:</p><ul><?php foreach ($conc as $c) echo "<li>$c</li>"; ?></ul></details><?php endif; ?>

<div class="colunas"><div>
<h2>Em carteira</h2>
<?php if (!$cart['posicoes']): ?><p class="vazio">Nenhuma ação em carteira.</p><?php endif; ?>
<?php foreach ($cart['posicoes'] as $t => $p): $q = $cot[$t] ?? null; $medio = $p['custo'] / $p['qtd']; $r = $regras[$t] ?? []; $g = $q ? ($q['preco'] / $medio - 1) * 100 : null; ?>
<article class="posicao">
  <div class="topo"><?= selo_acao($t) ?><div class="quem"><h3><?= e($t) ?></h3><span><?= e($uni[$t][0] ?? '') ?></span><span><?= $p['qtd'] ?> <?= $p['qtd'] === 1 ? 'ação' : 'ações' ?></span></div><?= faisca($series[$t]['points'] ?? []) ?>
  <div class="valor"><b><?= $q ? pi_brl($q['preco'] * $p['qtd']) : '—' ?></b><?php if ($q): ?><span class="<?= cor($g) ?>"><?= var_pct($g) ?></span><?php endif; ?></div></div>
  <?php if ($q): ?><?= regua($medio, (float)$q['preco'], !empty($r['limite']) ? (float)$r['limite'] : null, !empty($r['alvo']) ? (float)$r['alvo'] : null) ?>
  <p class="detalhe">Ganho <b class="<?= cor($g) ?>"><?= var_brl(($q['preco'] - $medio) * $p['qtd']) ?></b> · hoje <span class="<?= cor($q['dia']) ?>"><?= var_pct($q['dia']) ?></span> · 2 pregões <span class="<?= cor($q['dois']) ?>"><?= var_pct($q['dois']) ?></span><?= !empty($r['alvo']) ? ' · falta ' . pi_pct(($r['alvo'] / $q['preco'] - 1) * 100) . ' para o alvo' : '' ?><?= !empty($r['prazo']) ? ' · vender até ' . date('d/m', strtotime($r['prazo'])) : '' ?><?= $q['cached'] ? ' · preço anterior' : '' ?></p>
  <?php else: ?><p class="detalhe">Sem cotação no momento. Preço médio <?= pi_brl($medio) ?>.</p><?php endif; ?>
  <details><summary><?= empty($r['alvo']) ? 'Definir alvo de venda e limite' : 'Editar alvo e limite' ?></summary><?= form('regra', 'inicio') ?><input type="hidden" name="ticker" value="<?= e($t) ?>"><input type="hidden" name="compra" value="<?= e(nbr(isset($r['compra']) ? (float)$r['compra'] : null)) ?>"><div class="campos"><?= campo('Vender em (R$)', 'alvo', nbr(isset($r['alvo']) ? (float)$r['alvo'] : null), 'inputmode="decimal"') ?><?= campo('Sair se cair a (R$)', 'limite', nbr(isset($r['limite']) ? (float)$r['limite'] : null), 'inputmode="decimal"') ?><?= campo('Vender até', 'prazo', $r['prazo'] ?? '', 'type="date"') ?></div><button>Salvar</button></form></details>
</article>
<?php endforeach; ?>
<?php if ($porAcao || $livre > 0): $linhas = [];
  foreach ($cart['posicoes'] as $t => $p) $linhas[] = [$t, $p['qtd'] * ($cot[$t]['preco'] ?? $p['custo'] / $p['qtd']), 'tem'];
  usort($linhas, fn($a, $b) => $b[1] <=> $a[1]);
  if ($reservado > 0) $linhas[] = ['Em ordens', min($reservado, max(0, $caixa)), 'reservado'];   // só até o que há de saldo
  if ($livre > 0) $linhas[] = ['Livre', $livre, 'livre']; ?>
<h2>Onde está o dinheiro</h2><section class="cartao"><?= barras($linhas, max(0.01, $pat)) ?></section><?php endif; ?>
</div><div>
<h2>Ordens anotadas <span class="conta"><?= count($ordens) ?: '' ?></span></h2>
<?php if (!$ordens): ?><p class="vazio">Nenhuma ordem anotada.</p><?php else: ?><ul class="ordens">
<?php foreach ($ordens as $o): $q = $cot[$o['ticker']] ?? null; $dist = $q ? ($o['preco'] / $q['preco'] - 1) * 100 : null; $perto = $dist === null ? 0 : max(0, 100 - min(100, abs($dist) * 10)); ?>
<li><?= selo_acao($o['ticker']) ?><div class="quem"><b><?= $o['tipo'] === 'C' ? 'Comprar' : 'Vender' ?> <?= e($o['ticker']) ?></b><span><?= (int)$o['qtd'] ?> × <?= pi_brl((float)$o['preco']) ?> = <?= pi_brl($o['qtd'] * $o['preco']) ?></span>
<span><?php if ($q): ?>agora <?= pi_brl($q['preco']) ?>, <?= abs($dist) < 0.05 ? 'no preço' : ($dist < 0 ? 'precisa cair ' : 'precisa subir ') . (abs($dist) < 0.05 ? '' : number_format(abs($dist), 1, ',', '.') . '%') ?><?php else: ?>sem cotação<?php endif; ?></span>
<svg width="100%" height="4" aria-hidden="true"><rect class="fundo" width="100%" height="4" rx="2"/><rect class="cheio" width="<?= round($perto) ?>%" height="4" rx="2"/></svg></div>
<div class="acoes"><?= form('exec_ordem', 'inicio') ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><button class="mini" title="Registrar que a ordem executou">Executou</button></form><?= form('del_ordem', 'inicio') ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><button class="mini leve" title="Tirar do painel">Tirar</button></form></div></li>
<?php endforeach; ?></ul><?php endif; ?>
<?php $so = array_diff(array_keys($regras), array_keys($cart['posicoes'])); if ($so): ?>
<details class="observacao"><summary>Em observação (<?= count($so) ?>)</summary>
<?php foreach ($so as $t): $r = $regras[$t]; $q = $cot[$t] ?? null; ?><article class="posicao"><div class="topo"><?= selo_acao($t) ?><div class="quem"><h3><?= e($t) ?></h3><span><?= e($uni[$t][0] ?? '') ?></span></div><?= faisca($series[$t]['points'] ?? []) ?><div class="valor"><?php if ($q): ?><b><?= pi_brl($q['preco']) ?></b><span class="<?= cor($q['dia']) ?>"><?= var_pct($q['dia']) ?></span><?php endif; ?></div></div>
<details><summary><?= !empty($r['compra']) ? 'Avisar se chegar a ' . pi_brl((float)$r['compra']) : 'Avisar por preço de compra' ?></summary><?= form('regra', 'inicio') ?><input type="hidden" name="ticker" value="<?= e($t) ?>"><?= campo('Avisar quando chegar a (R$)', 'compra', nbr(isset($r['compra']) ? (float)$r['compra'] : null), 'inputmode="decimal"') ?><button>Salvar</button></form><?= form('del_regra', 'inicio') ?><input type="hidden" name="ticker" value="<?= e($t) ?>"><button class="leve">Deixar de acompanhar</button></form></details></article>
<?php endforeach; ?></details><?php endif; ?>
</div></div>
<?php endif; ?>

<?php elseif ($aba === 'oportunidades'): $sin = pi_json('sinais'); $mod = pi_modelo(); $not = pi_json('noticias');
  if (!$mod): ?><p class="alerta">O modelo ainda não fez o primeiro teste. Ele roda na primeira execução do vigia automático (leva alguns minutos). Até lá o painel não indica compras.</p>
<?php else: $boas = array_filter($sin['itens'] ?? [], fn($s) => $s['aprovada']); $ruins = array_filter($sin['itens'] ?? [], fn($s) => !$s['aprovada']); $des = pi_desempenho((float)pi_get('sim_capital', '8000')); ?>
<?php if (!$des['liberado']): ?><p class="alerta"><b>Em teste: não use dinheiro real.</b> As indicações estão sendo acompanhadas numa carteira simulada (<?= (int)$des['aprovadas']['encerradas'] ?> de <?= PI_MIN_OPS ?> operações concluídas, <?= (int)$des['dias'] ?> de <?= PI_MIN_DIAS ?> pregões). Veja a aba Desempenho.</p><?php endif; ?>
<p class="fraco">Sinais do fechamento de <?= !empty($sin['data']) ? date('d/m/Y', strtotime($sin['data'])) : '—' ?>. A compra vale para o pregão seguinte.</p>
<?php if (!array_filter($mod['regras'], fn($r) => $r['aprovada'])): ?><p class="alerta"><b>Nenhuma regra passou no teste.</b> Nos dados históricos, nenhuma superou o CDB com folga depois de custos e imposto. O painel não recomenda compras; veja a aba Modelo.</p>
<?php elseif (!$boas): ?><div class="card">Nenhuma oportunidade pelas regras aprovadas neste fechamento. Esperar também é uma decisão.</div><?php endif;
function oportunidade(array $s, float $livre, float $pat, bool $boa): void { $qtd = (int)floor(max(0, min($livre, $pat / PI_VAGAS)) / $s['preco']); ?>
<div class="card"><div class="linha"><div><h3><?= e($s['ticker']) ?> <span class="fraco"><?= e($s['nome']) ?> · <?= e($s['setor']) ?></span></h3><span class="selo<?= $boa ? ' bom' : '' ?>"><?= e($s['regra']) ?></span></div><span class="<?= cor($s['dia']) ?>"><?= pi_pct($s['dia']) ?></span></div>
<dl><dt>Preço de referência</dt><dd><?= pi_brl($s['preco']) ?></dd><dt>Comprar na abertura, se abrir até</dt><dd><?= pi_brl($s['preco'] * (1 + PI_GAP_MAX)) ?></dd><?php if ($boa): ?><dt>Quantidade sugerida (até 20%)</dt><dd><?= $qtd ? $qtd . ' ações · ' . pi_brl($qtd * $s['preco']) : 'sem saldo livre (já descontadas as ordens)' ?></dd><?php endif; ?><dt>Vender em</dt><dd><?= pi_brl($s['alvo']) ?> (<?= pi_pct(($s['alvo'] / $s['preco'] - 1) * 100) ?>)</dd><dt>Sair se cair a</dt><dd><?= pi_brl($s['perda']) ?> (<?= pi_pct(($s['perda'] / $s['preco'] - 1) * 100) ?>)</dd><dt>Prazo máximo</dt><dd><?= (int)$s['prazo'] ?> pregões</dd><dt>Ganho para cada 1 arriscado</dt><dd><?= number_format($s['alvo_pct'] / $s['perda_pct'], 2, ',', '.') ?></dd><?php if (isset($s['ficha']['risco'])): ?><dt>Saiu pelo limite de perda</dt><dd><?= round($s['ficha']['risco']) ?>% das vezes</dd><?php endif; ?><dt>No teste de validação</dt><dd><?= round($s['acerto']) ?>% de acerto · média <?= pi_pct($s['media']) ?> por operação</dd><?php if ($s['dy'] !== null): ?><dt>Dividendos em 12 meses</dt><dd><?= number_format($s['dy'], 1, ',', '.') ?>%</dd><?php endif; ?><?php foreach ($s['fatores'] as $n => $v): ?><dt><?= e($n) ?> em 5 pregões</dt><dd class="<?= cor($v) ?>"><?= pi_pct($v) ?></dd><?php endforeach; ?></dl>
<?php if (!empty($s['fato'])): ?><p class="alerta">Fato relevante à CVM em <?= date('d/m', strtotime($s['fato'][0])) ?>: <?= e($s['fato'][1] ?: 'sem assunto informado') ?></p><?php elseif (!empty($s['fatos_ate'])): ?><p class="fraco">Sem fato relevante nos 5 dias anteriores (base da CVM conferida até <?= date('d/m', strtotime($s['fatos_ate'])) ?>; ela é semanal).</p><?php endif; ?><table><tr><th>Depois de</th><th>No lucro</th><th>Retorno médio</th></tr><?php foreach ($s['ficha']['horizontes'] as $pz => $x): if (!$x) continue; ?><tr><td><?= (int)$pz ?> pregões</td><td><?= round($x['prob']) ?>%</td><td><?= pi_pct($x['media']) ?></td></tr><?php endforeach; ?></table><p class="fraco">Frequências do histórico, ainda não conferidas ao vivo. Nota de 0 a 100 só depois de calibradas.</p>
<p class="fraco"><b>Deixa de valer se:</b> abrir acima do limite de compra; cair até <?= pi_brl($s['perda']) ?>; a empresa publicar fato relevante ruim; passarem <?= (int)$s['prazo'] ?> pregões sem chegar ao alvo.</p>
<b class="fraco">Notícias recentes (leia antes de comprar)</b><?= noticias($s['noticias']) ?>
<?php if ($boa): ?><a class="botao leve" href="./?aba=registrar&amp;ticker=<?= e($s['ticker']) ?>&amp;preco=<?= e(nbr((float)$s['preco'])) ?>&amp;qtd=<?= $qtd ?>&amp;alvo=<?= e(nbr((float)$s['alvo'])) ?>&amp;limite=<?= e(nbr((float)$s['perda'])) ?>&amp;n=<?= (int)$s['prazo'] ?>">Comprei: registrar</a><?php endif; ?></div>
<?php }
  foreach ($boas as $s) oportunidade($s, $caixa - $reservado, $pat, true);
  if ($ruins): ?><details><summary>Sinais de regras reprovadas (<?= count($ruins) ?>) — não são recomendação</summary><?php foreach ($ruins as $s) oportunidade($s, $caixa - $reservado, $pat, false); ?></details><?php endif; endif;
  if ($not): ?>
<h2>Cenário</h2><div class="card"><dl><?php foreach ($not['fatores'] as $n => [$v5, $v1]): ?><dt><?= e($n) ?></dt><dd><span class="<?= cor($v1) ?>"><?= pi_pct($v1) ?></span> no dia · <span class="<?= cor($v5) ?>"><?= pi_pct($v5) ?></span> em 5</dd><?php endforeach; ?></dl><?= noticias($not['geral']) ?></div>
<h2>Notícias das suas ações</h2><?php foreach ($not['acoes'] as $t => $l): ?><div class="card"><b><?= e($t) ?></b><?= noticias($l) ?></div><?php endforeach; ?><p class="fraco">Atualizado em <?= date('d/m H:i', strtotime($not['quando'])) ?>. A marca “atenção/favorável” é uma triagem por palavras do título e pode errar.</p><?php endif; ?>

<p class="so-celular"><a href="./?aba=modelo">Como o modelo decide</a></p>
<?php elseif ($aba === 'desempenho'): $des = pi_desempenho((float)pi_get('sim_capital', '8000')); $a = $des['aprovadas']; $pc = fn($v) => $v === null ? '—' : round($v) . '%'; ?>
<p class="<?= $des['liberado'] ? 'flash' : 'alerta' ?>"><b><?= $des['liberado'] ? 'Critério atingido.' : 'Ainda em teste.' ?></b> Só vale pensar em dinheiro real com <?= PI_MIN_OPS ?> operações simuladas concluídas, <?= PI_MIN_DIAS ?> pregões de acompanhamento, média positiva e carteira simulada acima do CDB líquido.</p>
<?php if (!$des['inicio']): ?><div class="card">Nenhuma recomendação registrada ainda. O registro começa quando o vigia automático calcular os primeiros sinais.</div><?php else: ?>
<h2>Carteira simulada desde <?= date('d/m/Y', strtotime($des['inicio'])) ?></h2>
<div class="numeros"><div><span>Simulada</span><b class="<?= cor($des['sim']['total'] ?? null) ?>"><?= pi_pct($des['sim']['total'] ?? null) ?></b></div><div><span>CDB líquido</span><b><?= pi_pct($des['sim']['cdb_total'] ?? null) ?></b></div><div><span>Ibovespa</span><b><?= pi_pct($des['ibov']) ?></b></div><div><span>Operações concluídas</span><b><?= (int)$a['encerradas'] ?></b></div><div><span>Taxa de acerto</span><b><?= $pc($a['acerto']) ?></b></div><div><span>Média por operação</span><b><?= pi_pct($a['media']) ?></b></div><div><span>Ganho médio quando acerta</span><b><?= pi_pct($a['ganho_medio']) ?></b></div><div><span>Perda média quando erra</span><b><?= pi_pct($a['perda_media']) ?></b></div><div><span>Pior queda da simulada</span><b><?= isset($des['sim']['queda']) ? number_format($des['sim']['queda'], 1, ',', '.') . '%' : '—' ?></b></div></div>
<p class="fraco">Regras reprovadas, só para comparação: <?= (int)$des['reprovadas']['encerradas'] ?> concluídas, <?= $pc($des['reprovadas']['acerto']) ?> de acerto, média <?= pi_pct($des['reprovadas']['media']) ?>.</p>
<?php if ($des['faixas']): ?><h2>As probabilidades estão certas?</h2><div class="card"><table><tr><th>Faixa</th><th>Casos</th><th>Prometido</th><th>Aconteceu</th></tr><?php foreach ($des['faixas'] as $k => $x): ?><tr><td><?= e($k) ?></td><td><?= (int)$x['n'] ?></td><td><?= round($x['prometido']) ?>%</td><td><?= round($x['real']) ?>%</td></tr><?php endforeach; ?></table></div><?php endif; ?>
<h2>Últimas recomendações</h2><?php foreach ($des['recs'] as $r): ?><div class="card"><div class="linha"><span><b><?= e($r['ticker']) ?></b> <span class="fraco"><?= date('d/m', strtotime($r['data'])) ?> · <?= e($r['nome']) ?></span></span><span><span class="selo<?= $r['aprovada'] ? ' bom' : '' ?>"><?= $r['aprovada'] ? 'aprovada' : 'reprovada' ?></span> <?= e($r['status']) ?><?php if ($r['resultado'] !== null): ?> <b class="<?= cor((float)$r['resultado']) ?>"><?= pi_pct((float)$r['resultado']) ?></b><?php endif; ?></span></div></div><?php endforeach; endif; ?>

<?php elseif ($aba === 'registrar'): $g = fn($k) => substr((string)($_GET[$k] ?? ''), 0, 12);
  $prazo = ''; if ((int)$g('n') > 0) { $d = time(); for ($i = 0; $i < min(60, (int)$g('n'));) { $d += 86400; if (date('N', $d) <= 5) $i++; } $prazo = date('Y-m-d', $d); } ?>
<?php $conhecidos = array_values(array_unique(array_merge(array_keys($uni), $tickers)));
$jaOrdens = array_map(fn($o) => $o['tipo'] . '|' . $o['ticker'] . '|' . (int)$o['qtd'] . '|' . number_format((float)$o['preco'], 2, '.', ''), $ordens);
$jaPos = []; foreach ($cart['posicoes'] as $t => $p) $jaPos[$t] = $p['qtd']; ?>
<section class="print" id="print" data-conhecidos="<?= e(json_encode($conhecidos)) ?>" data-ordens="<?= e(json_encode($jaOrdens)) ?>" data-posicoes="<?= e(json_encode((object)$jaPos)) ?>">
<h1>Enviar print da corretora</h1><p>Boleta, ordens, posição ou saldo. A leitura acontece no seu aparelho: a imagem não é enviada a lugar nenhum.</p>
<label class="soltar" id="soltar"><?= icone('camera') ?><b>Escolher imagens</b><span>ou arraste para cá, ou cole com Ctrl+V</span><input type="file" id="arquivos" accept="image/*" multiple></label>
<p id="andamento" role="status" aria-live="polite"></p>
<?= form('importar_print', 'registrar', 'id="conferir" hidden') ?><h2>Confira antes de registrar</h2><div id="lidos"></div><input type="hidden" name="itens" id="itens"><label class="marcar"><input type="checkbox" name="mexe" value="1" id="mexe">Descontar (ou somar) as compras e vendas no saldo</label><button class="grande">Confirmar e registrar</button></form>
</section>
<h2>Ou preencha à mão</h2>
<details class="cartao"<?= $g('ticker') ? ' open' : '' ?>><summary>Compra ou venda feita</summary><?= form('op', 'inicio') ?><div class="campos"><label>Tipo<select name="tipo"><option value="C">Compra</option><option value="V">Venda</option></select></label><?= campo('Ação', 'ticker', $g('ticker'), 'required maxlength="7" autocapitalize="characters" placeholder="VALE3"') ?><?= campo('Quantidade', 'qtd', $g('qtd') ?: '', 'required inputmode="numeric"') ?><?= campo('Preço (R$)', 'preco', $g('preco'), 'required inputmode="decimal"') ?><?= campo('Taxas (R$)', 'taxas', '', 'inputmode="decimal"') ?><?= campo('Data', 'data', date('Y-m-d'), 'type="date"') ?><?= campo('Se compra: vender em', 'alvo', $g('alvo'), 'inputmode="decimal"') ?><?= campo('Se compra: sair se cair a', 'limite', $g('limite'), 'inputmode="decimal"') ?><?= campo('Se compra: vender até', 'prazo', $prazo, 'type="date"') ?></div><label><input type="checkbox" name="mexe" value="1" checked>Atualizar o saldo</label><button>Registrar</button></form></details>
<details class="cartao"><summary>Ordem em aberto na corretora</summary><?= form('ordem', 'inicio') ?><div class="campos"><label>Tipo<select name="tipo"><option value="C">Compra</option><option value="V">Venda</option></select></label><?= campo('Ação', 'ticker', '', 'required maxlength="7" autocapitalize="characters"') ?><?= campo('Quantidade', 'qtd', '', 'required inputmode="numeric"') ?><?= campo('Preço (R$)', 'preco', '', 'required inputmode="decimal"') ?></div><button>Anotar</button></form><p class="fraco">O painel só anota; não envia nada à corretora.</p></details>
<details class="cartao"><summary>Saldo</summary><?= form('deposito', 'inicio') ?><?= campo('Somar um aporte (R$)', 'valor', '', 'inputmode="decimal"') ?><button>Somar</button></form><?= form('caixa', 'inicio') ?><?= campo('Ou corrigir o saldo total (R$)', 'valor', nbr($caixa), 'inputmode="decimal"') ?><button class="leve">Corrigir</button></form></details>
<details class="cartao"><summary>Acompanhar uma ação</summary><?= form('regra', 'inicio') ?><div class="campos"><?= campo('Ação', 'ticker', '', 'required maxlength="7" autocapitalize="characters"') ?><?= campo('Avisar se chegar a (opcional)', 'compra', '', 'inputmode="decimal"') ?></div><button>Acompanhar</button></form></details>
<details class="cartao"><summary>Importar várias linhas</summary><?= form('importar', 'registrar') ?><label>Uma por linha<textarea name="texto" placeholder="SALDO;1000,00&#10;COMPRA;VALE3;10;50,00&#10;ORDEM;COMPRA;ITUB4;10;40,00"></textarea></label><label><input type="checkbox" name="substituir" value="1">Apagar antes todos os lançamentos e ordens</label><button>Importar</button></form></details>
<h2>Últimos lançamentos</h2><?php foreach (pi_sql('SELECT * FROM ops ORDER BY id DESC LIMIT 30') as $o): ?><div class="card"><div class="linha"><span><?= $o['tipo'] === 'C' ? 'Compra' : 'Venda' ?> <b><?= e($o['ticker']) ?></b> · <?= (int)$o['qtd'] ?> a <?= pi_brl((float)$o['preco']) ?> <span class="fraco"><?= $o['data'] ? date('d/m/Y', strtotime($o['data'])) : 'sem data' ?></span></span><?= form('del_op', 'registrar') ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><button class="leve">Excluir</button></form></div></div><?php endforeach; ?>

<?php elseif ($aba === 'avisos'): [, $vapid] = pi_vapid(); $n = (int)pi_sql('SELECT COUNT(*) FROM subs')->fetchColumn(); ?>
<div class="card"><h3>Notificação no celular</h3><p class="fraco"><?= $n ?> aparelho(s) ativado(s). Abra este painel no celular e toque no botão. No iPhone, só funciona pelo app instalado na tela inicial.</p><div class="linha"><button id="ativar" data-chave="<?= e($vapid) ?>" data-csrf="<?= e($csrf) ?>">Ativar neste aparelho</button><?= form('testar', 'avisos') ?><button class="leve">Enviar teste</button></form></div><p id="estado" class="fraco" role="status"></p></div>
<div class="card"><h3>E-mail e sensibilidade</h3><?= form('config', 'avisos') ?><?= campo('E-mail que recebe os avisos', 'email', pi_get('email'), 'type="email"') ?><div class="campos"><?= campo('Avisar se mexer no dia (%)', 'mov1', pi_get('mov1', '3'), 'inputmode="decimal"') ?><?= campo('Avisar se mexer em 2 pregões (%)', 'mov2', pi_get('mov2', '5'), 'inputmode="decimal"') ?></div><button>Salvar</button></form></div>
<h2>Enviados</h2><?php foreach (pi_sql('SELECT * FROM envios ORDER BY id DESC LIMIT 20') as $x): ?><div class="card"><div class="linha"><b><?= e($x['titulo']) ?></b><span class="fraco"><?= date('d/m H:i', strtotime($x['criado'])) ?> · celular <?= (int)$x['push'] ?> · e-mail <?= $x['email'] ? 'sim' : 'não' ?></span></div><p class="fraco"><?= nl2br(e($x['texto'])) ?></p></div><?php endforeach; ?>
<p class="fraco">Vigia: <?= $status ? 'rodou em ' . date('d/m H:i', strtotime($status['rodou'])) . ' — ' . e($status['resultado']) : 'ainda não rodou' ?></p>
<p class="fraco">Acesso restrito a <?= e($u['contato']) ?>. <a href="/conta.html">Trocar a senha</a></p>
<button type="button" class="leve" id="sair-op">Sair da conta</button>

<?php else: $mod = pi_modelo(); ?>
<div class="card"><h3>Como o modelo decide</h3><p>Testa sete tipos de situação em cerca de 120 ações líquidas (preço, queda junto ou separada do mercado, motores de setor como petróleo, minério e dólar, e presença de fato relevante), com várias combinações de alvo (3, 5, 10%), limite de perda (4, 8, 15%) e prazo (2 a 20 pregões). Escolhe a melhor de cada tipo num período antigo e confere em um período mais recente que ela não viu. Só vira recomendação a que, nesse segundo período, ganhar do CDB líquido por mais de 2 pontos ao ano, depois de custos e imposto, e também bater 99% de 300 carteiras de compras feitas ao acaso com os mesmos alvos e prazos (para separar acerto de sorte ou de simples alta da bolsa).</p></div>
<?php if (!$mod): ?><p class="alerta">Ainda sem resultado: o primeiro teste roda com o vigia automático.</p><?php else:
  echo '<p class="fraco">' . (int)$mod['acoes'] . ' ações · escolha: ' . date('m/Y', strtotime($mod['de'])) . ' a ' . date('m/Y', strtotime($mod['corte'])) . ' · validação: até ' . date('m/Y', strtotime($mod['ate'])) . ' · simulação com ' . pi_brl((float)$mod['capital']) . ' · feito em ' . date('d/m/Y', strtotime($mod['quando'])) . (isset($mod['ibov']) ? ' · só ficar no Ibovespa na validação: ' . pi_pct($mod['ibov']) . ' ao ano' : '') . '</p>';
  foreach ([['Melhor versão de cada tipo', $mod['regras']], ['E a meta de 5% em 2 pregões?', $mod['curtas']]] as [$titulo, $lista]): ?><h2><?= $titulo ?></h2><?php foreach ($lista as $r): $a = $r['treino']; $b = $r['validacao']; ?>
<div class="card"><div class="linha"><h3><?= e($r['nome']) ?></h3><span class="selo <?= $r['aprovada'] ? 'bom' : 'ruim' ?>"><?= $r['aprovada'] ? 'aprovada' : 'reprovada' ?></span></div><p class="fraco">Alvo <?= $r['alvo'] * 100 ?>% · perda máxima <?= $r['perda'] * 100 ?>% · até <?= $r['prazo'] ?> pregões</p>
<table><tr><th></th><th>Escolha</th><th>Validação</th></tr><tr><td>Ganho ao ano</td><td><?= pi_pct($a['anual']) ?></td><td><?= pi_pct($b['anual']) ?></td></tr><tr><td>CDB líquido ao ano</td><td><?= pi_pct($a['cdb']) ?></td><td><?= pi_pct($b['cdb']) ?></td></tr><tr><td>Operações</td><td><?= $a['n'] ?></td><td><?= $b['n'] ?></td></tr><tr><td>Acerto</td><td><?= round($a['acerto']) ?>%</td><td><?= round($b['acerto']) ?>%</td></tr><tr><td>Média por operação</td><td><?= pi_pct($a['media']) ?></td><td><?= pi_pct($b['media']) ?></td></tr><tr><td>Pior queda do patrimônio</td><td><?= round($a['queda']) ?>%</td><td><?= round($b['queda']) ?>%</td></tr><tr><td>Vendas por mês</td><td><?= pi_brl($a['vendas_mes']) ?></td><td><?= pi_brl($b['vendas_mes']) ?></td></tr></table><?php if (isset($r['acaso'])): ?><p class="fraco">Compras ao acaso igualaram ou superaram a regra em <?= number_format($r['acaso'] * 100, 1, ',', '.') ?>% dos sorteios (limite: 1%).</p><?php endif; ?></div>
<?php endforeach; endforeach; endif; ?>
<?php if (!empty($mod['estudo_fatos']) && $mod['estudo_fatos']['com']['n'] + $mod['estudo_fatos']['sem']['n'] > 0): ?><h2>Queda com e sem notícia oficial da empresa</h2><div class="card"><p class="fraco">O que aconteceu nos 5 pregões depois de uma queda forte, conforme a empresa tivesse ou não publicado fato relevante.</p><table><tr><th></th><th>Casos</th><th>Subiu</th><th>Média</th></tr><?php foreach (['sem' => 'Sem fato relevante', 'com' => 'Com fato relevante'] as $k => $n): $x = $mod['estudo_fatos'][$k]; ?><tr><td><?= $n ?></td><td><?= (int)$x['n'] ?></td><td><?= round($x['acerto']) ?>%</td><td><?= pi_pct($x['media']) ?></td></tr><?php endforeach; ?></table></div><?php elseif ($mod): ?><p class="alerta">A base de fatos relevantes da CVM não foi carregada neste teste; a família que depende dela ficou de fora.</p><?php endif; ?>
<div class="card"><h3>Limites do teste</h3><ul class="noticias"><li>Usa as ações que existem hoje; as que quebraram ou saíram da bolsa ficam de fora, o que melhora o resultado no papel.</li><li>Supõe compra na abertura e venda no preço programado; na prática o preço pode escapar.</li><li>Fatos relevantes e motores de setor entram no teste; manchetes de imprensa aparecem só como alerta, porque não há histórico gratuito confiável delas.</li><li>Resultado passado não garante resultado futuro. Não é consultoria de investimento.</li></ul></div>
<?php endif; ?>
</main>
<?php if ($aba === 'registrar'): ?><script src="ocr/tesseract.min.js?v=5.1.1"></script><script src="<?= $v('ler.js') ?>"></script><?php endif; ?>
<script src="<?= $v('app.js') ?>"></script>
</body></html>
