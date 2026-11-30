<?php
// Vigia do painel de ações. Rodar SÓ pelo cron da Hostinger, a cada 15 minutos (modo PHP):
//   */15 * * * *   domains/oficinapolitica.com.br/public_html/investimentos/cron/vigia.php
// Em dias úteis, das 10h às 18h59 (Brasília): confere cotações e regras e envia UM aviso agrupado quando há novidade.
// A partir das 18h30: baixa o histórico, refaz o teste das regras (semanal), calcula sinais, notícias e envia o resumo.
// Entre 8h30 e 9h59: aviso "Antes da abertura" com as oportunidades do último fechamento.
// Na primeira execução faz o teste em qualquer horário. Estado em investimentos/dados/vigia_status.json (o painel mostra a hora).
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('America/Sao_Paulo');
require dirname(__DIR__) . '/_lib.php';
$agora = pi_agora();
$trava = fopen(PI_DADOS . '/vigia.lock', 'c'); if (!$trava || !flock($trava, LOCK_EX | LOCK_NB)) exit(0);
// grava o "batimento": a tela mostra quando a tarefa rodou pela última vez e se deu certo
function pi_status(string $msg, bool $ok): void { file_put_contents(PI_DADOS . '/vigia_status.json', json_encode(['rodou' => date('c', pi_agora()), 'resultado' => $msg, 'ok' => $ok], JSON_UNESCAPED_UNICODE), LOCK_EX); echo $msg, "\n"; }
function pi_fim(string $msg, bool $ok = true): void { pi_status($msg, $ok); exit($ok ? 0 : 1); }
// um aviso de falha por assunto e por dia (se o próprio banco falhou, só resta o registro em arquivo)
function pi_falha(string $assunto, string $texto): void {
  try {
    $s = pi_sql('INSERT OR IGNORE INTO avisos (chave,criado,texto) VALUES (?,?,?)', ["falha|$assunto|" . pi_hoje(), date('c'), $texto]);
    if ($s->rowCount()) pi_enviar('Falha no painel', $texto);
  } catch (Throwable $e) { error_log('painel: falha sem aviso: ' . $e->getMessage()); }
}
require dirname(__DIR__) . '/_modelo.php';
set_exception_handler(function (Throwable $e): void {
  error_log('painel: ' . $e->getMessage()); pi_status('parou com erro; veja o registro do servidor', false);
  pi_falha('geral', 'A atualização automática parou com erro. Confira o painel.'); exit(1);
});
pi_db();
$h = (int)date('G', $agora); $min = $h * 60 + (int)date('i', $agora); $util = (int)date('N', $agora) <= 5; $hoje = date('Y-m-d', $agora);
$feito = []; $certo = true;

// 0) Cópia de segurança do dia e ordens vencidas
if (pi_get('copia_dia') !== $hoje) {
  try { pi_backup(pi_db(), 'diaria'); pi_set('copia_dia', $hoje); }
  catch (RuntimeException $e) { error_log('painel: ' . $e->getMessage()); $certo = false; $feito[] = 'a cópia de segurança falhou'; pi_falha('copia', 'A cópia de segurança diária falhou.'); }
  if (($q = pi_auditoria_quebrada(pi_db())) !== null) { $certo = false; $feito[] = "auditoria não confere a partir da linha $q"; pi_falha('auditoria', 'O registro de auditoria não confere. Não faça alterações antes de verificar.'); }
  $prob = pi_confere_livro();
  pi_sql("INSERT INTO job_runs (job,inicio,fim,ok,resultado) VALUES ('conciliacao',?,?,?,?)", [gmdate('c'), gmdate('c'), $prob ? 0 : 1, $prob ? implode('; ', array_slice($prob, 0, 5)) : 'confere']);
  if ($prob) { $certo = false; $feito[] = 'o livro-caixa não confere'; pi_falha('livro', 'O livro-caixa não confere com os lançamentos. Veja o painel antes de registrar algo novo.'); }
}
if ($v = pi_expira_ordens()) { pi_enviar(count($v) === 1 ? 'Ordem vencida' : 'Ordens vencidas', implode("\n", $v)); $feito[] = count($v) . ' ordem(ns) vencida(s)'; }

