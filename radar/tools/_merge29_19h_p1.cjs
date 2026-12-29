// Edição 29/12 19h, passada 1: acrescenta um bloco ao fim de _edicao.php (últimas atribuições prevalecem).
const fs = require('fs');
const fonte = 'radar/_edicao.php';
let src = fs.readFileSync(fonte, 'utf8');
const mark = '\n/* ---- Edição 19h 29/12 (passada 1) ---- */';
const i0 = src.lastIndexOf(mark); if (i0 >= 0) src = src.slice(0, i0);

const O = (ed, k, hora, o) => Object.assign({ ed, k, hora }, o);
const POL = 'Política', ECO = 'Economia', MUN = 'Mundo', REG = 'Regiões';

const stories = {
  joenia_povos_indigenas_29: O('politica', POL, '29/12', {
    t: 'Lula escolhe Joenia Wapichana para o Ministério dos Povos Indígenas no lugar de Eloy Terena',
    sub: 'Ex-presidente da Funai e ex-deputada, ela deve ser oficializada na rodada final de anúncios, prevista para quarta-feira (30).',
    resumo: 'Segundo a coluna de Lauro Jardim, Lula decidiu trocar o comando do Ministério dos Povos Indígenas e escolheu Joenia Wapichana, do PT de Roraima. Eloy Terena foi comunicado de que não seguirá na pasta em 2027. A nomeação depende de anúncio oficial.',
    fundo: [
      ['p', 'O presidente Luiz Inácio Lula da Silva decidiu trocar o comando do Ministério dos Povos Indígenas e escolheu Joenia Wapichana, ex-presidente da Funai e ex-deputada federal pelo PT de Roraima, para substituir Eloy Terena. A informação é da coluna de Lauro Jardim, de O Globo, e a nomeação deve ser oficializada na rodada final de anúncios do primeiro escalão, prevista para quarta-feira (30).'],
      ['h', 'Quem sai e quem entra'],
      ['p', 'Eloy Terena já foi comunicado, segundo a coluna, de que não seguirá à frente da pasta em 2027, quando começa o quarto mandato de Lula. Os dois já se reuniram antes da decisão, e o presidente bateu o martelo na escolha da substituta.'],
      ['p', 'Joenia deixou a presidência da Funai em março deste ano, filiou-se ao PT e disputou uma vaga na Câmara dos Deputados por Roraima. Mesmo com o apoio de Lula, recebeu 9.998 votos e não voltou ao Congresso pela segunda eleição seguida. Desde então, seu nome vinha sendo cotado para um cargo no governo.'],
      ['p', 'A coluna diz que o nome dela ganhou força com a articulação junto ao presidente nacional do PT, Edinho Silva, e que deve ocupar a cota do partido na Esplanada dos Ministérios.'],
      ['h', 'A pressão por mulheres na equipe'],
      ['p', 'A troca também responde à cobrança por mais mulheres na equipe. A coluna registra que, até agora, sete ministras aparecem entre os 20 nomes confirmados para o primeiro escalão, o que deixa o governo ainda com espaço para ampliar essa participação.'],
      ['h', 'O que vem agora'],
      ['p', 'A oficialização depende do anúncio do Planalto na rodada final, prevista para quarta-feira (30). O quarto mandato de Lula começa em 5 de janeiro de 2027, e os ministros anunciados até lá tomam posse junto com o presidente.'],
      ['h', 'O que ainda não está confirmado'],
      ['p', 'Até a publicação desta edição, a troca depende de anúncio oficial. A data exata da oficialização e a permanência de Eloy Terena até a posse não foram informadas.'],
    ].map(b => b).reduce((a, b) => a.concat([b]), []),
    fontes: [
      ['O Globo (Lauro Jardim)', 'https://oglobo.globo.com/blogs/lauro-jardim/post/2026/12/pressionado-lula-decide-trocar-ministro-dos-povos-indigenas-e-escolhe-joenia-wapichana.ghtml'],
      ['Roraima em Tempo', 'https://roraimaemtempo.com.br/politica/lula-troca-ministro-dos-povos-indigenas-e-escolhe-joenia-wapichana-afirma-colunista/'],
    ],
  }),
  luciana_empreendedorismo_29: O('politica', POL, '29/12', {
    t: 'Lula convida Luciana Santos para o Ministério do Empreendedorismo e pode trocar cadeiras com o PSB',
    sub: 'Ministra da Ciência e Tecnologia desde janeiro de 2023, presidente licenciada do PCdoB deixaria a pasta no quarto mandato.',
    resumo: 'Lula convidou a ministra Luciana Santos, do PCdoB, para o Ministério do Empreendedorismo no quarto mandato. A troca deve deslocar o PSB e deixa em aberto quem assume Ciência e Tecnologia. O anúncio oficial ainda não saiu.',
    fundo: [
      ['p', 'O presidente Luiz Inácio Lula da Silva convidou a ministra da Ciência e Tecnologia, Luciana Santos (PCdoB), para assumir o Ministério do Empreendedorismo, da Microempresa e da Empresa de Pequeno Porte no quarto mandato, segundo o g1. A informação foi revelada por O Globo e confirmada por fontes ouvidas pelo Valor Econômico. O quarto mandato começa em 5 de janeiro de 2027.'],
      ['h', 'Uma troca que mexe com o PSB'],
      ['p', 'Luciana é presidente licenciada do PCdoB, ex-prefeita de Olinda, em Pernambuco, e foi vice de Fernando Haddad (PT) na chapa de 2018. Ela ocupa a pasta de Ciência e Tecnologia desde janeiro de 2023.'],
      ['p', 'Pelas informações da imprensa, a mudança deve trocar cadeiras com o PSB. O ex-prefeito do Recife João Campos, presidente nacional do PSB e aliado de Luciana, está cotado para assumir Ciência e Tecnologia. A mudança é, portanto, uma redistribuição de pastas entre dois partidos da base.'],
      ['h', 'O peso do PCdoB na base'],
      ['p', 'O PCdoB é um partido pequeno, mas, de acordo com o Valor, é o único que se alinhou ao PT em todas as eleições desde a redemocratização. Ele integra com o PV a federação Brasil da Esperança. A indicação de Luciana ocorre quando o governo fecha a lista de ministros para o quarto mandato.'],
      ['h', 'O que vem agora'],
      ['p', 'O anúncio oficial do Planalto ainda precisa sair. Depois dele, a pasta de Ciência e Tecnologia precisa de novo titular, e a posse de todos os ministros está prevista para 5 de janeiro de 2027.'],
      ['h', 'O que ainda não está confirmado'],
      ['p', 'A oficialização de Luciana no Ministério do Empreendedorismo e a escolha para Ciência e Tecnologia dependem de anúncio oficial e não têm data definida.'],
    ],
    fontes: [
      ['g1 (Valdo Cruz)', 'https://g1.globo.com/politica/blog/valdo-cruz/post/2026/12/29/lula-convida-luciana-santos-atual-ministra-da-ciencia-e-tecnologia-para-assumir-ministerio-do-empreendedorismo.ghtml'],
      ['Valor Econômico', 'https://valor.globo.com/politica/noticia/2026/12/29/lula-escolhe-luciana-santos-pcdob-para-o-ministrio-do-empreendedorismo-dizem-fontes.ghtml'],
    ],
  }),
  mpf_pl_pep_bancos_29: O('politica', POL, '29/12', {
    t: 'MPF vê risco em projeto que proíbe bancos de fechar contas de políticos e aguarda sanção de Lula',
    sub: 'Nota técnica diz que o texto acerta ao vedar a discriminação de pessoas expostas politicamente, mas estende a proteção a investigados.',
    resumo: 'O Ministério Público Federal divulgou nota técnica em que alerta para riscos no projeto que proíbe bancos de negar ou encerrar contas de pessoas expostas politicamente. Para o MPF, a proteção a investigados pode prejudicar o combate à lavagem de dinheiro. O texto aguarda sanção de Lula.',
    fundo: [
      ['p', 'O Ministério Público Federal divulgou nesta segunda-feira (28) uma nota técnica em que alerta para riscos no projeto de lei que proíbe bancos de discriminar pessoas expostas politicamente, os chamados PEPs. O texto já foi aprovado pela Câmara e pelo Senado e aguarda sanção do presidente Luiz Inácio Lula da Silva.'],
      ['h', 'O que o projeto faz'],
      ['p', 'O texto veda que instituições financeiras neguem a abertura ou determinem o fechamento de contas bancárias de pessoas consideradas politicamente expostas, categoria que inclui agentes públicos e pessoas ligadas a eles. A intenção é impedir que a condição de político seja usada como motivo para cortar o acesso a serviços bancários.'],
      ['h', 'O alerta do MPF'],
      ['p', 'Para o MPF, a vedação está correta, mas o projeto estende a mesma proteção a pessoas investigadas nas esferas penal, cível e administrativa. A nota técnica diz que isso pode colocar em risco a reputação internacional do sistema financeiro brasileiro.'],
      ['p', 'A análise usa como referência as diretrizes do Grupo de Ação Financeira Internacional (GAFI), organismo que estabelece recomendações para combater a lavagem de dinheiro e o financiamento do crime. Pela leitura do MPF, a proteção a investigados pode dificultar esse combate.'],
      ['h', 'O que vem agora'],
      ['p', 'A decisão cabe ao presidente Lula, que pode sancionar o texto integralmente, vetar partes dele ou vetá-lo por completo. O prazo de sanção segue o rito do Congresso e ainda não foi anunciado.'],
    ],
    fontes: [
      ['InfoMoney', 'https://www.infomoney.com.br/brasil/mpf-ve-riscos-em-pl-que-pune-bancos-por-discriminar-politicos/'],
      ['Correio do Povo', 'https://www.correiodopovo.com.br/not%C3%ADcias/pol%C3%ADtica/mpf-ve-riscos-ao-combate-a-lavagem-de-dinheiro-em-pl-que-pune-bancos-por-discriminar-politicos-1.1776629'],
    ],
  }),
  coronel_ubatuba_veleiro_29: O('regioes', REG, '29/12', {
    reg: 'sp', k: 'Regiões · São Paulo',
    t: 'Coronel da reserva e ex-candidato ao governo de SP é achado morto com tiro dentro de veleiro em Ubatuba',
    sub: 'Adriano da Costa e Silva, de 49 anos, disputou o governo paulista em 2018; a Polícia Civil investiga a morte.',
    resumo: 'O coronel da reserva do Exército Adriano da Costa e Silva, de 49 anos, foi encontrado morto com ferimento de arma de fogo dentro de um veleiro em Ubatuba, no Litoral Norte paulista, na noite de domingo (27). Ele havia sido candidato ao governo de São Paulo em 2018. A Polícia Civil investiga o caso.',
    fundo: [
      ['p', 'O coronel da reserva do Exército Adriano da Costa e Silva, de 49 anos, foi encontrado morto com um ferimento provocado por disparo de arma de fogo dentro de um veleiro em Ubatuba, no Litoral Norte de São Paulo, na noite de domingo (27). Conhecido na política como Major Costa e Silva, ele disputou o governo paulista em 2018 e outras quatro eleições, sem ser eleito.'],
      ['h', 'Quem era'],
      ['p', 'Formado pela Academia Militar das Agulhas Negras, em Resende (RJ), ele atuou em unidades de comunicações do Exército no estado de São Paulo. Depois da carreira militar, foi professor universitário nas áreas de administração e gestão de projetos.'],
      ['p', 'Em entrevista ao g1 e à CBN, defendeu o armamento da população, uma de suas bandeiras nas campanhas. Em 2018, quando disputou pela primeira vez um cargo público, tinha mais de duas décadas de atuação no Exército.'],
      ['h', 'A investigação'],
      ['p', 'A Polícia Civil investiga a morte. Reportagens locais dizem que a esposa do coronel aparece como investigada no caso. A causa do óbito e as circunstâncias em que o corpo foi encontrado dependem de perícia, e a polícia não divulgou conclusões até o momento.'],
      ['h', 'O que vem agora'],
      ['p', 'A investigação deve esclarecer se houve crime e de que forma o disparo ocorreu. Os resultados de perícia e os depoimentos determinam os próximos passos.'],
    ],
    fontes: [
      ['g1 SP', 'https://g1.globo.com/sp/sao-paulo/noticia/2026/12/29/quem-era-o-coronel-do-exercito-encontrado-morto-dentro-de-veleiro-no-litoral-de-sp.ghtml'],
      ['NDmais', 'https://ndmais.com.br/seguranca/coronel-adriano-costa-e-silva-morto-veleiro-ubatuba-policia-investiga/'],
    ],
  }),
  caixas_natal_redinha_29: O('regioes', REG, '29/12', {
    reg: 'ne', k: 'Regiões · Nordeste',
    t: 'Quatro caixas de madeira sem identificação aparecem em praia de Natal; Marinha é acionada',
    sub: 'O material é pesado e difere dos fardos de borracha de navios alemães achados na região em 2018, segundo a prefeitura.',
    resumo: 'Quatro caixas de madeira e fibra de vidro apareceram na Praia da Redinha, Zona Norte de Natal, nesta terça-feira (29). A Capitania dos Portos foi acionada para identificar o material. A Semurb diz que não há ligação com o barco encalhado nem com o óleo do litoral.',
    fundo: [
      ['p', 'Quatro caixas de madeira e fibra de vidro sem identificação apareceram na manhã desta terça-feira (29) na Praia da Redinha, na Zona Norte de Natal. Banhistas chamaram a atenção para os objetos, e a Capitania dos Portos foi acionada para avaliar o material.'],
      ['h', 'O que se sabe'],
      ['p', 'O secretário da Semurb, a secretaria municipal de meio ambiente e urbanismo, Sérgio Pinheiro, afirmou que os itens são pesados. Ele disse que a remoção pode exigir a quebra do material com equipamentos da prefeitura.'],
      ['p', 'Até o momento, não há indícios de relação entre as caixas e o barco encalhado na região, nem com o óleo encontrado no litoral, segundo o órgão municipal.'],
      ['h', 'Comparação com 2018'],
      ['p', 'Os materiais são diferentes dos fardos de borracha de navios alemães da Segunda Guerra Mundial que apareceram na mesma região em 2018. As novas caixas são feitas de uma composição de madeira e fibra de vidro.'],
      ['h', 'O que vem agora'],
      ['p', 'A Marinha e a Capitania dos Portos vão identificar a origem do material. A remoção depende de avaliação técnica sobre o peso e a forma de retirada.'],
    ],
    fontes: [
      ['g1 RN', 'https://g1.globo.com/rn/rio-grande-do-norte/noticia/2026/12/29/quatro-caixas-de-madeira-sem-identificacao-aparecem-em-praia-de-natal.ghtml'],
    ],
  }),
  magalu_jd_negociacao_29: O('economia', ECO, '29/12', {
    t: 'Ações da Magazine Luiza caem mais de 10% após empresa negar negociação com a chinesa JD',
    sub: 'Na véspera, os papéis tinham subido mais de 12% com rumores de venda de participação; a companhia diz que não há acordo.',
    resumo: 'As ações da Magazine Luiza caíram mais de 10% nesta terça-feira (29), depois de a empresa negar, em comunicado ao mercado, negociações para vender parte do negócio à chinesa JD. Na segunda, os papéis tinham subido mais de 12% com os rumores.',
    fundo: [
      ['p', 'As ações da Magazine Luiza caíram mais de 10% nesta terça-feira (29), depois que a empresa negou, em comunicado ao mercado, negociações para vender parte do negócio à chinesa JD. Na véspera, os papéis tinham subido mais de 12% por causa dos rumores de venda.'],
      ['h', 'O comunicado da empresa'],
      ['p', 'A varejista afirmou que "não foi celebrado, pela companhia ou por seus acionistas controladores, qualquer acordo ou documento vinculante" e que não há tratativas em andamento. A notícia que originou a alta vinha do Valor Econômico, que havia informado que a JD compraria uma participação minoritária.'],
      ['h', 'O que estava em jogo'],
      ['p', 'A discussão sobre a entrada de um sócio ganhou força neste mês, quando os acionistas aprovaram o fim de uma regra de proteção. Ela obrigava investidores com mais de 20% das ações a comprar o restante da companhia.'],
      ['p', 'Analistas do BTG Pactual avaliam que a entrada de um novo sócio traria melhorias operacionais, segundo a reportagem. A ação tem oscilado com as notícias sobre a companhia.'],
      ['h', 'O que vem agora'],
      ['p', 'Não há data para uma nova decisão do controle. Qualquer movimento depende de acordo formal, que a empresa diz não existir no momento.'],
    ],
    fontes: [
      ['g1 (economia)', 'https://g1.globo.com/economia/noticia/2026/12/29/acoes-do-magazine-luiza-despencam-mais-de-10percent-apos-empresa-negar-negociacoes-com-gigante-chinesa.ghtml'],
      ['CNN Brasil', 'https://www.cnnbrasil.com.br/economia/money/mercado/acoes-do-magazine-luiza-despencam-mais-de-10-apos-negar-negociacoes-com-empresa-chinesa/'],
    ],
  }),
  waltz_onu_cuba_trump_ordem_29: O('mundo', MUN, '29/12', {
    t: 'EUA dizem na ONU que Trump ordenou ataque a Cuba para proteger o território americano',
    sub: 'Embaixador Mike Waltz acusa Havana de desenvolver capacidades militares ofensivas com ajuda do Irã e afirma que não houve vítimas cubanas.',
    resumo: 'O embaixador dos EUA na ONU, Mike Waltz, afirmou em reunião de emergência do Conselho de Segurança que Trump ordenou o ataque a Cuba para proteger o território americano. Ele disse que Washington não vai permitir que Havana se torne uma base de ameaça no Caribe.',
    fundo: [
      ['p', 'O embaixador dos Estados Unidos na ONU, Mike Waltz, afirmou nesta terça-feira (29), em reunião de emergência do Conselho de Segurança, que o presidente Donald Trump ordenou o ataque militar a Cuba "para proteger o território americano". Ele disse que a operação não deixou vítimas civis ou militares cubanas.'],
      ['h', 'A justificativa americana'],
      ['p', 'Waltz acusou o governo de Havana de desenvolver capacidades militares ofensivas com o auxílio do Irã, apesar de advertências repetidas de autoridades americanas. Segundo ele, Washington não vai permitir que o regime cubano se transforme nos "houthis do Caribe", em referência ao grupo armado iemenita, e coloque em risco o comércio marítimo global.'],
      ['p', 'O diplomata ressaltou a importância das rotas marítimas próximas à ilha. Pelas contas que apresentou, 94% das exportações americanas de gás natural passam por esses caminhos.'],
      ['h', 'A resposta internacional'],
      ['p', 'A fala responde às críticas de países que condenaram o ataque e pediram respeito à soberania cubana, entre eles o Brasil, o Canadá e o México. Cuba rompeu relações com Washington, e o caso chegou ao Conselho de Segurança, onde a ofensiva foi tratada em sessão de emergência.'],
      ['h', 'O que vem agora'],
      ['p', 'Os próximos passos dependem de nova rodada no Conselho de Segurança e da resposta de Havana. No Congresso americano, democratas dizem que o ataque ocorreu sem aval legislativo e prometem cobrar explicações do governo.'],
    ],
    fontes: [
      ['Correio do Povo', 'https://www.correiodopovo.com.br/not%C3%ADcias/mundo/embaixador-dos-eua-na-onu-insiste-que-trump-ordenou-atacar-cuba-para-proteger-seu-pais-1.1776600'],
    ],
  }),
  // ATUALIZADAS (mesma história, texto reescrito com fato novo)
  sarney_internado_12: O('politica', 'Política · Saúde', '29/12', {
    t: 'Sarney segue estável no Sírio-Libanês e pode deixar a UTI, diz assessoria',
    sub: 'Ex-presidente, de 96 anos, foi transferido de São Luís para São Paulo com insuficiência cardíaca e pneumonia.',
    resumo: 'O ex-presidente José Sarney, de 96 anos, se mantém estável no Hospital Sírio-Libanês, em São Paulo, e os médicos já falam em levá-lo da UTI para um quarto, segundo nota da assessoria. Ele foi internado em São Luís no dia 17 deste mês com insuficiência cardíaca e pneumonia.',
    fundo: [
      ['p', 'O ex-presidente José Sarney, de 96 anos, segue estável no Hospital Sírio-Libanês, em São Paulo, e os médicos já falam em tirá-lo da UTI e levá-lo para um quarto, informou a assessoria de imprensa dele nesta terça-feira (29). Ele está conversando, fazendo fisioterapia e se alimentando bem, segundo a nota.'],
      ['h', 'Como chegou a São Paulo'],
      ['p', 'Sarney voltou a ser internado no dia 17 deste mês, em São Luís, no Maranhão, com quadro de insuficiência cardíaca e pneumonia. Ele foi transferido para São Paulo em uma UTI aérea, e o boletim médico divulgado na época descrevia quadro estável.'],
      ['p', 'Poucos dias antes dessa nova internação, ele havia recebido alta depois de cinco dias internado para tratar uma infecção urinária. Antes, passou por cirurgia para tratar uma obstrução intestinal.'],
      ['h', 'O que vem agora'],
      ['p', 'A equipe médica ainda não divulgou data para a alta hospitalar. A passagem da UTI para o quarto depende da evolução clínica, e novos boletins devem ser publicados pela família e pela assessoria.'],
    ],
    fontes: [
      ['DGABC', 'https://www.dgabc.com.br/Noticia/4376899/ex-presidente-jose-sarney-se-mantem-estavel-e-pode-deixar-a-uti-diz-assessoria'],
      ['Imirante', 'https://imirante.com/noticias/brasil/2026/12/29/ipolitica-sarney-segue-estavel-pode-deixar-uti'],
    ],
    upd: 'Sarney está estável e os médicos falam em deixá-lo da UTI; antes, ele estava em estado grave em São Luís.',
  }),
  trabuco_fazenda_26: O('economia', ECO, '29/12', {
    t: 'Governo tem déficit de R$ 9 bi em novembro, melhor resultado para o mês em dois anos',
    sub: 'No acumulado de 2026, o rombo chega a R$ 47 bilhões, o melhor resultado para o período desde 2022.',
    resumo: 'O governo central teve déficit primário de R$ 9,06 bilhões em novembro, informou o Tesouro nesta terça-feira (29). No acumulado do ano, o rombo soma R$ 47 bilhões. Os números não incluem os juros da dívida pública.',
    fundo: [
      ['p', 'As contas do governo registraram déficit primário de R$ 9,06 bilhões em novembro, informou o Tesouro Nacional nesta terça-feira (29). O resultado é o melhor para um mês de novembro desde 2024, quando o rombo foi de R$ 4,93 bilhões, em valores corrigidos pela inflação.'],
      ['h', 'Comparação com o ano passado'],
      ['p', 'Em novembro de 2025, o governo teve déficit de R$ 21,11 bilhões, já corrigido pela inflação. A melhora de um ano para o outro é de mais de R$ 12 bilhões no mês.'],
      ['h', 'O acumulado do ano'],
      ['p', 'No acumulado de 2026, o déficit soma R$ 47 bilhões, o melhor resultado para o período desde 2022. O déficit primário ocorre quando as receitas com tributos ficam abaixo das despesas, sem contar os juros da dívida pública.'],
      ['h', 'O que vem agora'],
      ['p', 'O resultado de dezembro, que fecha o ano, sai no início de 2027, e ainda não há número para ele. Os dados de novembro são a última leitura disponível para o fechamento das contas de 2026.'],
    ],
    fontes: [
      ['g1 (economia)', 'https://g1.globo.com/economia/noticia/2026/12/29/contas-do-governo-tem-deficit-de-r-9-bilhoes-em-novembro-melhor-saldo-para-o-mes-em-dois-anos.ghtml'],
    ],
    upd: 'Novembro saiu com déficit de R$ 9,06 bi, melhor que o mesmo mês de 2025; no acumulado, rombo de R$ 47 bi.',
  }),
  lula_kassab_fatima_26: O('politica', POL, '28/12', {
    t: 'Lula anuncia Kassab no Ministério das Cidades e Fátima Bezerra na pasta das Mulheres',
    sub: 'Com os dois nomes, são 20 indicações confirmadas para o primeiro escalão do quarto mandato, que começa em 5 de janeiro.',
    resumo: 'Lula anunciou Gilberto Kassab para o Ministério das Cidades e Fátima Bezerra, do PT, para a pasta das Mulheres. Kassab disse à CNN que o governo será de união nacional. Com os dois, são 20 nomes confirmados.',
    fundo: [
      ['p', 'O presidente Luiz Inácio Lula da Silva anunciou no sábado (26), em uma live nas redes sociais, o ex-governador de São Paulo Gilberto Kassab para o Ministério das Cidades e Fátima Bezerra, do PT, para a pasta das Mulheres. Com os dois nomes, são 20 indicações confirmadas para o primeiro escalão do quarto mandato, que começa em 5 de janeiro de 2027.'],
      ['h', 'Kassab e o "governo de união nacional"'],
      ['p', 'Em entrevista à CNN, Kassab explicou a decisão de assumir um ministério no governo Lula e classificou o novo governo como de "união nacional". A escolha de um dirigente de partido fora do núcleo histórico da base reforça essa leitura.'],
      ['h', 'O que vem agora'],
      ['p', 'Os nomes restantes do primeiro escalão serão anunciados até o fim de dezembro, em rodada final prevista para a semana. A posse de todos os ministros está marcada para 5 de janeiro.'],
    ],
    fontes: [
      ['Agência Brasil', 'https://agenciabrasil.ebc.com.br/politica/noticia/2026-12/lula-anuncia-kassab-em-cidades-e-fatima-bezerra-na-pasta-de-mulheres'],
      ['CNN Brasil', 'https://www.cnnbrasil.com.br/politica/a-cnn-kassab-explica-decisao-de-assumir-ministerio-no-lula-4-governo-de-uniao-nacional/'],
    ],
    upd: 'Kassab (Cidades) e Fátima Bezerra (Mulheres) confirmados; já são 20 nomes do primeiro escalão.',
  }),
  reveillon_copacabana_plano_23: O('regioes', REG, '29/12', {
    reg: 'rj', k: 'Regiões · Rio de Janeiro',
    t: 'Réveillon de Copacabana terá 3.545 PMs, 78 torres e 17 pontos de revista',
    sub: 'A expectativa é de 2,5 milhões de pessoas; garrafas de vidro, aparelhos de som e guarda-chuvas ficam proibidos.',
    resumo: 'O esquema de segurança do Réveillon de Copacabana 2027 terá 3.545 policiais militares, 182 viaturas, 78 torres de observação e 17 pontos de revista. Estão previstos drones e reconhecimento facial. A festa tem expectativa de 2,5 milhões de pessoas.',
    fundo: [
      ['p', 'O esquema de segurança do Réveillon de Copacabana 2027 terá 3.545 policiais militares, 182 viaturas, 78 torres de observação e 17 pontos de revista obrigatória, com detectores de metal, segundo o planejamento divulgado nesta terça-feira (29). A expectativa é de 2,5 milhões de pessoas na Zona Sul do Rio.'],
      ['h', 'O que fica proibido'],
      ['ul', ['Garrafas de vidro, aparelhos sonoros e guarda-chuvas.', 'Vidros e caixas de som na areia, com restrições para o uso.']],
      ['h', 'Reforço no estado e na cidade'],
      ['p', 'Em todo o estado, a Polícia Militar vai mobilizar 23 mil agentes. Os Bombeiros terão 176 militares e médicos em motos aquáticas, e a prefeitura vai montar quatro postos de atendimento médico. A Polícia Civil reforça as delegacias com agentes bilíngues.'],
      ['p', 'O esquema inclui drones e reconhecimento facial, e a fiscalização vai barrar itens proibidos já nos pontos de revista.'],
      ['h', 'O que vem agora'],
      ['p', 'A festa acontece na noite de 31 de dezembro. O planejamento pode mudar até a data, segundo o próprio cronograma divulgado.'],
    ],
    fontes: [
      ['g1 RJ', 'https://g1.globo.com/rj/rio-de-janeiro/noticia/2026/12/29/reveillon-2027-esquema-seguranca-rio.ghtml'],
    ],
    upd: 'Esquema de segurança com 3.545 PMs, 78 torres e 17 pontos de revista; proibições de vidro, som e guarda-chuva.',
  }),
};

