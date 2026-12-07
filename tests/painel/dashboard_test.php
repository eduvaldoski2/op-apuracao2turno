<?php
require __DIR__ . '/base.php';
require_once $RAIZ . '/_visao.php';
require_once $RAIZ . '/_dashboard_graficos.php';
caso('Dashboard: preços médios, alvos planejados e ordens de venda');
$r = ['AAAA3'=>['alvo'=>12.0,'alvo2'=>14.0,'limite'=>8.0]];
$o = [
 ['ticker'=>'AAAA3','tipo'=>'V','preco'=>12.0,'qtd'=>3],
 ['ticker'=>'AAAA3','tipo'=>'V','preco'=>12.0,'qtd'=>2],
 ['ticker'=>'AAAA3','tipo'=>'V','preco'=>13.0,'qtd'=>5],
 ['ticker'=>'AAAA3','tipo'=>'C','preco'=>9.0,'qtd'=>1],
 ['ticker'=>'BBBB4','tipo'=>'V','preco'=>5.0,'qtd'=>1],
];
$n = pi_dashboard_niveis('AAAA3',10.0,$r,$o);
igual(array_column($n,'preco'),[10.0,12.0,14.0,8.0,13.0],'níveis de uma posição');
ok(str_contains($n[1]['rotulo'],'5 ações'),'ordens iguais agrupadas no alvo');
igual(pi_dashboard_primeira_venda($n),12.0,'ordem tem prioridade');
igual(pi_dashboard_primeira_venda(pi_dashboard_niveis('CCCC3',10.0,[],[])),null,'sem alvo inventado');
$serie = ['1m'=>[[[strtotime('2026-12-01'),10.0],[strtotime('2026-12-02'),10.2]],null]];
$html = pi_dashboard_grafico('AAAA3',$serie,$n);
foreach (['medio','alvo','alvo2','sair','ordem-v-2'] as $classe) ok(str_contains($html,'class="ref '.$classe.'"'),'linha visível '.$classe);
ok(str_contains($html,'V2 planejado'),'legenda V2');
ok(str_contains($html,'Sem histórico disponível'),'sem dados não fabrica preços');
fim();
