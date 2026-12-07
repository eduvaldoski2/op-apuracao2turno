// Leitor de print, com textos inventados no formato que o OCR devolve. node tests/painel/ler_test.cjs
'use strict';
const assert = require('node:assert');
// o site declara "type": "module"; o leitor é um script de navegador, então é carregado como texto
const modulo = { exports: {} };
new Function('module', require('node:fs').readFileSync(require('node:path').join(__dirname, '../../investimentos/ler.js'), 'utf8'))(modulo);
const { entende } = modulo.exports;
let n = 0; const ok = (a, b, o) => { assert.deepStrictEqual(a, b, o); n++; };
const so = r => r.itens.map(i => [i.tipo, i.lado, i.ticker, i.qtd, i.preco]);

const tela = (extra = {}) => {
  const v = Object.assign({ situacao: 'Aberta', lado: 'Venda', qtd: 'Quantidade enviada 7V', preco: 'Preço enviado R$ 12,34', estimado: 'Valor estimado R$ 86,38', mais: '' }, extra);
  return `10:00 (DB O\nx  Detalhesda Ordem P\nABCD3F\nR$ 86,38\nÀ Dia 5 de março de 2030, 10:00:00\nO ${v.situacao} ${v.lado}\nPreço atual R$ 11,90 4 0.05%\n${v.qtd}\n${v.preco}\nOperação ${v.lado}\nValidade Até cancelar\nModo O Swing Trade\n${v.estimado}\n${v.mais}\nIr para a página do ativo >`;
};
let r = entende(tela(), ['ABCD3']);
ok(r.formato, 'detalhe da ordem');
ok(so(r), [['ordem', 'V', 'ABCD3', 7, 12.34]], 'venda aberta; o preço atual não é o preço da ordem');
ok([r.itens[0].data, r.itens[0].nota], ['2030-03-05', []]);
ok(so(entende(tela({ lado: 'Compra' }), [])), [['ordem', 'C', 'ABCD3', 7, 12.34]], 'compra, código ainda desconhecido pelo painel');
ok(so(entende(tela({ qtd: 'Quantidade enviada' }), ['ABCD3'])), [['ordem', 'V', 'ABCD3', 7, 12.34]], 'selo ilegível: quantidade sai do valor estimado');
r = entende(tela({ situacao: 'Executada', mais: 'Preço médio R$ 12,40' }), ['ABCD3']);
ok(so(r), [['operacao', 'V', 'ABCD3', 7, 12.4]], 'executada, com o preço em que saiu');
r = entende(tela({ situacao: 'Executada' }), ['ABCD3']);
ok([so(r), r.itens[0].nota], [[['operacao', 'V', 'ABCD3', 7, 12.34]], ['confira o preço em que saiu']]);
ok(so(entende(tela({ situacao: 'Parcialmente executada', mais: 'Quantidade executada 3' }), ['ABCD3'])), [['operacao', 'V', 'ABCD3', 3, 12.34], ['ordem', 'V', 'ABCD3', 4, 12.34]]);
r = entende(tela({ situacao: 'Cancelada' }), ['ABCD3']);
ok([r.itens, r.aviso], [[], 'essa ordem está cancelada: não há o que registrar']);
// os formatos que já existiam continuam
ok(so(entende('Aberta 10h00 C\nABCD3\nQtd. 0 de 5\nPreço R$ 10,00', ['ABCD3'])), [['ordem', 'C', 'ABCD3', 5, 10]], 'lista de ordens');
ok(so(entende('Saldo\nR$ 1.234,56', [])), [['saldo', '', '', 0, 1234.56]], 'saldo');
r = entende('Saldo em conta R$ 4.480,16\nLançamentos futuros R$ -2.026,59\nGarantia livre R$ 5.029,80', []);
ok(r.itens.find(i=>i.tipo==='saldo').preco, 2453.57,'saldo projetado');
ok(r.itens.find(i=>i.campo==='garantia_livre').preco,5029.80,'garantia separada');
ok(entende('Saldo reservado R$ 100,00\nGarantia livre R$ 200,00',[]).itens.some(i=>i.tipo==='saldo'),false,'saldo reservado não vira caixa');
ok(entende('Saldo em conta R$ 100,00',[]).itens.some(i=>i.tipo==='saldo'),false,'saldo atual sozinho não substitui o projetado');
console.log(`${n} verificações, nenhuma falha`);
