// Edição 29/12 19h, passada 2: acrescenta novas e atualizações ao fim de _edicao.php (últimas atribuições prevalecem).
const fs = require('fs');
const fonte = 'radar/_edicao.php';
let src = fs.readFileSync(fonte, 'utf8');
const mark = '\n/* ---- Edição 19h 29/12 (passada 2) ---- */';
const i0 = src.lastIndexOf(mark); if (i0 >= 0) src = src.slice(0, i0);

const O = (ed, k, hora, o) => Object.assign({ ed, k, hora }, o);
const REG = 'Regiões', MUN = 'Mundo', POL = 'Política', ECO = 'Economia';

const stories = {
  light_rio_apagao_calor_29: O('regioes', REG, '29/12', {
    reg: 'rj', k: 'Regiões · Rio de Janeiro',
    t: 'Calor derruba energia de dezenas de milhares de clientes no Rio; Light diz que ocorrências seguem',
    sub: 'Copacabana e Ipanema concentram os casos; reportagens falam em 38 mil a 40 mil clientes sem luz nesta terça-feira.',
    resumo: 'Mais de 38 mil clientes da Light seguiam sem energia no Rio nesta terça-feira (29), em meio à onda de calor, segundo reportagens do dia. Copacabana e Ipanema concentram o maior número de ocorrências. A concessionária atualiza o mapa de ocorrências ao longo do dia.',
    fundo: [
      ['p', 'Mais de 38 mil clientes da Light seguiam sem energia elétrica no Rio de Janeiro nesta terça-feira (29), em meio à onda de calor que atinge a cidade. Os números variam ao longo do dia: no fim da manhã, o Mapa de Ocorrências da concessionária registrava cerca de 40 mil clientes afetados, com Copacabana e Ipanema concentrando a maioria dos casos.'],
      ['h', 'Calor e sobrecarga'],
      ['p', 'Reportagens do Metrópoles e da Revista Oeste atribuem a falta de luz à sobrecarga do sistema durante o calor extremo, que já tem o Rio em nível máximo de alerta havia dias. O Estado de Minas publicou o tema com a informação de que o calor sobrecarrega o sistema.'],
      ['h', 'O que a Light informa'],
      ['p', 'A Light divulga o balanço pelo Mapa de Ocorrências, atualizado ao longo do dia. Uma reportagem do Diário Carioca traz a informação de que o plano da concessionária trata 43 mil clientes sem luz como normalidade.'],
      ['h', 'O que vem agora'],
      ['p', 'Enquanto o calor durar, a tendência é de novas ocorrências, sobretudo em áreas de maior consumo. Não há previsão oficial de normalização total do fornecimento, e o número de clientes sem luz depende do mapa atualizado da concessionária.'],
    ],
    fontes: [
      ['Metrópoles', 'https://www.metropoles.com/brasil/rio-onda-de-calor-agrava-apagao-e-mais-de-38-mil-clientes-seguem-sem-luz'],
      ['O Dia', 'https://odia.ig.com.br/rio-de-janeiro/2026/12/7335578-mais-de-mil-clientes-estao-sem-energia-eletrica-no-rio-nesta-terca.html'],
      ['Diário Carioca', 'https://www.diariocarioca.com/2026/12/29/brasil/plano-light-normalidade-apagao/'],
    ],
  }),
  negatio_golpe_falso_advogado_29: O('regioes', REG, '29/12', {
    reg: 'ne', k: 'Regiões · Nordeste',
    t: 'Polícia de Pernambuco prende grupo acusado de golpe do falso advogado com prejuízo de R$ 579 mil',
    sub: 'Operação Negatio identificou 14 suspeitos que usavam fotos de advogados e dados reais de processos para enganar vítimas.',
    resumo: 'A Polícia Civil de Pernambuco deflagrou nesta terça-feira (29) a Operação Negatio contra um esquema de golpes aplicado por WhatsApp. A investigação identificou 14 suspeitos e um prejuízo superior a R$ 579 mil às vítimas no estado.',
    fundo: [
      ['p', 'A Polícia Civil de Pernambuco deflagrou nesta terça-feira (29) a Operação de Repressão Qualificada Negatio contra um esquema de golpes aplicado por WhatsApp. A investigação identificou 14 suspeitos e aponta prejuízo superior a R$ 579 mil às vítimas no estado.'],
      ['h', 'Como o golpe funcionava'],
      ['p', 'O grupo entrava em contato com as vítimas por aplicativos de mensagens, usando fotografias de advogados e informações verdadeiras de processos judiciais. A combinação dava credibilidade ao contato e fazia a vítima acreditar que o interlocutor atuava em causa dela.'],
      ['p', 'O prejuízo total informado pela polícia passa de R$ 579 mil.'],
      ['h', 'O que vem agora'],
      ['p', 'Novas prisões e denúncias dependem da análise do material apreendido na operação.'],
    ],
    fontes: [
      ['Diário de Pernambuco', 'https://www.diariodepernambuco.com.br/pernambuco/2026/12/11732681-golpe-do-falso-advogado-investigacao-identifica-14-suspeitos-e-prejuizo-de-rs-579-mil.html'],
    ],
  }),
  pm_petrolina_biesp_29: O('regioes', REG, '29/12', {
    reg: 'ne', k: 'Regiões · Nordeste',
    t: 'PM é encontrado morto no 2º Biesp de Petrolina; a causa da morte está sendo apurada',
    sub: 'Policial estava de serviço e integra a unidade há oito anos; a unidade teve três policiais presos após o sumiço de um jovem.',
    resumo: 'Um policial militar foi encontrado morto no 2º Batalhão Integrado Especializado (Biesp), em Petrolina, no Sertão pernambucano, nesta terça-feira (29). A PM diz que ele não era alvo de investigações. A causa da morte está sendo apurada.',
    fundo: [
      ['p', 'Um policial militar foi encontrado morto no 2º Batalhão Integrado Especializado (Biesp), em Petrolina, no Sertão de Pernambuco, nesta terça-feira (29). Segundo a Polícia Militar de Pernambuco (PMPE), o militar estava de serviço no momento do ocorrido e integrava a unidade havia oito anos.'],
      ['h', 'O contexto da unidade'],
      ['p', 'A mesma unidade teve três policiais presos após o sumiço de um jovem, segundo o Diário de Pernambuco. Não há relação informada entre a morte desta terça e as prisões anteriores.'],
      ['h', 'O que se sabe e o que falta'],
      ['p', 'A PM afirma que o policial não era alvo de investigações. A causa da morte está sendo apurada e depende de perícia e da investigação da polícia.'],
      ['h', 'O que vem agora'],
      ['p', 'Os resultados da perícia vão definir a causa da morte. A investigação deve ouvir colegas de unidade e revisar o serviço do dia.'],
    ],
    fontes: [
      ['Diário de Pernambuco', 'https://www.diariodepernambuco.com.br/pernambuco/2026/12/11732687-pm-e-encontrado-morto-em-batalhao-de-petrolina-unidade-teve-tres-policiais-presos-apos-sumico-de-jovem.html'],
    ],
  }),
  guterres_cuba_conselho_29: O('mundo', MUN, '29/12', {
    t: 'Guterres condena ataque dos EUA a Cuba enquanto Conselho de Segurança da ONU se reúne de emergência',
    sub: 'Secretário-geral da ONU reage à ofensiva americana; o Conselho debate o caso em sessão marcada para esta terça-feira.',
    resumo: 'O secretário-geral da ONU, António Guterres, condenou o ataque dos Estados Unidos a Cuba, e o Conselho de Segurança se reúne de emergência nesta terça-feira (29). O embaixador americano Mike Waltz defende a operação como ordem de Trump para proteger o território dos EUA.',
    fundo: [
      ['p', 'O secretário-geral da ONU, António Guterres, condenou o ataque dos Estados Unidos a Cuba, e o Conselho de Segurança da organização se reuniu de emergência nesta terça-feira (29). A ofensiva americana é o principal tema da sessão, que discute a situação em Cuba.'],
      ['h', 'A posição da ONU'],
      ['p', 'A condenação de Guterres se soma à de países como o Brasil, o Canadá e o México, que pediram respeito à soberania cubana. Na mesma sessão, o embaixador dos Estados Unidos, Mike Waltz, afirmou que Trump ordenou o ataque para proteger o território americano e que a operação não deixou vítimas civis ou militares cubanas.'],
      ['h', 'O que vem agora'],
      ['p', 'A sessão de emergência não tem data para desdobramento em resolução. O próximo passo depende da votação entre os membros do conselho, que tem poder de veto de cinco países permanentes, entre eles os Estados Unidos.'],
    ],
    fontes: [
      ['RTP (Portugal)', 'https://www.rtp.pt/noticias/mundo/guterres-condena-ataque-a-cuba_e1788298'],
      ['Agência Brasil', 'https://agenciabrasil.ebc.com.br/radioagencia-nacional/internacional/audio/2026-12/conselho-de-seguranca-da-onu-discute-ataque-dos-eua-cuba'],
      ['Correio do Povo', 'https://www.correiodopovo.com.br/not%C3%ADcias/mundo/embaixador-dos-eua-na-onu-insiste-que-trump-ordenou-atacar-cuba-para-proteger-seu-pais-1.1776600'],
    ],
  }),
  // ATUALIZADAS
  papa_leao_cao_max_d29: O('mundo', MUN, '28/12', {
    t: 'Papa Leão XIV recebe o chow-chow Max, que vai ficar aos cuidados da equipe da Santa Sé',
    sub: 'Filhote de seis meses foi doado de forma anônima; o Vaticano diz que o cão não será animal de estimação do papa.',
    resumo: 'O papa Leão XIV recebeu no Vaticano um filhote de chow-chow de seis meses chamado Max, doado por uma pessoa que não quis se identificar. O Vaticano informa que o cão não será animal de estimação do papa e que os cuidados serão divididos entre a equipe pessoal dele.',
    fundo: [
      ['p', 'O papa Leão XIV recebeu no Vaticano um filhote de chow-chow de seis meses chamado Max, doado por uma pessoa que não quis se identificar. O Vatican News informou que o papa autorizou a chegada do animal, mas que ele não será animal de estimação do pontífice.'],
      ['h', 'Quem vai cuidar do cão'],
      ['p', 'Os cuidados vão ser divididos entre os dois secretários pessoais do papa e cinco freiras de um instituto religioso, segundo o Vatican News. A família pontifícia divide a responsabilidade pelo animal.'],
      ['h', 'O que vem agora'],
      ['p', 'Não há anúncio de outras medidas sobre o animal.'],
    ],
    fontes: [
      ['Folha (Bom pra Cachorro)', 'https://www1.folha.uol.com.br/blogs/bom-pra-cachorro/2026/12/conheca-max-cachorro-dado-ao-papa-leao-14-e-que-agora-mora-no-vaticano.shtml'],
    ],
    upd: 'Vaticano confirma que Max não será pet do papa; cuidados ficam com a rotina da Santa Sé.',
  }),
  esplanada_confirmados_lula4_23: O('politica', POL, '29/12', {
    t: 'Lula confirma 20 de 41 ministros e prepara a maior Esplanada desde a redemocratização',
    sub: 'Camilo Santana vai para a Casa Civil e Chagas Vieira e Gilberto Carvalho completam a equipe; faltam 21 nomes.',
    resumo: 'Lula já confirmou 20 dos 41 ministros previstos para o quarto mandato, segundo o Folha do Estado. Camilo Santana vai para a Casa Civil, e Chagas Vieira e Gilberto Carvalho completam a equipe. Faltam 21 nomes, e a posse está marcada para 5 de janeiro de 2027.',
    fundo: [
      ['p', 'O presidente Lula confirmou 20 dos 41 ministros previstos para o quarto mandato e prepara a maior Esplanada desde a redemocratização. Camilo Santana foi anunciado para a Casa Civil, junto com outros nomes para a equipe do núcleo do governo.'],
      ['h', 'Os nomes da Casa Civil'],
      ['p', 'Camilo Santana anunciou, pelas redes sociais, Chagas Vieira para o cargo de secretário e Gilberto Carvalho para a equipe da Casa Civil. A informação foi confirmada pela imprensa e aparece em reportagens do Estadão e do Diário de Pernambuco.'],
      ['h', 'O restante da lista'],
      ['p', 'Além da Casa Civil, o núcleo de confirmados inclui Rui Costa, em Minas e Energia, e Gleisi Hoffmann, no MDS, segundo anúncio de dezembro. Benedita da Silva foi confirmada em nova pasta.'],
      ['h', 'O que vem agora'],
      ['p', 'Faltam 21 nomes do primeiro escalão, e a posse de todos está marcada para 5 de janeiro de 2027. A negociação com partidos da base segue aberta.'],
    ],
    fontes: [
      ['Diário de Pernambuco', 'https://www.diariodepernambuco.com.br/brasil/2026/12/11732694-camilo-santana-anuncia-chagas-vieira-e-gilberto-carvalho-para-a-equipe-da-casa-civil.html'],
      ['Folha do Estado', 'https://www.folhadoestado.com.br/politica-nacional/lula-confirma-20-dos-41-ministros-previstos-para-quarto-mandato-e-prepara-maior-esplanada-desde-a-redemocratizacao/647348'],
      ['T1 Notícias', 'https://t1noticias.com.br/politica/com-pt-no-nucleo-duro-lula-anuncia-mais-10-nomes-e-escala-camilo-santana-e-rui-costa/145219/'],
    ],
    upd: 'Lula confirma 20 de 41 ministros; Camilo Santana na Casa Civil e equipe com Chagas Vieira e Gilberto Carvalho.',
  }),
  bolsonaro_pede_reducao_pena_17: O('politica', POL, '29/12', {
    t: 'Moraes nega redução de pena a Daniel Silveira e diz que a dosimetria não se aplica ao caso',
    sub: 'Defesa do ex-deputado pediu o benefício com base na dosimetria; ministro do STF rejeitou o argumento.',
    resumo: 'O ministro Alexandre de Moraes negou o pedido de redução de pena do ex-deputado Daniel Silveira. A defesa tinha se apoiado na dosimetria aplicada a condenados pelos atos de 8 de janeiro, mas o ministro afirmou que ela não se aplica ao caso.',
    fundo: [
      ['p', 'O ministro Alexandre de Moraes negou o pedido de redução de pena do ex-deputado Daniel Silveira. A defesa solicitou o benefício com base na dosimetria, a revisão das penas dos condenados pelos atos de 8 de janeiro que o Supremo vem aplicando a outros réus, mas Moraes afirmou que a regra não se aplica ao caso.'],
      ['h', 'O argumento da defesa'],
      ['p', 'O ministro disse que a regra não se aplica ao caso de Silveira.'],
      ['h', 'O que vem agora'],
      ['p', 'A reportagem não informa desdobramentos após a decisão.'],
    ],
    fontes: [
      ['Veja', 'https://veja.abril.com.br/politica/alexandre-de-moraes-nega-reducao-de-pena-ao-ex-deputado-daniel-silveira/'],
      ['Folha', 'https://www1.folha.uol.com.br/poder/2026/12/moraes-reduz-pena-de-outros-47-condenados-pelo-81-mais-de-380-foram-beneficiados-por-dosimetria.shtml'],
    ],
    upd: 'Moraes nega pedido de Daniel Silveira com base na dosimetria; ministro diz que a regra não se aplica.',
  }),
  ro_tce_seduc_compras_21: O('regioes', REG, '29/12', {
    reg: 'co', k: 'Regiões · Centro-Oeste',
    t: 'Goiânia tem 605,3 mil carros e é a 6ª maior frota do país, aponta estudo',
    sub: 'O levantamento põe a capital goiana entre as cidades com maior número de veículos no Brasil.',
    resumo: 'Goiânia tem 605,3 mil carros e ocupa a sexta posição entre as maiores frotas do país, segundo um estudo divulgado nesta terça-feira (29). O levantamento compara a frota da capital goiana com outras grandes cidades brasileiras.',
    fundo: [
      ['p', 'Goiânia tem 605,3 mil carros e ocupa a sexta posição entre as maiores frotas do país, segundo um estudo divulgado nesta terça-feira (29). O levantamento compara a frota com outras grandes cidades brasileiras.'],
      ['h', 'O que o estudo mostra'],
      ['p', 'A frota de automóveis é um dos indicadores usados para medir a pressão sobre o trânsito e o transporte urbano. A capital tem a sexta maior frota entre as cidades brasileiras.'],
      ['h', 'O que vem agora'],
      ['p', 'O estudo não traz medidas do poder público. A tendência de crescimento da frota depende de renda, crédito e transporte coletivo, e as reportagens não trazem projeções para 2027.'],
    ],
    fontes: [
      ['g1 Goiás', 'https://g1.globo.com/go/goias/transito/noticia/goiania-tem-6053-mil-carros-e-possui-a-6-maior-frota-do-pais-aponta-estudo.ghtml'],
    ],
    upd: 'Goiânia com 605,3 mil carros, 6ª maior frota do país segundo estudo.',
  }),
  ne_onda_calor_grande_perigo_24: O('regioes', REG, '29/12', {
    reg: 'ne', k: 'Regiões · Nordeste',
    t: 'Umidade do ar pode cair a 20% em 78 cidades do Maranhão; alerta amarelo vale até as 21h',
    sub: 'Inmet mantém alerta para três regiões do estado nesta terça-feira; a lista de municípios foi divulgada.',
    resumo: 'A umidade do ar pode cair a 20% em 78 cidades do Maranhão nesta terça-feira (29), segundo o Inmet. O alerta amarelo vale até as 21h e abrange três regiões do estado.',
    fundo: [
      ['p', 'A umidade do ar pode cair a 20% em 78 cidades do Maranhão nesta terça-feira (29), segundo o alerta amarelo do Inmet, válido até as 21h. O aviso abrange três regiões do estado, e a lista de municípios está na reportagem.'],
      ['h', 'O que o alerta pede'],
      ['p', 'O aviso é do Inmet e vale para as três regiões do estado.'],
      ['h', 'O que vem agora'],
      ['p', 'O alerta vai até as 21h desta terça-feira. A continuidade do tempo seco depende das próximas previsões do Inmet.'],
    ],
    fontes: [
      ['Imirante', 'https://imirante.com/noticias/maranhao/2026/12/29/baixa-umidade-coloca-78-cidades-maranhao-alerta'],
    ],
    upd: 'Alerta amarelo do Inmet vale até as 21h e atinge três regiões do Maranhão.',
  }),
};