// Radar fica com a lista desta edição; manter as demais matérias ativas.
const NOVAS = ['joenia_povos_indigenas_29','luciana_empreendedorismo_29','mpf_pl_pep_bancos_29','coronel_ubatuba_veleiro_29','caixas_natal_redinha_29','magalu_jd_negociacao_29','waltz_onu_cuba_trump_ordem_29'];
const ATUAL = ['sarney_internado_12','trabuco_fazenda_26','lula_kassab_fatima_26','reveillon_copacabana_plano_23'];

let code = '\n/* ---- Edição 19h 29/12 (passada 1) ---- */\n';
code += "EDICAO = {hora:'19h', data:'Terça, 29 de dezembro de 2026'};\n";
for (const id of Object.keys(stories)) {
  const o = stories[id];
  const o2 = Object.assign({}, o, { fundo: o.fundo.map(b => b[0] === 'h' ? '## ' + b[1] : b[0] === 'p' ? b[1] : b[0] === 'ul' ? b[1].map(x => '- ' + x).join('\n') : '').join('\n\n') });
  code += '_UO(' + JSON.stringify(id) + ', ' + JSON.stringify(o2) + ');\n';
}
// Ordem: as novidades mais fortes primeiro.
code += "ORDER.politica = _top(ORDER.politica, " + JSON.stringify(['joenia_povos_indigenas_29','luciana_empreendedorismo_29','sarney_internado_12','lula_kassab_fatima_26','mpf_pl_pep_bancos_29']) + ");\n";
code += "ORDER.economia = _top(ORDER.economia, " + JSON.stringify(['magalu_jd_negociacao_29','trabuco_fazenda_26']) + ");\n";
code += "ORDER.mundo = _top(ORDER.mundo, " + JSON.stringify(['waltz_onu_cuba_trump_ordem_29']) + ");\n";
code += "ORDER.regioes = _top(ORDER.regioes, " + JSON.stringify(['coronel_ubatuba_veleiro_29','caixas_natal_redinha_29','reveillon_copacabana_plano_23']) + ");\n";
code += "HOME_LEAD = 'waltz_onu_cuba_trump_ordem_29';\n";
code += "HOME_ROW = ['joenia_povos_indigenas_29','magalu_jd_negociacao_29'];\n";

