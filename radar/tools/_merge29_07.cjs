const fs=require('fs');let src=fs.readFileSync('radar/_edicao.php','utf8');
const d='radar/tools/_frag29_07/';
const mark="\n/* ---- Edição 07h 29/11 ---- */";
const i0=src.lastIndexOf(mark); if(i0>=0) src=src.slice(0,i0);
let code=mark+"\nEDICAO = {hora:'07h', data:'Domingo, 29 de novembro de 2026'};\n";
const ord={politica:[],economia:[],mundo:[],regioes:[]};const novas={},todos=[],tipo={};
for(const f of fs.readdirSync(d).filter(f=>f.endsWith('.js')).sort()){
 const t=fs.readFileSync(d+f,'utf8');const ed=(t.match(/\/\/ ED: (\w+)/)||[])[1];
 let o,id;new Function('_N','_U',t)((i,x)=>{id=i;o=x;tipo[i]='N'},(i,x)=>{id=i;o=x;tipo[i]='U'});
 ord[ed].push(id);todos.push(id);novas[id]=o;
 code+=t.replace(/^\/\/ ED.*\n/gm,'').trimEnd()+'\n';}
const pri={politica:['haddad_casa_civil_disputa_25','pf_prende_augusto_lima_29','valdemar_lula_indulto_29','bolsonaro_obstrucao_intestinal_21','senado_quarentena_agencias_29','dosimetria_virtual_20','maioridade','planalto_secretaria_reforma_judiciario_15_11','bastidor_pt_trabuco_congresso_29','bastidor_stf_mulher_edilene_29','psdb_declinio_federacao_mdb_29','lula_fhc_morto_vivo_28','mpf_denuncia_fraude_cnu_29','pe_de_meia_universitario_28','congresso_pec_fiscal_pauta_25','quirno_milei_desconvidado_posse_24'],
 economia:['trabuco_fazenda_26','opep_reuniao_cotas_2027_28b','eua_united_fidelity_quebra_29','confederacoes_stf_adiar_reforma_tributaria_26','raizen_venda_distribuicao_29','ibge_pof_orcamento_familias_29','kepler_weber_opa_mubadala_29'],
 mundo:['espanha_eleicao_domingo_28','israel_netanyahu_rodizio_28b','ucrania_drones_recorde_28','ira_petroleiro_mina_ormuz_29','paraguai','equador_eleicoes_locais_29','ira_rial_recorde_29','gaza_msf_vigias_28','taiwan_eleicoes_locais_28b','coreia_norte_kim_china_29','mianmar_escola_magway_29','terremoto_los_angeles_28b','costa_rica_albanese_29','colombia_china_taiwan_29'],
 regioes:['sudeste_alerta_chuva_29','ma_resgate_52_trabalhadores_29','am_stf_queimadas_para_28b','ma_grajau_crianca_resgate_28_29','rj_tjrj_eleicao_29','mg_cleitinho_gleidson_lula_29','sp_tuta_pcc_sentenca_29','mt_fethab2_prorrogacao_29','ac_pacientes_bolivia_peru_sus_29','sc_pm_agressao_estreito_29','ms_sarna_surto_44_cidades_29','ma_alcantara_sebit_28b','pa_santarem_emergencia_saude_fumaca_28','rj_sindicancia_riocard_29','ba_casal_faccao_morto_to_29','to_uti_araguaina_mortes_mpto_29']};
for(const k in ord){const top=pri[k].filter(i=>ord[k].includes(i)).concat(ord[k].filter(i=>!pri[k].includes(i)));code+=`ORDER.${k} = _top(ORDER.${k}, ${JSON.stringify(top)});\n`;pri[k]=top;}
code+="HOME_LEAD = 'haddad_casa_civil_disputa_25';\nHOME_ROW = ['pf_prende_augusto_lima_29','trabuco_fazenda_26','espanha_eleicao_domingo_28'];\n";
const cut=(s,n)=>s.length>n?s.slice(0,n-2).replace(/\s+\S*$/,'')+'…':s;
const g=i=>{const o=novas[i];return [cut(o.t,90),cut(o.sub||'',170),o.fontes[0][0].replace(/\s*\(.*$/,''),o.fontes[0][1],'',i]};
const pick=[];['politica','mundo','economia','regioes'].forEach(k=>pick.push(...pri[k].filter(i=>tipo[i]==='N').slice(0,4).map(g)));
code+="GIRO = "+JSON.stringify(pick)+".concat(GIRO).slice(0,20);\n";
const P=JSON.parse(fs.readFileSync('radar/tools/pautas.json','utf8'));
const p0=[].concat(...P.pautas.filter(p=>p.aberta&&p.prio==='P0').map(p=>p.materias));
code+="var _manter="+JSON.stringify(todos.concat(p0))+";\n(function(){var n=0;var d=function(i){var m=String(S[i].hora||'').match(/^(\\d+)\\/(\\d+)/);return m?(+m[2])*100+(+m[1]):0;};var L=[];Object.keys(ORDER).forEach(function(k){ORDER[k].forEach(function(i){var s=S[i];if(s&&!s.velha&&_manter.indexOf(i)<0&&d(i)<1127)L.push(i);});});L.sort(function(a,b){return d(a)-d(b);});L.forEach(function(i){var s=S[i];if(n<78){n++;s.velha=true;s.velhaMotivo='sem desdobramento novo desde '+(s.hora||'26/11');}});})();\n";
if(fs.existsSync(d+'_extra.txt'))code+=fs.readFileSync(d+'_extra.txt','utf8');
fs.writeFileSync('radar/_edicao.php',src.replace(/\s*$/,'\n')+code);
console.log(Object.entries(ord).map(([k,v])=>k+':'+v.length).join(' '), 'N', Object.values(tipo).filter(x=>x==='N').length, 'U', Object.values(tipo).filter(x=>x==='U').length);