delete stories.ro_tce_seduc_compras_21;
const NOVAS = ['light_rio_apagao_calor_29','negatio_golpe_falso_advogado_29','pm_petrolina_biesp_29','guterres_cuba_conselho_29'];
const ATUAL = ['papa_leao_cao_max_d29','esplanada_confirmados_lula4_23','bolsonaro_pede_reducao_pena_17','ro_tce_seduc_compras_21','ne_onda_calor_grande_perigo_24'];

let code = '\n/* ---- Edição 19h 29/12 (passada 2) ---- */\n';
code += "EDICAO = {hora:'19h', data:'Terça, 29 de dezembro de 2026'};\n";
for (const id of Object.keys(stories)) {
  const o = stories[id];
  const o2 = Object.assign({}, o, { fundo: o.fundo.map(b => b[0] === 'h' ? '## ' + b[1] : b[1]).join('\n\n') });
  code += '_UO(' + JSON.stringify(id) + ', ' + JSON.stringify(o2) + ');\n';
}
code += "ORDER.regioes = _top(ORDER.regioes, " + JSON.stringify(['light_rio_apagao_calor_29','negatio_golpe_falso_advogado_29','pm_petrolina_biesp_29','ne_onda_calor_grande_perigo_24']) + ");\n";
code += "ORDER.mundo = _top(ORDER.mundo, " + JSON.stringify(['guterres_cuba_conselho_29','papa_leao_cao_max_d29']) + ");\n";
code += "ORDER.politica = _top(ORDER.politica, " + JSON.stringify(['esplanada_confirmados_lula4_23','bolsonaro_pede_reducao_pena_17']) + ");\n";
code += "HOME_LEAD = 'guterres_cuba_conselho_29';\n";

