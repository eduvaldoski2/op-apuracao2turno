// Edição das 15h de 22/12, passada 1: mescla _ed22_15h_p1.json ao radar/_edicao.php (padrão das passadas anteriores).
const fs = require('fs');
const root = 'radar/';
const items = ['_ed22_15h_p1.json', '_ed22_15h_p2.json'].filter(f => fs.existsSync(root + 'tools/' + f)).flatMap(f => JSON.parse(fs.readFileSync(root + 'tools/' + f, 'utf8')));
let src = fs.readFileSync(root + '_edicao.php', 'utf8');
const mark = '\n/* ---- Edição 15h 22/12 (passadas 1 e 2) ---- */';
const i0 = src.lastIndexOf(mark); if (i0 >= 0) src = src.slice(0, i0);
let code = mark + "\nEDICAO = {hora:'15h', data:'Terça, 22 de dezembro de 2026'};\n";
const ord = { politica: [], economia: [], mundo: [], regioes: [] };
for (const it of items) {
  const o = {ed: it.ed, k: it.k, hora: it.hora, t: it.t, sub: it.sub, resumo: it.resumo, fundo: it.fundo, fontes: it.fontes};
  if (it.reg) o.reg = it.reg; if (it.dado) o.dado = it.dado; if (it.upd) o.upd = it.upd;
  code += '_UO(' + JSON.stringify(it.id) + ', ' + JSON.stringify(o) + ');\n';
  ord[it.ed].push(it.id);
  for (const k of Object.keys(ord)) if (k !== it.ed) code += `ORDER.${k} = ORDER.${k}.filter(function(i){return i!==${JSON.stringify(it.id)};});\n`;
}
for (const k of Object.keys(ord)) if (ord[k].length) code += `ORDER.${k} = _top(ORDER.${k}, ${JSON.stringify(ord[k])});\n`;
code += `HOME_LEAD = ${JSON.stringify('pf_aposta_fugaz_flavio_22')};\nHOME_ROW = ${JSON.stringify(['marcos_pereira_recusa_ministerio_22', 'bolsonaro_pede_reducao_pena_17'])};\n`;
const cut = (s, n) => s.length > n ? s.slice(0, n - 2).replace(/\s+\S*$/, '') + '…' : s;
const giro = items.slice(0, 6).map(it => [cut(it.t, 90), cut(it.sub, 170), it.fontes[0][0].replace(/\s*\(.*$/, ''), it.fontes[0][1], '', it.id]);
code += 'GIRO = ' + JSON.stringify(giro) + '.concat(GIRO).slice(0,20);\n';
fs.writeFileSync(root + '_edicao.php', src.replace(/\s*$/, '\n') + code);
console.log('itens:', items.length);
