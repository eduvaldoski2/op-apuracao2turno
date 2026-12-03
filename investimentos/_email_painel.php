<?php
declare(strict_types=1);
// Preferências independentes: os detalhes por e-mail não alteram o push.
function pi_email_detalhe(): bool { return pi_get('email_detalhe', '1') === '1'; }
function pi_assunto_avisos(string $titulo, string $texto): string {
  preg_match_all('/\b[A-Z][A-Z0-9]{3}\d{1,2}F?\b/', $texto, $m);
  $ts = array_values(array_unique(array_map(fn($t) => rtrim($t, 'F'), $m[0])));
  $tipo = $titulo;
  if (preg_match('/aviso(?:s)? do painel/i', $titulo)) {
    $tipos = [];
    foreach (['provável execução'=>'Possível execução','alvo de venda'=>'Alvo de venda','segundo alvo'=>'Segundo alvo','limite de revisão'=>'Limite de revisão','preço de compra'=>'Preço de compra','prazo planejado'=>'Prazo',' sobe '=>'Oscilação',' cai '=>'Oscilação'] as $p=>$v)
      if (mb_stripos($texto, $p) !== false) $tipos[] = $v;
    $tipo = $tipos ? implode(' / ', array_slice(array_unique($tipos), 0, 2)) : 'Aviso de acompanhamento';
  }
  return $ts ? implode(', ', array_slice($ts, 0, 4)) . (count($ts)>4 ? ' +' . (count($ts)-4) : '') . ' — ' . $tipo : $tipo;
}
function pi_contexto_avisos(string $texto): string {
  $out = [];
  foreach (preg_split('/\R/u', $texto) ?: [] as $linha) {
    if (trim($linha)==='') continue;
    $a = '';
    if (mb_stripos($linha,'Provável execução')!==false) $a='Confirme a execução na corretora antes de atualizar a carteira; tocar o preço não garante execução.';
    elseif (mb_stripos($linha,'Ordem vencida')!==false) $a='Confira a validade na corretora; revise o preço e o prazo antes de renovar.';
    elseif (mb_stripos($linha,'alvo de venda')!==false || mb_stripos($linha,'segundo alvo')!==false) $a='Confira a cotação, a quantidade e a ordem de venda; alvo atingido não garante execução.';
    elseif (mb_stripos($linha,'limite de revisão')!==false || mb_stripos($linha,'prazo planejado')!==false) $a='Reavalie a tese, os fundamentos e o risco; não é uma ordem automática.';
    elseif (mb_stripos($linha,'preço de compra')!==false) $a='Confira o preço na corretora, o caixa livre e a exposição antes de decidir.';
    elseif (preg_match('/\b(sobe|cai)\b/u',$linha)) $a='Verifique se o movimento é do mercado, do setor, da empresa ou de um ajuste por provento.';
    elseif (mb_stripos($linha,'EM TESTE')!==false) $a='Sinal experimental: não usar dinheiro real.';
    elseif (mb_stripos($linha,'OPORTUNIDADE:')!==false) $a='Confira os fundamentos, notícias, cotação e risco antes de decidir.';
    $out[]=$linha . ($a ? "\nFique atento: ".$a : '');
  }
  return implode("\n\n",$out);
}
function pi_email_html(string $titulo, string $texto): string {
  $e=fn($s)=>htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
  $proventos=str_starts_with($titulo,'Proventos');
  $url='https://oficinapolitica.com.br/investimentos/' . ($proventos?'?aba=proventos':'');
  $tag=$proventos?'DIVIDENDOS &amp; JCP':'ALERTAS DA CARTEIRA';
  $cards='';
  foreach (preg_split('/\R{2,}/u', trim($texto)) ?: [] as $bloco) {
    if ($bloco==='') continue;
    $linhas=preg_split('/\R/u',$bloco) ?: [];
    $cor=preg_match('/limite de revisão|falha|data-com hoje/i',$bloco)?'#b45309':'#2563eb';
    $cards.='<tr><td style="padding:0 0 12px"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #dbe3ee;border-left:4px solid '.$cor.';border-radius:9px;background:#fff"><tr><td style="padding:16px;color:#172033;font-size:15px;line-height:1.55;overflow-wrap:anywhere">';
    foreach($linhas as $i=>$linha){
      if(str_starts_with($linha,'Fique atento:')) $cards.='<p style="margin:12px 0 0;padding:10px;background:#f1f5f9;font-size:14px"><strong>Fique atento:</strong> '.$e(substr($linha,strlen('Fique atento:'))).'</p>';
      else $cards.='<div style="margin:0 0 5px;'.($i===0?'font-weight:bold;':'').'">'.$e($linha).'</div>';
    }
    $cards.='</td></tr></table></td></tr>';
  }
  return '<!doctype html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head><body style="margin:0;background:#eef2f7;font-family:Arial,sans-serif"><table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:16px 8px"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px"><tr><td style="background:#132741;color:#fff;padding:24px;border-radius:12px 12px 0 0"><div style="font-size:12px;letter-spacing:1.5px;color:#bfdbfe">MINHAS AÇÕES · '.$tag.'</div><h1 style="font-size:23px;line-height:1.3;margin:12px 0 0">'.$e($titulo).'</h1><div style="font-size:12px;margin-top:10px;color:#dbeafe">'.$e(date('d/m/Y H:i')).' · Brasília</div></td></tr><tr><td style="padding:16px 0 0"><table role="presentation" width="100%" cellspacing="0" cellpadding="0">'.$cards.'</table></td></tr><tr><td style="padding:12px 0;text-align:center"><a href="'.$url.'" style="display:inline-block;padding:14px 22px;background:#174d92;color:white;text-decoration:none;border-radius:8px;font-weight:bold">Abrir meu painel</a></td></tr><tr><td style="font-size:12px;line-height:1.5;color:#526174;padding:12px">Notificação informativa. Cotações podem ter atraso; confirme na corretora e consulte o RI antes de negociar.</td></tr></table></td></tr></table></body></html>';
}
function pi_email_multipart(string $limite,string $texto,string $html): string {
  $part=fn($tipo,$v)=>"--$limite\r\nContent-Type: $tipo; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($v),76,"\r\n");
  return $part('text/plain',$texto).$part('text/html',$html)."--$limite--\r\n";
}
