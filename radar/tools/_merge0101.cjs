const fs=require('fs');const d='radar/tools/_frag0101/';
const ord={politica:[],economia:[],mundo:[],regioes:[]};let code='\n/* ===== EDIÇÃO 07h 01/01/2027 (passada 1) ===== */\nEDICAO = {hora:\'07h\', data:\'Sexta, 01 de janeiro de 2027\'};\n';
for(const f of fs.readdirSync(d).filter(f=>f.endsWith('.js'))){const t=fs.readFileSync(d+f,'utf8');const ed=(t.match(/ED: (\w+)/)||[])[1];const id=f.replace(/\.js$/,'');
 if(!ed||!ord[ed]){console.log('sem ED',f);continue}
 code+=t.replace(/^\/\/.*\n/gm,'')+'\n';ord[ed].push(id);}
for(const k in ord)if(ord[k].length)code+=`ORDER.${k} = _top((ORDER.${k}||[]), ${JSON.stringify(ord[k])});\n`;
fs.writeFileSync('radar/tools/_merge0101_code.js',code);console.log(Object.keys(ord).map(k=>k+':'+ord[k].length).join(' '));
