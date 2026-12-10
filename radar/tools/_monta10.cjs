const fs=require('fs');const dir='radar/tools/_f07_1210/';const pass=process.argv[2]||'1';
const arts=fs.readdirSync(dir).filter(f=>f.endsWith('.json')).map(f=>JSON.parse(fs.readFileSync(dir+f,'utf8')));
const ord={};arts.forEach(a=>{(ord[a.o.ed]=ord[a.o.ed]||[]).push(a.id)});
const lead={politica:['dosimetria_virtual_20','flavio_pgr_acordo_calunia_10','mauro_cid_passaportes_10','lula_ministerios_votos_centrao_09','tse_diplomacao_lula_alckmin_11','pacote_fiscal_lula_pec_04_12','pec_limite_gastos_senado_11','valdemar_eua_pl_07','senado_imprescritiveis_estupro_09','boulos_migracao_pt_01_12','republicanos_motta_emendas_10','cnh_16_anos_comissao_10','tcu_presidente_posse_09','nikolas_eduardo_carlos_pl_09','posse_lula_festival_10'],
economia:['copom_selic_manutencao_09_12','cbs_aliquota_senado_10_5','mercado_fechamento_09_10','inss_calendario_2027_08','cni_emprego_industria_10','nvidia_huang_salario_10'],
mundo:['colombia_espriella_helicoptero_10','israel_eisenkot_governo_06','ucrania_paz_kremlin_09','paraguai_ueno_leilao_09','libano_hezbollah_protestos_08','saxonia_afd_governo_08','fr_lecornu_orcamento_49_3_07c'],
regioes:['sp_chuvas_campinas_desabrigados_10','ms_icms_19_aprovado_10','pa_belem_orcamento_2027_10','rio_bonito_prefeito_morto_09','rj_taxa_turismo_camara_10','mg_almg_teto_gastos_propag_09','torre_energia_mg_seis_mortos_09','co_brb_presidente_cldf_09','pr_rosangela_moro_secretaria_10','pe_alepe_salario_governadora_10','pa_santarem_fumaca_aulas_06']};
const velhas=JSON.parse(fs.readFileSync(dir+'_velhas.txt','utf8'));
let out='\n/* ===== PASSADA EDITORIAL 2026-12-10 07h (passada '+pass+') ===== */\nEDICAO = {hora:\'07h\', data:\'Quinta, 10 de dezembro de 2026\'};\nAMANHA = [];\n';
arts.forEach(a=>{const o=Object.assign({},a.o);if(a.tipo!=='upd')delete o.upd;out+='_UO('+JSON.stringify(a.id)+', '+JSON.stringify(o)+');\n'});
velhas.forEach(([i,m])=>{out+='if(S['+JSON.stringify(i)+']){S['+JSON.stringify(i)+'].velha=true;S['+JSON.stringify(i)+'].velhaMotivo='+JSON.stringify(m)+';}\n'});
for(const ed of Object.keys(ord)){const l=(lead[ed]||[]).filter(i=>ord[ed].includes(i));const rest=ord[ed].filter(i=>!l.includes(i));
 out+='ORDER.'+ed+' = _top((ORDER.'+ed+'||[]), '+JSON.stringify(l.concat(rest))+');\n';}
out+='HOME_LEAD = "dosimetria_virtual_20";\nHOME_ROW = ["pacote_fiscal_lula_pec_04_12","copom_selic_manutencao_09_12","colombia_espriella_helicoptero_10"];\n';
const gids=['dosimetria_virtual_20','copom_selic_manutencao_09_12','cbs_aliquota_senado_10_5','colombia_espriella_helicoptero_10','tse_diplomacao_lula_alckmin_11','co_brb_presidente_cldf_09','mg_almg_teto_gastos_propag_09','saxonia_afd_governo_08','cnh_16_anos_comissao_10','rj_taxa_turismo_camara_10','pr_rosangela_moro_secretaria_10','ucrania_paz_kremlin_09','republicanos_motta_emendas_10','cni_emprego_industria_10'].concat(JSON.parse(process.env.GIRO_EXTRA||'[]'));
const g=gids.map(i=>arts.find(a=>a.id===i)).filter(Boolean).map(a=>{const f=a.o.fontes[0];const r=a.o.resumo.split(/(?<=\.)\s/)[0];return [a.o.t.length>90?a.o.t.slice(0,87).replace(/\s\S*$/,'')+'…':a.o.t, r.slice(0,230), f[0].replace(/\s*\(.*$/,''), f[1], '', a.id];});
out+='GIRO = '+JSON.stringify(g)+'.concat(GIRO.filter(function(x){return '+JSON.stringify(g.map(x=>x[0]))+'.indexOf(x[0])<0;})).slice(0,20);\n';
fs.appendFileSync('radar/_edicao.php',out);console.log('ok',arts.length);
