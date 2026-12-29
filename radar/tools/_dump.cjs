const fs=require('fs'),vm=require('vm');
const txt=fs.readFileSync(__dirname+'/../_edicao.php','utf8').replace(/^<\?php.*?\?>\s*/s,'');
const r=vm.runInNewContext(txt+'\n;({S:S,ORDER:ORDER})',{});
fs.writeFileSync(__dirname+'/_S.json',JSON.stringify(r.S));
const a=process.argv[2];
if(a){const s=r.S[a];if(!s)console.log('nao existe');else console.log(JSON.stringify(s,null,1));}
else{console.log(Object.keys(r.S).length,'materias');}
