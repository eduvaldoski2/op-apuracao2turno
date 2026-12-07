const fs=require('fs');const dir='radar/tools/_f07_1207/';
const arts=fs.readdirSync(dir).filter(f=>f.endsWith('.json')).map(f=>JSON.parse(fs.readFileSync(dir+f,'utf8')));
const ord={};arts.forEach(a=>{(ord[a.o.ed]=ord[a.o.ed]||[]).push(a.id)});
const lead={politica:['dosimetria_virtual_20','lula_mercosul_milei_06','lula_bets_proibicao_07','lula_ministros_semana_07','pacote_fiscal_lula_pec_04_12','congresso_agenda_semana_07','gilmar_regimento_master_07'],
economia:['trump_fed_corte_gigantesco_07','dolar_bolsa_semana_06','ajuste_fiscal_pec_contas_07','ibge_pobreza_2025_04'],
mundo:['israel_eisenkot_governo_06','gaza_sabih_hamas_06','f16_ormuz_05','ucrania_paz_europa_07'],
regioes:['rj_upa_greve_medicos_07','to_palmas_impeachment_08_07','al_dantas_renuncia_tce_07','sp_natal_inquerito_mp_07']};
let out='\n/* ===== PASSADA EDITORIAL 2026-12-07 07h (passada 1) ===== */\nEDICAO = {hora:\'07h\', data:\'Segunda, 07 de dezembro de 2026\'};\nAMANHA = [];\n';
arts.forEach(a=>{out+='_UO('+JSON.stringify(a.id)+', '+JSON.stringify(a.o)+');\n'});
for(const ed of Object.keys(ord)){const l=(lead[ed]||[]).filter(i=>ord[ed].includes(i));const rest=ord[ed].filter(i=>!l.includes(i));
 out+='ORDER.'+ed+' = _top(ORDER.'+ed+'.filter(function(i){return true;}), '+JSON.stringify(l.concat(rest))+');\n';}
out+='HOME_LEAD = "dosimetria_virtual_20";\nHOME_ROW = ["israel_eisenkot_governo_06","lula_mercosul_milei_06","trump_fed_corte_gigantesco_07"];\n';
const g=['dosimetria_virtual_20','israel_eisenkot_governo_06','trump_fed_corte_gigantesco_07','lula_bets_proibicao_07','ajuste_fiscal_pec_contas_07','gilmar_regimento_master_07','houthis_drone_arabia_07','rj_upa_greve_medicos_07','to_palmas_impeachment_08_07'].map(i=>arts.find(a=>a.id===i)).map(a=>{const f=a.o.fontes[0];const r=a.o.resumo.split(/(?<=\.)\s/)[0];return [a.o.t.length>90?a.o.t.slice(0,87).replace(/\s\S*$/,'')+'…':a.o.t, r.slice(0,230), f[0].replace(/\s*\(.*$/,''), f[1], '', a.id];});
out+='GIRO = '+JSON.stringify(g)+'.concat(GIRO.filter(function(x){return '+JSON.stringify(g.map(x=>x[0]))+'.indexOf(x[0])<0;})).slice(0,20);\n';
fs.appendFileSync('radar/_edicao.php',out);console.log('ok',arts.length);
