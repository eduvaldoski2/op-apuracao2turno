// Edição 29/12 19h, passada 2d: atualização de matéria existente (Pix), preservando o corpo apurado antes.
const fs = require('fs'), vm = require('vm'), cp = require('child_process');
const fonte = 'radar/_edicao.php';
let src = fs.readFileSync(fonte, 'utf8');
const mark = '\n/* ---- Edição 19h 29/12 (passada 2d) ---- */';
const i0 = src.lastIndexOf(mark); if (i0 >= 0) src = src.slice(0, i0);
const prevTxt = cp.execSync('git show bcab6861:radar/_edicao.php', { maxBuffer: 200 * 1024 * 1024 }).toString().replace(/^<\?php.*?\?>\s*/s, '');
const pc = {}; vm.runInNewContext(prevTxt + '\n;this.R={S:S};', pc);
const PS = pc.R.S;
const id = 'pix_emprestimos_bc_custo_total_d29';
const prev = PS[id]; if (!prev) throw new Error('sem texto anterior: ' + id);
const lede = 'O Banco Central passa a exigir autorização prévia do cliente para que instituições exibam ofertas de empréstimo na tela de pagamento do Pix. A primeira oferta só pode aparecer pelo menos 24 horas depois do aval do cliente, e as regras valem a partir de 1º de julho de 2027, segundo o BC, que divulgou as normas no fim de dezembro.';
const corpo = prev.fundo.filter((b, i) => !(i === 0 && b[0] === 'p'));
const fundo = [['p', lede]].concat(corpo).map(b => b[0] === 'h' ? '## ' + b[1] : (b[0] === 'ul' ? b[1].map(x => '- ' + x).join('\n') : b[1])).join('\n\n');
const fontes = [['g1 (economia)', 'https://g1.globo.com/economia/noticia/2026/12/29/banco-central-vai-exigir-autorizacao-previa-para-oferecer-emprestimo-no-pix.ghtml'], ['Jornal da Paraíba', 'https://jornaldaparaiba.com.br/cotidiano/emprestimo-pelo-pix-banco-central-divulga-novas-regras-para-proteger-consumidor']].concat((prev.fontes || []));
const seen = new Set(); const fontesU = fontes.filter(([n, u]) => (seen.has(u) ? false : (seen.add(u), true)));
const o = { ed: 'economia', k: 'Economia', hora: '28/12',
  t: 'Banco Central exige autorização prévia para oferta de empréstimo na tela do Pix',
  sub: 'Pela regra, a primeira oferta só aparece 24 horas depois do aval do cliente; valem a partir de 1º de julho de 2027.',
  resumo: 'O Banco Central passa a exigir autorização prévia do cliente para exibir ofertas de empréstimo na tela de pagamento do Pix. A primeira oferta só pode aparecer 24 horas depois do aval, e a regra começa a valer em 1º de julho de 2027.',
  fundo, fontes: fontesU, upd: 'BC define regras: autorização prévia, 24 horas de espera e custo total informado; valem a partir de 1º de julho de 2027.' };
let code = '\n/* ---- Edição 19h 29/12 (passada 2d) ---- */\nEDICAO = {hora:\'19h\', data:\'Terça, 29 de dezembro de 2026\'};\n';
code += '_UO(' + JSON.stringify(id) + ', ' + JSON.stringify(o) + ');\n';
fs.writeFileSync(fonte, src.replace(/\s*$/, '\n') + code);
console.log('OK passada 2d: pix');
