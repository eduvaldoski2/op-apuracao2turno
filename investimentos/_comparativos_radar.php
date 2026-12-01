<?php
declare(strict_types=1);
// Comparações e radar exploratório. Somente leitura. Não aprova regras, não registra ordens.
if (!defined('PI_DADOS')) { http_response_code(403); exit; }

function pi_cmp_mapa(?array $h): array {
    $m = []; if (!$h) return $m;
    foreach ($h['d'] ?? [] as $i => $d) {
        $v = $h['c'][$i] ?? null;
        if (is_numeric($v) && $v > 0) $m[$d] = (float)$v;
    }
    ksort($m); return $m;
}
function pi_cmp_pares(string $t): array {
    $setor = pi_setor($t); $out = []; $vistos = [substr($t,0,4) => true];
    $educacao = ['YDUQ3','COGN3','ANIM3','SEER3','CSED3','VTRU3'];
    if (in_array($t,$educacao,true)) return array_values(array_diff($educacao,[$t]));
    if ($setor === '') return [];
    foreach (pi_universo() as $s => $u) {
        $emissor = substr($s,0,4);
        if ($u[1] !== $setor || isset($vistos[$emissor])) continue;
        $out[] = $s; $vistos[$emissor] = true;
    }
    return $out;
}
function pi_cmp_intraday(array $quotes, string $dia): array {
    $out = [];
    foreach ($quotes as $s => $q) foreach ($q['points'] ?? [] as [$ts,$p]) {
        if (date('Y-m-d', $ts) === $dia && $p > 0) $out[$s][date('H:i', (int)(floor($ts / 300)*300))] = (float)$p;
    }
    return $out;
}
// Retornos de preços normalizados a uma data comum, sem misturar escalas em reais e pontos.
// Cesta equiponderada no começo do período, sem incluir a empresa comparada.
function pi_cmp_curvas(array $acao, array $ib, array $pares, int $n, bool $b3, bool $setor): ?array {
    if (count($acao) < 2) return null;
    $acao = array_slice($acao, -$n, null, true);
    $ultimo = array_key_last($acao); $orig = count($acao);
    if ($b3 && !isset($ib[$ultimo])) return null;
    if ($b3) $acao = array_intersect_key($acao, $ib);
    $usados = [];
    if ($setor) {
        foreach ($pares as $s => $m) {
            if (!isset($m[$ultimo]) || count(array_intersect_key($acao,$m)) < max(2, ceil($orig*0.8))) continue;
            $comum = array_intersect_key($acao,$m);
            if (count($comum) < max(2, ceil($orig*0.7))) continue;
            $acao = $comum; $usados[$s] = $m;
        }
        if (!$usados) return null; // setores pequenos: um par real e identificado é melhor que uma tela vazia
    }
    if (count($acao) < max(2, ceil($orig*0.7))) return null;
    $datas = array_keys($acao); $base = $datas[0];
    $a=[]; $b=[]; $c=[];
    foreach ($datas as $d) {
        $a[] = 100*($acao[$d]/$acao[$base]-1);
        if ($b3) $b[] = 100*($ib[$d]/$ib[$base]-1);
        if ($setor) {
            $soma=0.0; foreach ($usados as $m) $soma += $m[$d]/$m[$base];
            $c[] = 100*($soma/count($usados)-1);
        }
    }
    return ['datas'=>$datas,'acao'=>$a,'b3'=>$b,'setor'=>$c,'pares'=>array_keys($usados)];
}
function pi_cmp_svg(array $r, string $t, string $nota): string {
    $linhas = [$t=>[$r['acao'],'#64748b']];
    if ($r['b3']) $linhas['Ibovespa'] = [$r['b3'],'#2563eb'];
    if ($r['setor']) $linhas[count($r['pares'])===1 ? 'Par: '.$r['pares'][0] : 'Setor (cesta)'] = [$r['setor'],'#059669'];
    $todos=[0.0]; foreach ($linhas as [$v]) $todos=array_merge($todos,$v);
    $lo=min($todos); $hi=max($todos); $f=max(0.5,($hi-$lo)*0.08);
    $lo-=$f; $hi+=$f; $n=count($r['datas']); $x=fn($i)=>round(12+($i/max(1,$n-1))*528,2); $y=fn($v)=>round(12+($hi-$v)/($hi-$lo)*180,2);
    $h='<svg viewBox="0 0 600 224" width="100%" role="img" aria-label="Retornos percentuais comparados">';
    for ($i=0;$i<=4;$i++) { $v=$lo+($hi-$lo)*$i/4; $yy=$y($v); $h.='<line x1="12" x2="540" y1="'.$yy.'" y2="'.$yy.'" stroke="currentColor" opacity=".12"/><text x="595" y="'.($yy+4).'" text-anchor="end" fill="currentColor" font-size="11">'.e(number_format($v,1,',','.')).'%</text>'; }
    $h.='<line x1="12" x2="540" y1="'.$y(0).'" y2="'.$y(0).'" stroke="currentColor" opacity=".35" stroke-dasharray="4 4"/>';
    $step=max(1,(int)ceil($n/260));
    foreach ($linhas as [$v,$cor]) { $p=[]; for ($i=0;$i<$n;$i+=$step) $p[]=$x($i).','.$y($v[$i]); $p[]=$x($n-1).','.$y($v[$n-1]); $h.='<polyline points="'.implode(' ',$p).'" fill="none" stroke="'.$cor.'" stroke-width="2.5" stroke-linejoin="round"/>'; }
    foreach ([0,(int)floor(($n-1)/2),$n-1] as $i) $h.='<text x="'.$x($i).'" y="217" text-anchor="'.($i===0?'start':($i===$n-1?'end':'middle')).'" font-size="11" fill="currentColor">'.e($r['datas'][$i]).'</text>';
    $h.='</svg><dl class="dados tres">';
    foreach ($linhas as $nome=>[$v,$cor]) $h.='<div><dt><svg width="13" height="10" aria-hidden="true"><rect width="13" height="8" fill="'.$cor.'"/></svg> '.e($nome).'</dt><dd class="'.cor((float)end($v)).'">'.var_pct((float)end($v)).'</dd></div>';
    $h.='</dl><p class="fraco">';
    if ($r['b3']) $h.='Diferença ação × Ibovespa: '.e(number_format(end($r['acao'])-end($r['b3']),2,',','.')).' p.p. ';
    if ($r['setor']) $h.=(count($r['pares'])===1?'Diferença ação × par: ':'Diferença ação × setor: ').e(number_format(end($r['acao'])-end($r['setor']),2,',','.')).' p.p. ';
    $h.=e($nota).'</p>';
    if ($r['pares']) $h.='<p class="fraco">'.(count($r['pares'])===1?'Apenas um par disponível: comparação individual, não representa todo o setor.':'Cesta própria, não índice oficial B3. Pesos iguais na data inicial, sem a própria empresa.').' Pares utilizados ('.count($r['pares']).'): '.e(implode(', ',$r['pares'])).'.</p>';
    return $h;
}
// Alternativa quando o cache do modelo não cobre a empresa ou todos os pares.
// Usa a mesma base de preços de fechamento para TODAS as curvas; nunca mistura séries ajustadas e não ajustadas.
function pi_cmp_fechamentos(array $quotes): array {
    $out=[];
    foreach ($quotes as $s=>$q) {
        foreach ($q['points']??[] as [$ts,$p]) if (is_numeric($p) && $p>0) $out[$s][date('Y-m-d',(int)$ts)]=(float)$p;
        if (!empty($out[$s])) ksort($out[$s]);
    }
    return $out;
}
function pi_cmp_periodo(array $a,array $ib,array $pares,int $n,bool $b3,bool $setor): ?array {
    $r=pi_cmp_curvas($a,$ib,$pares,$n,$b3,$setor);
    if (!$r && $b3 && $setor) {
        $r=pi_cmp_curvas($a,$ib,[],$n,true,false);
        if ($r) $r['faltou']='Setor indisponível neste período; mostrando apenas ação e Ibovespa.';
        else {
            $r=pi_cmp_curvas($a,[],$pares,$n,false,true);
            if ($r) $r['faltou']='Ibovespa indisponível neste período; mostrando apenas ação e pares.';
        }
    }
    return $r;
}
function pi_cmp_empresa(string $t, array $c5): string {
    $modo = $_GET['cmp'] ?? ''; if (!is_string($modo) || !in_array($modo,['b3','setor','ambos'],true)) $modo='';
    $b3=in_array($modo,['b3','ambos'],true); $setor=in_array($modo,['setor','ambos'],true);
    $url=fn($m)=>link_empresa($t).($m!==''?'&amp;cmp='.$m:'');
    $html='<nav class="chips" aria-label="Comparar desempenho"><a class="botao leve" href="'.$url('').'"'.($modo===''?' aria-current="page"':'').'>Preço</a> <a class="botao'.($b3?'':' leve').'" href="'.$url($b3?($setor?'setor':''):($setor?'ambos':'b3')).'" aria-label="Alternar comparação B3">B3</a> <a class="botao'.($setor?'':' leve').'" href="'.$url($setor?($b3?'b3':''):($b3?'ambos':'setor')).'" aria-label="Alternar comparação SETOR">SETOR</a></nav>';
    if (!$modo) return $html;
    $a=pi_cmp_mapa(pi_hist($t)); $ib=$b3?pi_cmp_mapa(pi_hist('^BVSP')):[]; $pares=[];
    $codigos=$setor?pi_cmp_pares($t):[];
    foreach ($codigos as $s) $pares[$s]=pi_cmp_mapa(pi_hist($s));
    $fallback=[]; $tkDiario=array_values(array_unique(array_merge([$t],$b3?['^BVSP']:[],$codigos)));
    $latest=array_key_last($a); $need=count($a)<22 || ($b3 && (!isset($ib[$latest]) || count($ib)<22));
    $dataCot = !empty($c5['time']) ? date('Y-m-d',(int)$c5['time']) : null;
    if ($latest && $dataCot && strtotime($dataCot)-strtotime($latest)>3*86400) $need=true;
    foreach ($pares as $m) if (count($m)<22 || !isset($m[$latest])) $need=true;
    if ($need) {
        $q=pi_serie($tkDiario,'5y','1d',21600,'cmp-diario-'.$t.'-'.$modo)['quotes']??[];
        $fallback=pi_cmp_fechamentos($q);
    }
    $itens=[]; $dia=date('Y-m-d',(int)($c5['time']??pi_agora()) ?: pi_agora());
    $tk=array_merge($b3?['^BVSP']:[],$codigos);
    if ($tk && !empty($c5['points'])) {
        $quotes=pi_serie($tk,'5d','5m',180,'cmp-'.$t.'-'.$modo)['quotes']??[];
        $quotes[$t]=$c5; $m=pi_cmp_intraday($quotes,$dia);
        $p=[]; foreach ($codigos as $s) if (isset($m[$s])) $p[$s]=$m[$s];
        $r=pi_cmp_periodo($m[$t]??[],$m['^BVSP']??[],$p,120,$b3,$setor);
        $itens['hoje']=['Hoje',$r?pi_cmp_svg($r,$t,'Intradiário de '.date('d/m/Y',strtotime($dia)).', base = primeiro intervalo comum; Yahoo, com atraso. '.($r['faltou']??'')): '<p class="vazio">Sem intervalos intradiários comuns suficientes. Use o histórico diário.</p>'];
    }
    foreach (['1s'=>['1S',6],'1m'=>['1M',22],'3m'=>['3M',64],'6m'=>['6M',127],'1a'=>['1A',252],'5a'=>['5A',1260]] as $k=>[$nome,$n]) {
        $r=pi_cmp_periodo($a,$ib,$pares,$n,$b3,$setor); $tipo='Fechamentos históricos ajustados do Yahoo';
        if ($fallback) {
            $fp=[]; foreach($codigos as $s) if(isset($fallback[$s])) $fp[$s]=$fallback[$s];
            $alt=pi_cmp_periodo($fallback[$t]??[],$fallback['^BVSP']??[],$fp,$n,$b3,$setor);
            if ($alt && (!$r || (isset($r['faltou']) && !isset($alt['faltou'])) || (isset($r['faltou'])===isset($alt['faltou']) && (end($alt['datas'])>end($r['datas']) || (end($alt['datas'])===end($r['datas']) && count($alt['pares'])>count($r['pares'])))))) {
                $r=$alt; $tipo='Preços de fechamento do Yahoo (base de contingência, sem ajuste explícito de proventos)';
            }
        }
        $itens[$k]=[$nome,$r?pi_cmp_svg($r,$t,$tipo.', base zero na primeira data comum. Até '.end($r['datas']).'. '.($r['faltou']??'').' Cesta ilustrativa de pares atuais, não retrospectiva oficial.'): '<p class="vazio">Não há datas comuns suficientes entre as séries disponíveis neste período. Tente outro período ou consulte o gráfico de preço.</p>'];
    }
    return $html.'<h3 class="sub">Desempenho relativo (%)</h3>'.periodos('cmp-'.$t.'-'.$modo,$itens,'1m');
}

