<?php
// Painel pessoal de ações. Dados ficam só no servidor (investimentos/dados/). Nenhuma ordem é enviada à corretora.
declare(strict_types=1);
date_default_timezone_set('America/Sao_Paulo');
$https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443';
header('Cache-Control: private, no-store'); header('X-Robots-Tag: noindex, nofollow'); header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: no-referrer');
if (!$https) { http_response_code(403); exit('Acesse pelo HTTPS.'); }
require __DIR__ . '/_lib.php'; require __DIR__ . '/_modelo.php'; require __DIR__ . '/_empresas.php'; require __DIR__ . '/_ficha.php'; require __DIR__ . '/_visao.php'; require __DIR__ . '/_tabelas.php'; require __DIR__ . '/_papel.php'; require __DIR__ . '/_referencia.php';

function responde($v, int $cod = 200) { http_response_code($cod); header('Content-Type: application/json; charset=utf-8'); echo json_encode($v, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; }

header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; font-src 'self'; connect-src 'self' data: blob:; img-src 'self' data: blob:; worker-src 'self'; manifest-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");

// Acesso: só o dono, conferido pelo login que já existe na hospedagem (e-mail confirmado). Página pessoal, com visual próprio.
$u = pi_op() ? usuario_atual() : null;
$auth = pi_e_dono($u);
// O celular busca o texto do aviso aqui: precisa do login do dono e de uma inscrição registrada.
if (isset($_GET['push'])) {
  $j = json_decode((string)file_get_contents('php://input', false, null, 0, 2000), true); $ep = is_array($j) ? (string)($j['endpoint'] ?? '') : '';
  if (!$auth || $_SERVER['REQUEST_METHOD'] !== 'POST' || $ep === '' || !pi_sql('SELECT 1 FROM subs WHERE endpoint=?', [$ep])->fetch()) responde(['erro' => 'não autorizado'], 403);
  $a = pi_sql("SELECT titulo, texto FROM envios ORDER BY id DESC LIMIT 1")->fetch();
  if ($a && !pi_com_detalhe()) $a = ['titulo' => 'Aviso do painel', 'texto' => PI_AVISO_DISCRETO];
  responde($a ?: new stdClass());
}
if (isset($_GET['logo'])) {   // imagem guardada no servidor, só para o dono
  $logo = $auth ? pi_logo((string)pi_ticker($_GET['logo'])) : null;
  if (!$logo) { http_response_code(404); exit; }
  header('Content-Security-Policy: default-src \'none\'; style-src \'unsafe-inline\'; sandbox'); header('Cache-Control: private, max-age=604800');
  header('Content-Type: ' . $logo[1]); readfile($logo[0]); exit;
}
$abas = ['inicio' => 'Início', 'carteira' => 'Carteira', 'empresas' => 'Empresas', 'oportunidades' => 'Sinais', 'registrar' => 'Registrar', 'desempenho' => 'Desempenho', 'avisos' => 'Ajustes', 'modelo' => 'Como decide', 'fichas' => 'Notas', 'automacao' => 'Automação', 'pesquisa' => 'Pesquisa'];
$aba = isset($abas[$_GET['aba'] ?? '']) ? $_GET['aba'] : 'inicio';
// página de uma empresa: ?aba=empresa&t=XXXX3
$emp = ($_GET['aba'] ?? '') === 'empresa' ? pi_ticker($_GET['t'] ?? '') : null; if ($emp) $aba = 'empresa';
$ver = fn(string $a) => $a . '?v=' . (int)@filemtime(__DIR__ . '/' . $a);
$topo = '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#F3F4F6" media="(prefers-color-scheme: light)"><meta name="theme-color" content="#0B0D10" media="(prefers-color-scheme: dark)"><meta name="apple-mobile-web-app-title" content="Ações"><title>Minhas ações</title><link rel="icon" href="icone.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="icone-180.png"><link rel="manifest" href="app.webmanifest"><link rel="preload" href="fontes/inter-latin.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="' . $ver('app.css') . '"></head>';

if (!$auth) {
  http_response_code($u ? 403 : 200);
  echo $topo; ?>
<body class="porta"><main class="entrada"><img src="icone.svg" width="56" height="56" alt=""><h1>Minhas ações</h1>
<?php if ($u): ?><p>Esta área não está liberada para a sua conta.</p><button type="button" id="sair-op">Entrar com outra conta</button>
<?php else: ?><p>Página pessoal. Entre para continuar.</p>
<form id="entrar"><label>E-mail<input name="contato" type="email" required autocomplete="username"></label><label>Senha<input name="senha" type="password" required autocomplete="current-password"></label><button>Entrar</button><p class="cai" id="erro" role="alert"></p></form>
<p class="fraco"><a href="/conta.html">Entrar com o Google ou recuperar a senha</a>. Depois volte para esta página.</p><?php endif; ?></main>
<?php if ($aba === 'registrar'): ?><script src="ocr/tesseract.min.js?v=5.1.1"></script><script src="<?= $ver('ler.js') ?>"></script><?php endif; ?>
<script src="<?= $ver('app.js') ?>"></script></body></html>
<?php exit; }

ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1');
session_name('PAINELB3SID'); session_set_cookie_params(['lifetime' => 0, 'path' => '/investimentos/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']); session_start();
if (empty($_SESSION['csrf']) || ($_SESSION['uid'] ?? null) !== (int)$u['id']) { $_SESSION['csrf'] = bin2hex(random_bytes(24)); $_SESSION['uid'] = (int)$u['id']; }
// ---------- andamento do cálculo das oportunidades ----------
if (isset($_GET['estado'])) {
  session_write_close();
  $trava = fopen(PI_DADOS . '/vigia.lock', 'c'); $livre = $trava && flock($trava, LOCK_EX | LOCK_NB); if ($livre) flock($trava, LOCK_UN);
  $a = pi_json('atualiza') ?? [];
  responde(['pronto' => pi_get('calculado_para') === pi_ultimo_fechamento(pi_agora()), 'rodando' => !$livre, 'fase' => $a['fase'] ?? '', 'erro' => $a['erro'] ?? null]);
}
// ---------- ações ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Solicitação inválida.'); }
  $p = fn(string $k) => trim((string)($_POST[$k] ?? ''));
  $acao = $p('acao'); $msg = ''; $ok = true; $volta = isset($abas[$p('volta')]) ? $p('volta') : 'carteira';
  // avisos vão para o e-mail da conta, até o dono escolher outro (só numa ação dele, nunca ao abrir uma página)
  if (pi_get('email') === '' && pi_get('email_inicial') !== '1') { pi_set('email', (string)$u['contato']); pi_set('email_inicial', '1'); }
  // botões que aumentam o risco da automação pedem o segundo fator, quando ligado
  require_once __DIR__ . '/_fator.php';
  if ($err = pi_fator_exige($acao, $p('codigo'))) { $_SESSION['flash'] = [false, $err]; header('Location: ./?aba=' . (str_starts_with($acao, 'lab_') ? 'pesquisa' : 'automacao')); exit; }
  switch ($acao) {
    case 'fator_prepara': pi_fator_prepara(); $volta = 'avisos'; $msg = 'Cadastre a chave no app de senhas e digite o código para ligar.'; break;
    case 'fator_liga': $volta = 'avisos'; $err = pi_fator_liga($p('codigo')); if ($err) { $ok = false; $msg = $err; } else $msg = 'Segundo fator ligado.'; break;
    case 'fator_desliga': $volta = 'avisos'; $err = pi_fator_desliga($p('codigo')); if ($err) { $ok = false; $msg = $err; } else $msg = 'Segundo fator desligado.'; break;
    case 'abertura_ok':
      pi_atomico(function () { pi_set('abertura_conferida', pi_hoje()); pi_audita('dono', 'ponto_de_partida_conferido', ['saldo' => pi_caixa(), 'posicoes' => pi_qtd_livro()]); });
      $msg = 'Ponto de partida conferido.'; break;
    case 'atualizar':   // responde na hora e continua calculando no servidor
      session_write_close();
      $trava = fopen(PI_DADOS . '/vigia.lock', 'c'); if (!$trava || !flock($trava, LOCK_EX | LOCK_NB)) responde(['rodando' => true]);
      $grava = fn(array $x) => file_put_contents(PI_DADOS . '/atualiza.json', json_encode($x + ['quando' => time()], JSON_UNESCAPED_UNICODE), LOCK_EX);
      pi_set('tentou', (string)time()); $grava(['fase' => 'Começando']);
      ignore_user_abort(true); @set_time_limit(900); @ini_set('memory_limit', '768M');
      $r = '{"rodando":true}'; header('Content-Type: application/json'); header('Content-Length: ' . strlen($r)); echo $r;
      if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); else flush();
      try {
        [$sin, $feito] = pi_atualiza_modelo(fn(string $f) => $grava(['fase' => $f]));
        $grava($sin === null ? ['erro' => implode('; ', $feito)] : ['fase' => 'Pronto']);
      } catch (Throwable $e) { error_log('painel: ' . $e->getMessage()); $grava(['erro' => 'o cálculo parou no meio']); }
      exit;
    case 'sub':
      if (!pi_endpoint_ok($p('endpoint'))) responde(['erro' => 'serviço de notificação não reconhecido'], 400);
      pi_sql('INSERT OR IGNORE INTO subs (endpoint,criado) VALUES (?,?)', [$p('endpoint'), date('c')]); responde(['ok' => true]);
    case 'testar':
      $r = pi_enviar('Teste do painel', 'Se você está lendo isto, os avisos funcionam.');
      $msg = "Teste enviado. Celular: {$r['push']} aparelho(s). E-mail: " . ($r['email'] ? 'enviado' : 'não enviado') . '.'; break;
    case 'caixa': $v = pi_num($p('valor')); if ($v === null) { $ok = false; $msg = 'Valor inválido.'; } else { pi_atomico(function () use ($v) { pi_audita('dono', 'saldo_corrigido', ['antes' => pi_caixa(), 'depois' => $v]); pi_define_caixa($v, 'dono'); }); $msg = 'Saldo atualizado.'; } break;
    case 'deposito': $v = pi_num($p('valor')); $err = $v ? pi_aporte($v) : 'Valor inválido.'; if ($err) { $ok = false; $msg = $err; } else $msg = 'Aporte somado ao saldo.'; break;
    case 'retirada': $v = pi_num($p('valor')); $err = $v ? pi_aporte(-$v) : 'Valor inválido.'; if ($err) { $ok = false; $msg = $err; } else $msg = 'Retirada descontada do saldo.'; break;
    case 'provento': $err = pi_provento(pi_ticker($p('ticker')), pi_num($p('valor')), pi_data($p('data')), $p('mexe') === '1'); if ($err) { $ok = false; $msg = $err; } else $msg = 'Provento registrado.'; break;
    case 'desdobra':
      $q = (int)$p('qtd'); $err = pi_ajusta_qtd(pi_ticker($p('ticker')), $p('sentido') === 'saiu' ? -$q : $q, pi_data($p('data')));
      if ($err) { $ok = false; $msg = $err; } else $msg = 'Quantidade ajustada. O valor pago não muda; o preço médio se ajusta.'; break;
    case 'op':
      $t = pi_ticker($p('ticker')); $tipo = $p('tipo') === 'V' ? 'V' : 'C';
      $err = pi_operacao($tipo, $t, (int)$p('qtd'), pi_num($p('preco')), pi_num($p('taxas')) ?? 0.0, pi_data($p('data')) ?: date('Y-m-d'), $p('mexe') === '1');
      if ($err) { $ok = false; $msg = $err; break; }
      if ($tipo === 'C') pi_sql('UPDATE regras SET alvo=COALESCE(?,alvo), limite=COALESCE(?,limite), prazo=COALESCE(?,prazo) WHERE ticker=?', [pi_num($p('alvo')), pi_num($p('limite')), pi_data($p('prazo')) ?: null, $t]);
      pi_fecha_ordem_igual($tipo, $t, (int)$p('qtd'), (float)pi_num($p('preco')));   // se havia a ordem, ela sai
      $msg = ($tipo === 'C' ? 'Compra' : 'Venda') . " de $t registrada."; break;
    case 'estorna': $err = pi_estorna((int)$p('id'), 'estornado pelo dono'); if ($err) { $ok = false; $msg = $err; } else $msg = 'Lançamento estornado. Ele continua no histórico, riscado. Confira o saldo.'; break;
    case 'ordem':
      $t = pi_ticker($p('ticker')); $q = (int)$p('qtd'); $v = pi_num($p('preco')); $ate = pi_data($p('validade'));
      if (!$t || $q < 1 || !$v || $ate === null) { $ok = false; $msg = 'Preencha ação, quantidade e preço.'; break; }
      if ($ate !== '' && $ate < pi_hoje()) { $ok = false; $msg = 'A validade informada já passou.'; break; }
      pi_nova_ordem($p('tipo'), $t, $q, $v, $ate); $msg = "Ordem de $t anotada. Quando o preço for atingido, o painel avisa e você confirma."; break;
    case 'del_ordem': if (pi_fecha_ordem((int)$p('id'), 'cancelada', 'cancelada pelo dono')) $msg = 'Ordem cancelada no painel. Se ela ainda estiver na corretora, cancele lá também.'; else { $ok = false; $msg = 'Ordem não encontrada.'; } break;
    case 'confirma_ordem':
      $d = pi_data($p('data'));
      $err = $d === null ? 'Data inválida.' : pi_confirma_ordem((int)$p('id'), pi_num($p('preco')), (int)$p('qtd'), $d, $p('mexe') === '1');
      if ($err) { $ok = false; $msg = $err; } else $msg = 'Execução registrada.'; break;
    case 'nao_executou': $err = pi_nao_executou((int)$p('id')); if ($err) { $ok = false; $msg = $err; } else $msg = 'Certo. A ordem continua anotada e nada mudou no saldo.'; break;
    case 'valem_cancelar': $n = pi_valem_ate_cancelar(); $msg = $n . ($n === 1 ? ' ordem passa a valer' : ' ordens passam a valer') . ' até cancelar.'; break;
    case 'conferido': $err = pi_conferido((int)$p('id')); if ($err) { $ok = false; $msg = $err; } else $msg = 'Lançamento conferido.'; break;
    case 'desfaz': $err = pi_desfaz((int)$p('id')); if ($err) { $ok = false; $msg = $err; } else $msg = 'Desfeito: o saldo voltou e a ordem está de novo anotada. Informe a validade dela.'; break;
    case 'regra':
      $t = pi_ticker($p('ticker')); if (!$t) { $ok = false; $msg = 'Código de ação inválido.'; break; }
      pi_sql('INSERT INTO regras (ticker,compra,alvo,limite,prazo) VALUES (?,?,?,?,?) ON CONFLICT(ticker) DO UPDATE SET compra=excluded.compra, alvo=excluded.alvo, alvo2=NULL, limite=excluded.limite, prazo=excluded.prazo',
        [$t, pi_num($p('compra')), pi_num($p('alvo')), pi_num($p('limite')), pi_data($p('prazo')) ?: null]); $msg = "Plano de $t salvo."; break;
    case 'del_regra':
      $t = (string)pi_ticker($p('ticker'));
      if (pi_qtd($t) > 0 || array_filter(pi_ordens_abertas(), fn($o) => $o['ticker'] === $t)) { $ok = false; $msg = 'Há posição ou ordem nesta ação.'; } else { pi_sql('DELETE FROM regras WHERE ticker=?', [$t]); $msg = "$t deixou de ser acompanhada."; } break;
    case 'importar': [$ok, $msg] = pi_importar((string)($_POST['texto'] ?? ''), $p('substituir') === '1'); $volta = $ok ? 'inicio' : 'registrar'; break;
    case 'config':
      $m = $p('email'); if ($m !== '' && !filter_var($m, FILTER_VALIDATE_EMAIL)) { $ok = false; $msg = 'E-mail inválido.'; break; }
      pi_set('email', $m); pi_set('email_inicial', '1'); pi_set('mov1', (string)(pi_num($p('mov1')) ?? 0)); pi_set('mov2', (string)(pi_num($p('mov2')) ?? 0)); pi_set('aviso_detalhe', $p('detalhe') === '1' ? '1' : '0'); $msg = 'Avisos salvos.'; break;
    case 'sim_preparar': case 'sim_ligar': case 'sim_pausar': case 'sim_desligar': case 'sim_destravar': case 'sim_limites':
      require_once __DIR__ . '/_piloto.php'; $volta = 'automacao';
      [$ok, $msg] = pi_sim_acao($acao, $p('carteira'), $p); break;
    case 'lab_admitir': case 'lab_promover': case 'lab_retirar':
      require_once __DIR__ . '/_laboratorio.php'; $volta = 'pesquisa';
      if (!pi_lab_existe() || !preg_match('/^[a-f0-9]{64}$/', $p('versao')) || !pi_lab('SELECT 1 FROM hipoteses WHERE versao=?', [$p('versao')])->fetchColumn()) { $ok = false; $msg = 'Versão não encontrada.'; break; }
      $err = match ($acao) { 'lab_admitir' => pi_lab_admite($p('versao'), $p('motivo')), 'lab_promover' => pi_lab_promove($p('versao'), $p('motivo')), default => pi_lab_retira($p('versao'), $p('motivo')) };
      if ($err) { $ok = false; $msg = $err; } else $msg = $acao === 'lab_retirar' ? 'Estratégia retirada.' : 'Feito. Vale só na simulação.'; break;
    case 'importar_print':
      $itens = json_decode((string)($_POST['itens'] ?? ''), true);
      [$ok, $msg] = pi_importar_print(is_array($itens) ? $itens : [], $p('mexe') === '1'); $volta = $ok ? 'inicio' : 'registrar'; break;
  }
  $_SESSION['flash'] = [$ok, $msg];
  $destino = $p('volta') === 'empresa' && pi_ticker($p('ticker')) ? 'empresa&t=' . pi_ticker($p('ticker')) : $volta;
  if ($destino === 'carteira' && in_array($p('v'), ['ordens', 'historico', 'rendimento'], true)) $destino .= '&v=' . $p('v');
  header('Location: ./?aba=' . $destino); exit;
}
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$csrf = $_SESSION['csrf']; session_write_close();

