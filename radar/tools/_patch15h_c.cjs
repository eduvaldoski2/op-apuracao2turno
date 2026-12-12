const fs=require('fs');const NL='\\n\\n';
function patchLine(s,id,fn){ const re=new RegExp('^_UO\\("'+id+'",.*$','m'); const m=s.match(re); if(!m){console.log('NO LINE',id);return s;} return s.replace(m[0], fn(m[0])); }
function rep(l,a,b){ if(!l.includes(a)){console.log('miss:',a.slice(0,50));return l;} return l.replace(a,b); }
const p1='radar/tools/_bloco15h_p1.js', p2='radar/tools/_bloco15h_p2.js';
let s1=fs.readFileSync(p1,'utf8');
s1=patchLine(s1,'pgr_instituto_mendonca_venda_influencia_10',l=>rep(l,'Os investigadores não apontaram evidência de que Mendonça tenha concordado com o esquema.','Os investigadores não apontaram evidência de que Mendonça tenha concordado com o esquema. Em novembro, a PF já não havia encontrado conversas entre Mendonça e Vorcaro no caso Master, segundo o NC News.'));
s1=patchLine(s1,'jeff_machado_juri_11',l=>{
  l=rep(l,'Pela sentença, o réu não poderá recorrer em liberdade.','Pela sentença, o réu não poderá recorrer em liberdade. A pena fixada soma 44 anos, 8 meses e 25 dias de prisão, segundo o Mixvale. Segundo a CNN Brasil, Bruno é o segundo réu condenado pelo caso.');
  l=rep(l,'A Justiça do Rio condenou na sexta-feira (11)','A Justiça do Rio condenou na sexta-feira (11), quase quatro anos após a morte do ator,');
  l=rep(l,'"fontes":[["TUPI FM"','"fontes":[["CNN Brasil","https://www.cnnbrasil.com.br/nacional/sudeste/rj/caso-jeff-machado-segundo-reu-e-condenado-a-mais-de-44-anos-de-prisao/"],["Mixvale","https://www.mixvale.com.br/2026/12/11/juri-condena-produtor-a-44-anos-8-meses-e-25-dias-de-prisao/"],["TUPI FM"');
  return l;});
s1=patchLine(s1,'greve_onibus_bh_mpmg_11',l=>{
  l=rep(l,'A Justiça concedeu liminar que determinava o funcionamento mínimo de 60% da frota de ônibus.','A liminar foi concedida pelo Tribunal Regional do Trabalho de Minas Gerais (TRT-MG) e determinava o funcionamento mínimo de 60% da frota de ônibus.');
  l=rep(l,'A audiência para tratar do caso está marcada','Na manhã de sábado, as estações amanheceram abertas, segundo o G5 Minas. A audiência para tratar do caso está marcada');
  l=rep(l,'"fontes":[["O Tempo"','"fontes":[["Hoje em Dia","https://www.hojeemdia.com.br/minas/liminar-do-trt-determina-funcionamento-minimo-de-60-dos-onibus-durante-greve-em-bh-1.1144373"],["Em.com.br","https://www.em.com.br/gerais/2026/12/7553481-greve-em-bh-liminar-determina-funcionamento-minimo-de-60-dos-onibus.html"],["G5 Minas","https://g5minas.com/estacoes-amanhecem-abertas-em-bh-apos-justica-determinar-circulacao-de-60-dos-onibus-durante-greve-anuncio-opcoes-do-anuncio-saiba-mais/"],["O Tempo"');
  return l;});
fs.writeFileSync(p1,s1);
let s2=fs.readFileSync(p2,'utf8');
s2=patchLine(s2,'sp_orcamento_alesp_2027_12',l=>{
  l=rep(l,'O governo de São Paulo enviou à Assembleia Legislativa um orçamento de R$ 411,2 bilhões para 2027, alta de 7,56% sobre os R$ 382,3 bilhões deste ano.','O governo de São Paulo enviou à Assembleia Legislativa, em outubro, um orçamento de R$ 411,2 bilhões para 2027, alta de 7,56% sobre os R$ 382,3 bilhões deste ano.');
  l=rep(l,'"fontes":[["NC News","https://ncnews.com.br/2026/12/12/orcamento-recorde/"],["NC News (Tarcísio e Sabesp)","https://ncnews.com.br/2026/12/12/tarcisio-pede-desculpas/"]]','"fontes":[["NC News","https://ncnews.com.br/2026/12/12/orcamento-recorde/"],["Alesp (proposta enviada)","https://www.al.sp.gov.br/noticia/?07%2F10%2F2026%2Fproposta-de-lei-orcamentaria-anual-para-2027-chega-a-alesp-com-receita-recorde-de-r--411-bilhoes="],["ABC Agora","https://abcagora.com.br/2026/10/01/orcamento-sao-paulo-2027-411-bilhoes/"]]');
  return l;});
s2=patchLine(s2,'pa_secretaria_economia_pge_12',l=>rep(l,'"fontes":[["Portal O Fato (anúncio do secretariado)"','"fontes":[["DOL","https://dol.com.br/noticias/politica/970565/celia-carvalho-e-anunciada-como-secretaria-de-economia-do-para"],["Diário do Pará","https://diariodopara.com.br/para/daniel-santos-anuncia-quem-vai-comandar-a-nova-secretaria-de-economia-do-para/"],["Portal O Fato (anúncio do secretariado)"'));
fs.writeFileSync(p2,s2);
let src=fs.readFileSync('radar/_edicao.php','utf8');const tag='\n/* ===== PASSADA EDITORIAL 2026-12-12 15h';const i=src.indexOf(tag);if(i>=0)src=src.slice(0,i);
fs.writeFileSync('radar/_edicao.php',src.replace(/\s*$/,'\n')+fs.readFileSync(p1,'utf8')+fs.readFileSync(p2,'utf8'));
console.log('ok');
