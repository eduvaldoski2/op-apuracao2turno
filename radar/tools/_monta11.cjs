const fs=require('fs');const dir='radar/tools/_f07_1211/';const pass=process.argv[2]||'1';
const arts=fs.readdirSync(dir).filter(f=>f.endsWith('.json')).map(f=>JSON.parse(fs.readFileSync(dir+f,'utf8')));
const ord={};arts.forEach(a=>{(ord[a.o.ed]=ord[a.o.ed]||[]).push(a.id)});
const lead={politica:['pf_relatorios_ministros_master_10','senado_pec_ajuste_fiscal_10_12','tse_diplomacao_lula_alckmin_11','lula_supersalarios_pl_11','ipec_aprovacao_lula_51_11','fonteles_mec_lula_11','bastidores_esplanada_11','lula_ministerios_votos_centrao_09','nikolas_eduardo_carlos_pl_09','centrao_financiamento_empresarial_09','juscelino_stf_julgamento_15_12'],
economia:['senado_taxa_bancos_big_techs_10_12','mercado_fechamento_10_12','gasolina_pis_cofins_decreto_11','senado_streaming_condecine_10','salario_minimo_2027_1744_02','bolsa_familia_10_dezembro_03'],
mundo:['israel_eisenkot_coalizao_19','ucrania_paz_kremlin_09','eua_shutdown_prazo_senado_11','ar_milei_tres_anos_economia_07c','paraguai_ueno_leilao_09','eua_suprema_tps_venezuela_11','europa_orcamento_ue_sanchez_11','peru_censura_chanceler_11','eua_cannabis_thc_lei_11'],
regioes:['rj_taxa_turismo_camara_10','rio_bonito_prefeito_morto_09','mg_cleitinho_maisa_educacao_11','go_mabel_emprestimos_camara_11']};
const velhas=fs.existsSync(dir+'_velhas.txt')?JSON.parse(fs.readFileSync(dir+'_velhas.txt','utf8')):[];
let out='\n/* ===== PASSADA EDITORIAL 2026-12-11 07h (passada '+pass+') ===== */\nEDICAO = {hora:\'07h\', data:\'Sexta, 11 de dezembro de 2026\'};\nAMANHA = [];\n';
arts.forEach(a=>{const o=Object.assign({},a.o);if(a.tipo!=='upd')delete o.upd;out+='_UO('+JSON.stringify(a.id)+', '+JSON.stringify(o)+');\n'});
velhas.forEach(([i,m])=>{out+='if(S['+JSON.stringify(i)+']){S['+JSON.stringify(i)+'].velha=true;S['+JSON.stringify(i)+'].velhaMotivo='+JSON.stringify(m)+';}\n'});
for(const ed of Object.keys(ord)){const l=(lead[ed]||[]).filter(i=>ord[ed].includes(i));const rest=ord[ed].filter(i=>!l.includes(i));
 out+='ORDER.'+ed+' = _top((ORDER.'+ed+'||[]), '+JSON.stringify(l.concat(rest))+');\n';}
out+='HOME_LEAD = "senado_pec_ajuste_fiscal_10_12";\nHOME_ROW = ["pf_relatorios_ministros_master_10","israel_eisenkot_coalizao_19","senado_taxa_bancos_big_techs_10_12"];\n';
const gids=['senado_pec_ajuste_fiscal_10_12','pf_relatorios_ministros_master_10','senado_taxa_bancos_big_techs_10_12','israel_eisenkot_coalizao_19','lula_supersalarios_pl_11','ipec_aprovacao_lula_51_11','fonteles_mec_lula_11','rj_taxa_turismo_camara_10','eua_shutdown_prazo_senado_11','gasolina_pis_cofins_decreto_11','mercado_fechamento_10_12','ar_milei_tres_anos_economia_07c','nikolas_eduardo_carlos_pl_09','mg_cleitinho_maisa_educacao_11','salario_minimo_2027_1744_02','pe_tce_contas_raquel_11','ms_reforma_riedel_alems_11'];
const g=gids.map(i=>arts.find(a=>a.id===i)).filter(Boolean).map(a=>{const f=a.o.fontes[0];const r=a.o.resumo.split(/(?<=\.)\s/)[0];return [a.o.t.length>90?a.o.t.slice(0,87).replace(/\s\S*$/,'')+'…':a.o.t, r.slice(0,230), f[0].replace(/\s*\(.*$/,''), f[1], '', a.id];});
out+='GIRO = '+JSON.stringify(g)+'.concat(GIRO.filter(function(x){return '+JSON.stringify(g.map(x=>x[0]))+'.indexOf(x[0])<0;})).slice(0,20);\n';
const f='radar/_edicao.php';let src=fs.readFileSync(f,'utf8');const tag='\n/* ===== PASSADA EDITORIAL 2026-12-11 07h';const s0=src.indexOf(tag);if(s0>=0)src=src.slice(0,s0);
fs.writeFileSync(f,src+out);console.log('ok',arts.length);