// quem digita um código na procura vai direto para a empresa
$procura = $aba === 'empresas' ? trim(substr((string)($_GET['q'] ?? ''), 0, 40)) : '';
if ($procura !== '' && preg_match('/^[A-Za-z][A-Za-z0-9]{3}\d{1,2}$/', $procura)) { header('Location: ./?aba=empresa&t=' . strtoupper($procura)); exit; }

function form(string $acao, string $volta, string $extra = ''): string { global $csrf; return "<form method=\"post\" $extra><input type=\"hidden\" name=\"csrf\" value=\"" . e($csrf) . "\"><input type=\"hidden\" name=\"acao\" value=\"$acao\"><input type=\"hidden\" name=\"volta\" value=\"$volta\">"; }
// campo do segundo fator, só quando ele está ligado
function campo_fator(): string { require_once __DIR__ . '/_fator.php'; return pi_fator_ativo() ? '<label>Código do app de senhas<input name="codigo" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required></label>' : ''; }
function oculto(string $nome, $valor): string { return '<input type="hidden" name="' . $nome . '" value="' . e($valor) . '">'; }
function campo(string $rotulo, string $nome, $valor = '', string $extra = ''): string { return '<label>' . e($rotulo) . "<input name=\"$nome\" value=\"" . e($valor) . "\" $extra></label>"; }
function nbr(?float $v): string { return $v === null || $v == 0 ? '' : number_format($v, 2, ',', ''); }
function noticias(array $l): string {
  if (!$l) return '<p class="vazio">Sem manchetes recentes encontradas.</p>'; $h = '<ul class="noticias">';
  foreach ($l as $n) $h .= '<li><a href="' . e($n['url']) . '" target="_blank" rel="noopener noreferrer">' . e($n['titulo']) . '</a><small>' . ($n['quando'] ? date('d/m', $n['quando']) : '') . ($n['tom'] !== 'neutro' ? ' <span class="selo ' . ($n['tom'] === 'atenção' ? 'ruim' : 'bom') . '">' . e($n['tom']) . '</span>' : '') . '</small></li>';
  return $h . '</ul>';
}
// aviso flutuante: aparece enquanto as oportunidades do último fechamento não foram calculadas
function calculo(): string {
  global $csrf;
  if (pi_get('calculado_para') === pi_ultimo_fechamento(pi_agora())) return '';
  $auto = time() - (int)pi_get('tentou') > 1800;
  return '<div class="calculo" id="calculo" data-csrf="' . e($csrf) . '" data-auto="' . ($auto ? '1' : '0') . '"><p><b>Atualizando as oportunidades</b><span role="status" id="calculo-fase">' . ($auto ? 'Começando' : 'A última tentativa não terminou') . '</span></p><button type="button" class="botao"' . ($auto ? ' hidden' : '') . '>Tentar de novo</button></div>';
}
// estado do pregão, junto do número principal
function mercado(): string {
  global $aberto, $horaCot;
  $quando = $horaCot ? 'preços de ' . date('d/m', $horaCot) . ' às ' . date('H:i', $horaCot) : 'sem cotações no momento';
  return '<p class="mercado' . ($aberto ? ' aberto' : '') . '"><i></i>' . ($aberto ? 'Pregão aberto, ' . $quando . ' (cerca de 15 min de atraso)' : 'Pregão fechado, ' . $quando) . '</p>';
}
// controle segmentado: [chave => [rótulo, endereço]]
function segmentos(array $itens, string $atual, string $rotulo): string {
  $h = '<nav class="seg" aria-label="' . e($rotulo) . '">';
  foreach ($itens as $k => [$n, $url]) $h .= '<a href="' . $url . '"' . ($k === $atual ? ' aria-current="page"' : '') . '>' . e($n) . '</a>';
  return $h . '</nav>';
}
// para onde leva um item de "Para fazer"
function destino_alerta(array $a): string {
  global $cart;
  $t = $a['ticker'];
  return match ($a['aba']) {
    'ordens' => './?aba=carteira&amp;v=ordens', 'historico' => './?aba=carteira&amp;v=historico', 'saldo' => './?aba=registrar#saldo',
    'oportunidades' => './?aba=oportunidades', 'avisos' => './?aba=avisos', 'pesquisa' => './?aba=pesquisa', 'empresa' => $t ? link_empresa($t) : './?aba=empresas',
    default => $t && isset($cart['posicoes'][$t]) ? './?aba=carteira#pos-' . e($t) : ($t ? link_empresa($t) : './?aba=carteira'),
  };
}
function item_fazer(array $a): string {
  return '<li class="t-' . e($a['tom']) . '"><a href="' . destino_alerta($a) . '"><span class="sinal-ic">' . icone($a['ic']) . '</span><span class="txt"><b>' . e($a['titulo']) . '</b><small>' . e($a['texto']) . '</small></span>' . str_replace('class="ico"', 'class="ico chev"', icone('chev')) . '</a></li>';
}

