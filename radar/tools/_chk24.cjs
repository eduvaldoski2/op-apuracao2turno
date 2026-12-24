// node radar/tools/_chk24.cjs [dir]  -> valida fragmentos (sintaxe, palavras, fontes, lide)
const fs=require('fs'),path=require('path');const D=process.argv[2]||'radar/tools/_frag24_07';
let bad=0;
for(const f of fs.readdirSync(D).filter(f=>f.endsWith('.js')).sort()){
  const t=fs.readFileSync(path.join(D,f),'utf8');let id,o;
  try{new Function('_N','_U','_UO',t)((i,x)=>{id=i;o=x},(i,x)=>{id=i;o=x},(i,x)=>{id=i;o=x});}catch(e){console.log('ERRO sintaxe',f,e.message);bad++;continue}
  const ed=(t.match(/\/\/ ED: (\w+)/)||[])[1];
  const paras=String(o.fundo||'').split('\n').map(s=>s.trim()).filter(Boolean);
  const words=paras.filter(p=>!/^(NUMS|TL) /.test(p)).join(' ').split(/\s+/).length;
  const lide=(paras[0]||'').split(/\s+/).length;
  const venues=new Set((o.fontes||[]).map(x=>x[0].replace(/\s*\(.*/,''))).size;
  const probs=[];
  if(!ed)probs.push('sem // ED:');if(ed==='regioes'&&!o.reg)probs.push('sem reg');
  if(words<350)probs.push('curta');if(venues<3)probs.push('<3 fontes');if(lide<20||lide>85)probs.push('lide '+lide+'p');
  ['t','sub','resumo','hora'].forEach(k=>{if(!o[k])probs.push('falta '+k)});
  if(o.t&&/\b(g1|Folha|Estadão|O Globo|CNN|UOL|Metrópoles|Reuters|Poder360)\b/.test(o.t+' '+o.sub))probs.push('veículo em t/sub');
  console.log(f,id,ed,words+'p',venues+'fontes',probs.join(', ')||'ok');if(probs.length)bad++;
}