// Teste descritivo de execução de uma ordem limitada em 3 pregões e saída em até 20.
// Não é probabilidade calibrada; amostras sobrepostas, sem seleção fundamentalista ponto-no-tempo.
function pi_radar_teste(array $h, float $dist, float $gain, float $loss, int $prazo = 20): array {
    $c=$h['c']; $n=count($c); $total=0; $fill=0; $hit=0; $stop=0; $sum=0.0; $dias=0; $excesso=0.0; $brutoCdb=.14;
    for ($i=max(5,$n-505); $i+3+$prazo<$n; $i++) {
        if ($c[$i]<=0 || $c[$i-5]<=0 || ($c[$i]/$c[$i-5]-1>=0 && $c[$i]/$c[$i-1]-1>-.01)) continue;
        $total++; $lim=$c[$i]*(1-$dist); $j=null; $entry=0.0;
        for ($k=$i+1;$k<=$i+3;$k++) if ($h['l'][$k]<=$lim) { $j=$k; $entry=min($lim,$h['o'][$k]); break; }
        if ($j===null || $entry<=0) continue; $fill++;
        $target=$entry*(1+$gain); $sl=$entry*(1-$loss); $ret=$c[$j+$prazo]/$entry-1; $saida=$j+$prazo;
        // No dia da entrada só admite o desfecho adverso; depois, stop tem prioridade se ambos tocados.
        if ($h['l'][$j]<=$sl) { $stop++; $ret=-$loss; $saida=$j; }
        else for ($k=$j+1;$k<=$j+$prazo;$k++) {
            if ($h['l'][$k]<=$sl) { $stop++; $ret=min($sl,$h['o'][$k])/$entry-1; $saida=$k; break; }
            if ($h['h'][$k]>=$target) { $hit++; $ret=$gain; $saida=$k; break; }
        }
        $liquido=$ret-2*PI_CUSTO; $dur=max(1,$saida-$i); $dias+=$dur; $sum+=$liquido; $excesso+=$liquido-(pow(1+$brutoCdb,$dur/252)-1);
    }
    return ['n'=>$total,'fill'=>$fill,'hit'=>$hit,'stop'=>$stop,'media'=>$fill?$sum/$fill:null,'dias'=>$fill?$dias/$fill:null,'excesso'=>$fill?$excesso/$fill:null,'eficiencia'=>$dias?$excesso/$dias:null];
}
function pi_radar_candidatos(bool $comTeste = true): array {
    $ib=pi_hist('^BVSP'); if (!$ib || count($ib['c'])<65) return [];
    $data=end($ib['d']); if (pi_agora()-strtotime($data)>7*86400) return [];
    $b=pi_cmp_mapa($ib); $rows=[];
    foreach (pi_universo() as $t=>[$nome,$setor]) {
        $h=pi_hist($t); if (!$h || count($h['c'])<65 || end($h['d'])!==$data || empty($h['ult'])) continue;
        $c=$h['c']; $u=count($c)-1; $p=(float)$h['ult']; $last=(float)$c[$u]; if ($last<=0 || $p<=0) continue;
        $r5=$last/$c[$u-5]-1; $r20=$last/$c[$u-20]-1;
        if (!isset($b[$h['d'][$u-5]],$b[$h['d'][$u-20]],$b[$data])) continue;
        $ab5=$r5-($b[$data]/$b[$h['d'][$u-5]]-1);
        $ab20=$r20-($b[$data]/$b[$h['d'][$u-20]]-1);
        $dd=$last/max(array_slice($c,-252))-1;
        $r1=$last/$c[$u-1]-1;
        if ($r1>-.01 && $r5>=0 && $r20>=0) continue; // também correções pontuais, sem exigir desconto anual
        $vol=array_sum(array_slice($h['v'],-20))/20; if ($vol<PI_LIQUIDEZ) continue;
        $e=pi_empresa($t); if (!$e || empty($e['ref']) || pi_agora()-strtotime($e['ref'])>185*86400) continue;
        if (($e['ttm']['lucro_ctrl']??0)<=0 || ($e['balanco']['pl']??0)<=0) continue;
        $ind=pi_indices($t,$e,$p,null); $risks=[];
        $a=$e['comparacao']['atual']['lucro_ctrl']??null; $ant=$e['comparacao']['anterior']['lucro_ctrl']??null;
        $growth=$a!==null && $ant>0?$a/$ant-1:null;
        if ($growth!==null && $growth<-.30) $risks[]='Lucro acumulado caiu mais de 30%';
        if ($ind['div_ebitda']!==null && $ind['div_ebitda']>3) $risks[]='Dívida líquida/EBITDA acima de 3x';
        if (($e['ttm']['ebit']??null)===null) $risks[]='Instituição financeira: verificar capital e inadimplência';
        if ($growth===null) $risks[]='Comparação de lucro insuficiente';
        $amplitudes=[]; for($k=max(1,$u-19);$k<=$u;$k++) $amplitudes[]=max(0,($h['h'][$k]-$h['l'][$k])/$c[$k-1]);
        sort($amplitudes); $amp=$amplitudes[(int)floor(count($amplitudes)/2)]??.02;
        $dist=min(.025,max(.005,$amp*.5)); $entry=floor($p*(1-$dist)*100)/100;
        if ($entry<=0) continue;
        $recent=array_slice($c,-60); sort($recent); $ref=$recent[(int)floor((count($recent)-1)*.70)]*$p/$last;
        // Resistência histórica independente da rentabilidade desejada; não inventa alvo acima dela.
        $target=floor(min($ref,$entry*1.15)*100)/100; $gain=$target/$entry-1;
        if ($gain<.015) continue;
        $loss=min(.10,max(.04,$amp*1.5)); $sl=floor($entry*(1-$loss)*100)/100; if ($sl<=0) continue; $loss=1-$sl/$entry;
        $score=100*min(.25,max(0,-$ab20))+100*min(.15,max(0,-$ab5))+100*min(.25,-$dd)+100*$gain-7*count($risks);
        $rows[]=['t'=>$t,'setor'=>$setor,'p'=>$p,'entrada'=>$entry,'alvo'=>$target,'stop'=>$sl,'gain'=>$gain,'loss'=>$loss,'ab5'=>$ab5,'ab20'=>$ab20,'dd'=>$dd,'risks'=>$risks,'score'=>$score,'data'=>$data,'ref'=>$e['ref'],'dy'=>pi_dy($h),'dist'=>1-$entry/$p];
    }
    // Ordena pela mesma nota exibida nas estrelas; dados incompletos ficam por último.
    $notas=pi_notas();
    usort($rows,function($a,$b) use ($notas) {
        $x=pi_radar_nota($notas['itens'][$a['t']]??null,$a['data']);
        $y=pi_radar_nota($notas['itens'][$b['t']]??null,$b['data']);
        if ($x===null && $y!==null) return 1;
        if ($x!==null && $y===null) return -1;
        if ($x!==null && $y!==null && $x!==$y) return $y<=>$x;
        return ($b['score']<=>$a['score']) ?: strcmp($a['t'],$b['t']);
    });
    $out=[]; $seen=[];
    foreach ($rows as $r) {
        $issuer=substr($r['t'],0,4); if (isset($seen[$issuer])) continue; $seen[$issuer]=true;
        if (!$comTeste) { $out[]=$r; if(count($out)>=12) break; continue; }
        $hist=pi_hist($r['t']); $r['teste']=pi_radar_teste($hist,$r['dist'],$r['gain'],$r['loss']); $r['curtos']=[]; foreach([1,2,5,10] as $pz) foreach([.015,.02,.03,.05,.08] as $g) { $alvo=floor($r['entrada']*(1+$g)*100)/100; if($alvo>$r['alvo'] || $alvo<=$r['entrada']) continue; $gg=$alvo/$r['entrada']-1; $st=pi_radar_teste($hist,$r['dist'],$gg,$r['loss'],$pz); $r['curtos'][]=['prazo'=>$pz,'alvo'=>$alvo,'gain'=>$gg,'teste'=>$st]; }
        $out[]=$r; if(count($out)>=12) break;
    }
    return $out;
}
// Resumo consultivo: o universo e as referências vêm do fechamento; apenas a cotação é atualizada.
// As estrelas traduzem somente a nota parcial da ficha; não são chance de acerto.
function pi_radar_nota(?array $nota, string $dia): ?float {
    if (!$nota || !isset($nota['total'], $nota['data']) || !empty($nota['faltas']) || $nota['data'] !== $dia || !is_numeric($nota['total'])) return null;
    return max(0.0,min(65.0,(float)$nota['total']));
}
function pi_inicio_estrelas(?array $nota, string $dia): string {
    $total=pi_radar_nota($nota,$dia);
    if ($total===null) return '<span class="op-stars-na">Sem nota atual</span>';
    $meias=(int)round($total/65*10); $estrelas=$meias/2;
    $inteiras=intdiv($meias,2); $meia=$meias%2; $vazias=5-$inteiras-$meia;
    $titulo='Triagem: '.number_format($estrelas,1,',','.').' de 5 estrelas; '.number_format($total,1,',','.').' de 65 pontos. Não é chance de ganho.';
    return '<span class="op-rating" aria-label="'.e($titulo).'"><span class="op-stars" aria-hidden="true">'.str_repeat('★',$inteiras).($meia?'<span class="op-star-half">★</span>':'').'<span class="op-stars-empty">'.str_repeat('★',$vazias).'</span></span><span class="op-rating-count">'.number_format($estrelas,1,',','.').'/5</span><span class="op-score">'.number_format($total,1,',','.').'/65</span></span>';
}
function pi_inicio_radar(): string {
    $rows=pi_radar_candidatos(false); $cart=pi_carteira(); $ordens=pi_ordens_abertas(); $notas=pi_notas();
    $h='<div class="op-intro"><p>Ideias para estudar com base no fechamento, atualizadas durante o pregão.</p><p>Preços podem ter atraso · Não são ordens de compra</p></div>';
    if (!$rows) return $h.'<p class="vazio">Sem candidatos com dados suficientes na última atualização.</p>';
    $pos=$cart['posicoes']??[]; $vinculados=[]; $novos=[];
    foreach ($rows as $r) {
        $prefixo=substr($r['t'],0,4); $tem=false;
        foreach ($pos as $ticker=>$p) if (substr($ticker,0,4)===$prefixo) { $tem=true; break; }
        foreach ($ordens as $o) if (substr($o['ticker'],0,4)===$prefixo) { $tem=true; break; }
        if ($tem) $vinculados[$prefixo]=$r; else $novos[]=$r;
    }
    $h.='<p class="op-date">Estudo: fechamento de '.e(date('d/m/Y',strtotime($rows[0]['data']))).' · Consulta a cada 3 min</p>';
    if ($vinculados) {
        $h.='<div class="op-section"><div class="op-section-title"><h3>Na sua carteira ou em ordens</h3><span>REVISAR</span></div><p class="op-caption">Confira sua posição e as ordens antes de ampliá-las.</p><div class="op-cards">';
        foreach ($vinculados as $prefixo=>$r) {
            $detalhes=[]; $visual=null;
            foreach ($pos as $ticker=>$p) if (substr($ticker,0,4)===$prefixo) {
                if ($visual===null) $visual=$ticker;
                $detalhes[]='<div class="op-detail"><span>Carteira</span><b>'.(int)$p['qtd'].' '.e($ticker).'</b><small>Preço médio '.pi_brl((float)$p['custo']/(int)$p['qtd']).'</small></div>';
            }
            foreach ($ordens as $o) if (substr($o['ticker'],0,4)===$prefixo) {
                if ($visual===null) $visual=$o['ticker'];
                $detalhes[]='<div class="op-detail"><span>Ordem anotada · '.($o['tipo']==='V'?'venda':'compra').'</span><b>'.(int)$o['qtd'].' '.e($o['ticker']).'</b><small>Limite '.pi_brl((float)$o['preco']).'</small></div>';
            }
            $visual=$visual??$r['t'];
            $h.='<article class="op-card"><div class="op-card-head">'.selo_acao($visual,'',true).'<div class="op-company"><b>'.e(pi_nome($visual)).'</b><span>'.e($visual).' · '.e($r['setor']).'</span></div><span class="op-badge op-badge-review">Revisar</span></div>';
            $h.='<div class="op-detail-grid">'.implode('',$detalhes).'</div>';
            if ($visual!==$r['t']) $h.='<p class="op-caption">Triagem identificou '.e($r['t']).'; os preços da outra classe não foram transferidos.</p>';
            $h.='<a class="op-action" href="./?aba=carteira&amp;v=ordens">Ver minhas ordens</a></article>';
        }
        $h.='</div><p class="op-caption">Ordens anotadas devem ser conferidas na corretora.</p></div>';
    }
    $h.='<div class="op-section"><div class="op-section-title"><h3>Novas empresas para estudar</h3><span>TRIAGEM</span></div><p class="op-caption">Sem posições ou ordens no mesmo emissor; ordenadas pela nota de triagem.</p>';
    if (!$novos) return $h.'<p class="vazio">Nenhuma nova empresa nesta triagem.</p></div>';
    $novos=array_slice($novos,0,5); $quotes=pi_cotacoes(array_column($novos,'t'),120,'inicio-radar'); $h.='<div class="op-cards">';
    foreach ($novos as $r) {
        $t=$r['t']; $q=$quotes[$t]??null; $preco=(float)($q['preco']??0); $hora=(int)($q['hora']??0);
        $sem=!$q || $preco<=0 || !$hora || !empty($q['cached']) || (pi_pregao_em_andamento(pi_agora()) && (date('Y-m-d',$hora)!==pi_hoje() || pi_agora()-$hora>2700));
        $situacao=$sem?'Cotação indisponível ou defasada':($preco<=$r['stop']?'Revisar risco':($preco>=$r['alvo']?'Revisar saída':($preco<=$r['entrada']?'Na faixa indicativa':'Aguardar entrada')));
        $alertas=$r['risks'] ? implode('; ',$r['risks']) : 'Sem alertas nos filtros limitados';
        $nota=$notas['itens'][$t]??null;
        if (!empty($nota['fato'])) $alertas.='; há fato relevante recente para conferir';
        $curto=floor($r['entrada']*1.02*100)/100;
        $curtoOk=$curto<=$r['alvo'] && $curto>$r['entrada'];
        $h.='<article class="op-card"><div class="op-card-head">'.selo_acao($t,'',true).'<div class="op-company"><b>'.e(pi_nome($t)).'</b><span>'.e($t).' · '.e($r['setor']).'</span></div><div class="op-rating-wrap">'.pi_inicio_estrelas($notas['itens'][$t]??null,$r['data']).'<small>triagem</small></div></div>';
        $h.='<div class="op-market"><span class="op-badge">'.e($situacao).'</span><span class="op-current">'.($preco>0?pi_brl($preco):'—').'<small>'.($hora?e(date('d/m H:i',$hora)):'sem cotação').'</small></span></div>';
        $h.='<div class="op-levels"><div><span>Entrada até</span><b>'.pi_brl($r['entrada']).'</b></div><div><span>Saída referência</span><b>'.pi_brl($r['alvo']).'</b></div><div><span>Revisar risco</span><b>'.pi_brl($r['stop']).'</b></div></div>';
        if ($curtoOk) $h.='<p class="op-caption">Cenário curto: '.pi_brl($curto).' ('.var_pct(100*($curto/$r['entrada']-1)).' bruto desde a entrada). Não é previsão.</p>';
        $h.='<p class="op-risk">'.e($alertas).'</p><a class="op-action" href="'.link_empresa($t).'">Analisar empresa</a></article>';
    }
    return $h.'</div><details class="op-method"><summary>O que significam as estrelas?</summary><p>Triagem parcial: saúde financeira (25 pontos), desconto (20), gatilhos (10), proventos históricos (5) e liquidez (5). A nota é exibida de 0 a 65 pontos; as estrelas vão de 0 a 5, arredondadas para a meia estrela mais próxima; dados incompletos ou defasados ficam sem nota. A nota não mede chance de alta, não estima lucro e não é recomendação validada. Os testes disponíveis ainda não comprovaram poder preditivo.</p></details><p class="op-caption">Confira notícias, fundamentos, book, custos e preço fracionário antes de decidir. Níveis são referências.</p></div>';
}

