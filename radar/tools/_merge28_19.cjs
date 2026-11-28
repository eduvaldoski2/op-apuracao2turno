const fs=require('fs');let src=fs.readFileSync('radar/_edicao.php','utf8');
const d='radar/tools/_frag28_19/';
const mark="\n/* ---- Edição 19h 28/11 ---- */";
const i0=src.lastIndexOf(mark); if(i0>=0) src=src.slice(0,i0);
let code=mark+"\nEDICAO = {hora:'19h', data:'Sábado, 28 de novembro de 2026'};\n";
const ord={politica:[],economia:[],mundo:[],regioes:[]};const novas={},todos=[];
for(const f of fs.readdirSync(d).filter(f=>f.endsWith('.js')).sort()){
 const t=fs.readFileSync(d+f,'utf8');const ed=(t.match(/\/\/ ED: (\w+)/)||[])[1];
 let o,k,id;new Function('_N','_U',t)((i,x)=>{k='N';id=i;o=x},(i,x)=>{k='U';id=i;o=x});
 ord[ed].push(id);todos.push(id);novas[id]=o;
 code+=t.replace(/^\/\/ ED.*\n/gm,'').trimEnd()+'\n';}
const pri={politica:['flavio_emendas_dino_28','stf_vaga_alcolumbre_messias_26','alckmin_seguranca_28','dark_horse_18','motta_cargos_esplanada_28b','esquerda_trabuco_psol_28b','bastidor_trabuco_sim_28b','pe_de_meia_universitario_28','mercosul_cupula_lula_28b'],
 economia:['trabuco_fazenda_26','agenda_semana_pib_30_11_28b','opep_reuniao_cotas_2027_28b','brb_liquidante_master_ressarcimento_28b','black_friday_vendas_online_28b','tesouro_direto_outubro_28b'],
 mundo:['taiwan_eleicoes_locais_28b','paraguai','espanha_eleicao_domingo_28','israel_netanyahu_rodizio_28b','ucrania_mar_negro_tregua_28b','canarias_cayuco_14_mortos_28b','albania_protesto_independencia_28b','suica_referendo_armas_29n_28b'],
 regioes:['am_stf_queimadas_para_28b','tiete_carreta_cabine_25','rj_18bpm_ocupacao_jacarepagua_28','mg_cleitinho_propag_prazo_28b','mt_sergio_ricardo_papudinha_28b','rj_mprj_reintegracao_policiais_28b','sc_aurora_argentinos_resgate_28b','ma_alcantara_sebit_28b','sp_natal_nunes_enfeites_28b','am_cnj_tjam_buffet_28b','al_jhc_falta_transicao_17_11']};
for(const k in ord){const top=pri[k].filter(i=>ord[k].includes(i)).concat(ord[k].filter(i=>!pri[k].includes(i)));code+=`ORDER.${k} = _top(ORDER.${k}, ${JSON.stringify(top)});\n`;pri[k]=top;}
code+="HOME_LEAD = 'trabuco_fazenda_26';\nHOME_ROW = ['taiwan_eleicoes_locais_28b','am_stf_queimadas_para_28b'];\n";
const cut=(s,n)=>s.length>n?s.slice(0,n-2).replace(/\s+\S*$/,'')+'…':s;
const g=i=>{const o=novas[i];return [cut(o.t,90),cut(o.sub||'',170),o.fontes[0][0].replace(/\s*\(.*$/,''),o.fontes[0][1],'',i]};
const pick=[];['politica','economia','mundo','regioes'].forEach(k=>pick.push(...pri[k].filter(i=>i.endsWith('_28b')).slice(0,4).map(g)));
code+="GIRO = "+JSON.stringify(pick)+".concat(GIRO).slice(0,20);\n";
// retenção: aposenta o que não tem fato novo há mais de 48 h
const P=JSON.parse(fs.readFileSync('radar/tools/pautas.json','utf8'));
const p0=[].concat(...P.pautas.filter(p=>p.aberta&&p.prio==='P0').map(p=>p.materias));
code+="var _manter="+JSON.stringify(todos.concat(p0))+";\n(function(){var n=0;var d=function(i){var m=String(S[i].hora||'').match(/^(\\d+)\\/(\\d+)/);return m?(+m[2])*100+(+m[1]):0;};Object.keys(ORDER).forEach(function(k){ORDER[k].forEach(function(i){var s=S[i];if(s&&!s.velha&&_manter.indexOf(i)<0&&d(i)<1126&&n<52){n++;s.velha=true;s.velhaMotivo='sem desdobramento novo desde '+(s.hora||'25/11');}});});})();\n";
if(fs.existsSync(d+'_extra.txt'))code+=fs.readFileSync(d+'_extra.txt','utf8');
fs.writeFileSync('radar/_edicao.php',src.replace(/\s*$/,'\n')+code);
console.log(Object.entries(ord).map(([k,v])=>k+':'+v.length).join(' '));
