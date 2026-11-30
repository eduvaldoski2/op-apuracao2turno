<?php // Tela Automação (carteiras B e C em simulação). Incluída por index.php (acesso direto negado). Abrir não altera nada.
require_once __DIR__ . '/_piloto.php';
$nomes = ['B' => 'Carteira B, automática controlada', 'C' => 'Carteira C, automática adaptativa'];
$estados = ['OFF' => ['Desligada', ''], 'PAPER' => ['Simulação ligada', 'bom'], 'PAUSED_NEW_RISK' => ['Compras pausadas', 'atencao'], 'INCIDENT_LOCKED' => ['Travada por incidente', 'ruim']];
$status_ordem = ['PROPOSTA' => 'proposta', 'VETADA' => 'vetada', 'RESERVADA' => 'esperando envio', 'ENVIO_PENDENTE' => 'enviando', 'ACEITA' => 'aceita', 'DESCONHECIDA' => 'sem resposta', 'REJEITADA' => 'recusada',
  'PARCIAL' => 'executada em parte', 'EXECUTADA' => 'executada', 'CANCELAMENTO_PENDENTE' => 'cancelando', 'CANCELADA' => 'cancelada', 'EXPIRADA' => 'venceu sem executar'];
$tipos = ['ABSTEVE' => 'Não fez nada', 'RODADA' => 'Avaliou sinais', 'COMPRA' => 'Comprar', 'VENDA' => 'Vender', 'VETADA' => 'Vetada pelo risco'];
$motivos = ['saida_alvo' => 'chegou ao alvo', 'saida_perda' => 'chegou ao limite de perda', 'saida_prazo' => 'o prazo acabou'];
$vetos = ['AMBIENTE_NAO_PAPER' => 'ambiente que não é de simulação', 'INCIDENTE' => 'carteira travada', 'PAUSADO_RISCO_NOVO' => 'compras pausadas', 'CHAVE_DESLIGADA' => 'desligada', 'POLITICA_INVALIDA' => 'limites com assinatura inválida',
  'POLITICA_DIFERENTE' => 'os limites mudaram', 'LIMITE_NAO_DEFINIDO' => 'falta definir um limite', 'MODELO_NAO_APROVADO' => 'versão não aprovada', 'MODELO_VENCIDO' => 'aprovação vencida', 'INTENCAO_VENCIDA' => 'a decisão venceu',
  'DADOS_MUDARAM' => 'os dados mudaram', 'CALENDARIO_NAO_CONFIRMADO' => 'calendário da bolsa não conferido', 'SEM_PREGAO' => 'fora do pregão', 'CORRETORA_FORA' => 'corretora sem resposta', 'SAUDE' => 'falta dado de alguma posição',
  'INSTRUMENTO_DESCONHECIDO' => 'ação fora da lista', 'INTENCAO_INVALIDA' => 'ordem mal formada', 'LOTE' => 'quantidade fora do lote', 'TICK' => 'preço fora do centavo', 'COTACAO_AUSENTE' => 'sem cotação', 'COTACAO_VELHA' => 'cotação velha',
  'FONTE_NAO_AUTORIZADA' => 'fonte de preço não autorizada', 'PRECO_FORA_DA_BANDA' => 'preço longe do mercado', 'ORDEM_DUPLICADA' => 'já há ordem igual', 'SEM_POSICAO' => 'sem ações livres para vender', 'SEM_CAIXA' => 'sem dinheiro livre',
  'CONCENTRACAO_ATIVO' => 'demais numa ação só', 'SETOR_DESCONHECIDO' => 'setor desconhecido', 'CONCENTRACAO_SETOR' => 'demais num setor só', 'EXPOSICAO_TOTAL' => 'passaria da reserva em dinheiro', 'MAXIMO_POSICOES' => 'número máximo de ações',
  'SEM_STOP' => 'sem limite de perda', 'RISCO_POR_OPERACAO' => 'perda possível acima do limite', 'QUEDA_MAXIMA' => 'carteira caiu demais', 'PERDA_DO_DIA' => 'perda do dia', 'VALOR_DA_ORDEM' => 'valor da ordem acima do limite', 'ORDENS_DO_DIA' => 'ordens demais no dia', 'GIRO_DO_DIA' => 'volume do dia acima do limite'];
