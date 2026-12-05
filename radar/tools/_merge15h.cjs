const fs=require('fs');
let src=fs.readFileSync('radar/_edicao.php','utf8');
const mark="\n/* ---- Edição 15h 05/12 ---- */";
const i0=src.lastIndexOf(mark); if(i0>=0) src=src.slice(0,i0);
const parts=['_bloco15h.js','_bloco15h_b.js','_bloco15h_c.js'].map(f=>fs.readFileSync('radar/tools/'+f,'utf8'));
fs.writeFileSync('radar/_edicao.php', src.replace(/\s*$/,'\n')+mark+"\n"+parts.join('\n'));
console.log('ok');
