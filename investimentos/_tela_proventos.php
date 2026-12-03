<?php
require_once __DIR__.'/_proventos.php';
$pc=pi_prov_cache();$pe=pi_prov_eventos($pc);$soma=array_sum(array_column($pe,'bruto'));$ultima=(int)pi_get('proventos_ok_ts','0');$falha=pi_get('proventos_falhas');
?>
<h1 class="titulo-tela">Proventos da carteira</h1>
<p class="fraco">Dividendos e juros sobre capital próprio · mês atual e três meses seguintes · valores brutos estimados, não créditos confirmados.</p>
<?php if(!$ultima || $falha || time()-$ultima>86400): ?><p class="aviso"><b>Calendário ainda não conferido por completo.</b> Os dados podem estar desatualizados ou incompletos. Confira o RI. <?= $falha?e($falha):'' ?></p><?php endif; ?>
<div class="duas"><section class="cartao folga"><h2>Proventos no calendário</h2><p><b><?= count($pe) ?> evento(s)</b></p><h2><?= pi_brl($soma) ?></h2><p class="fraco">Estimativa bruta das linhas exibidas, sujeita à posição real na data-com, alterações, IR e à cobertura da fonte. Não entra no saldo automaticamente.</p></section>
<section class="cartao folga"><h2>Alertas por e-mail</h2><p><?= pi_get('email_proventos','1')==='1'?'Ativados':'Desativados' ?></p><p class="fraco">Novo evento, data-com próxima, data-com no dia e pagamento previsto.</p><a href="./?aba=avisos">Configurar avisos</a></section></div>
<section class="cartao folga"><h2>Próximos eventos</h2>
<?php if(!$pe): ?><p class="fraco">Nenhum evento elegível encontrado na base disponível. Isso não significa ausência de proventos anunciados.</p><?php endif; ?>
<ul class="lista"><?php foreach($pe as $r): ?><li class="lanc">
<div><b><a href="./?aba=empresa&amp;t=<?= e($r['ticker']) ?>"><?= e($r['ticker']) ?></a> · <?= e($r['tipo']) ?></b><p class="fraco"><?= e($r['nome']) ?></p><p>Data-com: <?= date('d/m/Y',strtotime($r['com'])) ?> · Pagamento: <?= $r['pag']?date('d/m/Y',strtotime($r['pag'])):'a confirmar' ?></p><p class="fraco">R$ <?= number_format($r['valor'],4,',','.') ?>/ação · <?= (int)$r['qtd'] ?> ações (<?= $r['estimativa']?'posição atual, estimativa':'registradas na data-com' ?>) · <a href="<?= e($r['fonte']) ?>" target="_blank" rel="noopener noreferrer">Fonte</a></p></div><b><?= pi_brl($r['bruto']) ?></b>
</li><?php endforeach; ?></ul></section>
<p class="nota">Fonte: <a href="<?= PI_PROV_FONTE ?>" target="_blank" rel="noopener noreferrer">Dados B3</a> (agrega B3 e avisos à CVM). Última consulta completa: <?= $ultima?date('d/m/Y H:i',$ultima):'ainda não realizada' ?>. A fonte pode publicar com atraso; tipo de provento e datas não informados não são presumidos. O registro de pagamento continua manual, após conferência.</p>
