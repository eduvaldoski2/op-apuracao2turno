// Monta o bloco da edição das 07h de 16/12 a partir de radar/tools/_f07_1216/*.json (idempotente).
const fs=require('fs');const dir='radar/tools/_f07_1216/';
const by={};[dir,'radar/tools/_f07_1216b/'].forEach(dd=>fs.readdirSync(dd).filter(f=>f.endsWith('.json')).forEach(f=>{const a=JSON.parse(fs.readFileSync(dd+f,'utf8'));by[a.id]=a}));
const arts=Object.values(by);
const lead={politica:['dino_6x1','stf_dosimetria_conclusao_15','lula_g20_19','senado_quarentena_agencias_29','pec_fim_reeleicao_senado_16','vorcaro_ibaneis_propina_19','uczai_mendonca_stf_16','fachin_hospital_16','esplanada_nomes_03_12','lobista_lulinha_viagem_16','raoni_morte_14'],
economia:['escala_5x2_acordos_setores_13','orcamento_2027_cortes_17_9_16','camara_desenrola3_mp_16','senado_reciprocidade_sancao_16','dolar_semana_05','agenda_economica_sexta_11'],
mundo:['eua_cuba_exilio_invasao_13','zelensky_renuncia_guerra_16','ucrania_russia_troca_prisioneiros_15','eua_china_jantar_g20_13','canada_mexico_trilateral_19','venezuela_indultos_delcy_11','paraguai_ueno_15'],
regioes:['rj_stf_adpf_1362_governador_15','greve_onibus_bh_14','sp_temporal_capital_duas_mortes_16','sp_cavalli_secretario_saude_16','pa_daniel_santos_diplomacao_16','pb_mpox_83_casos_16']};
const extras=fs.existsSync(dir+'_velhas.txt')?JSON.parse(fs.readFileSync(dir+'_velhas.txt','utf8')):[];
let out='\n/* ===== PASSADA EDITORIAL 2026-12-16 07h ===== */\nEDICAO = {hora:\'07h\', data:\'Quarta, 16 de dezembro de 2026\'};\nAMANHA = [];\n';
arts.forEach(a=>{const o=Object.assign({},a.o);if(a.tipo!=='upd'||o.ampliada)delete o.upd;if(a.tipo==='upd'&&!o.ampliada)o.ampliada=false;out+='_UO('+JSON.stringify(a.id)+', '+JSON.stringify(o)+');\n'});
extras.forEach(([i,m])=>{out+='if(S['+JSON.stringify(i)+']){S['+JSON.stringify(i)+'].velha=true;S['+JSON.stringify(i)+'].velhaMotivo='+JSON.stringify(m)+';}\n'});
const ord={};arts.filter(a=>!a.o.ampliada).forEach(a=>{(ord[a.o.ed]=ord[a.o.ed]||[]).push(a.id)});
for(const ed of Object.keys(ord)){const l=(lead[ed]||[]).filter(i=>ord[ed].includes(i));const rest=ord[ed].filter(i=>!l.includes(i));
 out+='ORDER.'+ed+' = _top((ORDER.'+ed+'||[]), '+JSON.stringify(l.concat(rest))+');\n';}
out+='HOME_LEAD = "dino_6x1";\nHOME_ROW = ["stf_dosimetria_conclusao_15","lula_g20_19"];\n';
const gids=['dino_6x1','stf_dosimetria_conclusao_15','lula_g20_19','senado_quarentena_agencias_29','zelensky_renuncia_guerra_16','orcamento_2027_cortes_17_9_16','camara_desenrola3_mp_16','pec_fim_reeleicao_senado_16','uczai_mendonca_stf_16','eua_cuba_exilio_invasao_13','rj_stf_adpf_1362_governador_15','dolar_semana_05','fachin_hospital_16','mpox_brasil_2026_09','rr_sefaz_secretario_pf_16','sp_temporal_capital_duas_mortes_16','senado_reciprocidade_sancao_16','mpox_brasil_2026_09','esplanada_nomes_03_12'];
const g=gids.map(i=>by[i]).filter(Boolean).map(a=>{const f=a.o.fontes[0];const r=a.o.resumo.split(/(?<=\.)\s+(?=[A-ZÀ-Ú])/)[0];const t=a.o.t.length>90?a.o.t.slice(0,87).replace(/\s\S*$/,'')+'…':a.o.t;return [t,r,f[0].replace(/\s*\(.*$/,''),f[1],a.o.sub,a.id]});
out+='GIRO = '+JSON.stringify(g)+'.concat(GIRO.filter(function(x){return '+JSON.stringify(g.map(x=>x[0]))+'.indexOf(x[0])<0;})).slice(0,20);\n';
const f='radar/_edicao.php';let src=fs.readFileSync(f,'utf8');const tag='\n/* ===== PASSADA EDITORIAL 2026-12-16 07h';const s0=src.indexOf(tag);
if(s0>=0)src=src.slice(0,s0);if(!src.endsWith('\n'))src+='\n';fs.writeFileSync(f,src+out+'/* ===== FIM DOS DADOS 16/12 07h ===== */\n');console.log('ok',arts.length);