// 1) Pregão: cotações x regras (um aviso agrupado)
if ($util && $h >= 10 && $h <= 18) {
  $cot = pi_cotacoes(pi_tickers());
  if (!$cot && pi_tickers()) { $certo = false; $feito[] = 'a fonte de cotações não respondeu'; pi_falha('cotacoes', 'A fonte de cotações não respondeu. As ordens e os alertas não estão sendo conferidos.'); }
  else {
    $executadas = pi_confere_ordens(pi_serie(pi_tickers(), '5d', '5m')['quotes'], pi_serie(pi_tickers(), '1y', '1d', 900)['quotes']);
    $novos = array_merge($executadas, pi_avaliar($cot)); $feito[] = count($cot) . ' ações conferidas'; pi_foto($cot);
    if ($novos) { $r = pi_enviar(count($novos) === 1 ? 'Aviso do painel' : count($novos) . ' avisos do painel', implode("\n", $novos)); $feito[] = count($novos) . " aviso(s); celular: {$r['push']}; e-mail: " . ($r['email'] ? 'sim' : 'não'); }
  }
}

// 1b) Operação simulada (carteiras B e C), só se o dono preparou. Uma falha aqui não derruba o resto.
if ($util && $h >= 10 && $h <= 18 && is_file(PI_DADOS . '/paper.sqlite')) {
  try {
    require_once dirname(__DIR__) . '/_piloto.php';
    $marca = pi_sim_marca();
    $novas = pi_piloto(pi_piloto_mercado()); $feito[] = 'simulação conferida';
    foreach (pi_sim_avisos($marca) as $titulo => $linhas) pi_enviar($titulo, implode("\n", $linhas));
    $div = array_values(array_filter($novas, fn($x) => str_starts_with($x, 'Simulação travada')));
    if ($div) pi_enviar('Simulação: divergência', implode("\n", $div));
    if ($exe = array_values(array_diff($novas, $div))) pi_enviar('Simulação: execução', implode("\n", $exe));
  } catch (Throwable $e) { error_log('painel: simulação: ' . $e->getMessage()); $certo = false; $feito[] = 'a simulação parou com erro'; pi_falha('simulacao', 'A simulação automática parou com erro. Nada real foi afetado.'); }
}

