// Monta o bloco da edição 19h de 23/12 a partir de radar/tools/_frag19/*.js e anexa em radar/_edicao.php
const fs = require('fs'), path = require('path');
const D = 'radar/tools/_frag23_19/';
const tag = process.argv[2] || 'passada 1';
const mark = '\n/* ===== DADOS 23/12 19h (' + tag + ') ===== */';
let src = fs.readFileSync('radar/_edicao.php', 'utf8');
const ord = { politica: [], economia: [], mundo: [], regioes: [] }, novas = {}, todos = [], tipo = {};
for (const f of fs.readdirSync(D).filter(f => f.endsWith('.js')).sort()) {
  const t = fs.readFileSync(path.join(D, f), 'utf8');
  const ed = (t.match(/\/\/ ED: (\w+)/) || [])[1];
  let o, id;
  new Function('_N', '_U', '_UO', t)((i, x) => { id = i; o = x; tipo[i] = 'N'; }, (i, x) => { id = i; o = x; tipo[i] = 'U'; }, (i, x) => { id = i; o = x; tipo[i] = tipo[i] || 'U'; });
  if (!ed || !ord[ed]) throw new Error('ED inválido em ' + f);
  o.ed = ed; ord[ed].push(id); todos.push(id); novas[id] = o;
}
let code = mark + "\nfunction _UO19(i,o){ if(o.fundo===undefined){ if(S[i]){ Object.keys(o).forEach(function(k){S[i][k]=o[k];}); } return; } if(S[i]) _U(i,o); else _N(i,o); }\nEDICAO = {hora:'19h', data:'Quarta, 23 de dezembro de 2026'};\n";
for (const id of todos) code += '_UO19(' + JSON.stringify(id) + ', ' + JSON.stringify(novas[id]) + ');\n';
const LEAD = process.env.LEAD || 'eua_cuba_guantanamo_23';
const ROW = (process.env.ROW || 'ministro_minas_rui_costa_23,clint_eastwood_morte_23').split(',');
for (const k in ord) {
  const top = ord[k].concat(JSON.parse(fs.existsSync('radar/tools/_ord19.json') ? '[]' : '[]'));
  if (ord[k].length) code += 'ORDER.' + k + ' = _top(ORDER.' + k + ', ' + JSON.stringify(ord[k]) + ');\n';
}
code += 'HOME_LEAD = ' + JSON.stringify(LEAD) + ';\nHOME_ROW = ' + JSON.stringify(ROW) + ';\n';
const giroFile = D + 'giro.json';
const giro = fs.existsSync(giroFile) ? JSON.parse(fs.readFileSync(giroFile, 'utf8')) : [];
code += 'GIRO = ' + JSON.stringify(giro) + '.concat(GIRO).slice(0,20);\n';
const amFile = D + 'amanha.json';
const am = fs.existsSync(amFile) ? JSON.parse(fs.readFileSync(amFile, 'utf8')) : [];
if (am.length) code += 'AMANHA = ' + JSON.stringify(am) + ';\n';
code += '/* ===== FIM DOS DADOS 23/12 19h (' + tag + ') ===== */\n';
fs.writeFileSync('radar/tools/_ultimo_bloco19.js', code);
fs.writeFileSync('radar/_edicao.php', src.replace(/\n?\/\* ===== DADOS 23\/12 19h \([^)]*\) ===== \*\/[\s\S]*?\/\* ===== FIM DOS DADOS 23\/12 19h \([^)]*\) ===== \*\/\n?$/, '') + code);
console.log(todos.length, 'matérias;', giro.length, 'giro;', am.length, 'amanhã');
