// Monta o bloco da edição das 07h de 17/12 a partir de radar/tools/_f07_1217/*.json (idempotente).
const fs=require('fs');const dir='radar/tools/_f07_1217/';
const by={};fs.readdirSync(dir).filter(f=>f.endsWith('.json')).forEach(f=>{const a=JSON.parse(fs.readFileSync(dir+f,'utf8'));by[a.id]=a});
const arts=Object.values(by);
const lead={politica:['dallagnol_diplomacao_dino_16','senado_quarentena_agencias_29','pt_apoio_alcolumbre_senado_17','ldo_2027_sessao_quinta_15','pec_fim_reeleicao_senado_16','dino_devolve_moraes_master_17','bolsonaro_pede_reducao_pena_17','bigtechs_camara_aprovado_04_12','estatuto_aprendiz_sancao_17'],
economia:['marinho_5x2_mediacao_vale_16','orcamento_2027_cortes_17_9_16','agenda_economica_sexta_11','ibov_dolar_16','camex_imposto_petroleo_60dias_17','juros_bce_inglaterra_17'],
mundo:['argentina_paso_suspensao_17','ucrania_zelensky_bruxelas_17','paraguai_ueno_15','eua_epstein_veto_17','israel_onu_siria_capacetes_17','venezuela_indultos_delcy_11'],
regioes:['rj_alerj_reajuste_governador_16','sp_temporal_16','al_marina_jhc_tse_diplomacao_17','mg_tarifa_zero_metropolitano_17','df_brb_celina_suspende_stf_17','rj_temporal_estado_17','pr_diplomacao_moro_17','mg_temporal_bh_17']};
const velhasF=dir+'_velhas.txt';const extras=fs.existsSync(velhasF)?JSON.parse(fs.readFileSync(velhasF,'utf8')):[];
let out='\n/* ===== PASSADA EDITORIAL 2026-12-17 07h ===== */\nEDICAO = {hora:\'07h\', data:\'Quinta, 17 de dezembro de 2026\'};\nAMANHA = [];\n';
arts.forEach(a=>{const o=Object.assign({},a.o);if(a.tipo!=='upd'||o.ampliada)delete o.upd;out+='_UO('+JSON.stringify(a.id)+', '+JSON.stringify(o)+');\n'});
extras.forEach(([i,m])=>{out+='if(S['+JSON.stringify(i)+']){S['+JSON.stringify(i)+'].velha=true;S['+JSON.stringify(i)+'].velhaMotivo='+JSON.stringify(m)+';}\n'});
const ord={};arts.forEach(a=>{(ord[a.o.ed]=ord[a.o.ed]||[]).push(a.id)});
for(const ed of Object.keys(ord)){const l=(lead[ed]||[]).filter(i=>ord[ed].includes(i));const rest=ord[ed].filter(i=>!l.includes(i));
 out+='ORDER.'+ed+' = _top((ORDER.'+ed+'||[]), '+JSON.stringify(l.concat(rest))+');\n';}
out+='HOME_LEAD = "dallagnol_diplomacao_dino_16";\nHOME_ROW = ["argentina_paso_suspensao_17","marinho_5x2_mediacao_vale_16"];\n';
const gids=['dallagnol_diplomacao_dino_16','pt_apoio_alcolumbre_senado_17','argentina_paso_suspensao_17','senado_quarentena_agencias_29','marinho_5x2_mediacao_vale_16','ldo_2027_sessao_quinta_15','agenda_economica_sexta_11','dino_devolve_moraes_master_17','ucrania_zelensky_bruxelas_17','bolsonaro_pede_reducao_pena_17','eua_epstein_veto_17','al_marina_jhc_tse_diplomacao_17','juros_bce_inglaterra_17','sp_temporal_16','df_brb_celina_suspende_stf_17','israel_onu_siria_capacetes_17'];
const g=gids.map(i=>by[i]).filter(Boolean).map(a=>{const f=a.o.fontes[0];const r=a.o.resumo.split(/(?<=\.)\s+(?=[A-ZÀ-Ú])/)[0];const t=a.o.t.length>90?a.o.t.slice(0,87).replace(/\s\S*$/,'')+'…':a.o.t;return [t,r,f[0].replace(/\s*\(.*$/,''),f[1],a.o.sub,a.id]});
out+='GIRO = '+JSON.stringify(g)+'.concat(GIRO.filter(function(x){return '+JSON.stringify(g.map(x=>x[0]))+'.indexOf(x[0])<0;})).slice(0,20);\n';
const f='radar/_edicao.php';let src=fs.readFileSync(f,'utf8');const tag='\n/* ===== PASSADA EDITORIAL 2026-12-17 07h';const s0=src.indexOf(tag);
if(s0>=0)src=src.slice(0,s0);if(!src.endsWith('\n'))src+='\n';fs.writeFileSync(f,src+out+'/* ===== FIM DOS DADOS 17/12 07h ===== */\n');console.log('ok',arts.length);
