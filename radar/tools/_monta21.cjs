// Monta o bloco da edição das 07h de 21/12 a partir de radar/tools/_f07_1221/*.json (idempotente).
const fs=require('fs');const dir='radar/tools/_f07_1221/';
const arts=fs.readdirSync(dir).filter(f=>f.endsWith('.json')).map(f=>JSON.parse(fs.readFileSync(dir+f,'utf8')));
const by={};arts.forEach(a=>by[a.id]=a);
const lead={politica:['ministerio_lula4_17','stf_emendas_impositivas_julgamento_21','posse_lula_roger_waters_05','tse_onibus_salvador_flavio_21','fachin_plantao_recesso_stf_21','indulto_natal_lula_21','lula_ministerios_votos_centrao_09','audo_faleiro_itamaraty_18','stf_dosimetria_conclusao_15'],
economia:['reforma_cbs_bug_14','lula_trabuco_torneiro_banqueiro_21','brb_caixa_celina_fazenda_nega_26','marinho_resistencia_jornada_16','salario_minimo_2027_1744_02','orcamento_2027_receita_15_1_bi_14','natal_compras_ultima_semana_21','cnj_precatorios_suspensao_19'],
mundo:['cuba_trump_ameacas_20','israel_eisenkot_trump_22_20','libano_hezbollah_protestos_08','ponte_crimeia_18_20','venezuela_tsj_figuera_21','eua_relatorio_fraude_midterms_21','eua_senado_chips_nvidia_21','papa_angelus_tregua_cuba_21','franca_israel_libano_barrot_21','china_mers_urumqi_21'],
regioes:['rj_temporal_estragos_20','mg_juiz_de_fora_desabamentos_21','aracaju_prefeita_carro_tiros_21','rj_ruas_secretariado_21','sc_greve_onibus_florianopolis_21','sp_alto_tiete_chuvas_20','ms_socorro_uniao_18','ne_manchas_oleo_paraiba_pe_18','bh_temporal_via_expressa_21','rs_calor_temporais_natal_21','ro_tce_seduc_compras_21']};
const velhas={posse_lula_festival_10:'superada por posse_lula_roger_waters_05',itamaraty_faleiro_20:'superada por audo_faleiro_itamaraty_18',toffoli_cbs_cronograma_17:'superada por reforma_cbs_bug_14'};
let out='\n/* ===== PASSADA EDITORIAL 2026-12-21 07h ===== */\nEDICAO = {hora:\'07h\', data:\'Segunda, 21 de dezembro de 2026\'};\nAMANHA = [];\n';
arts.forEach(a=>{const o=Object.assign({},a.o);if(a.tipo!=='upd'||o.ampliada===true)delete o.upd;out+='_UO('+JSON.stringify(a.id)+', '+JSON.stringify(o)+');\n'});
for(const [i,m] of Object.entries(velhas)) out+='if(S['+JSON.stringify(i)+']){S['+JSON.stringify(i)+'].velha=true;S['+JSON.stringify(i)+'].velhaMotivo='+JSON.stringify(m)+';}\n';
const ord={};arts.forEach(a=>{(ord[a.o.ed]=ord[a.o.ed]||[]).push(a.id)});
for(const ed of Object.keys(ord)){const l=(lead[ed]||[]).filter(i=>ord[ed].includes(i));const rest=ord[ed].filter(i=>!l.includes(i));
 out+='ORDER.'+ed+' = _top((ORDER.'+ed+'||[]), '+JSON.stringify(l.concat(rest))+');\n';}
out+='HOME_LEAD = "ministerio_lula4_17";\nHOME_ROW = ["reforma_cbs_bug_14","cuba_trump_ameacas_20"];\n';
const gids=['ministerio_lula4_17','indulto_natal_lula_21','mg_juiz_de_fora_desabamentos_21','aracaju_prefeita_carro_tiros_21','libano_hezbollah_protestos_08','venezuela_tsj_figuera_21','brb_caixa_celina_fazenda_nega_26','reforma_cbs_bug_14','stf_emendas_impositivas_julgamento_21','cuba_trump_ameacas_20','tse_onibus_salvador_flavio_21','fachin_plantao_recesso_stf_21','israel_eisenkot_trump_22_20','lula_trabuco_torneiro_banqueiro_21','eua_senado_chips_nvidia_21','rj_temporal_estragos_20','papa_angelus_tregua_cuba_21','ms_socorro_uniao_18','natal_compras_ultima_semana_21','bh_temporal_via_expressa_21','china_mers_urumqi_21','franca_israel_libano_barrot_21'];
const g=gids.map(i=>by[i]).filter(Boolean).map(a=>{const f=a.o.fontes[0];const r=a.o.resumo.split(/(?<=\.)\s+(?=[A-ZÀ-Ú])/)[0];const t=a.o.t.length>90?a.o.t.slice(0,87).replace(/\s\S*$/,'')+'…':a.o.t;return [t,r,f[0].replace(/\s*\(.*$/,''),f[1],a.o.sub,a.id]});
out+='GIRO = '+JSON.stringify(g)+'.concat(GIRO.filter(function(x){return '+JSON.stringify(g.map(x=>x[0]))+'.indexOf(x[0])<0;})).slice(0,20);\n';
const f='radar/_edicao.php';let src=fs.readFileSync(f,'utf8');
const tag='\n/* ===== PASSADA EDITORIAL 2026-12-21 07h';const s0=src.indexOf(tag);
if(s0>=0){const s1=src.indexOf('/* ===== FIM DOS DADOS 21/12 07h ===== */\n',s0);src=src.slice(0,s0)+'\n'+src.slice(s1+'/* ===== FIM DOS DADOS 21/12 07h ===== */\n'.length);}
const block=out+'/* ===== FIM DOS DADOS 21/12 07h ===== */\n';
if(!src.endsWith('\n'))src+='\n';fs.writeFileSync(f,src+block);console.log('ok',arts.length);
