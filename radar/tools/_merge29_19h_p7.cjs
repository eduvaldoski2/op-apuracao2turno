// Edição 29/12 19h, passada 2f: atualizações de matérias existentes (Paraguai/Ueno e incêndios no Pará), preservando o corpo anterior.
const fs = require('fs'), vm = require('vm'), cp = require('child_process');
const fonte = 'radar/_edicao.php';
let src = fs.readFileSync(fonte, 'utf8');
const mark = '\n/* ---- Edição 19h 29/12 (passada 2f) ---- */';
const i0 = src.lastIndexOf(mark); if (i0 >= 0) src = src.slice(0, i0);
const prevTxt = cp.execSync('git show bcab6861:radar/_edicao.php', { maxBuffer: 200 * 1024 * 1024 }).toString().replace(/^<\?php.*?\?>\s*/s, '');
const pc = {}; vm.runInNewContext(prevTxt + '\n;this.R={S:S};', pc);
const PS = pc.R.S;
const dedupe = (arr) => { const seen = new Set(); return arr.filter(([n, u]) => (seen.has(u) ? false : (seen.add(u), true))); };
const up = (id, lede, o) => {
  const prev = PS[id]; if (!prev) throw new Error('sem texto anterior: ' + id);
  const corpo = prev.fundo.filter((b, i) => !(i === 0 && b[0] === 'p'));
  const fundo = [['p', lede]].concat(corpo).map(b => b[0] === 'h' ? '## ' + b[1] : (b[0] === 'ul' ? b[1].map(x => '- ' + x).join('\n') : b[1])).join('\n\n');
  return Object.assign({}, o, { fundo, fontes: dedupe((o.fontes || []).concat(prev.fontes || [])) });
};
const itens = {
  paraguai: up('paraguai',
    'A Promotoria do Paraguai ordenou a prisão de ex-dirigentes do Instituto de Previdência Social (IPS), entre eles Jorge Brítez e outros oito, no âmbito do caso Ueno Bank. Peña foi ao Ministério Público para audiência com a promotoria, segundo reportagens que circularam nesta terça-feira (29).',
    { ed: 'mundo', k: 'Mundo', hora: '29/12',
      t: 'Paraguai ordena prisão de ex-dirigentes da Previdência no caso Ueno Bank',
      sub: 'Entre os presos estão o ex-presidente do IPS Jorge Brítez e outros oito ex-executivos, no caso que derrubou Peña.',
      resumo: 'A Promotoria do Paraguai ordenou a prisão de ex-dirigentes do Instituto de Previdência Social (IPS), entre eles Jorge Brítez, no caso Ueno Bank. O caso levou à saída do presidente Santiago Peña, que agora presta depoimento ao Ministério Público.',
      fontes: [['CNN Brasil', 'https://www.cnnbrasil.com.br/internacional/paraguai-ordena-prisao-de-ex-dirigentes-da-previdencia-no-caso-ueno-bank/'], ['Times Brasil', 'https://timesbrasil.com.br/mundo/ministerio-publico-do-paraguai-determina-prisao-de-ex-presidente-da-previdencia-em-investigacao-sobre-ueno-bank/']],
      upd: 'Promotoria ordena prisão de ex-dirigentes do IPS, entre eles Jorge Brítez, no caso Ueno Bank.' }),
  pa_defesa_forcas_armadas_incendios_09: up('pa_defesa_forcas_armadas_incendios_09',
    'Seis aviões Air Tractor, usados no lançamento de água, passam a atuar a partir desta terça-feira (29) no combate aos incêndios da Reserva Extrativista Verde para Sempre, em Porto de Moz (PA), uma das principais origens da fumaça que chega a Santarém. Outras duas aeronaves permanecem em Santarém, segundo o Ministério do Meio Ambiente.',
    { ed: 'regioes', reg: 'norte', k: 'Regiões · Norte', hora: '29/12',
      t: 'Ministério reforça combate ao fogo em Porto de Moz; seis aviões atuam na Resex Verde para Sempre',
      sub: 'Governo informa que 295 incêndios florestais foram extintos no Pará; 1.141 profissionais foram mobilizados no estado.',
      resumo: 'Seis aviões Air Tractor passam a atuar nesta terça-feira (29) no combate aos incêndios na Reserva Verde para Sempre, em Porto de Moz, no Pará. O Ministério do Meio Ambiente informa que 295 incêndios florestais foram extintos no estado, com 1.141 profissionais mobilizados.',
      fontes: [['Agência Brasil', 'https://agenciabrasil.ebc.com.br/meio-ambiente/noticia/2026-12/ministerio-reforca-combate-em-areas-que-levam-fumaca-santarem']],
      upd: 'Seis aviões passam a atuar em Porto de Moz; 295 incêndios extintos no Pará e 1.141 profissionais mobilizados.' }),
};
let code = '\n/* ---- Edição 19h 29/12 (passada 2f) ---- */\nEDICAO = {hora:\'19h\', data:\'Terça, 29 de dezembro de 2026\'};\n';
for (const id of Object.keys(itens)) code += '_UO(' + JSON.stringify(id) + ', ' + JSON.stringify(itens[id]) + ');\n';
fs.writeFileSync(fonte, src.replace(/\s*$/, '\n') + code);
console.log('OK passada 2f:', Object.keys(itens).join(', '));