// Giro: notas novas com link verificado.
const cut = (s, n) => s.length > n ? s.slice(0, n - 2).replace(/\s+\S*$/, '') + '…' : s;
const giro = [
  ['Lula escolhe Joenia Wapichana para os Povos Indígenas', 'Coluna diz que a ex-presidente da Funai substitui Eloy Terena; oficialização prevista para quarta (30).', 'O Globo', stories.joenia_povos_indigenas_29.fontes[0][1], '', 'joenia_povos_indigenas_29'],
  ['Luciana Santos é convidada para o Empreendedorismo', 'Ministra da Ciência e Tecnologia deixaria a pasta; a troca deve mexer com o PSB.', 'g1', stories.luciana_empreendedorismo_29.fontes[0][1], '', 'luciana_empreendedorismo_29'],
  ['Magazine Luiza nega negociação com a JD e ações caem mais de 10%', 'Papéis tinham subido mais de 12% na véspera com rumores de venda.', 'g1', stories.magalu_jd_negociacao_29.fontes[0][1], '', 'magalu_jd_negociacao_29'],
  ['Ex-candidato ao governo de SP é achado morto em veleiro', 'Coronel da reserva foi encontrado com ferimento de arma de fogo em Ubatuba; polícia investiga.', 'g1 SP', stories.coronel_ubatuba_veleiro_29.fontes[0][1], '', 'coronel_ubatuba_veleiro_29'],
  ['Quatro caixas sem identificação aparecem em praia de Natal', 'Marinha foi acionada; prefeitura diz que não há ligação com o barco encalhado.', 'g1 RN', stories.caixas_natal_redinha_29.fontes[0][1], '', 'caixas_natal_redinha_29'],
  ['MPF alerta para projeto que proíbe bancos de fechar contas de políticos', 'Nota técnica vê risco ao combate à lavagem de dinheiro; texto aguarda sanção de Lula.', 'InfoMoney', stories.mpf_pl_pep_bancos_29.fontes[0][1], '', 'mpf_pl_pep_bancos_29'],
];
code += 'GIRO = ' + JSON.stringify(giro.map(g => [cut(g[0], 90), cut(g[1], 170), g[2], g[3], g[4], g[5]])) + '.concat(GIRO).slice(0,20);\n';

