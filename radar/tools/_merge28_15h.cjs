const fs=require('fs');let src=fs.readFileSync('radar/_edicao.php','utf8');
const d='radar/tools/_frag28_15h/';
const mark="\n/* ---- Edição 15h 28/12 ---- */";
const i0=src.lastIndexOf(mark); if(i0>=0) src=src.slice(0,i0);
let code=mark+"\nEDICAO = {hora:'15h', data:'Segunda, 28 de dezembro de 2026'};\n";
const ord={politica:[],economia:[],mundo:[],regioes:[]};const novas={},tipo={};
for(const f of fs.readdirSync(d).filter(f=>f.endsWith('.js')).sort()){
 const t=fs.readFileSync(d+f,'utf8');const ed=(t.match(/\/\/ ED: (\w+)/)||[])[1];
 let o,id;new Function('_N','_U',t)((i,x)=>{id=i;o=x;tipo[i]='N'},(i,x)=>{id=i;o=x;tipo[i]='U'});
 if(!ord[ed].includes(id))ord[ed].push(id);novas[id]=o;
 code+=t.replace(/^\/\/ ED.*\n/gm,'').trimEnd()+'\n';}
const pri={politica:['fachin_regimento_liminares_d28','moraes_dosimetria_57_24'],mundo:['cuba_trump_decisao_27'],economia:[],regioes:[]};
for(const k in ord){const top=pri[k].filter(i=>ord[k].includes(i)).concat(ord[k].filter(i=>!pri[k].includes(i)));if(top.length)code+=`ORDER.${k} = _top(ORDER.${k}, ${JSON.stringify(top)});\n`;}
code+="HOME_LEAD = 'cuba_trump_decisao_27';\nHOME_ROW = ['fachin_regimento_liminares_d28','moraes_dosimetria_57_24'];\n";
const cut=(s,n)=>s.length>n?s.slice(0,n-2).replace(/\s+\S*$/,'')+'…':s;
const g=i=>{const o=novas[i];const f=o.fontes.find(x=>x[1])||o.fontes[0];return [cut(o.t,90),cut(o.sub||'',170),f[0].replace(/\s*\(.*$/,''),f[1],'',i]};
const pick=[];['politica','mundo','economia','regioes'].forEach(k=>pick.push(...ord[k].filter(i=>tipo[i]==='N').slice(0,2).map(g)));
const extra=[["Dólar sobe em linha com exterior após ataque dos EUA a Cuba","Moeda americana sobe no Brasil acompanhando o movimento das bolsas e do petróleo no exterior.","O Dia","https://odia.ig.com.br/economia/2026/12/7335247-dolar-sobe-em-linha-com-exterior-apos-ataque-dos-eua-a-cuba.html","","mercado_abertura_28_d28"],["PRF registra 12 acidentes e duas mortes nas rodovias federais do Pará durante Operação Natal","Balanço da Polícia Rodoviária Federal no Pará durante a Operação Natal.","g1 Pará","https://g1.globo.com/pa/para/noticia/2026/12/28/prf-registra-12-acidentes-e-duas-mortes-nas-rodovias-federais-do-para-durante-operacao-natal.ghtml","","litoral_sp_lentidao_natal_26"]];
code+="GIRO = "+JSON.stringify(extra.concat(pick))+".concat(GIRO).slice(0,20);\n";
fs.writeFileSync('radar/_edicao.php',src.replace(/\s*$/,'\n')+code);
console.log(Object.entries(ord).map(([k,v])=>k+':'+v.length).join(' '),'N',Object.values(tipo).filter(x=>x==='N').length,'U',Object.values(tipo).filter(x=>x==='U').length,'giro',pick.length);
