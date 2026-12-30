const fs=require('fs'),vm=require('vm');
const txt=fs.readFileSync(__dirname+'/../_edicao.php','utf8');
const corpo=txt.replace(/^<\?php.*?\?>\s*/s,'');
const d=vm.runInNewContext(corpo+'\n;({S:S,ED:ED,ORDER:ORDER,HOME_LEAD:HOME_LEAD,HOME_ROW:HOME_ROW,GIRO:GIRO,TRENDS:TRENDS,EDICAO:EDICAO,AMANHA:(typeof AMANHA==="undefined"?[]:AMANHA)})',{});
module.exports=d;
if(require.main===module){
 console.log('EDICAO',JSON.stringify(d.EDICAO),'ids',Object.keys(d.S).length);
 console.log('HOME_LEAD',JSON.stringify(d.HOME_LEAD),'HOME_ROW',JSON.stringify(d.HOME_ROW));
 console.log('ORDER',JSON.stringify(d.ORDER));
 for(const [id,s] of Object.entries(d.S)){
  const words=(s.fundo||[]).filter(f=>f[0]==='p'||f[0]==='h'||f[0]==='tl').map(f=>f[0]==='tl'?f[1].map(x=>x[1]).join(' '):f[1]).join(' ').split(/\s+/).filter(Boolean).length;
  console.log([id,s.ed,s.hora,'w'+words,'f'+(s.fontes||[]).length,s.velha?'VELHA':'',s.upd?'U':'',(s.t||'').slice(0,70)].join(' | '));
 }
}