// 2) Fora do pregão: calcula as oportunidades do último fechamento. Resumo depois das 18h30 e outro antes da abertura (8h30 às 9h59).
$primeira = !pi_modelo();
$noite = $util && $min >= 18 * 60 + 30 && pi_get('diario') !== $hoje;
$manha = $util && $min >= 8 * 60 + 30 && $min < 10 * 60 && pi_get('manha') !== $hoje;
if (($primeira && pi_get('tentativa_modelo') !== date('Y-m-d H', $agora)) || $noite || $manha) {
  pi_set('tentativa_modelo', date('Y-m-d H', $agora));
  [$sin, $f] = pi_atualiza_modelo(function () {}); $feito = array_merge($feito, $f);
  if ($sin === null) { pi_falha('calculo', 'O cálculo das oportunidades falhou. Será tentado de novo.'); pi_fim(implode('; ', $feito) ?: 'falhou; tenta de novo depois', false); }
  if ($manha) pi_atualiza_noticias(pi_tickers());
  $mod = pi_modelo(); $cot = pi_tickers() ? pi_cotacoes(pi_tickers()) : [];
  $pat = pi_caixa(); foreach (pi_carteira()['posicoes'] as $t => $p) $pat += $p['qtd'] * ($cot[$t]['preco'] ?? $p['custo'] / $p['qtd']);
  $teste = $mod && !pi_desempenho((float)pi_get('sim_capital', '8000'))['liberado'];
  if ($noite || $manha) {
    $linhas = [];
    if ($noite) {
      $total = 0.0; $custo = 0.0;
      foreach (pi_carteira()['posicoes'] as $t => $p) {
        if (!isset($cot[$t])) continue; $val = $p['qtd'] * $cot[$t]['preco']; $total += $val; $custo += $p['custo'];
        $linhas[] = "$t " . pi_brl($cot[$t]['preco']) . ' · dia ' . pi_pct($cot[$t]['dia']) . ' · desde a compra ' . pi_pct(($val / $p['custo'] - 1) * 100);
      }
      if ($linhas) $linhas[] = 'Ações: ' . pi_brl($total) . ' (' . pi_pct(($total / $custo - 1) * 100) . ') · caixa: ' . pi_brl(pi_caixa());
    } else {
      $fora = []; foreach (['^GSPC', 'BZ=F', 'BRL=X'] as $s) if (($v = pi_variacao($s, 1)) !== null) $fora[] = PI_NOMES_FATOR[$s] . ' ' . pi_pct($v);
      if ($fora) $linhas[] = 'Último dia lá fora: ' . implode(' · ', $fora);
    }
    $ops = array_values(array_filter($sin['itens'] ?? [], fn($s) => $s['aprovada']));
    $livre = pi_caixa() - pi_reservado();
    foreach (array_slice($ops, 0, 3) as $s) {
      $qtd = (int)floor(max(0, min($livre, $pat / PI_VAGAS)) / $s['preco']);
      $atencao = $s['fato'] || array_filter($s['noticias'], fn($x) => $x['tom'] === 'atenção');
      $linhas[] = ($teste ? 'EM TESTE (não use dinheiro real): ' : 'OPORTUNIDADE: ') . "{$s['ticker']} ({$s['regra']}, sinal de " . date('d/m', strtotime($s['data'])) . '): comprar na abertura' . ($qtd ? " $qtd ações" : '') . '; não comprar acima de ' . pi_brl($s['preco'] * (1 + PI_GAP_MAX)) . '; vender a ' . pi_brl($s['alvo']) . ', sair se cair a ' . pi_brl($s['perda']) . ', prazo ' . ($s['prazo'] - $s['idade']) . ' pregões.' . ($atencao ? ' ATENÇÃO: há fato relevante ou notícia negativa, leia antes.' : '');
    }
    if ($manha && !$ops) $linhas[] = 'Nenhuma regra aprovada indica compra hoje.';
    if ($linhas) { pi_enviar($manha ? 'Antes da abertura' : ($ops ? 'Resumo do dia e oportunidades' : 'Resumo do dia'), implode("\n", $linhas)); $feito[] = $manha ? 'aviso da manhã enviado' : 'resumo enviado'; }
    pi_set($manha ? 'manha' : 'diario', $hoje);
  }
}
// 3) Estratégia aprovada que piorou: um aviso por assunto
try {
  require_once dirname(__DIR__) . '/_acompanha.php';
  foreach (pi_deriva() as $versao => $x) {
    $s = pi_sql('INSERT OR IGNORE INTO avisos (chave,criado,texto) VALUES (?,?,?)', ['piora|' . $versao . '|' . substr(hash('sha256', preg_replace('/[0-9.,+−-]+/u', '', implode(';', $x['motivos']))), 0, 12), date('c'), $x['nome']]);
    if ($s->rowCount()) { pi_enviar('Uma estratégia piorou', $x['nome'] . ': ' . implode('; ', $x['motivos']) . '. Na simulação ela não compra mais; na carteira A, confira antes de comprar.'); $feito[] = 'aviso de piora'; }
  }
} catch (Throwable $e) { error_log('painel: piora: ' . $e->getMessage()); $certo = false; $feito[] = 'a conferência de piora falhou'; }
pi_fim($feito ? implode('; ', $feito) : 'fora do horário do pregão', $certo);
