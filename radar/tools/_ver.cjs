// node radar/tools/_ver.cjs <id> : imprime S[id] do acervo atual
const fs=require('fs'),vm=require('vm');
const txt=fs.readFileSync(__dirname+'/../_edicao.php','utf8').replace(/^<\?php.*?\?>\s*/s,'');
const r=vm.runInNewContext(txt+'\n;({S:S})',{});
for(const id of process.argv.slice(2)){const s=r.S[id];if(!s){console.log('## '+id+': NAO EXISTE');continue;}
console.log('## '+id+' | '+s.ed+' '+(s.reg||'')+' | hora '+s.hora+'\nT: '+s.t+'\nSUB: '+s.sub+'\nRESUMO: '+s.resumo+'\nFUNDO: '+JSON.stringify(s.fundo).slice(0,3500)+'\nFONTES: '+JSON.stringify(s.fontes));}