$explica = function (string $tipo, string $r) use ($vetos, $motivos) { return $tipo === 'VETADA' ? implode(', ', array_map(fn($x) => $vetos[$x] ?? $x, explode(',', $r))) : ($motivos[$r] ?? $r); };
$botao = fn(string $acao, string $c, string $rotulo, string $classe = 'leve') => form($acao, 'automacao') . oculto('carteira', $c) . ($acao === 'sim_ligar' ? campo_fator() : '') . '<button class="mini ' . $classe . '">' . e($rotulo) . '</button></form>'; ?>
<h1 class="titulo-tela">Automação</h1>
<p class="aviso"><b>Só simulação, com dinheiro fictício.</b> Nenhuma ordem vai à corretora e o seu dinheiro não entra aqui. A operação real não existe neste sistema.</p>
<?php if (!pi_sim_existe()): ?>
<section class="cartao folga"><h2>Simulação desligada</h2><p class="fraco">Ela cria duas carteiras fictícias: B, com o valor que você escolher, e C, com 20% dele. Cada uma só compra por uma estratégia que tenha sido aprovada. Hoje não há nenhuma, então o resultado esperado é ela não comprar nada e registrar o porquê.</p><?= form('sim_preparar', 'automacao') . campo('Dinheiro fictício da carteira B (R$)', 'capital', '10.000,00', 'inputmode="decimal" required') ?><button class="cheio">Preparar a simulação</button></form></section>
<?php return; endif;
$geral = pi_chave('global'); $bat = pi_sim("SELECT * FROM job_runs WHERE job='piloto' ORDER BY id DESC LIMIT 1")->fetch(); ?>
<section class="cartao folga"><h2>Chave geral</h2><p class="fraco"><?= $geral['state'] === 'PAPER' ? 'Ligada. Cada carteira ainda tem a própria chave.' : ($geral['state'] === 'OFF' ? 'Desligada: nada compra nem vende.' : e($estados[$geral['state']][0])) ?></p>
<?php if ($geral['state'] !== 'OFF'): ?><?= $botao('sim_desligar', 'global', 'Desligar tudo', 'cheio') ?><?php endif; ?>
<p class="fraco">Desligar cancela as ordens que ainda não executaram. Não vende nada.</p></section>

<div class="duas">
<?php foreach (PI_SIM_CARTEIRAS as $c): $est = pi_estado($c); $propria = pi_chave($c); $pos = pi_sim_posicoes($c); $nav = pi_sim('SELECT * FROM daily_nav WHERE portfolio_id=? ORDER BY date DESC LIMIT 1', [$c])->fetch(); $aprov = pi_modelos_aprovados($c);
  $conc = pi_sim('SELECT * FROM reconciliations WHERE portfolio_id=? ORDER BY id DESC LIMIT 1', [$c])->fetch(); ?>
<section class="cartao folga" id="sim-<?= $c ?>"><h2><?= e($nomes[$c]) ?></h2>
<p><span class="selo <?= $estados[$est][1] ?>"><?= e($estados[$est][0]) ?></span></p>
<dl class="dados"><div><dt>Dinheiro fictício</dt><dd><?= pi_brl(pi_sim_caixa($c) / 100) ?></dd></div><div><dt>Patrimônio fictício</dt><dd><?= pi_brl((int)($nav['nav_minor'] ?? pi_sim_capital($c)) / 100) ?></dd><?php if ($nav): ?><small>em <?= date('d/m', strtotime($nav['date'])) ?></small><?php endif; ?></div>
<div><dt>Ações simuladas</dt><dd><?= $pos ? e(implode(', ', array_map(fn($t) => $pos[$t] . ' ' . $t, array_keys($pos)))) : 'nenhuma' ?></dd></div><div><dt>Estratégias aprovadas</dt><dd><?= count($aprov) ?: 'nenhuma' ?></dd></div></dl>
<?php if ($propria['state'] === 'INCIDENT_LOCKED'): ?>
  <p class="fraco">Motivo: <?= e($propria['reason']) ?></p>
  <?= form('sim_destravar', 'automacao') . oculto('carteira', $c) ?><?= campo('O que foi verificado', 'motivo', '', 'required maxlength="200"') . campo_fator() ?><button class="cheio leve">Conferir de novo e destravar</button></form>
<?php else: ?>
  <span class="botoes"><?= $est !== 'PAPER' ? $botao('sim_ligar', $c, 'Ligar simulação', '') : $botao('sim_pausar', $c, 'Pausar compras') ?><?= $propria['state'] !== 'OFF' ? $botao('sim_desligar', $c, 'Desligar') : '' ?></span>
<?php endif; ?>
<p class="fraco">Conferência com a corretora simulada: <?= $conc ? ((int)$conc['ok'] ? 'confere' : 'não confere') . ', ' . date('d/m H:i', strtotime($conc['at'])) : 'ainda não feita' ?>.</p>
</section>
<?php endforeach; ?>
</div>