const cut = (s, n) => s.length > n ? s.slice(0, n - 2).replace(/\s+\S*$/, '') + '…' : s;
const giro = [
  ['Calor derruba energia de dezenas de milhares no Rio', 'Mais de 38 mil clientes da Light seguem sem luz nesta terça; Copacabana e Ipanema concentram os casos.', 'Metrópoles', stories.light_rio_apagao_calor_29.fontes[0][1], '', 'light_rio_apagao_calor_29'],
  ['Operação Negatio prende grupo do falso advogado em PE', '14 suspeitos e prejuízo superior a R$ 579 mil; golpe usava fotos de advogados e processos reais.', 'Diário de Pernambuco', stories.negatio_golpe_falso_advogado_29.fontes[0][1], '', 'negatio_golpe_falso_advogado_29'],
  ['Guterres condena ataque dos EUA a Cuba', 'Conselho de Segurança se reúne de emergência nesta terça; Waltz defende a operação.', 'RTP', stories.guterres_cuba_conselho_29.fontes[0][1], '', 'guterres_cuba_conselho_29'],
];
code += 'GIRO = ' + JSON.stringify(giro.map(g => [cut(g[0], 90), cut(g[1], 170), g[2], g[3], g[4], g[5]])) + '.concat(GIRO).slice(0,20);\n';

fs.writeFileSync(fonte, src.replace(/\s*$/, '\n') + code);
console.log('OK passada 2: novas', NOVAS.length, 'atualizadas', ATUAL.length, 'bytes', code.length);
