// Edição 29/12 19h, passada 2b: novas matérias verificadas nas buscas desta passada (acrescenta ao fim de _edicao.php).
const fs = require('fs');
const fonte = 'radar/_edicao.php';
let src = fs.readFileSync(fonte, 'utf8');
const mark = '\n/* ---- Edição 19h 29/12 (passada 2b) ---- */';
const i0 = src.lastIndexOf(mark); if (i0 >= 0) src = src.slice(0, i0);

const O = (ed, k, hora, o) => Object.assign({ ed, k, hora }, o);
const stories = {
  focus_ultimo_boletim_2026_ipca_27_29: O('economia', 'Economia', '28/12', {
    t: 'Focus eleva projeção de inflação para 5,38% em 2027 e reduz crescimento para 0,6%',
    sub: 'Último boletim do ano prevê Selic de 12,75% no fim de 2027 e IPCA de 5,21% em 2026.',
    resumo: 'O boletim Focus, do Banco Central, elevou a projeção de inflação para 2027 para 5,38% e reduziu a expectativa de crescimento para 0,6%. O mercado vê a Selic em 12,75% no fim de 2027, e o IPCA de 2026 em 5,21%. O boletim é a última edição de 2026.',
    fundo: [
      ['p', 'O mercado elevou a projeção de inflação para 2027 para 5,38% e reduziu a expectativa de crescimento para 0,6%, segundo o último boletim Focus do ano, divulgado pelo Banco Central no fim de dezembro. A pesquisa ouve instituições financeiras e consultorias sobre os principais indicadores da economia.'],
      ['h', 'Inflação e juros'],
      ['p', 'Para 2026, o boletim projeta IPCA de 5,21%. Para o fim de 2027, a expectativa para a Selic é de 12,75%, ou seja, a taxa básica de juros deve seguir em patamar alto no próximo ano.'],
      ['p', 'A alta da projeção de inflação para 2027 e a redução do crescimento indicam um cenário em que o custo do dinheiro continua pesando sobre a atividade econômica, segundo as reportagens sobre o boletim.'],
      ['h', 'O que vem agora'],
      ['p', 'A projeção de Selic depende das decisões do Copom no primeiro semestre do próximo ano, e o mercado vai acompanhar a evolução do IPCA em cada mês.'],
    ],
    fontes: [
      ['Agenda do Poder', 'https://agendadopoder.com.br/boletim-focus-mercado-eleva-projecao-de-inflacao-e-reduz-expectativa-de-crescimento-para-2027/'],
      ['Brasil 247', 'https://www.brasil247.com/economia/ultimo-focus-do-ano-projeta-inflacao-de-521-em-2026-e-selic-em-1275-em-2027/'],
      ['Brasil Inovador', 'https://brasilinovador.com.br/boletim-focus-eleva-projecao-de-inflacao-em-2027-para-538-e-reduz-pib-para-06/'],
    ],
  }),
  propag_minas_stf_mesa_29: O('regioes', 'Regiões', '29/12', {
    reg: 'mg', k: 'Regiões · Minas Gerais',
    t: 'Governo de Minas pede mesa de conciliação no STF para negociar ativos do Propag com a União',
    sub: 'O estado diz que o FNDR e os royalties da mineração bastam para cumprir a regra de abatimento da dívida.',
    resumo: 'O governo de Minas pediu ao STF uma mesa de conciliação com a União para negociar a entrada de ativos do estado no Propag. Minas diz que o FNDR e os royalties da mineração bastam para cumprir a regra de abatimento da dívida. A ação estava suspensa desde fevereiro.',
    fundo: [
      ['p', 'O governo de Minas Gerais pediu ao Supremo Tribunal Federal uma mesa de conciliação com a União para negociar a entrada de ativos do estado no Propag, o programa federal de renegociação de dívidas dos estados. Segundo o estado, o Fundo de Desenvolvimento Regional (FNDR) e os royalties da mineração bastam para cumprir a regra de abatimento da dívida.'],
      ['h', 'O que está em disputa'],
      ['p', 'A discussão gira em torno de como o estado vai cumprir a regra do Propag que trata do abatimento da dívida com a União. Minas argumenta que os recursos já existentes são suficientes, enquanto o estado quer que a União aceite ativos no programa, segundo a coluna do Estado de Minas.'],
      ['p', 'Dois dias após a ação do governo mineiro no STF, a Fazenda publicou regras do Propag que podem afetar o estado, segundo reportagem do O Fator.'],
      ['h', 'O processo no Supremo'],
      ['p', 'Em fevereiro, o STF suspendeu por 180 dias a ação em que Minas busca resolver a dívida com a União, segundo o Conjur. Em outra frente, o ministro Gilmar Mendes homologou um acordo que dá ao estado até março para comprovar a meta do ensino técnico no programa Juros por Educação.'],
      ['h', 'O que vem agora'],
      ['p', 'O pedido de mesa de conciliação depende de decisão do relator. Não há data para o julgamento da ação de fundo.'],
    ],
    fontes: [
      ['O Fator', 'https://ofator.com.br/informacao/governo-de-mg-pede-mesa-de-conciliacao-no-stf-para-negociar-ativos-do-propag/'],
      ['Conjur', 'https://conjur.com.br/2026-fev-12/stf-suspende-acao-em-que-minas-gerais-busca-resolver-divida-com-a-uniao/'],
      ['Estado de Minas', 'https://www.em.com.br/colunistas/bertha-maakaroun/2026/12/7558597-mateus-vai-ao-stf-para-forcar-uniao-a-aceitar-ativos-do-propag.html'],
    ],
  }),
  baralho_crime_preso_sp_29: O('regioes', 'Regiões', '29/12', {
    reg: 'ne', k: 'Regiões · Nordeste',
    t: 'Integrante do Baralho do Crime, suspeito de liderar quadrilha na Bahia, é preso em São Paulo',
    sub: 'O grupo é investigado por tráfico, homicídios e roubos no estado; a prisão ocorreu em território paulista.',
    resumo: 'Um integrante do Baralho do Crime, grupo investigado na Bahia, foi preso em São Paulo. Ele é suspeito de liderar uma quadrilha envolvida em tráfico, homicídios e roubos no estado.',
    fundo: [
      ['p', 'Um integrante do Baralho do Crime, grupo investigado na Bahia, foi preso em São Paulo. Ele é suspeito de liderar uma quadrilha envolvida em tráfico de drogas, homicídios e roubos na Bahia, segundo as reportagens sobre a prisão.'],
      ['h', 'Quem é o grupo'],
      ['p', 'As reportagens baianas identificam o suspeito como integrante do grupo, sem detalhar a estrutura da quadrilha.'],
      ['h', 'O que vem agora'],
      ['p', 'As reportagens não trazem detalhes sobre os próximos passos do caso.'],
    ],
    fontes: [
      ['A Tarde', 'https://atarde.com.br/policia/integrante-do-baralho-do-crime-baiano-e-preso-em-sao-paulo-1371712'],
      ['g1 BA', 'https://g1.globo.com/ba/bahia/noticia/integrante-do-baralho-do-crime-suspeito-de-liderar-quadrilha-envolvida-em-trafico-homicidios-e-roubos-na-ba-e-preso-em-sp.ghtml'],
    ],
  }),
};

let code = '\n/* ---- Edição 19h 29/12 (passada 2b) ---- */\n';
code += "EDICAO = {hora:'19h', data:'Terça, 29 de dezembro de 2026'};\n";
for (const id of Object.keys(stories)) {
  const o = stories[id];
  const o2 = Object.assign({}, o, { fundo: o.fundo.map(b => b[0] === 'h' ? '## ' + b[1] : b[1]).join('\n\n') });
  code += '_UO(' + JSON.stringify(id) + ', ' + JSON.stringify(o2) + ');\n';
}
code += "ORDER.economia = _top(ORDER.economia, " + JSON.stringify(['focus_ultimo_boletim_2026_ipca_27_29']) + ");\n";
code += "ORDER.regioes = _top(ORDER.regioes, " + JSON.stringify(['propag_minas_stf_mesa_29','baralho_crime_preso_sp_29']) + ");\n";

fs.writeFileSync(fonte, src.replace(/\s*$/, '\n') + code);
console.log('OK passada 2b: novas', Object.keys(stories).length);
