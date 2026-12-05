const fs=require('fs');let src=fs.readFileSync('radar/_edicao.php','utf8');
const d='radar/tools/_frag05_07/';
const mark="\n/* ---- Edição 07h 05/12 ---- */", fim="\n/* ---- fim 07h 05/12 ---- */";
const i0=src.indexOf(mark); if(i0>=0) src=src.slice(0,i0)+src.slice(src.indexOf(fim)+fim.length+1);
const ord={politica:[],economia:[],mundo:[],regioes:[]},N={};let code=mark+"\nEDICAO = {hora:'07h', data:'Sábado, 05 de dezembro de 2026'};\nAMANHA = [];\n";
for(const f of fs.readdirSync(d).filter(f=>f.endsWith('.js')).sort()){
 const t=fs.readFileSync(d+f,'utf8');let ed=(t.match(/\/\/ ED: (\w+)/)||[])[1];
 new Function('_UO',t)((i,o)=>{ed=o.ed||ed;ord[ed].push(i);N[i]=o;code+='_UO('+JSON.stringify(i)+', '+JSON.stringify(o)+');\n';});
}
const pri={politica:['stf_dosimetria_inicio_04_12','tse_contas_lula_alckmin_04_12','dino_6x1','stf_ministra_negra_lula_05','pgr_denuncia_inss_stefanutto_05','master_ministros_prazo_2027_05','posse_lula_roger_waters_05','pec_violencia_mulher_cargos_05','moraes_ciro_violencia_genero_03_12','lula_prerrogativas_janones_05'],
economia:['ibge_pobreza_2025_04','mercado_fechamento_04_12_19','fgc_daniel_lima_04','bets_pesquisa_febrafar_05','payroll_eua_novembro_05','copom_superquarta_dezembro_05','balanca_novembro_04'],
mundo:['mercosul_cupula_04_12','ucrania_paz_kiev_05','israel_governo_prazo_05','f16_ormuz_05','waltz_porta_voz_05','hasan_fuzilamento_05','paraguai_pena_declaracao_05','bolton_condenado_05','edmundo_gonzalez_retorno_04'],
regioes:['rj_ruas_secretarios_saude_05','rj_caxias_corte8_protesto_05','mg_tjmg_vazamento_sigilosos_05','sp_natal_nunes_enfeites_28b','df_brb_bens_exgestores_05','ba_medicos_atrasos_cremeb_mp_05','rs_zucco_secretariado_alinhamento_05','am_queimadas_policia_suspeitos_05']};
for(const k in ord){const top=pri[k].filter(i=>ord[k].includes(i));top.push(...ord[k].filter(i=>!top.includes(i)));
 code+=`ORDER.${k} = _top(ORDER.${k}||[], ${JSON.stringify(top)});\n`;}
code+="HOME_LEAD = 'stf_dosimetria_inicio_04_12';\nHOME_ROW = ['tse_contas_lula_alckmin_04_12','mercosul_cupula_04_12'];\n";
const cut=(s,n)=>s.length>n?s.slice(0,n-2).replace(/\s+\S*$/,'')+'…':s;
const g=i=>{const o=N[i];return [cut(o.t,90),cut(o.sub||'',170),o.fontes[0][0].replace(/\s*\(.*$/,''),o.fontes[0][1],'',i]};
const pick=['stf_dosimetria_inicio_04_12','ucrania_paz_kiev_05','waltz_porta_voz_05','f16_ormuz_05','stf_ministra_negra_lula_05','mercado_fechamento_04_12_19','fgc_daniel_lima_04','pgr_denuncia_inss_stefanutto_05','israel_governo_prazo_05','posse_lula_roger_waters_05','hasan_fuzilamento_05','master_ministros_prazo_2027_05','bets_pesquisa_febrafar_05','mg_tjmg_vazamento_sigilosos_05'].filter(i=>N[i]).map(g);
code+="GIRO = "+JSON.stringify(pick)+".concat(GIRO).slice(0,20);\n";
[['sp_linha_trem_falha_03_12','superada por sp_linha12_falha_04'],['dosimetria_stf_30','superada por stf_dosimetria_inicio_04_12'],['pgr_relatorio_master_ministros_03_12','superada por master_ministros_prazo_2027_05'],['bolsa_fechamento_novembro_30','superada por mercado_fechamento_04_12_19'],['agenda_mercado_04_12','fato encerrado']].forEach(([i,m])=>{code+=`if(S[${JSON.stringify(i)}]){S[${JSON.stringify(i)}].velha=true;S[${JSON.stringify(i)}].velhaMotivo=${JSON.stringify(m)};}\n`;});
if(fs.existsSync('radar/tools/_aposentar05.json'))JSON.parse(fs.readFileSync('radar/tools/_aposentar05.json','utf8')).forEach(([i,m])=>{if(!N[i])code+='if(S['+JSON.stringify(i)+']){S['+JSON.stringify(i)+'].velha=true;S['+JSON.stringify(i)+'].velhaMotivo='+JSON.stringify(m)+';}\n';});
code+=fim+"\n";
const at=src.indexOf('var FLAGS =');
src=src.slice(0,at)+code.replace(/^\n/,'\n')+src.slice(at);
fs.writeFileSync('radar/_edicao.php',src);
console.log(Object.entries(ord).map(([k,v])=>k+':'+v.length).join(' '));