// séries usadas nos gráficos (ações acompanhadas mais as indicadas hoje). Abrir uma página não altera ordens, saldo nem histórico:
// quem confere os preços das ordens e guarda a foto do dia é a tarefa automática (cron/vigia.php).
$graf = pi_tickers(); if ($aba === 'oportunidades') $graf = array_values(array_unique(array_merge($graf, array_column(pi_json('sinais')['itens'] ?? [], 'ticker'))));
$curtas = []; $ano = []; $longo = [];
if ($graf && in_array($aba, ['inicio', 'carteira', 'oportunidades', 'registrar', 'empresas', 'empresa'], true)) {
  $curtas = pi_serie($graf, '5d', '5m', 120)['quotes']; $ano = pi_serie($graf, '1y', '1d', 900)['quotes'];
  if ($aba === 'carteira' || $aba === 'oportunidades') $longo = pi_serie($graf, '5y', '1wk', 21600)['quotes'];
}
// histórico diário de cinco anos, só para a referência de venda da carteira
$historicoRef = $aba === 'carteira' && $graf ? pi_serie($graf, '5y', '1d', 10800, 'ref')['quotes'] : [];
$referencia = fn(string $t, ?float $compra = null) => pi_metas($historicoRef[$t]['barras'] ?? [], $compra);
$cart = pi_carteira(); $tickers = pi_tickers(); $cot = $tickers ? pi_cotacoes($tickers) : [];
// na página de uma empresa, a cotação dela é buscada na hora (a cópia guardada vale só alguns segundos)
if ($emp && ($naHora = pi_cotacoes([$emp], 15, "agora-$emp")[$emp] ?? null) && $naHora['hora'] >= ($cot[$emp]['hora'] ?? 0)) $cot[$emp] = $naHora;
$periodos = fn(string $t) => pi_periodos($curtas[$t] ?? [], $ano[$t] ?? [], $longo[$t] ?? [], $cot[$t]['preco'] ?? ($ano[$t]['price'] ?? null));
$regras = []; foreach (pi_sql('SELECT * FROM regras ORDER BY ticker') as $r) $regras[$r['ticker']] = $r;
$ordens = pi_ordens_abertas(); $uni = pi_universo(); $caixa = pi_caixa();
$valorAcoes = 0.0; $custo = 0.0; $hojeRs = 0.0; $baseHoje = 0.0; $horaCot = 0;
foreach ($cart['posicoes'] as $t => $p) {
  $q = $cot[$t] ?? null; $val = $p['qtd'] * ($q['preco'] ?? $p['custo'] / $p['qtd']); $valorAcoes += $val; $custo += $p['custo'];
  if ($q && $q['dia'] !== null) { $ant = $val / (1 + $q['dia'] / 100); $hojeRs += $val - $ant; $baseHoje += $ant; }
}
foreach ($cot as $q) $horaCot = max($horaCot, (int)$q['hora']);
$pat = $valorAcoes + $caixa; $reservado = 0.0; foreach ($ordens as $o) if ($o['tipo'] === 'C') $reservado += $o['qtd'] * $o['preco'];
$livre = $caixa - $reservado; $status = pi_json('vigia_status');
$agora = time(); $aberto = (int)date('N', $agora) <= 5 && (int)date('Hi', $agora) >= 1000 && (int)date('Hi', $agora) < 1815;
$ativa = match ($aba) { 'empresa' => 'empresas', 'desempenho', 'modelo', 'fichas', 'pesquisa' => 'oportunidades', 'automacao' => 'avisos', default => $aba };
$desligado = !$status || pi_agora() - strtotime($status['rodou']) > 3600;   // a tarefa roda a cada 15 minutos: uma hora sem sinal é falha
$falhou = !$desligado && ($status['ok'] ?? true) === false;
if ($aba === 'fichas' && ($_GET['formato'] ?? '') === 'json') {   // fichas no formato do documento do método
  $saida = []; foreach (array_keys($uni) as $t) if ($f = pi_ficha_acao($t, $cart, $regras, $cot[$t]['preco'] ?? null)) $saida[] = pi_ficha_exporta($f);
  responde($saida);
}
$seguir = '';   // na página da empresa: estrela para acompanhar
if ($aba === 'empresa' && empty($cart['posicoes'][$emp]) && !array_filter($ordens, fn($o) => $o['ticker'] === $emp)) {
  $segue = isset($regras[$emp]);
  $seguir = form($segue ? 'del_regra' : 'regra', 'empresa') . oculto('ticker', $emp) . '<button aria-label="' . ($segue ? 'Deixar de acompanhar' : 'Acompanhar') . '" title="' . ($segue ? 'Deixar de acompanhar' : 'Acompanhar') . '"' . ($segue ? ' class="marcada"' : '') . '>' . icone('estrela') . '</button></form>';
}
$nav = ['inicio' => 'Início', 'carteira' => 'Carteira', 'registrar' => 'Registrar', 'empresas' => 'Empresas', 'oportunidades' => 'Sinais'];
echo $topo; ?>
<body data-aba="<?= e($aba) ?>">
<aside class="menu">
  <a class="marca" href="./">Minhas ações</a>
  <a class="botao registrar" href="./?aba=registrar"<?= $aba === 'registrar' ? ' aria-current="page"' : '' ?>><?= icone('registrar') ?>Registrar</a>
  <nav aria-label="Menu"><?php foreach (['inicio' => ['Início', 'inicio', './'], 'carteira' => ['Carteira', 'carteira', './?aba=carteira'], 'empresas' => ['Empresas', 'empresas', './?aba=empresas'], 'oportunidades' => ['Sinais', 'sinais', './?aba=oportunidades']] as $k => [$n, $ic, $url]): ?>
    <a class="mi<?= $k === $ativa ? ' ativa' : '' ?>" href="<?= $url ?>"<?= $k === $aba ? ' aria-current="page"' : '' ?>><?= icone($ic) ?><span><?= $n ?></span><?php if ($k === 'carteira' && $ordens): ?><em title="ordens em aberto"><?= count($ordens) ?></em><?php endif; ?></a>
  <?php endforeach; ?></nav>
  <div class="pe">
    <a class="mi<?= $aba === 'avisos' ? ' ativa' : '' ?>" href="./?aba=avisos"><?= icone('ajustes') ?><span>Ajustes</span></a>
    <p class="mercado<?= $aberto ? ' aberto' : '' ?>"><i></i><span><?= $aberto ? 'Pregão aberto' : 'Pregão fechado' ?><?= $horaCot ? '<br>Preços de ' . date('d/m', $horaCot) . ' às ' . date('H:i', $horaCot) : '' ?><?= $aberto ? ' (15 min de atraso)' : '' ?></span></p>
  </div>
