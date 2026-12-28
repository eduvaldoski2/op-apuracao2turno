const fs=require('fs');let src=fs.readFileSync('radar/_edicao.php','utf8');
const d='radar/tools/_frag28_11h/';
const mark="\n/* ---- Edição 11h 28/12 ---- */";
const i0=src.lastIndexOf(mark); if(i0>=0) src=src.slice(0,i0);
let code=mark+"\nEDICAO = {hora:'11h', data:'Segunda, 28 de dezembro de 2026'};\n";
const ord={politica:[],economia:[],mundo:[],regioes:[]};const novas={},tipo={};
for(const f of fs.readdirSync(d).filter(f=>f.endsWith('.js')).sort()){
 const t=fs.readFileSync(d+f,'utf8');const ed=(t.match(/\/\/ ED: (\w+)/)||[])[1];
 let o,id;new Function('_N','_U',t)((i,x)=>{id=i;o=x;tipo[i]='N'},(i,x)=>{id=i;o=x;tipo[i]='U'});
 if(!ord[ed].includes(id))ord[ed].push(id);novas[id]=o;
 code+=t.replace(/^\/\/ ED.*\n/gm,'').trimEnd()+'\n';}
const pri={politica:['esplanada_confirmados_lula4_23'],mundo:['milei_cuba_libertacao_28'],economia:['salario_minimo_2027_1743_27'],regioes:['porto_belo_feldhaus_28','ne_ce_academia_transfobia_fortaleza_d28']};
for(const k in ord){const top=pri[k].filter(i=>ord[k].includes(i)).concat(ord[k].filter(i=>!pri[k].includes(i)));if(top.length)code+=`ORDER.${k} = _top(ORDER.${k}, ${JSON.stringify(top)});\n`;}
code+="HOME_LEAD = 'cuba_trump_decisao_27';\nHOME_ROW = ['milei_cuba_libertacao_28','esplanada_confirmados_lula4_23','salario_minimo_2027_1743_27'];\n";
const cut=(s,n)=>s.length>n?s.slice(0,n-2).replace(/\s+\S*$/,'')+'…':s;
const g=i=>{const o=novas[i];const f=o.fontes.find(x=>x[1])||o.fontes[0];return [cut(o.t,90),cut(o.sub||'',170),f[0].replace(/\s*\(.*$/,''),f[1],'',i]};
const pick=[];['politica','mundo','economia','regioes'].forEach(k=>pick.push(...ord[k].filter(i=>tipo[i]==='N').slice(0,2).map(g)));
code+="GIRO = "+JSON.stringify(pick)+".concat(GIRO).slice(0,20);\n";
fs.writeFileSync('radar/_edicao.php',src.replace(/\s*$/,'\n')+code);
console.log(Object.entries(ord).map(([k,v])=>k+':'+v.length).join(' '),'N',Object.values(tipo).filter(x=>x==='N').length,'U',Object.values(tipo).filter(x=>x==='U').length,'giro',pick.length);
