// aposenta matérias paradas sem fato novo (lista do publicar.cjs), preservando P0 e as que serão atualizadas
const fs=require('fs');const out=fs.readFileSync(process.argv[2],'utf8');
const m=out.match(/matérias paradas há 6 edições sem fato novo \(\d+\): (.*?)\. Para cada uma/);
const p=JSON.parse(fs.readFileSync('/home/claude/op-apuracao2turno/radar/tools/pautas.json','utf8'));
const p0=new Set(p.pautas.filter(x=>x.aberta&&x.prio==='P0').flatMap(x=>x.materias));
const keep=new Set(process.argv.slice(3));
console.log(m[1].split(', ').filter(i=>!p0.has(i)&&!keep.has(i)).join('\n'));