</aside>
<div class="pagina">
<header class="barra">
<?php if ($aba === 'empresa'): ?><a class="volta" href="./?aba=empresas" aria-label="Voltar para Empresas"><?= icone('volta') ?></a><?php endif; ?>
<a class="marca<?= $aba === 'inicio' ? '' : ' nao-celular' ?>" href="./">Minhas ações</a>
<nav class="nav" aria-label="Seções"><?php foreach ($nav as $k => $n): if ($k === 'registrar'): ?><a class="mais" href="./?aba=registrar" aria-label="Registrar"<?= $ativa === $k ? ' aria-current="page"' : '' ?>><i><?= icone('registrar') ?></i></a><?php else: ?><a href="./?aba=<?= $k ?>"<?= $k === $ativa ? ' aria-current="page"' : '' ?>><?= icone($k === 'oportunidades' ? 'sinais' : $k) ?><span><?= $n ?></span></a><?php endif; endforeach; ?></nav>
<div class="atalhos"><?= $seguir ?><a class="busca<?= in_array($aba, ['inicio', 'empresa'], true) ? '' : ' so-pc' ?>" href="./?aba=empresas&amp;procurar=1" aria-label="Procurar empresa"><?= icone('busca') ?><span>Procurar empresa</span></a><a class="novo" href="./?aba=registrar"><?= icone('registrar') ?>Registrar</a><a href="./?aba=avisos" aria-label="Ajustes"><?= icone('ajustes') ?></a></div>
</header>
<div class="topo-pc">
  <?php if ($aba === 'empresa'): ?><a class="voltar" href="./?aba=empresas"><?= icone('volta') ?>Empresas</a><?php else: ?><span></span><?php endif; ?>
  <div class="direita">
    <?php if ($aba !== 'empresas'): ?><form class="achar" action="./" method="get" role="search"><?= icone('busca') ?><input type="hidden" name="aba" value="empresas"><input type="search" name="q" list="nomes-empresas" placeholder="Procurar empresa ou código" aria-label="Procurar empresa" autocomplete="off"></form><datalist id="nomes-empresas"><?php foreach ($uni as $t => [$n]): ?><option value="<?= e($t) ?>"><?= e($n) ?></option><?php endforeach; ?></datalist><?php endif; ?>
    <?= $seguir ? str_replace('</button>', '<span>' . (isset($regras[$emp]) ? 'Acompanhando' : 'Acompanhar') . '</span></button>', str_replace('<form ', '<form class="seguir" ', $seguir)) : '' ?>
  </div>
</div>
<main id="vivo" class="tela-<?= e($aba) ?>">
<?php if ($status && $desligado && $aba !== 'avisos'): ?><p class="recado nao" role="alert">A atualização automática está parada desde <?= date('d/m H:i', strtotime($status['rodou'])) ?>. Preços de ordens e alertas não estão sendo conferidos.</p><?php elseif ($falhou && $aba !== 'avisos'): ?><p class="recado nao" role="alert">Falha na última atualização: <?= e($status['resultado']) ?>.</p><?php endif; ?>
<?php if ($flash && $flash[1] !== ''): ?><p class="recado<?= $flash[0] ? '' : ' nao' ?>" role="status"><?= e($flash[1]) ?></p><?php endif; ?>
<?php require __DIR__ . "/_tela_$aba.php"; ?>
</main>
<?php if (in_array($aba, ['inicio', 'oportunidades', 'desempenho', 'modelo', 'fichas'], true)) echo calculo(); ?>
<?php if ($aba === 'registrar'): ?><script src="ocr/tesseract.min.js?v=5.1.1"></script><script src="<?= $ver('ler.js') ?>"></script><?php endif; ?>
</div>
<script src="<?= $ver('app.js') ?>"></script>
</body></html>
