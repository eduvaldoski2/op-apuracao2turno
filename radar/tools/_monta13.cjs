// Monta o bloco da edição das 07h de 13/12 a partir de radar/tools/_f07_1213/*.json (idempotente).
const fs=require('fs');const dir='radar/tools/_f07_1213/';
const by={};[dir,'radar/tools/_f07_1213b/'].forEach(d=>fs.readdirSync(d).filter(f=>f.endsWith('.json')).forEach(f=>{const a=JSON.parse(fs.readFileSync(d+f,'utf8'));by[a.id]=a}));
const arts=Object.values(by);
const lead={politica:['dino_6x1','lula_diplomado_11','lula_coalizao_alvorada_13','stf_reta_final_master_13','congresso_ultima_semana_13','michelle_flavio_marinho_13','maioridade','sarney_internado_12'],
economia:['semana_orcamento_copom_13','portaria_5x2_compensacao_folgas_12','oab_emenda_beneficios_inss_13','escala_5x2_acordos_setores_13','inadimplencia_pequenos_negocios_13','exportacoes_asia_europa_13','consumo_frango_recorde_13'],
mundo:['servia_explosao_fabrica_12','israel_eisenkot_coalizao_19','eua_china_jantar_g20_13','ucrania_russia_ondas_drones_13','alemanha_protestos_ultradireita_13','eua_shutdown_prazo_senado_11','italia_protesto_roma_custo_vida_13','malasia_sarawak_eleicao_13'],
regioes:['sul_naufragio_pesqueiro_tramandai_12','rj_praias_revista_12','pa_santarem_fumaca_aulas_06','sp_cariani_deputado_inquerito_13','mg_cleitinho_primeiro_escalao_13','rio_bonito_prefeito_morto_09']};
const velhas=fs.existsSync(dir+'_velhas.txt')?JSON.parse(fs.readFileSync(dir+'_velhas.txt','utf8')):[];
let out='\n/* ===== PASSADA EDITORIAL 2026-12-13 07h ===== */\nEDICAO = {hora:\'07h\', data:\'Domingo, 13 de dezembro de 2026\'};\nAMANHA = [];\n';
arts.forEach(a=>{const o=Object.assign({},a.o);if(a.tipo!=='upd')delete o.upd;out+='_UO('+JSON.stringify(a.id)+', '+JSON.stringify(o)+');\n'});
velhas.forEach(([i,m])=>{out+='if(S['+JSON.stringify(i)+']){S['+JSON.stringify(i)+'].velha=true;S['+JSON.stringify(i)+'].velhaMotivo='+JSON.stringify(m)+';}\n'});
const ord={};arts.filter(a=>!a.o.ampliada).forEach(a=>{(ord[a.o.ed]=ord[a.o.ed]||[]).push(a.id)});
for(const ed of Object.keys(ord)){const l=(lead[ed]||[]).filter(i=>ord[ed].includes(i));const rest=ord[ed].filter(i=>!l.includes(i));
 out+='ORDER.'+ed+' = _top((ORDER.'+ed+'||[]), '+JSON.stringify(l.concat(rest))+');\n';}
out+='HOME_LEAD = "dino_6x1";\nHOME_ROW = ["lula_diplomado_11","sul_naufragio_pesqueiro_tramandai_12"];\n';
const gids=['dino_6x1','lula_diplomado_11','sul_naufragio_pesqueiro_tramandai_12','servia_explosao_fabrica_12','sarney_internado_12','israel_eisenkot_coalizao_19','michelle_flavio_marinho_13','semana_orcamento_copom_13','stf_reta_final_master_13','eua_china_jantar_g20_13','ucrania_russia_ondas_drones_13','pa_santarem_fumaca_aulas_06','oab_emenda_beneficios_inss_13','congresso_ultima_semana_13','alemanha_protestos_ultradireita_13','rj_praias_revista_12','sp_cariani_deputado_inquerito_13','mg_cleitinho_primeiro_escalao_13'];
const g=gids.map(i=>by[i]).filter(Boolean).map(a=>{const f=a.o.fontes[0];const r=a.o.resumo.split(/(?<=\.)\s/)[0];return [a.o.t.length>90?a.o.t.slice(0,87).replace(/\s\S*$/,'')+'…':a.o.t, r.slice(0,230), f[0].replace(/\s*\(.*$/,''), f[1], '', a.id];});
out+='GIRO = '+JSON.stringify(g)+'.concat(GIRO.filter(function(x){return '+JSON.stringify(g.map(x=>x[0]))+'.indexOf(x[0])<0;})).slice(0,20);\n';
const f='radar/_edicao.php';let src=fs.readFileSync(f,'utf8');const tag='\n/* ===== PASSADA EDITORIAL 2026-12-13 07h';const s0=src.indexOf(tag);if(s0>=0)src=src.slice(0,s0);
if(!src.endsWith('\n'))src+='\n';fs.writeFileSync(f,src+out);console.log('ok',arts.length);