<?php $pol = pi_politica('B')['corpo'] ?? PI_POLITICA_TESTE; $falta = array_filter(PI_LIMITES_DO_DONO, fn($k) => ($pol[$k] ?? null) === null); ?>
<section class="cartao folga" id="limites"><h2>Limites de risco da simulação</h2>
<p class="fraco">Fixos para o teste (ainda não aprovados para dinheiro real): até <?= round($pol['max_ativo'] * 100) ?>% numa ação, <?= round($pol['max_setor'] * 100) ?>% num setor, <?= round($pol['reserva'] * 100) ?>% sempre em dinheiro, perda possível de até <?= str_replace('.', ',', (string)($pol['risco_operacao'] * 100)) ?>% por operação, no máximo <?= (int)$pol['max_posicoes'] ?> ações e parada se a carteira cair <?= round($pol['suspensao_queda'] * 100) ?>%.</p>
<?php if ($falta): ?><p class="aviso"><b>Faltam quatro limites, que são decisão sua.</b> Sem eles nenhuma compra passa.</p><?php endif; ?>
<?= form('sim_limites', 'automacao') ?><div class="campos">
<?= campo('Maior valor de uma ordem (R$)', 'max_valor', $pol['max_valor_ordem_centavos'] ? nbr($pol['max_valor_ordem_centavos'] / 100) : '', 'inputmode="decimal" required') ?>
<?= campo('Ordens de compra por dia', 'max_ordens', $pol['max_ordens_dia'] ?? '', 'inputmode="numeric" required') ?>
<?= campo('Volume de compras por dia (R$)', 'max_giro', $pol['max_giro_dia_centavos'] ? nbr($pol['max_giro_dia_centavos'] / 100) : '', 'inputmode="decimal" required') ?>
<?= campo('Parar se perder no dia (%)', 'max_perda', $pol['max_perda_dia'] ? str_replace('.', ',', (string)($pol['max_perda_dia'] * 100)) : '', 'inputmode="decimal" required') ?>
</div><?= campo('Motivo', 'motivo', '', 'required maxlength="200"') . campo_fator() ?><button class="cheio">Salvar limites da simulação</button></form></section>

<?php $dec = pi_sim('SELECT * FROM decisions ORDER BY id DESC LIMIT 20')->fetchAll(); $ords = pi_sim('SELECT * FROM orders ORDER BY created_at DESC, client_order_id LIMIT 20')->fetchAll(); ?>
<section class="cartao"><div class="titulo"><h2>Decisões</h2></div>
<?php if (!$dec): ?><p class="vazio">Nenhuma ainda. A primeira aparece no próximo pregão em que a simulação estiver ligada, depois das 10h15.</p><?php else: ?><ul class="lista"><?php foreach ($dec as $d): ?><li class="lanc"><span class="ativo"><span><b><?= e($d['portfolio_id'] . ': ' . ($tipos[$d['kind']] ?? $d['kind']) . ($d['ticker'] ? ' ' . $d['ticker'] : '')) ?></b><small><?= date('d/m H:i', strtotime($d['created_at'])) ?>, <?= e($explica($d['kind'], $d['reason'])) ?></small></span></span></li><?php endforeach; ?></ul><?php endif; ?></section>
<section class="cartao"><div class="titulo"><h2>Ordens simuladas</h2></div>
<?php if (!$ords): ?><p class="vazio">Nenhuma ordem simulada.</p><?php else: ?><ul class="lista"><?php foreach ($ords as $o): ?><li class="lanc"><span class="ativo"><span><b><?= e($o['portfolio_id'] . ': ' . ($o['side'] === 'buy' ? 'compra' : 'venda') . ' de ' . $o['quantity'] . ' ' . $o['instrument_id']) ?> a <?= pi_brl($o['limit_minor'] / 100) ?></b><small><?= date('d/m H:i', (int)$o['created_at']) ?>, <?= e($status_ordem[$o['status']] ?? $o['status']) ?><?= $o['filled_qty'] ? ', executadas ' . (int)$o['filled_qty'] : '' ?><?= $o['status'] === 'VETADA' ? ': ' . e($explica('VETADA', (string)$o['reason'])) : '' ?></small></span></span></li><?php endforeach; ?></ul><?php endif; ?></section>
<p class="nota">Piloto: <?= $bat ? 'rodou em ' . date('d/m H:i', strtotime($bat['inicio'])) . ' (' . e($bat['resultado']) . ')' : 'ainda não rodou' ?>. Ele roda junto com a tarefa automática, só em dias úteis e no horário do pregão. Preços da fonte gratuita, com cerca de 15 minutos de atraso. <a href="./?aba=pesquisa">Ver a pesquisa e as estratégias</a>.</p>
