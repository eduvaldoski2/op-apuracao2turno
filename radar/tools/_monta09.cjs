const fs=require('fs');const dir='radar/tools/_f07_1209/';
const arts=fs.readdirSync(dir).filter(f=>f.endsWith('.json')).map(f=>JSON.parse(fs.readFileSync(dir+f,'utf8')));
const ord={};arts.forEach(a=>{(ord[a.o.ed]=ord[a.o.ed]||[]).push(a.id)});
const lead={politica:['pr_alep_reforma_moro_1turno_09'].slice(1).concat(['orcamento_2027_emendas_30','trabuco_fazenda_26','itamaraty_pm_esplanada_08','enel_rio_concessao_2056_09','senado_quarentena_agencias_29','eua_waltz_porta_voz_06'],['pacote_fiscal_lula_pec_04_12','orcamento_2027_emendas_30','maioridade_plenario_adiado_09','lula_ministerios_votos_centrao_09','oposicao_pacote_fiscal_marinho_09','bastidor_pl_flavio_lealdade_07','meta_tse_dados_flavio_08','master_um_ano_contrato_moraes_09','boulos_migracao_pt_01_12']),
economia:['super_quarta_copom_fed_08','mercado_fechamento_08_11h','dinheiro_esquecido_bc_09','receita_perfumes_lattafa_09'],
mundo:['eua_senado_acordo_nuclear_saudita_09','houthis_riad_kingdom_centre_09','mundo_declaracao_regras_guerra_09','libano_hezbollah_protestos_08','israel_eisenkot_governo_06','ucrania_paz_kremlin_09','saxonia_afd_governo_08','paraguai_ueno_leilao_09','eua_trump_shutdown_08','uk_redes_menores_08','siria_dois_anos_assad_09'],
regioes:['mg_almg_teto_gastos_propag_09','rj_upas_plantao_greve_09','pr_alep_reforma_moro_1turno_09','sul_rs_santa_cruz_feminicidio_preso_09','drumond_bicheiro_barra_08','rj_extra_fim_09','co_brb_presidente_cldf_09']};
let out='\n/* ===== PASSADA EDITORIAL 2026-12-09 07h (passada 1) ===== */\nEDICAO = {hora:\'07h\', data:\'Quarta, 09 de dezembro de 2026\'};\nAMANHA = [];\n';
arts.forEach(a=>{out+='_UO('+JSON.stringify(a.id)+', '+JSON.stringify(a.o)+');\n'});
for(const ed of Object.keys(ord)){const l=(lead[ed]||[]).filter(i=>ord[ed].includes(i));const rest=ord[ed].filter(i=>!l.includes(i));
 out+='ORDER.'+ed+' = _top(ORDER.'+ed+'.filter(function(i){return true;}), '+JSON.stringify(l.concat(rest))+');\n';}
out+='HOME_LEAD = "orcamento_2027_emendas_30";\nHOME_ROW = ["super_quarta_copom_fed_08","libano_hezbollah_protestos_08","trabuco_fazenda_26"];\n';
const g=['pacote_fiscal_lula_pec_04_12','orcamento_2027_emendas_30','maioridade_plenario_adiado_09','lula_ministerios_votos_centrao_09','oposicao_pacote_fiscal_marinho_09','master_um_ano_contrato_moraes_09','libano_hezbollah_protestos_08','ucrania_paz_kremlin_09','siria_dois_anos_assad_09','paraguai_ueno_leilao_09','dinheiro_esquecido_bc_09','receita_perfumes_lattafa_09'].map(i=>arts.find(a=>a.id===i)).map(a=>{const f=a.o.fontes[0];const r=a.o.resumo.split(/(?<=\.)\s/)[0];return [a.o.t.length>90?a.o.t.slice(0,87).replace(/\s\S*$/,'')+'…':a.o.t, r.slice(0,230), f[0].replace(/\s*\(.*$/,''), f[1], '', a.id];});
out+='GIRO = '+JSON.stringify(g)+'.concat(GIRO.filter(function(x){return '+JSON.stringify(g.map(x=>x[0]))+'.indexOf(x[0])<0;})).slice(0,20);\n';
fs.appendFileSync('radar/_edicao.php',out);console.log('ok',arts.length);
