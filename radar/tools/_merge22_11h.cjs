// Mescla a edição das 11h de 22/12 (passada 1) ao radar/_edicao.php, atualiza capa, Giro e pautas.
const fs = require('fs');
const root = 'radar/';
let raw = fs.readFileSync(root + 'tools/_ed22_11h.json', 'utf8').replace(/,"upd":true/g, '');
const fixes = [
 ['uma estimativa do jornal O Tempo, sem caráter oficial, chega a cerca de R$ 377 milhões', 'uma estimativa não oficial chega a cerca de R$ 377 milhões'],
 ['Proposta do STJ de 2014 foi reduzida de 82 para 48 cadeiras; O Tempo estima até R$ 377 milhões por ano com servidores e cargos em comissão.', 'Proposta do STJ de 2014 foi reduzida de 82 para 48 cadeiras; estimativa não oficial chega a R$ 377 milhões por ano com servidores e comissionados.'],
 ['O jornal O Tempo estima', 'Uma estimativa não oficial estima'],
 ['O Tempo estima', 'Estimativa não oficial'],
 ['Segundo a CNN Brasil, o ataque foi um confronto com o Bonde do Maluco (BDM), facção ligada ao PCC.', 'O ataque foi um confronto com o Bonde do Maluco (BDM), facção ligada ao PCC.'],
 ['O texto aprovado não fala em juiz: os novos postos são de desembargador, o que muda a responsabilidade de julgamento em segunda instância.', 'Os novos postos são de desembargador federal, e não de juiz.'],
 [' O tribunal entra em recesso no fim do ano.', ''],
 ['Para advogados que atuam em causas de repercussão, o resultado é a insegurança sobre qual regra vale. Para o Congresso e os partidos, o efeito é a dificuldade de prever o que o STF fará com leis aprovadas.', 'O resultado é a incerteza sobre qual regra vale até o julgamento.'],
 [' O discurso é a resposta esperada de um governo que sofre com a pressão externa, mas as falas oficiais também servem para mostrar à população que o Estado está organizado.', ''],
 [' Essa ambiguidade explica por que a movimentação militar gera leituras opostas: para uns, é rotina; para outros, um sinal de preparação.', ''],
 [' Os ataques à infraestrutura civil são o principal ponto de atrito: o governo russo fala em infraestrutura civil atingida, e o governo ucraniano diz que a ponte é um alvo militar, por ser a via de abastecimento das tropas russas no sul.', ' Moscou fala em ataques contra infraestrutura “exclusivamente civil”.'],
 ['O teste dos cessar-fogos será a data de 24 de dezembro. Se a trégua for mantida, será a primeira pausa coordenada de combates no fim do ano; se houver ataques, a expectativa é de novas retaliações, como anunciou Putin.', 'A primeira prova dos cessar-fogos vem em 24 de dezembro, e Putin já prometeu respostas aos ataques contra a ponte.'],
 ['Em outro momento, o comando afirmou que o alvo era fazer a estrutura desabar no mar Negro.', 'O comando ucraniano também disse que seu objetivo era ver a ponte “no fundo do mar Negro”.'],
 ['O Consórcio Nordeste reúne os governadores dos nove estados da região para planejar políticas conjuntas em áreas como saúde, segurança, infraestrutura e clima. A presidência é rotativa, e cabe ao governante eleito conduzir as reuniões e a pauta conjunta durante o ano seguinte. Mitidieri assume a função no próximo ano, em meio a um cenário de seca mais severa.', 'O Consórcio Nordeste reúne os governadores da região. Mitidieri assume a presidência no próximo ano, em meio a um cenário de seca mais severa.'],
 ['A proposta ainda depende de pactuação entre os estados e de recursos federais e estaduais.', 'A reportagem não informa se o plano já tem fonte de recursos.'],
 ['O consórcio deve transformar as propostas em um plano comum de ação para o ano que vem.', 'O consórcio ainda vai discutir as propostas dos estados.'],
 [' A pressão recai sobre abastecimento urbano, produção agrícola e a segurança de cidades de porte médio, que dependem de reservatórios.', ''],
 ['Pessoas enquadradas nas restrições da Lei Antifacção, aprovada neste ano,', 'Pessoas enquadradas nas restrições da Lei Antifacção,'],
 ['A DW Brasil registra que os vetos tinham travado a indicação definitiva, e a saída encontrada foi um nome de consenso para um mandato curto.', 'A DW Brasil registra que os vetos têm dificultado a escolha do sucessor de Guterres.'],
 ['"name_placeholder"', '"name_placeholder"'],
 ['"Veja (agregada pelo coletor)"', '"Folha de S.Paulo"']
];
for (const [a, b] of fixes) { if (raw.includes(a)) raw = raw.split(a).join(b); else console.error('não achou:', a.slice(0, 60)); }
const items = JSON.parse(raw);
const wc = (s) => String(s).split(/\s+/).filter(Boolean).length;
const fundoW = (it) => wc(it.fundo);

