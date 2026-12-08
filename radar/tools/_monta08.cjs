const fs=require('fs');const dir='radar/tools/_f07_1208/';
const arts=fs.readdirSync(dir).filter(f=>f.endsWith('.json')).map(f=>JSON.parse(fs.readFileSync(dir+f,'utf8')));
const ord={};arts.forEach(a=>{(ord[a.o.ed]=ord[a.o.ed]||[]).push(a.id)});
const lead={politica:['dosimetria_virtual_20','ministro_justica_camara_pf_master_08b','bastidor_pl_flavio_lealdade_07','esforco_concentrado_06','nikolas_unfollow_bolsonaros_05','valdemar_eua_pl_07','deolane_mendonca_domiciliar_08','orcamento_2027_emendas_30','rj_stf_segundo_turno_governo_06','senado_bancos_peps_07'],
economia:['pacote_fiscal_emendas_03_12','trabuco_fazenda_26','dolar_bolsa_semana_06','lci_lca_iof_reacao_08'],
mundo:['israel_eisenkot_governo_06','bollore_tapa_tribunal_08b','libano_hezbollah_protestos_08','uk_redes_menores_08','eua_trump_shutdown_08','ucrania_paz_europa_07'],
regioes:['al_dantas_renuncia_tce_07','queimadas_norte_governo_05','df_brb_bloqueio_ampliado_08','sp_nunes_sucessor_tarcisio_08']};
let out='\n/* ===== PASSADA EDITORIAL 2026-12-08 07h (passada 1) ===== */\nEDICAO = {hora:\'07h\', data:\'Terça, 08 de dezembro de 2026\'};\nAMANHA = [];\n';
arts.forEach(a=>{out+='_UO('+JSON.stringify(a.id)+', '+JSON.stringify(a.o)+');\n'});
for(const ed of Object.keys(ord)){const l=(lead[ed]||[]).filter(i=>ord[ed].includes(i));const rest=ord[ed].filter(i=>!l.includes(i));
 out+='ORDER.'+ed+' = _top(ORDER.'+ed+'.filter(function(i){return true;}), '+JSON.stringify(l.concat(rest))+');\n';}
out+='HOME_LEAD = "pacote_fiscal_emendas_03_12";\nHOME_ROW = ["libano_hezbollah_protestos_08","ozonio_buraco_fecha_08","dosimetria_virtual_20"];\n';
const g=['pacote_fiscal_emendas_03_12','libano_hezbollah_protestos_08','uk_redes_menores_08','dosimetria_virtual_20','deolane_mendonca_domiciliar_08','ministro_justica_camara_pf_master_08b','lci_lca_iof_reacao_08','eua_trump_shutdown_08','al_dantas_renuncia_tce_07','df_brb_bloqueio_ampliado_08'].map(i=>arts.find(a=>a.id===i)).map(a=>{const f=a.o.fontes[0];const r=a.o.resumo.split(/(?<=\.)\s/)[0];return [a.o.t.length>90?a.o.t.slice(0,87).replace(/\s\S*$/,'')+'…':a.o.t, r.slice(0,230), f[0].replace(/\s*\(.*$/,''), f[1], '', a.id];});
out+='GIRO = '+JSON.stringify(g)+'.concat(GIRO.filter(function(x){return '+JSON.stringify(g.map(x=>x[0]))+'.indexOf(x[0])<0;})).slice(0,20);\n';
fs.appendFileSync('radar/_edicao.php',out);console.log('ok',arts.length);
