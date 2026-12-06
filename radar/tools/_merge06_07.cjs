const fs=require('fs');let src=fs.readFileSync('radar/_edicao.php','utf8');
const d='radar/tools/_frag06_07/';
const mark="\n/* ---- Edição 07h 06/12 ---- */";
const i0=src.lastIndexOf(mark); if(i0>=0) src=src.slice(0,i0);
let code=mark+"\nEDICAO = {hora:'07h', data:'Domingo, 06 de dezembro de 2026'};\nAMANHA = [];\n";
const ord={politica:[],economia:[],mundo:[],regioes:[]},N={},tipo={};
for(const f of fs.readdirSync(d).filter(f=>f.endsWith('.js')).sort()){
 const t=fs.readFileSync(d+f,'utf8');const ed=(t.match(/\/\/ ED: (\w+)/)||[])[1];
 new Function('_UO',t)((i,o)=>{if(['ba_jose_rocha_trilha_coribe_06','fumaca_amazonas_stf_06'].includes(i))return;ord[ed].push(i);N[i]=o;tipo[i]=new RegExp("S\\."+i+" =|_[NU]O?\\(['\"]"+i+"['\"]").test(src)?'U':'N';
  const o2=Object.assign({},o);if(Array.isArray(o.fundo))o2.fundo=o.fundo.map(b=>b[0]==='h'?'## '+b[1]:b[1]).join('\n\n');code+='_UO('+JSON.stringify(i)+', '+JSON.stringify(o2)+');\n';});
}
const C=JSON.parse(fs.readFileSync('radar/tools/_capa06_07.json','utf8'));
for(const k in ord){const top=(C.pri[k]||[]).filter(i=>ord[k].includes(i));top.push(...ord[k].filter(i=>!top.includes(i)));ord[k]=top;
 code+=`ORDER.${k} = _top(ORDER.${k}.filter(function(i){return true;}), ${JSON.stringify(top)});\n`;
 if(top.length) code+=top.map(i=>`if(ORDER.${k}.indexOf(${JSON.stringify(i)})<0)ORDER.${k}.unshift(${JSON.stringify(i)});`).join('')+'\n';}
code+=`HOME_LEAD = ${JSON.stringify(C.lead)};\nHOME_ROW = ${JSON.stringify(C.row)};\n`;
const cut=(s,n)=>s.length>n?s.slice(0,n-2).replace(/\s+\S*$/,'')+'…':s;
const g=i=>{const o=N[i];return [cut(o.t,90),cut(o.sub||'',170),o.fontes[0][0].replace(/\s*\(.*$/,''),o.fontes[0][1],'',i]};
const pick=C.giro.filter(i=>N[i]).map(g);
code+="GIRO = "+JSON.stringify(pick)+".concat(GIRO).slice(0,20);\n";
(C.velhas||[]).forEach(([i,m])=>{code+=`if(S[${JSON.stringify(i)}]){S[${JSON.stringify(i)}].velha=true;S[${JSON.stringify(i)}].velhaMotivo=${JSON.stringify(m)};}\n`;});
fs.writeFileSync('radar/_edicao.php',src.replace(/\s*$/,'\n')+code);
console.log(Object.entries(ord).map(([k,v])=>k+':'+v.length).join(' '),'N',Object.values(tipo).filter(x=>x==='N').length,'U',Object.values(tipo).filter(x=>x==='U').length);
console.log('N:',Object.keys(tipo).filter(i=>tipo[i]==='N').join(' '));
for(const i in N){const o=N[i];const w=(Array.isArray(o.fundo)?o.fundo.map(x=>x[1]).join(' '):o.fundo).split(/\s+/).length;console.log(i,w,o.fontes.length,o.fonteunica?'FU':'')}
