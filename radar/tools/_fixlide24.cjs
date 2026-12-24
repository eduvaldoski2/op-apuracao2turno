const fs=require('fs'),path=require('path');const D='radar/tools/_frag24_07';
const V='(?:g1(?: [A-Za-zÀ-ú]+)?|Folha(?: de S\\.Paulo)?|Estadão(?:/Broadcast| Conteúdo)?|Agência Brasil|Correio Braziliense|Valor Econômico|Diário de Pernambuco|O Tempo|Terra|TMC|Rede Onda Digital)';
for(const f of fs.readdirSync(D).filter(f=>f.endsWith('.js'))){
  let t=fs.readFileSync(path.join(D,f),'utf8');const m=t.match(/fundo:\s*(['"])/);if(!m)continue;
  const s=t.indexOf(m[0])+m[0].length;let e=t.indexOf('\\n\\n',s);if(e<0)continue;
  let p=t.slice(s,e),o=p;
  // remove cláusulas finais de atribuição com veículo
  p=p.replace(new RegExp(',? (?:segundo|de acordo com|informa|informam) (?:a apuração d[oa] |o |a |os |as )?'+V+'(?:(?: e | \\(| do | da )[^.]*?)?(?=\\.)','g'),'');
  p=p.replace(new RegExp(',? informa o '+V+'(?= e |\\.)','g'),'');
  if(p!==o){t=t.slice(0,s)+p+t.slice(e);fs.writeFileSync(path.join(D,f),t);console.log('fix',f);}
}
