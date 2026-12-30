// Edição 30/12 07h: junta os JSON das quatro frentes e acrescenta o bloco ao fim de _edicao.php
const fs = require('fs');
const fonte = 'radar/_edicao.php';
let src = fs.readFileSync(fonte, 'utf8');
const mark = '\n/* ---- Edição 07h 30/12 ---- */';
const i0 = src.lastIndexOf(mark); if (i0 >= 0) src = src.slice(0, i0);
const eds = ['politica','economia','mundo','regioes'];
let code = mark + '\nEDICAO = {hora:\'07h\', data:\'Quarta, 30 de dezembro de 2026\'};\n';
const tops = {politica:[],economia:[],mundo:[],regioes:[]};
let giro = [];
for (const e of eds) {
  let arr = JSON.parse(fs.readFileSync('radar/tools/_ed30_' + e + '.json', 'utf8'));
  try { arr = arr.concat(JSON.parse(fs.readFileSync('radar/tools/_ed30b_' + e + '.json', 'utf8'))); } catch (x) {}
  const drop = ['multas_transito_aviso_celular_2027_30','pe_pmpe_novo_comandante_petrolina_30']; arr = arr.filter(s => !drop.includes(s.id));
  { const seen = new Set(); arr = arr.filter(s => !seen.has(s.id) && seen.add(s.id)); }
  for (const s of arr) {
    const id = s.id; const o = Object.assign({}, s); delete o.id;
    o.fundo = o.fundo.map(b => b[0] === 'h' ? '## ' + b[1] : b[1]).join('\n\n');
    code += '_UO(' + JSON.stringify(id) + ', ' + JSON.stringify(o) + ');\n';
    tops[o.ed].push(id);
  }
  giro = giro.concat(JSON.parse(fs.readFileSync('radar/tools/_ed30_giro_' + e + '.json', 'utf8')));
}
for (const e of eds) code += 'ORDER.' + e + ' = _top(ORDER.' + e + ', ' + JSON.stringify(tops[e]) + ');\n';
code += "HOME_LEAD = 'waltz_onu_cuba_trump_ordem_29';\nHOME_ROW = ['brasil_onu_ficcao_lula_zona_paz_30','cuba_reacao_mundo_d28'];\n";
code += 'GIRO = ' + JSON.stringify(giro) + '.concat(GIRO).slice(0, 20);\n';
fs.writeFileSync(fonte, src.replace(/\s*$/, '\n') + code);
console.log('OK', Object.fromEntries(eds.map(e => [e, tops[e].length])), 'giro', giro.length);
