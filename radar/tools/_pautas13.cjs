const fs=require('fs');const E='2026-12-13-07h';
const p=JSON.parse(fs.readFileSync('radar/tools/pautas.json','utf8'));
const rs=['pol','mundo'].map(n=>JSON.parse(fs.readFileSync('radar/tools/_f07_1213b/_pautas_'+n+'.txt','utf8')));
const up={};rs.forEach(r=>r.pautas.forEach(x=>up[x.id]=x));
up['flavio-senado']=Object.assign(up['flavio-senado'],{fato_novo:true,materia:'michelle_flavio_marinho_13'});
up['seguranca-publica']=Object.assign(up['seguranca-publica'],{fato_novo:true,materia:'stf_reta_final_master_13',ultimo_fato:'Em 13/12 o STF chega à reta final do ano dividido sobre a relatoria do caso Master; Fachin mantém Mendonça (11/12) e Gilmar disse em 12/12 que o caso do chefe da PF cabe ao plenário.'});
up['escala-6x1']=Object.assign(up['escala-6x1'],{fato_novo:true,materia:'dino_6x1'});
up['rio-bonito-prefeito']=Object.assign(up['rio-bonito-prefeito'],{fato_novo:true,materia:'rio_bonito_prefeito_morto_09'});
for(const x of p.pautas.filter(a=>a.aberta)){const u=up[x.id];if(!u){console.log('sem verificação',x.id);continue}
 x.verificada=E;x.ultimo_fato=u.ultimo_fato;x.proximo=u.proximo;x.fato_novo=!!u.fato_novo;if(u.materia&&!x.materias.includes(u.materia))x.materias.unshift(u.materia);}
const v={};rs.forEach(r=>Object.assign(v,r.varredura));
for(const t of p.varredura){
 const k=Object.keys(v).find(k=>t.tema.startsWith(k));
 let a=k?v[k]:null;
 if(t.tema.startsWith('Regiões'))a='RJ: Ruas escolhe chefe da Polícia Penal; revista nas praias sob questionamento do MPF; preso confessa morte do prefeito de Rio Bonito. SP: promotoria cita deputado no caso Cariani. MG: chuva fecha BR-381; Cleitinho define secretários. Sul: Marinha apura demora no alerta do naufrágio. NE/Norte/CO: Santarém tem 2ª morte por fumaça; Recife ganha base da Força Nacional do SUS; chuva bloqueia rodovias em MS.';
 if(!a){console.log('sem achado',t.tema);continue}
 t.feita=E;t.achado=a;}
fs.writeFileSync('radar/tools/pautas.json',JSON.stringify(p,null,2)+'\n');
