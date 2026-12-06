// node radar/tools/_chk06.cjs radar/tools/_frag06_07/x.js
const fs=require('fs');const src=fs.readFileSync(process.argv[2],'utf8');const wc=s=>String(s).split(/\s+/).filter(Boolean).length;
const _UO=(id,o)=>{const f=o.fundo;let p=0,ul=0,h=0,first=null;f.forEach(b=>{if(b[0]==='p'){p+=wc(b[1]);if(!first)first=b[1]}else if(b[0]==='ul')ul+=wc(b[1].join(' '));else if(b[0]==='h')h++});
console.log(id,'| pal',p+ul,'| lide',wc(first||''),'| h',h,'| fontes',(o.fontes||[]).length,'| resumo',wc(o.resumo||''),'| upd',o.upd?'ok':'-');
if(p+ul<300)console.log('  !! <300 palavras');if(wc(first||'')<20||wc(first||'')>85)console.log('  !! lide fora de 20-85');if(wc(o.resumo||'')<50||wc(o.resumo||'')>120)console.log('  !! resumo fora de 50-120');if((o.fontes||[]).length<2)console.log('  !! <2 fontes');
['vale destacar','é importante ressaltar','em suma','nesse sentido','bombástico','chocante'].forEach(b=>{if(JSON.stringify(o).toLowerCase().includes(b))console.log('  !! muleta',b)});};
try{new Function('_UO',src)(_UO);console.log('SINTAXE OK')}catch(e){console.log('ERRO',e.message);process.exit(1)}
