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
function pi_fim(string $msg): void { file_put_contents(PI_DADOS . '/vigia_status.json', json_encode(['rodou' => date('c'), 'resultado' => $msg], JSON_UNESCAPED_UNICODE)); echo $msg, "\n"; exit(0); }
pi_db();
require dirname(__DIR__) . '/_modelo.php';
$h = (int)date('G', $agora); $min = $h * 60 + (int)date('i', $agora); $util = (int)date('N', $agora) <= 5; $hoje = date('Y-m-d', $agora);
$feito = [];

// 1) Pregão: cotações x regras (um aviso agrupado)
if ($util && $h >= 10 && $h <= 18) {
  $cot = pi_cotacoes(pi_tickers());
  if (!$cot && pi_tickers()) $feito[] = 'a fonte de cotações não respondeu';
  else {
    $executadas = pi_confere_ordens(pi_serie(pi_tickers(), '5d', '5m')['quotes'], pi_serie(pi_tickers(), '1y', '1d', 900)['quotes']);
    $novos = array_merge($executadas, pi_avaliar($cot)); $feito[] = count($cot) . ' ações conferidas'; pi_foto($cot);
    if ($novos) { $r = pi_enviar(count($novos) === 1 ? 'Aviso do painel' : count($novos) . ' avisos do painel', implode("\n", $novos)); $feito[] = count($novos) . " aviso(s); celular: {$r['push']}; e-mail: " . ($r['email'] ? 'sim' : 'não'); }
  }
}

// 2) Fora do pregão: calcula as oportunidades do último fechamento. Resumo depois das 18h30 e outro antes da abertura (8h30 às 9h59).
$primeira = !pi_modelo();
$noite = $util && $min >= 18 * 60 + 30 && pi_get('diario') !== $hoje;
$manha = $util && $min >= 8 * 60 + 30 && $min < 10 * 60 && pi_get('manha') !== $hoje;
if (($primeira && pi_get('tentativa_modelo') !== date('Y-m-d H', $agora)) || $noite || $manha) {
  pi_set('tentativa_modelo', date('Y-m-d H', $agora));
  [$sin, $f] = pi_atualiza_modelo(function () {}); $feito = array_merge($feito, $f);
  if ($sin === null) pi_fim(implode('; ', $feito) ?: 'falhou; tenta de novo depois');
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
    $livre = pi_caixa() - (float)pi_sql("SELECT COALESCE(SUM(qtd*preco),0) FROM ordens WHERE tipo='C'")->fetchColumn();
    foreach (array_slice($ops, 0, 3) as $s) {
      $qtd = (int)floor(max(0, min($livre, $pat / PI_VAGAS)) / $s['preco']);
      $atencao = $s['fato'] || array_filter($s['noticias'], fn($x) => $x['tom'] === 'atenção');
      $linhas[] = ($teste ? 'EM TESTE (não use dinheiro real): ' : 'OPORTUNIDADE: ') . "{$s['ticker']} ({$s['regra']}, sinal de " . date('d/m', strtotime($s['data'])) . '): comprar na abertura' . ($qtd ? " $qtd ações" : '') . '; não comprar acima de ' . pi_brl($s['preco'] * (1 + PI_GAP_MAX)) . '; vender a ' . pi_brl($s['alvo']) . ', sair se cair a ' . pi_brl($s['perda']) . ', prazo ' . ($s['prazo'] - $s['idade']) . ' pregões.' . ($atencao ? ' ATENÇÃO: há fato relevante ou notícia negativa, leia antes.' : '');
    }
    if ($manha && !$ops) $linhas[] = 'Nenhuma oportunidade pelas regras aprovadas para hoje.';
    if ($linhas) { pi_enviar($manha ? 'Antes da abertura' : ($ops ? 'Resumo do dia e oportunidades' : 'Resumo do dia'), implode("\n", $linhas)); $feito[] = $manha ? 'aviso da manhã enviado' : 'resumo enviado'; }
    pi_set($manha ? 'manha' : 'diario', $hoje);
  }
}
pi_fim($feito ? implode('; ', $feito) : 'fora do horário do pregão');
