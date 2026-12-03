<?php
declare(strict_types=1);
// Calendário público Dados B3 (B3 + avisos à CVM). Nenhum dado da carteira é enviado ao provedor.
const PI_PROV_FONTE = 'https://dadosb3.com/calendario-de-proventos';
function pi_prov_data(string $s): ?string { return pi_data(trim($s)) ?: null; }
function pi_prov_ler(string $html,bool $pagamento,string $mes): ?array {
  if (!class_exists('DOMDocument')) throw new RuntimeException('Extensão DOM indisponível');
  $dom=new DOMDocument();
  if(!@$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) return null;
  $xp=new DOMXPath($dom); $out=[];
  foreach($xp->query('//table') as $table){
    $ths=$xp->query('.//th',$table);
    if($ths->length<8 || mb_stripos($ths->item(1)->textContent,'Código')===false || mb_stripos($ths->item(5)->textContent,'ação')===false) continue;
    foreach($xp->query('.//tr[td]',$table) as $tr){
      $td=$xp->query('./td',$tr); if($td->length!==8) continue;
      $c=[]; foreach($td as $v) $c[]=trim(preg_replace('/\s+/u',' ',$v->textContent)??'');
      $t=pi_ticker($c[1]); if(!$t || $c[3]!=='Ação') continue;
      $tipo=mb_strtolower($c[4]); if(!in_array($tipo,['dividendo','jcp','provento (dividendo ou jcp)'],true)) continue;
      $data=pi_prov_data($c[0]); if(!$data || substr($data,0,7)!==$mes) continue;
      $com=$pagamento?pi_prov_data($c[6]):$data; $pag=$pagamento?$data:pi_prov_data($c[6]);
      $v=pi_num(str_replace(["\xc2\xa0",'R$'],'',$c[5])); if(!$com || !$v) continue;
      $src=PI_PROV_FONTE.'/'.$mes.($pagamento?'/pagamentos':'');
      $a=$xp->query('.//a[@href]',$td->item(7))->item(0);
      if($a){$href=$a->getAttribute('href'); if(parse_url($href,PHP_URL_SCHEME)==='https' && in_array(parse_url($href,PHP_URL_HOST),['www.rad.cvm.gov.br','rad.cvm.gov.br'],true)) $src=$href;}
      $out[]=['ticker'=>$t,'nome'=>$c[2],'tipo'=>$tipo==='jcp'?'JCP':($tipo==='dividendo'?'Dividendo':'Provento (tipo a confirmar)'),'com'=>$com,'pag'=>$pag,'valor'=>$v,'fonte'=>$src];
    }
    return $out;
  }
  return preg_match('/\b0 (datas-com|pagamentos)\b|nenhum (provento|pagamento|evento)/iu',$dom->textContent)?[]:null;
}
function pi_prov_http(string $url): ?string {
  if (!function_exists('curl_init')) return null;
  $c=curl_init($url);
  curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_USERAGENT=>'MinhasAcoes/1.0 calendario de proventos',CURLOPT_HTTPHEADER=>['Accept: text/html']]);
  $r=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
  return $status===200 && is_string($r) && strlen($r)<4000000?$r:null;
}
function pi_prov_cache(): array { return json_decode(pi_get('proventos_cache','{}'),true) ?: []; }
function pi_prov_id(array $r): string {
  return hash('sha256',implode('|',[$r['ticker'],$r['com'],$r['pag']??'',number_format($r['valor'],4,'.','')]));
}
function pi_prov_eventos(array $cache,bool $soRecentes=false): array {
  $hoje=pi_hoje();$mes=substr($hoje,0,7);$out=[];$pos=pi_carteira()['posicoes'];
  $ts=array_fill_keys(array_keys($pos),true);
  foreach(pi_sql("SELECT DISTINCT ticker FROM ops_validas WHERE portfolio_id='A' AND tipo='C'") as $r) $ts[$r['ticker']]=true;
  foreach($cache as $k=>$feed) {
    if(substr($k,0,7)<$mes || ($soRecentes && time()-strtotime($feed['atualizado']??'1970-01-01')>86400)) continue;
    foreach($feed['itens']??[] as $r){
      if(!isset($ts[$r['ticker']]) || ($r['com']<$hoje && (!$r['pag'] || $r['pag']<$hoje))) continue;
      if($r['com']>=$hoje && !isset($pos[$r['ticker']])) continue;
      $id=pi_prov_id($r);
      if(!isset($out[$id]) || str_starts_with($out[$id]['tipo'],'Provento')) $out[$id]=$r;
    }
  }
  foreach($out as $id=>$r) if(!$r['pag']) foreach($out as $v)
    if($v['pag'] && $v['ticker']===$r['ticker'] && $v['com']===$r['com'] && abs($v['valor']-$r['valor'])<0.0000001) {unset($out[$id]);break;}
  foreach($out as $id=>&$r){
    $r['estimativa']=$r['com']>=$hoje;
    if($r['estimativa']) $q=(int)($pos[$r['ticker']]['qtd']??0);
    else $q=(int)pi_sql("SELECT COALESCE(SUM(CASE tipo WHEN 'C' THEN qtd WHEN 'V' THEN -qtd WHEN 'A' THEN qtd ELSE 0 END),0) FROM ops_validas WHERE portfolio_id='A' AND ticker=? AND data<=?",[$r['ticker'],$r['com']])->fetchColumn();
    if($q<=0){unset($out[$id]);continue;}
    $r['qtd']=$q;$r['bruto']=$q*$r['valor'];
  }
  unset($r);
  uasort($out,fn($a,$b)=>strcmp($a['com']>=$hoje?$a['com']:($a['pag']??'9999'),$b['com']>=$hoje?$b['com']:($b['pag']??'9999')));
  return $out;
}
function pi_prov_vigia(): string {
  $hoje=pi_hoje();$cache=pi_prov_cache();
  // Atualiza no máximo a cada seis horas por página, tenta na próxima hora quando falhar.
  $primeiro=new DateTimeImmutable(substr($hoje,0,7).'-01');$falhas=[];
  for($i=0;$i<4;$i++){
    $mes=$primeiro->modify("+$i months")->format('Y-m');
    foreach([false,true] as $pag){
      $suf=$pag?'/pagamentos':'';$chave=$mes.$suf;
      if(isset($cache[$chave]) && time()-strtotime($cache[$chave]['atualizado'])<21600) continue;
      $html=pi_prov_http(PI_PROV_FONTE.'/'.$mes.$suf);
      $itens=$html===null?null:pi_prov_ler($html,$pag,$mes);
      if($itens===null){$falhas[]=$chave;continue;}
      $cache[$chave]=['atualizado'=>date('c'),'itens'=>$itens];
    }
  }
  foreach(array_keys($cache) as $k) if(substr($k,0,7)<substr($hoje,0,7)) unset($cache[$k]);
  pi_set('proventos_cache',json_encode($cache,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
  pi_set('proventos_falhas',implode(', ',$falhas));
  if(!$falhas) pi_set('proventos_ok_ts',(string)time());
  if(pi_get('email_proventos','1')!=='1' || pi_get('email')==='') return 'proventos: calendário consultado; e-mail desligado';
  $linhas=[];$ids=[];$ts=[];
  foreach(pi_prov_eventos($cache,true) as $id=>$r){
    $stage=[];$dias=(int)(new DateTimeImmutable($hoje))->diff(new DateTimeImmutable($r['com']))->format('%r%a');
    if($dias>=0){$stage[]='novo';if($dias<=3)$stage[]='proximo';if($dias===0)$stage[]='hoje';}
    if($r['pag']===$hoje && $r['com']<$hoje)$stage[]='pagamento';
    // Data-com usa chave independente do pagamento, que pode ser anunciado depois.
    $idCom=hash('sha256',implode('|',[$r['ticker'],$r['com'],number_format($r['valor'],4,'.','')]));
    $key=fn($s)=>'prov_alerta_'.($s==='pagamento'?$id:$idCom).'_'.$s;
    $pendentes=array_filter($stage,fn($s)=>pi_get($key($s))!=='1');
    if(!$pendentes)continue;
    $fase=end($pendentes);
    $atencao=$fase==='pagamento'?'Pagamento previsto para hoje; confira o crédito na corretora. Não é confirmação de recebimento.':($fase==='hoje'?'Data-com hoje: compras após a data-com não dão direito a este provento. Confira as ordens de venda e o comunicado.':'Confira o comunicado da companhia e as datas. A posição pode mudar até a data-com; na data-ex pode haver ajuste técnico na cotação.');
    $linhas[]=$r['ticker'].' — '.$r['nome'].' · '.$r['tipo']."\n".($fase==='pagamento'?'Pagamento previsto':($fase==='hoje'?'Data-com hoje':($fase==='proximo'?'Data-com próxima':'Evento no calendário')))."\nData-com: ".date('d/m/Y',strtotime($r['com'])).' · Pagamento: '.($r['pag']?date('d/m/Y',strtotime($r['pag'])):'a confirmar')."\nPor ação: R$ ".number_format($r['valor'],4,',','.').' · '.($r['estimativa']?'Posição atual':'Posição registrada na data-com').': '.$r['qtd']."\nBruto estimado: ".pi_brl($r['bruto']).($r['tipo']==='JCP'?' (sujeito à retenção de IR)':'')."\nFonte: ".$r['fonte']."\nFique atento: ".$atencao;
    foreach($pendentes as $s)$ids[]=$key($s);
    $ts[]=$r['ticker'];
  }
  $nota=$falhas?'; fonte parcial, veja o calendário':'';
  if(!$linhas)return 'proventos: sem novos alertas'.$nota;
  $titulo='Proventos — '.implode(', ',array_unique($ts)).' · dividendos e JCP';
  $texto=implode("\n\n",$linhas);
  if($falhas)$texto.="\n\nA cobertura da fonte está parcial; confirme os eventos nos comunicados das companhias.";
  $enviou=pi_email($titulo,$texto);
  pi_sql('INSERT INTO envios (criado,titulo,texto,push,email) VALUES (?,?,?,0,?)',[date('c'),$titulo,$texto,(int)$enviou]);
  if($enviou)foreach($ids as $k)pi_set($k,'1');
  return 'proventos: '.($enviou?count($linhas).' evento(s) enviados':'falha no envio; tenta novamente').$nota;
}
