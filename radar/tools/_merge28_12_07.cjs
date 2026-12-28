const fs=require('fs');let src=fs.readFileSync('radar/_edicao.php','utf8');
const dirs=["radar/tools/_frag28_12_07/","radar/tools/_frag28_12_07b/"];
const mark="\n/* ---- Edição 07h 28/12 ---- */";
const i0=src.lastIndexOf(mark); if(i0>=0) src=src.slice(0,i0);
let code=mark+"\nEDICAO = {hora:'07h', data:'Segunda, 28 de dezembro de 2026'};\n";
const ord={politica:[],economia:[],mundo:[],regioes:[]};const novas={},tipo={};
for(const [d,f] of dirs.flatMap(d=>fs.existsSync(d)?fs.readdirSync(d).filter(f=>f.endsWith('.js')).sort().map(f=>[d,f]):[])){
 const t=fs.readFileSync(d+f,'utf8');const ed=(t.match(/\/\/ ED: (\w+)/)||[])[1];
 let o,id;new Function('_N','_U',t)((i,x)=>{id=i;o=x;tipo[i]='N'},(i,x)=>{id=i;o=x;tipo[i]='U'});
 if(!ord[ed].includes(id))ord[ed].push(id);novas[id]=o;
 code+=t.replace(/^\/\/ ED.*\n/gm,'').trimEnd()+'\n';}
const pri={politica:['lula_kassab_fatima_26','fachin_mendonca_master_27','cherkasov_extradicao_acordo_d28'],mundo:['cuba_trump_decisao_27','cuba_navio_williams_26'],economia:['mercado_abertura_28_d28','fed_trump_inimigo_economia_d28'],regioes:['ne_onda_calor_grande_perigo_24','porto_belo_incendio_26','incendio_meier_bombeiros_27']};
for(const k in ord){const top=pri[k].filter(i=>ord[k].includes(i)).concat(ord[k].filter(i=>!pri[k].includes(i)));code+=`ORDER.${k} = _top(ORDER.${k}, ${JSON.stringify(top)});\n`;}
code+="HOME_LEAD = 'cuba_trump_decisao_27';\nHOME_ROW = ['lula_kassab_fatima_26','fachin_mendonca_master_27','mercado_abertura_28_d28'];\n";
const cut=(s,n)=>s.length>n?s.slice(0,n-2).replace(/\s+\S*$/,'')+'…':s;
const g=i=>{const o=novas[i];const f=o.fontes.find(x=>x[1])||o.fontes[0];return [cut(o.t,90),cut(o.sub||'',170),f[0].replace(/\s*\(.*$/,''),f[1],'',i]};
const pick=[];['politica','mundo','economia','regioes'].forEach(k=>pick.push(...ord[k].filter(i=>tipo[i]==='N').slice(0,3).map(g)));
code+="GIRO = "+JSON.stringify(pick)+".concat(GIRO).slice(0,20);\n";
fs.writeFileSync('radar/_edicao.php',src.replace(/\s*$/,'\n')+code);
console.log(Object.entries(ord).map(([k,v])=>k+':'+v.length).join(' '),'N',Object.values(tipo).filter(x=>x==='N').length,'U',Object.values(tipo).filter(x=>x==='U').length,'giro',pick.length);
