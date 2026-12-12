const fs=require('fs');const dir='radar/tools/_f07_1212/';const pass=process.argv[2]||'1';
const arts=fs.readdirSync(dir).filter(f=>f.endsWith('.json')).map(f=>JSON.parse(fs.readFileSync(dir+f,'utf8')));
const ord={};arts.forEach(a=>{(ord[a.o.ed]=ord[a.o.ed]||[]).push(a.id)});
const lead={politica:['pec_ajuste_camara_2turno_11','lula_kassab_cidades_12','pgr_instituto_mendonca_venda_influencia_10','dino_6x1','centrao_financiamento_empresarial_09','lula_live_ministros_12','fachin_imagem_stf_tapete_12','moraes_grupo_mendonca_relatoria_11','stf_augusto_lima_mendonca_11','stf_doacoes_empresas_psol_12','bastidor_pt_articulacao_12','flavio_valdemar_eua_reuniao_11','janja_caravanas_posse_2027','pf_jogo_oculto_armas_rj_12','tse_linda_brasil_sergipe_12','bastidor_minerais_pp_pt_12'],
economia:['aneel_tarifa_hora_certa_12','mercado_fechamento_11_12','ibc_br_outubro_12','portaria_5x2_compensacao_folgas_12','salario_minimo_2027_1744_02','trabuco_fazenda_26','bets_bloqueio_126_mil_11','luz_para_todos_contratos_12'],
mundo:['ucrania_paz_kremlin_09','eua_milwaukee_mesquita_ataque_12','israel_eisenkot_coalizao_19','eua_shutdown_prazo_senado_11','vaticano_papa_abusos_denuncia_12','venezuela_argentino_giuliani_condenado_12','peru_censura_chanceler_11','fr_lecornu_orcamento_49_3_07c'],
regioes:['rio_bonito_prefeito_morto_09','greve_onibus_bh_mpmg_11','co_dysnomia_distritais_emendas_12','jeff_machado_juri_11','sp_natal_inquerito_mp_07','ne_ma_tce_concurso_unificado_12','sul_pr_tce_licitacoes_escolas_12','norte_pa_maraba_exterminio_12','mg_cleitinho_cultura_turismo_12','sp_megablocos_estudo_justica_12']};
const velhas=fs.existsSync(dir+'_velhas.txt')?JSON.parse(fs.readFileSync(dir+'_velhas.txt','utf8')):[];
let out='\n/* ===== PASSADA EDITORIAL 2026-12-12 07h (passada '+pass+') ===== */\nEDICAO = {hora:\'07h\', data:\'Sábado, 12 de dezembro de 2026\'};\nAMANHA = [];\n';
arts.forEach(a=>{const o=Object.assign({},a.o);if(a.tipo!=='upd')delete o.upd;out+='_UO('+JSON.stringify(a.id)+', '+JSON.stringify(o)+');\n'});
velhas.forEach(([i,m])=>{out+='if(S['+JSON.stringify(i)+']){S['+JSON.stringify(i)+'].velha=true;S['+JSON.stringify(i)+'].velhaMotivo='+JSON.stringify(m)+';}\n'});
for(const ed of Object.keys(ord)){const l=(lead[ed]||[]).filter(i=>ord[ed].includes(i));const rest=ord[ed].filter(i=>!l.includes(i));
 out+='ORDER.'+ed+' = _top((ORDER.'+ed+'||[]), '+JSON.stringify(l.concat(rest))+');\n';}
out+='HOME_LEAD = "pec_ajuste_camara_2turno_11";\nHOME_ROW = ["lula_kassab_cidades_12","pgr_instituto_mendonca_venda_influencia_10","ucrania_paz_kremlin_09"];\n';
const gids=['pec_ajuste_camara_2turno_11','lula_kassab_cidades_12','lula_live_ministros_12','aneel_tarifa_hora_certa_12','pgr_instituto_mendonca_venda_influencia_10','ucrania_paz_kremlin_09','dino_6x1','fachin_imagem_stf_tapete_12','stf_doacoes_empresas_psol_12','eua_milwaukee_mesquita_ataque_12','mercado_fechamento_11_12','israel_eisenkot_coalizao_19','rio_bonito_prefeito_morto_09','co_dysnomia_distritais_emendas_12','ibc_br_outubro_12','greve_onibus_bh_mpmg_11'];
const g=gids.map(i=>arts.find(a=>a.id===i)).filter(Boolean).map(a=>{const f=a.o.fontes[0];const r=a.o.resumo.split(/(?<=\.)\s/)[0];return [a.o.t.length>90?a.o.t.slice(0,87).replace(/\s\S*$/,'')+'…':a.o.t, r.slice(0,230), f[0].replace(/\s*\(.*$/,''), f[1], '', a.id];});
out+='GIRO = '+JSON.stringify(g)+'.concat(GIRO.filter(function(x){return x[0].indexOf("212 a 174")<0 && '+JSON.stringify(g.map(x=>x[0]))+'.indexOf(x[0])<0;})).slice(0,20);\n';
const f='radar/_edicao.php';let src=fs.readFileSync(f,'utf8');const tag='\n/* ===== PASSADA EDITORIAL 2026-12-12 07h';const s0=src.indexOf(tag);if(s0>=0)src=src.slice(0,s0);
fs.writeFileSync(f,src+out);console.log('ok',arts.length);
