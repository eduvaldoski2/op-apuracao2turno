const fs=require('fs');let src=fs.readFileSync('radar/_edicao.php','utf8');
const d='radar/tools/_frag29_19/';
const mark="\n/* ---- Edição 19h 29/11 ---- */";
const i0=src.lastIndexOf(mark); if(i0>=0) src=src.slice(0,i0);
let code=mark+"\nfunction _UO(i,o){ if(o.fundo===undefined){ if(S[i]){ Object.keys(o).forEach(function(k){S[i][k]=o[k];}); } return; } if(S[i]) _U(i,o); else _N(i,o); }\nEDICAO = {hora:'19h', data:'Domingo, 29 de novembro de 2026'};\n";
const ord={politica:[],economia:[],mundo:[],regioes:[]};const novas={},todos=[],tipo={};
for(const f of fs.readdirSync(d).filter(f=>f.endsWith('.js')).sort()){
 const t=fs.readFileSync(d+f,'utf8');const ed=(t.match(/\/\/ ED: (\w+)/)||[])[1];
 let o,id;new Function('_N','_U','var _UO=_U;'+t)((i,x)=>{id=i;o=x;tipo[i]='N'},(i,x)=>{id=i;o=x;tipo[i]='U'});
 ord[ed].push(id);todos.push(id);novas[id]=o;
 {const o2=Object.assign({},o,{fundo:Array.isArray(o.fundo)?o.fundo.map(b=>b[0]==='h'?'## '+b[1]:b[1]).join('\n\n'):o.fundo}); code+='_UO('+JSON.stringify(id)+', '+JSON.stringify(o2)+');\n';}
}const pri={politica:['pf_prende_augusto_lima_29','flavio_emendas_dino_28','pe_de_meia_eja_29_anos_29'],economia:[],mundo:['paraguai','israel_eisenkot_netanyahu_sem_acordo_29','terremoto_los_angeles_28b','malvinas_tribunal_petroleo_29'],regioes:['cuiaba_chuva_centro_brt_29']};
for(const k in ord){const top=pri[k].filter(i=>ord[k].includes(i)).concat(ord[k].filter(i=>!pri[k].includes(i)));code+=`ORDER.${k} = _top(ORDER.${k}, ${JSON.stringify(top)});\n`;pri[k]=top;}
code+="HOME_LEAD = 'pf_prende_augusto_lima_29';\nHOME_ROW = ['paraguai','israel_eisenkot_netanyahu_sem_acordo_29','flavio_emendas_dino_28'];\n";
const cut=(s,n)=>s.length>n?s.slice(0,n-2).replace(/\s+\S*$/,'')+'…':s;
const g=i=>{const o=novas[i];return [cut(o.t,90),cut(o.sub||'',170),o.fontes[0][0].replace(/\s*\(.*$/,''),o.fontes[0][1],'',i]};
const pick=[];['politica','mundo','economia','regioes'].forEach(k=>pick.push(...pri[k].filter(i=>tipo[i]==='N').slice(0,4).map(g)));
code+="GIRO = "+JSON.stringify(pick)+".concat(GIRO).slice(0,20);\n";
const P=JSON.parse(fs.readFileSync('radar/tools/pautas.json','utf8'));
const p0=[].concat(...P.pautas.filter(p=>p.aberta&&p.prio==='P0').map(p=>p.materias));
code+="var _manter="+JSON.stringify(todos.concat(p0))+";\n(function(){var n=0;var d=function(i){var m=String(S[i].hora||'').match(/^(\\d+)\\/(\\d+)/);return m?(+m[2])*100+(+m[1]):0;};var L=[];Object.keys(ORDER).forEach(function(k){ORDER[k].forEach(function(i){var s=S[i];if(s&&!s.velha&&_manter.indexOf(i)<0&&d(i)<1127)L.push(i);});});L.sort(function(a,b){return d(a)-d(b);});L.forEach(function(i){var s=S[i];if(n<78){n++;s.velha=true;s.velhaMotivo='sem desdobramento novo desde '+(s.hora||'26/11');}});})();\n";
code+=fs.readFileSync('radar/tools/_extra19.txt','utf8');
fs.writeFileSync('radar/_edicao.php',src.replace(/\s*$/,'\n')+code);
console.log(Object.entries(ord).map(([k,v])=>k+':'+v.length).join(' '), 'N', Object.values(tipo).filter(x=>x==='N').length, 'U', Object.values(tipo).filter(x=>x==='U').length);
