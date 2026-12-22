// Passada 2 da edição das 11h de 22/12: atualizações e novidades verificadas (ver _ed22_11h_p4.json).
const fs = require('fs');
const root = 'radar/';
let raw = fs.readFileSync(root + 'tools/_ed22_11h_p4.json', 'utf8');
const fixes = [
 ['A base foi arrendada aos Estados Unidos em 1903, e Cuba reivindica sua devolução desde então. Para Havana, a presença militar americana é uma ocupação. Para Washington, a base segue como enclave estratégico no Caribe.', 'A base foi arrendada aos Estados Unidos em 1903, e Cuba reivindica sua devolução desde então.'],
 [' Para quem acompanha processos de grande repercussão, a principal dúvida é se uma decisão individual pode ser mantida mesmo quando a maioria dos colegas discorda dela.', ''],
 [' A exigência de emissão de documentos e de apuração em novo formato pesava mais sobre empresas com menos estrutura de contabilidade.', ''],
 ['Uma reportagem do g1 publicada em 20 de dezembro, com título que aponta o mesmo efeito, diz que entidades empresariais avaliam que o prazo extra ajuda pequenas e médias empresas a se adaptar aos novos sistemas.', 'Uma reportagem do g1 de 20 de dezembro tem como título que entidades empresariais avaliam que o adiamento ajuda pequenas e médias empresas a se adaptar.'],
 [' O conflito interno mostra que a decisão tem efeito direto sobre o cenário de 2030, já que Tarcísio é apontado como nome da direita para a sucessão presidencial.', ''],
 ['No MDB, a reportagem registra que Renan Filho fica com os Transportes, Jader Filho com as Comunicações e Isnaldo Bulhões com a SRI, além da liderança do governo no Congresso com Marcelo Castro.', 'A JCAM informa que o acordo fechado com o MDB prevê Renan Filho nos Transportes, Jader Filho nas Comunicações e Isnaldo Bulhões na SRI, com a liderança do governo no Congresso com Marcelo Castro. Outra reportagem, porém, ainda aponta a SRI como disputa do partido.'],
 ['é o ponto mais travado da negociação.', 'é um dos pontos mais travados da negociação.'],
 ['A Arquidiocese de São Paulo é uma das maiores do país, e seu arcebispo tem peso na vida religiosa da capital e em debates públicos da Igreja Católica. A nomeação define quem comanda a diocese a partir de fevereiro, o que tende a orientar a agenda pastoral e a relação com as paróquias e com o poder público.', 'A nomeação define quem comanda a arquidiocese da capital paulista a partir de fevereiro.'],
 [', e a mudança estava prevista para acontecer neste ano.', '.'],
 ['Até a posse, em fevereiro de 2027, a arquidiocese seguirá com o atual comando e a transição será preparada pela Santa Sé e pela própria diocese.', 'Até a posse, em fevereiro de 2027, a arquidiocese segue sob o comando atual.'],
 ['Pela manhã, ainda na segunda, uma nova execução foi registrada por volta das 5h30, e a polícia não confirma se essa vítima é a mesma do corpo encontrado depois.', 'Pela manhã, ainda na segunda, uma nova execução foi registrada por volta das 5h30; a reportagem da A Tarde não diz se essa vítima é a mesma do corpo encontrado depois.'],
 [' O governo tem usado a fiscalização tributária como instrumento contra empresas que operam no mercado de apostas sem cumprir as regras do país.', ''],
 ['O lote é chamado de residual porque reúne pendências que não entraram nas etapas anteriores. A Receita diz que ele inclui declarações de 2026 entregues fora do prazo, declarações cujas pendências foram resolvidas e valores residuais de exercícios anteriores.', 'A Receita diz que o lote inclui declarações de 2026 entregues fora do prazo, declarações cujas pendências foram resolvidas e valores residuais de exercícios anteriores.'],
 ['"name_fim"', '"name_fim"']
];
for (const [a, b] of fixes) { if (raw.includes(a)) raw = raw.split(a).join(b); else console.error('não achou:', a.slice(0, 70)); }
let items = JSON.parse(raw).filter(it => it.id !== 'metro_salvador_linha1_22');
// JCAM como fonte adicional da passada de ministérios
items = items.map(it => it.id === 'lula_republicanos_ministerios_22' ? Object.assign(it, {fontes: [...it.fontes, ['JCAM', 'https://jcam.com.br/noticias/lula-fecha-acordo-com-mdb-e-define-tres-nomes-para-ministerios-em-2027/']]}) : it);

let src = fs.readFileSync(root + '_edicao.php', 'utf8');
const mark = '\n/* ---- Edição 11h 22/12 (passada 4) ---- */';
const i0 = src.lastIndexOf(mark); if (i0 >= 0) src = src.slice(0, i0);
let code = mark + "\nEDICAO = {hora:'11h', data:'Terça, 22 de dezembro de 2026'};\n";
const ord = { politica: [], economia: [], mundo: [], regioes: [] };
for (const it of items) {
  const o = {ed: it.ed, k: it.k, hora: it.hora, t: it.t, sub: it.sub, resumo: it.resumo, fundo: it.fundo, fontes: it.fontes};
  if (it.reg) o.reg = it.reg; if (it.dado) o.dado = it.dado; if (it.upd) o.upd = it.upd;
  code += '_UO(' + JSON.stringify(it.id) + ', ' + JSON.stringify(o) + ');\n';
  ord[it.ed].push(it.id);
  // o item muda de editoria: tira do ORDER antigo para não violar ed ≠ ORDER
  for (const k of Object.keys(ord)) if (k !== it.ed) code += `ORDER.${k} = ORDER.${k}.filter(function(i){return i!==${JSON.stringify(it.id)};});\n`;
}
for (const k of Object.keys(ord)) code += `ORDER.${k} = _top(ORDER.${k}, ${JSON.stringify(ord[k])});\n`;
code += `HOME_LEAD = ${JSON.stringify('fux_fachin_filtro_acoes_17')};\nHOME_ROW = ${JSON.stringify(['cuba_exercicios_guantanamo_22', 'reforma_custo_fiscal_dois_meses_22'])};\n`;
const cut = (s, n) => s.length > n ? s.slice(0, n - 2).replace(/\s+\S*$/, '') + '…' : s;
const giro = items.filter(it => ['lula_republicanos_ministerios_22', 'ir_lote_residual_498_22', 'papa_leao_odilo_carta_08b', 'operacao_blefe_apostas_15', 'salvador_piraja_chacina_20'].includes(it.id)).map(it => [cut(it.t, 90), cut(it.sub, 170), it.fontes[0][0].replace(/\s*\(.*$/, ''), it.fontes[0][1], '', it.id]);
code += 'GIRO = ' + JSON.stringify(giro) + '.concat(GIRO).slice(0,20);\n';
fs.writeFileSync(root + '_edicao.php', src.replace(/\s*$/, '\n') + code);
const wc = (s) => String(s).split(/\s+/).filter(Boolean).length;
console.log('itens passada 2:', items.length);
for (const it of items) console.log(it.id, wc(it.fundo), 'palavras;', it.fontes.length, 'fontes', it.upd ? '(atualização)' : '(nova)');