// 1) bloco novo no fim do _edicao.php
let src = fs.readFileSync(root + '_edicao.php', 'utf8');
const mark = '\n/* ---- Edição 11h 22/12 (passada 1) ---- */';
const i0 = src.lastIndexOf(mark); if (i0 >= 0) src = src.slice(0, i0);
let code = mark + "\nEDICAO = {hora:'11h', data:'Terça, 22 de dezembro de 2026'};\n";
const ord = { politica: [], economia: [], mundo: [], regioes: [] };
const NOVO = [];
for (const it of items) {
  const o = {ed: it.ed, k: it.k, hora: it.hora, t: it.t, sub: it.sub, resumo: it.resumo, fundo: it.fundo, fontes: it.fontes};
  if (it.reg) o.reg = it.reg; if (it.dado) o.dado = it.dado; if (it.upd) o.upd = it.upd; if (it.fonteunica) o.fonteunica = true;
  code += '_UO(' + JSON.stringify(it.id) + ', ' + JSON.stringify(o) + ');\n';
  ord[it.ed].push(it.id);
  NOVO.push(it);
}
// 2) capa: destaque com 600+ palavras (lead e linha)
const lead = 'fux_fachin_filtro_acoes_17';
const row = ['cuba_exercicios_guantanamo_22', 'reforma_custo_fiscal_dois_meses_22'];
for (const k of Object.keys(ord)) {
  const top = ord[k];
  code += `ORDER.${k} = _top(ORDER.${k}, ${JSON.stringify(top)});\n`;
}
code += `HOME_LEAD = ${JSON.stringify(lead)};\nHOME_ROW = ${JSON.stringify(row)};\n`;
// 3) Giro: notas novas no topo
const cut = (s, n) => s.length > n ? s.slice(0, n - 2).replace(/\s+\S*$/, '') + '…' : s;
const giro = items.slice(0, 7).map(it => [cut(it.t, 90), cut(it.sub, 170), it.fontes[0][0].replace(/\s*\(.*$/, ''), it.fontes[0][1], '', it.id]);
code += 'GIRO = ' + JSON.stringify(giro) + '.concat(GIRO).slice(0,20);\n';
fs.writeFileSync(root + '_edicao.php', src.replace(/\s*$/, '\n') + code);
console.log('itens', items.length, 'ORDER', Object.entries(ord).map(([k, v]) => k + ':' + v.length).join(' '));
for (const it of items) console.log(it.id, fundoW(it), 'palavras;', it.fontes.length, 'fontes');

// 4) pautas
const pp = JSON.parse(fs.readFileSync(root + 'tools/pautas.json', 'utf8'));
const V = '2026-12-22-11h';
const set = {
 'ucrania-paz': {fato_novo: true, ultimo_fato: '22/12: ataques à ponte de Kerch e à ferrovia (19 e 20/12); Putin promete respostas; cessar-fogos de 24 a 26/12 e de 6 a 8/1 negociados com mediação dos EUA.', proximo: 'Teste da trégua de Natal (24/12) e resposta russa.', add: ['russia_ucrania_tregua_natal_20p2']},
 'congresso-novo': {fato_novo: true, ultimo_fato: '21/12: Senado aprovou 48 cargos de desembargador federal em cinco TRFs (PL 6.502/2026); falta sanção ou veto de Lula.', proximo: 'Sanção ou veto e calendário de 2027.', add: ['congresso_juiz_federal_21']},
 'economia-mercado': {fato_novo: true, ultimo_fato: '21/12: Toffoli homologou o adiamento da CBS, do IBS e do Imposto Seletivo para 1º de março de 2027; Dino levou o caso ao plenário físico (22/12).', proximo: 'Data do plenário físico, fixada por Fachin; IPCA-15 e PCE na quarta (23).', add: ['reforma_custo_fiscal_dois_meses_22']},
 'transicao-lula': {fato_novo: false},
};
for (const p of pp.pautas) {
  if (p.aberta === false) continue;
  p.verificada = V;
  const s = set[p.id];
  if (s) { p.fato_novo = s.fato_novo; if (s.ultimo_fato) p.ultimo_fato = s.ultimo_fato; if (s.proximo) p.proximo = s.proximo; if (s.add) p.materias = [...new Set([...(p.materias || []), ...s.add])]; }
  else p.fato_novo = false;
}
const VAR = [
 ['chefes de Estado', 'Cuba: EUA confirmam exercícios perto de Guantánamo (22/12); ONU: Pollard recomendada como interina (21/12); Bélgica e Espanha sem matéria nova nesta passada.'],
 ['vizinhos', 'Sem matéria nova nesta passada; Venezuela e Chile seguem nas pautas.'],
 ['guerras', 'Ucrânia: ataques à ponte de Kerch (19 e 20/12) e cessar-fogos de Natal.'],
 ['EUA, China', 'EUA: exercícios perto de Cuba (22/12); sem outra matéria nova nesta passada.'],
 ['economia e finanças', 'Sem matéria nova nesta passada.'],
 ['Planalto', 'Ministros do MDB (Renan Filho, Jader Filho, Isnaldo Bulhões); indulto de Natal: minuta com exclusões (22/12).'],
 ['Congresso', 'Senado aprovou 48 cargos de desembargador federal (21/12).'],
 ['Judiciário', 'STF: Fux, Gilmar e Mendonça (vista na segunda, 21/12); Fachin promete providências; reforma tributária levada ao plenário físico por Dino.'],
 ['partidos, eleições', 'Datafolha: só 16% dizem que a economia melhorou (22/12); sem outra matéria nova nesta passada.'],
 ['Banco Central', 'Adiamento da CBS e do IBS homologado (21/12); pauta de economia atualizada.'],
 ['Regiões', 'Nordeste: chacina em Pirajá (Salvador) e Consórcio Nordeste; Aracaju sem matéria nesta passada; SP: arcebispo de São Paulo sem matéria publicada ainda.'],
 ['Pautas abertas', 'Pautas P0/P1 conferidas; fatos novos em transicao-lula (22/12), ucrania-paz, congresso-novo e economia-mercado.'],
];
for (const v of pp.varredura) {
  const hit = VAR.find(([k]) => (v.tema || '').includes(k));
  v.feita = V; v.achado = hit ? hit[1] : (v.achado || 'nada novo');
}
fs.writeFileSync(root + 'tools/pautas.json', JSON.stringify(pp, null, 1) + '\n');
console.log('pautas e varreduras atualizadas');
