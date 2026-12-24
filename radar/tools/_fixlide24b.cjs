const fs=require('fs'),path=require('path');const D='radar/tools/_frag24_07';
const V=/\b(g1|Folha|Folhapress|Estadão|Agência Brasil|Correio Braziliense|Valor Econômico|Diário de Pernambuco|O Tempo|Terra|TMC|Rede Onda Digital)\b/;
for(const f of fs.readdirSync(D).filter(f=>f.endsWith('.js'))){
  let t=fs.readFileSync(path.join(D,f),'utf8');const m=t.match(/fundo:\s*(['"])/);if(!m)continue;
  const s=t.indexOf(m[0])+m[0].length;let e=t.indexOf('\\n\\n',s);if(e<0)continue;
  let p=t.slice(s,e),o=p;
  p=p.replace(/,? (?:segundo|de acordo com|informa(?:m)?(?: a apuração d[oa])?) [^.]*(?=\.)/g,x=>V.test(x)?'':x);
  p=p.replace(/Segundo o g1 Tocantins, a/,'A').replace(/A Agência Brasil conta o Distrito Federal e 15 estados na área do aviso\./,'O aviso abrange o Distrito Federal e 15 estados.');
  p=p.replace(', em sessão de liquidez reduzida','');
  if(p!==o){t=t.slice(0,s)+p+t.slice(e);fs.writeFileSync(path.join(D,f),t);console.log('fix',f);}
}