function pi_radar_exploratorio(array $cart, array $ordens, float $livre, float $pat): string {
    global $cot;
    $rows=pi_radar_candidatos(); $notas=pi_notas();
    $livre=max(0.0,$livre-max(0.0,pi_a_liquidar()/100));
    $h='<section class="cartao folga" id="inicio-radar"><h2>Radar de recuperação — estudo</h2><p class="fraco">Triagem exploratória de ações lucrativas, líquidas, em correção pontual ou descontadas e com meta ancorada nos últimos 60 fechamentos. Não é regra aprovada nem ordem de corretora. Revisar notícias, resultados e book antes de decidir. Saldo livre registrado: '.e(pi_brl(max(0,$livre))).'.</p>';
    if (!$rows) return $h.'<p class="vazio">Sem candidatos com dados suficientes nesta atualização.</p></section>';
    $h.='<p class="op-caption">Ordenação pela nota de triagem de 0 a 65; estrelas de 0 a 5. Não mede probabilidade de alta. Balanços, notícias, proventos previstos, dados atuais e book exigem conferência.</p>';
    $h.='<p class="fraco">Fechamento de '.e($rows[0]['data']).'. Entrada limitada a cerca de 0,5%–2,5% abaixo do fechamento (arredondamento por centavo); referência de venda = percentil 70 dos últimos 60 fechamentos, limitada a 15% sobre a entrada. Stop indicativo pela amplitude recente. Proventos históricos, não previstos.</p>';
    foreach($rows as $r) {
        $t=$r['t']; $test=$r['teste']; $existing=false; $pending=false; $sellPending=false; $exposure=0.0; $sector=0.0; $cotacoesCompletas=true;
        foreach($cart['posicoes']??[] as $s=>$pos){
            $qpos=(float)($pos['qtd']??0); $preco=$cot[$s]['preco']??null;
            if (!is_numeric($preco) || $preco<=0 || !empty($cot[$s]['cached'])) { $cotacoesCompletas=false; continue; }
            $v=$qpos*(float)$preco;
            if(substr($s,0,4)===substr($t,0,4)) { $existing=true; $exposure+=$v; }
            if(pi_setor($s)===$r['setor']) $sector+=$v;
        }
        foreach($ordens as $o) {
            $mesmo=substr($o['ticker'],0,4)===substr($t,0,4);
            if($o['tipo']==='V' && $mesmo) $sellPending=true;
            if($o['tipo']==='C') { $v=$o['qtd']*$o['preco']; if($mesmo){ $pending=true;$exposure+=$v;} if(pi_setor($o['ticker'])===$r['setor']) $sector+=$v; }
        }
        $budget=max(0,min($livre,$pat*.10-$exposure,$pat*.25-$sector,$pat*.05));
        $q=(int)floor($budget/($r['entrada']*(1+PI_CUSTO)));
        $watch=!$cotacoesCompletas || $r['risks'] || $r['gain']/$r['loss']<1.5 || $test['fill']<30 || $test['media']===null || $test['media']<=0 || $pending || $sellPending || $existing || !$q;
        $h.='<details class="ajuste"><summary><span class="ativo">'.selo_acao($t,'',true).'<span><b>'.e($t).' — '.e(pi_nome($t)).'</b><small>'.e($r['setor']).' · '.($watch?'Monitorar / revisar':'Candidato para estudo').'</small></span></span> '.pi_inicio_estrelas($notas['itens'][$t]??null,$r['data']).'</summary>';
        $curto=floor($r['entrada']*1.02*100)/100;
        if($curto>$r['entrada'] && $curto<=$r['alvo']) $h.='<p class="fraco">Cenário curto: '.pi_brl($curto).' ('.var_pct(100*($curto/$r['entrada']-1)).' bruto desde a entrada). É uma referência exploratória, sem prazo ou resultado garantido.</p>';
        $h.='<dl class="dados tres"><div><dt>Fechamento</dt><dd>'.pi_brl($r['p']).'</dd></div><div><dt>Compra indicativa</dt><dd>'.pi_brl($r['entrada']).'</dd><small>'.var_pct(-100*$r['dist']).' do fechamento</small></div><div><dt>Meta de saída</dt><dd>'.pi_brl($r['alvo']).'</dd><small>'.var_pct(100*$r['gain']).' bruto</small></div><div><dt>Revisão defensiva</dt><dd>'.pi_brl($r['stop']).'</dd><small>'.var_pct(-100*$r['loss']).'</small></div><div><dt>Diferença vs B3 (20 pregões)</dt><dd>'.number_format(100*$r['ab20'],2,',','.').' p.p.</dd></div><div><dt>Desconto da máxima de 52 semanas</dt><dd>'.var_pct(100*$r['dd']).'</dd></div></dl>';
        $h.='<p class="fraco">Proventos históricos: '.e($r['dy']===null?'indisponíveis':number_format($r['dy'],1,',','.').'%').' · CVM: '.e($r['ref']).'. '.e($r['risks']?implode('; ',$r['risks']):'Lucro e patrimônio positivos; sem alertas nos poucos filtros disponíveis.').'</p>';
        if($test['n']>=30) $h.='<p>Histórico em dias de queda de 1% ou mais, ou retorno negativo em 5 pregões: '.(int)$test['fill'].'/'.(int)$test['n'].' ordens teriam tocado o limite em 3 pregões ('.round(100*$test['fill']/$test['n']).'%). '.($test['fill']>=30?'Após entrada: '.round(100*$test['hit']/$test['fill']).'% atingiram meta, '.round(100*$test['stop']/$test['fill']).'% atingiram stop; retorno médio ilustrativo '.var_pct(100*$test['media']).' em até 20 pregões.':'Amostra de entradas insuficiente.').'</p>';
        $h.='<p class="fraco">Frequências descritivas com amostras sobrepostas, sem validação fora da amostra; tocar o preço não garante execução. Custos simulados 0,1% por lado, sem IR ou proventos; stop pode falhar em gaps.</p>';
        if($r['curtos']) { $h.='<h3 class="sub">Giros curtos versus CDB (referência bruta de 14% a.a.)</h3><p class="fraco">Cenários exploratórios, sem escolher vencedor pelo mesmo histórico. A espera da compra entra no prazo; a média é condicional à compra, não mede o retorno agregado da carteira. Não inclui tributação nem restrições de carteira simultânea.</p><table><tr><th>Prazo após compra</th><th>Venda</th><th>Meta</th><th>Toque do alvo</th><th>Excesso médio vs CDB</th></tr>'; foreach($r['curtos'] as $v) { $s=$v['teste']; if($s['fill']<30) continue; $h.='<tr><td>'.$v['prazo'].' pregões</td><td>'.pi_brl($v['alvo']).'</td><td>'.var_pct(100*$v['gain']).'</td><td>'.round(100*$s['hit']/$s['fill']).'%</td><td>'.var_pct(100*$s['excesso']).'</td></tr>'; } $h.='</table>'; }
        if(!$cotacoesCompletas) $h.='<p class="aviso">Não foi possível conferir todas as cotações atuais da carteira; limite de posição indisponível até a atualização.</p>';
        if($pending||$sellPending||$existing) $h.='<p class="aviso">Já existe posição ou ordem aberta neste emissor; revisar a operação e a concentração antes de aumentar.</p>';
        if($q&&!$watch) $h.='<p>Limite ilustrativo de nova posição: '.$q.' ações ('.pi_brl($q*$r['entrada']).'). Limite de 5% do patrimônio por nova ideia, 10% por emissor e 25% por setor (parâmetros iniciais); não comprometer esse saldo em todas as ideias ao mesmo tempo.</p>';
        $h.='<p><a class="botao leve" href="'.link_empresa($t).'">Analisar empresa e gráfico</a></p></details>';
    }
    return $h.'</section>';
}
