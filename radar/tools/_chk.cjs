// uso: node radar/tools/_chk.cjs arquivo.js  -> confere sintaxe e mede cada matéria
const fs=require('fs'),vm=require('vm');
const f=process.argv[2];const out=[];
const F=x=>x; 
const ctx={_N:(id,o)=>out.push(['N',id,o]),_U:(id,o)=>out.push(['U',id,o]),_UO:(id,o)=>out.push(['N',id,o])};
try{vm.runInNewContext(fs.readFileSync(f,'utf8'),ctx);}catch(e){console.log('ERRO DE SINTAXE:',e.message);process.exit(1);}
const S=require('./_S.json');
for(const [k,id,o] of out){
 const fu=String(o.fundo||'');const pars=fu.split('\n').filter(p=>p.trim()&&!p.startsWith('## '));
 const w=fu.split(/\s+/).length;const lide=(pars[0]||'').split(/\s+/).length;
 const ex=!!S[id];
 console.log((k==='U'?'ATUALIZA':'NOVA    '),id,ex?'(existe)':'(novo id)',k==='U'&&!ex?'!!ID INEXISTENTE':'',k==='N'&&ex?'!!ID JÁ EXISTE':'','| palavras',w,'| lide',lide,'| fontes',(o.fontes||[]).length,'| resumo',String(o.resumo||'').split(/\s+/).length,(w<300?'!!CURTA':''),(lide>85||lide<20?'!!LIDE':''));
}