// Amanhã (19h): só eventos com fonte aberta nesta execução ou já no acervo.
const linkDe = id => (typeof id === 'string' && stories[id]) ? stories[id].fontes[0][1] : '';
code += 'AMANHA = ' + JSON.stringify([
  ['Qua, 30/12 · anúncio', 'agenda', 'Rodada final de anúncios de ministros do governo Lula', 'Joenia Wapichana deve ser oficializada no Ministério dos Povos Indígenas na rodada final, prevista para quarta (30).', linkDe('joenia_povos_indigenas_29'), 'joenia_povos_indigenas_29'],
  ['Qui, 31/12 · noite', 'agenda', 'Réveillon de Copacabana', 'Esquema com 3.545 PMs e 2,5 milhões de pessoas previstas; garrafas de vidro, aparelhos de som e guarda-chuvas ficam proibidos.', linkDe('reveillon_copacabana_plano_23'), 'reveillon_copacabana_plano_23'],
  ['Ter, 05/01 · posse', 'agenda', 'Posse do quarto mandato de Lula', 'Os ministros anunciados até lá tomam posse junto com o presidente; a troca no Empreendedorismo depende de anúncio.', linkDe('luciana_empreendedorismo_29'), 'luciana_empreendedorismo_29'],
]) + ';\n';

fs.writeFileSync(fonte, src.replace(/\s*$/, '\n') + code);
console.log('OK novas', NOVAS.length, 'atualizadas', ATUAL.length, 'bytes', code.length);
