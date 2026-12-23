const fs=require('fs'),path=require('path');
const D=process.argv[2], tag=process.argv[3]||'passada 1';
const files=fs.readdirSync(D).filter(f=>f.endsWith('.json')&&!f.startsWith('giro_'));
const S=[],ids={politica:[],economia:[],regioes:[],mundo:[]};
for(const f of files){const o=JSON.parse(fs.readFileSync(path.join(D,f),'utf8'));const id=o.id;delete o.id;
 if(Array.isArray(o.fundo))o.fundo=o.fundo.join('\n\n');
 S.push([id,o]);ids[o.ed].push(id);}
let giro=[];for(const f of fs.readdirSync(D).filter(f=>f.startsWith('giro_')))giro=giro.concat(JSON.parse(fs.readFileSync(path.join(D,f),'utf8')));
const seen=new Set();giro=giro.filter(g=>g&&g[0]&&!seen.has(g[0])&&seen.add(g[0])&&g[3]).slice(0,20);
let t=`\n/* ===== DADOS 23/12 07h (${tag}) ===== */\nEDICAO = {hora:'07h', data:'Quarta, 23 de dezembro de 2026'};\n`;
for(const [id,o] of S)t+=`_UO(${JSON.stringify(id)}, ${JSON.stringify(o)});\n`;
for(const e of Object.keys(ids))if(ids[e].length)t+=`ORDER.${e} = _top(ORDER.${e}, ${JSON.stringify(ids[e])});\n`;
const lead=process.env.LEAD||'pf_aposta_fugaz_flavio_22', row=(process.env.ROW||'tse_onibus_salvador_flavio_21,motta_inquerito_vorcaro_22').split(',');
t+=`HOME_LEAD = ${JSON.stringify(lead)};\nHOME_ROW = ${JSON.stringify(row)};\n`;
t+=`GIRO = ${JSON.stringify(giro)}.concat(GIRO).slice(0,20);\n/* ===== FIM DOS DADOS 23/12 07h (${tag}) ===== */\n`;
fs.appendFileSync('radar/_edicao.php',t);console.log(S.length,'matérias',giro.length,'giro');
