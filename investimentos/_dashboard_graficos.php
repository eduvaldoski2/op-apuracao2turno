<?php
// Dashboard somente leitura. Referências atuais, não ordens enviadas à corretora.
declare(strict_types=1);
function pi_dashboard_niveis(string $t, float $medio, array $regras, array $ordens): array {
  $r = $regras[$t] ?? []; $n = [];
  if ($medio > 0) $n[] = ['classe'=>'medio','rotulo'=>'Preço médio','preco'=>$medio,'ordem'=>false,'venda'=>false];
  foreach (['alvo'=>['alvo','V1 planejado'], 'alvo2'=>['alvo2','V2 planejado'], 'limite'=>['sair','Limite / stop']] as $k => [$classe,$nome]) {
    $p = (float)($r[$k] ?? 0);
    if ($p > 0 && is_finite($p)) $n[] = ['classe'=>$classe,'rotulo'=>$nome,'preco'=>$p,'ordem'=>false,'venda'=>$k !== 'limite'];
  }
  $vendas = [];
  foreach ($ordens as $o) {
    if (($o['ticker'] ?? '') !== $t || ($o['tipo'] ?? '') !== 'V') continue;
    $p = (float)($o['preco'] ?? 0); if ($p <= 0 || !is_finite($p)) continue;
    $k = number_format($p, 8, '.', '');
    $vendas[$k] = ($vendas[$k] ?? 0) + (int)($o['qtd'] ?? 0);
  }
  uksort($vendas, fn($a,$b) => (float)$a <=> (float)$b);
  $i = 0;
  foreach ($vendas as $p => $q) {
    $i++; $p = (float)$p; $rotulo = 'Ordem de venda ' . $i . ' (' . $q . ' ações)';
    $achou = false;
    foreach ($n as &$nivel) {
      if ($nivel['venda'] && abs($nivel['preco'] - $p) < 0.00000001) {
        $nivel['rotulo'] .= ' / ' . $rotulo; $nivel['ordem'] = true; $achou = true; break;
      }
    } unset($nivel);
    if (!$achou) $n[] = ['classe'=>'ordem-v-'.$i,'rotulo'=>$rotulo,'preco'=>$p,'ordem'=>true,'venda'=>true];
  }
  return $n;
}
function pi_dashboard_primeira_venda(array $niveis): ?float {
  $ordens = []; $alvos = [];
  foreach ($niveis as $n) if ($n['venda']) { $alvos[] = $n['preco']; if ($n['ordem']) $ordens[] = $n['preco']; }
  return $ordens ? min($ordens) : ($alvos ? min($alvos) : null);
}
function pi_dashboard_grafico(string $t, array $series, array $niveis): string {
  $refs = array_column($niveis, 'preco', 'classe');
  $leg = '<div class="legenda"><span><i class="k preco"></i>Preço histórico</span>';
  foreach ($niveis as $n) $leg .= '<span><i class="k ' . e($n['classe']) . '"></i>' . e($n['rotulo']) . ' ' . pi_brl($n['preco']) . '</span>';
  $leg .= '</div>'; $itens = [];
  foreach (['hoje'=>'Hoje','1s'=>'1S','1m'=>'1M','3m'=>'3M','6m'=>'6M','1a'=>'1A'] as $k => $rotulo) {
    $pontos = $series[$k][0] ?? [];
    if (count($pontos) < 2) { $itens[$k] = [$rotulo,'<p class="vazio">Sem histórico disponível neste período.</p>']; continue; }
    $v = array_map('floatval',array_column($pontos,1));
    $itens[$k] = [$rotulo,grafico(array_column($pontos,0),$v,$refs,[
      'titulo'=>$t . ' (R$)','alt'=>190,'modo'=>$k === 'hoje' ? 'hora' : ($k === '1a' ? 'mes' : 'dia'),'tom'=>'neutro'
    ])];
  }
  return periodos($t . '-dashboard',$itens,'1m') . $leg;
}
