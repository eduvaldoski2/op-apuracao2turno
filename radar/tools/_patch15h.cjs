const fs=require('fs');
const NL='\\n\\n';
const P={};
P.dino=[
"Pelo parecer, a maior dificuldade está na primeira etapa, que obriga a garantir o segundo dia de folga e, em muitos casos, distribuir as 42 horas em cinco dias. A PGR argumenta que o intervalo entre a promulgação da emenda, em 16 de outubro, e o início das regras, em 16 de dezembro, é curto para reorganizar escalas, cobrir turnos em atividades contínuas, contratar ou remanejar pessoal e concluir negociações coletivas.",
"O cronograma da EC 141 tem duas datas. Em 16 de dezembro de 2026, a jornada máxima cai de 44 para 42 horas e passa a haver dois dias de repouso semanal remunerado, encerrando a escala 6x1 como modelo geral. Em 16 de dezembro de 2027, o limite cai para 40 horas semanais, sem redução salarial. A PGR pede uma nova data comum apenas para a primeira etapa e mantém a data de 2027 para o limite de 40 horas.",
"Duas ações sobre o tema tramitam no Supremo, as ADIs 8041 e 8042, movidas pela Confederação Nacional do Comércio (CNC) e pela Confederação Nacional da Indústria (CNI). O relator é o ministro Flávio Dino, que pode levar o caso ao plenário virtual a partir de segunda-feira (14).",
"Em resumo, o calendário é este: promulgação em 16 de outubro, parecer da PGR em 11 de dezembro, início do julgamento no plenário virtual na segunda (14) e data prevista para a primeira etapa na quarta (16)."
];
P.mendonca=[
"Em comunicado, Mendonça escreveu que o pedido de Dino “não foi a primeira, nem será a última” tentativa de intimidação e afirmou estar “certo da correção e seriedade” do que foi feito no Iter. Disse que nunca recebeu lucros ou dividendos, apenas remuneração como professor, e que deixou a sociedade do instituto em setembro de 2026 para preservá-lo, hoje sem fins lucrativos. “Em condições normais, nada disso estaria acontecendo”, escreveu.",
"Dino pediu que o plenário do STF avalie abrir inquérito contra Mendonça por suposto tráfico de influência. A decisão de levar o tema a julgamento cabe a Fachin.",
"Segundo a PF, o esquema de venda de influência é atribuído a Cezinha de Madureira, que cobraria para intermediar interesses de terceiros em processos relatados por Mendonça, com pagamento disfarçado de honorários. O escritório da esposa do deputado recebeu mais de R$ 10 milhões de origem não esclarecida. Os investigadores não apontaram evidência de que Mendonça tenha concordado com o esquema.",
"A PGR citou “potencial repercussão sobre integrante do Poder Judiciário” e pediu os procedimentos previstos na Loman, a Lei Orgânica da Magistratura."
];
P.salario=[
"A conta segue a Lei 14.663, de 2023, que combina a inflação dos 12 meses até novembro, medida pelo INPC, com o crescimento real do PIB de dois anos antes. Pela Lei 15.077, de 2024, o ganho real fica limitado a 2,5% ao ano no período de 2025 a 2030.",
"A proposta de orçamento enviada ao Congresso em agosto previa R$ 1.741, alta de 7,4%. A estimativa de R$ 1.744 usa a revisão do PIB e a inflação projetada, e representa alta de cerca de 7,6%. A reportagem do Exame cita ainda projeções do Ministério da Fazenda e do boletim Focus para o PIB, mas não a LDO.",
"Segundo o Exame, o valor final depende do INPC de novembro, que o IBGE divulgaria na sexta-feira (11), e de um decreto que deve sair no Diário Oficial até o fim de dezembro, sem data definida. O pagamento do mínimo de janeiro costuma ser feito em fevereiro, referente ao trabalho do mês anterior.",
"Os benefícios do INSS de um salário mínimo, o BPC e outras prestações atreladas ao piso acompanham o novo valor, segundo a mesma reportagem."
];
P.eua=[
"Trump já havia manifestado apoio à manutenção do financiamento do governo. Ele pediu ao Senado que outros temas não atrasassem a votação do orçamento e defende o horário de verão permanente, tema que não deveria, na sua visão, atrapalhar o financiamento.",
"Segundo o líder republicano John Thune, o Senado ainda pretende votar outros temas antes do recesso de fim de ano, como a confirmação de indicados para cargos judiciais e do Executivo e um projeto de lei agrícola aprovado pela Câmara na sexta-feira. A reportagem não informa como democratas e republicanos votaram, nem o montante que a lei destina ao governo."
];
P.israel=[
"O voto de confiança teve 58 votos a favor, 50 contra, 11 abstenções e uma ausência, e bastava mais votos a favor do que contra. Votaram a favor 50 deputados da coalizão, entre eles os do Yashar, de Eisenkot, do Yesh Atid, de Lapid, do Yisrael Beiteinu, do Democratas e do Judaísmo Unido da Torá, além de seis dissidentes do B’Yachad, e oito deputados do Ra’am, árabe e de fora do governo. A Lista Conjunta se absteve.",
"Votaram contra o Likud, o Shas, o Sionismo Religioso, de Smotrich, o Poder Judaico, de Ben-Gvir, e o partido de Bennett, além de quatro deputados de partidos da nova coalizão. Gadi Eisenkot, ex-comandante das Forças Armadas, tomou posse como primeiro-ministro depois de anunciar, em 7 de dezembro, um governo de minoria, a menos de três horas do fim do prazo.",
"O novo governo prometeu executar o plano de 20 pontos de Trump para Gaza, combater a violência de colonos na Cisjordânia e criar, em até 14 dias, uma comissão estatal de inquérito sobre 7 de outubro. Netanyahu, que governou por mais de 18 anos em três períodos, acusou a coalizão de fraude sem apresentar provas e atacou o apoio dos partidos árabes. Ele e quase toda a bancada do Likud deixaram o plenário antes da posse dos ministros.",
"Netanyahu responde desde 2020 a julgamento por suborno, fraude e abuso de confiança, e nega as acusações. Ele tem mandado de prisão do Tribunal Penal Internacional desde novembro de 2024."
];
function fix(file, fn){ let s=fs.readFileSync(file,'utf8'); s=fn(s); fs.writeFileSync(file,s); }
function lineOf(s,id){ const re=new RegExp('^_UO\\("'+id+'",.*$','m'); const m=s.match(re); return m?m[0]:null; }
function patchLine(s,id,fnLine){ const l=lineOf(s,id); if(!l){ console.log('NO LINE',id); return s;} return s.replace(l, fnLine(l)); }
const p1='radar/tools/_bloco15h_p1.js', p2='radar/tools/_bloco15h_p2.js';
const add=(paras)=>paras.map(p=>NL+p).join('');
fix(p1, s=>{
  s=patchLine(s,'dino_6x1',l=>l.replace(NL+'O que vem agora:', add(P.dino)+NL+'O que vem agora:'));
  s=patchLine(s,'dino_6x1',l=>l.replace('Pelo parecer','Pelo parecer')); 
  s=patchLine(s,'pgr_instituto_mendonca_venda_influencia_10',l=>{
    const old=/Mendonça afirmou que nunca recebeu lucros[^\\]*?tentativa de intimidação\./;
    const m=l.match(old); if(!m){console.log('mendonca para not found'); return l;}
    return l.replace(m[0], P.mendonca.join(NL)).replace(NL+'O ponto em discussão agora', NL+'O ponto em discussão agora');
  });
  s=patchLine(s,'salario_minimo_2027_1744_02',l=>l.replace(NL+'O que vem agora:', add(P.salario)+NL+'O que vem agora:'));
  s=patchLine(s,'eua_shutdown_prazo_senado_11',l=>l.replace(NL+'O que vem agora:', add(P.eua)+NL+'O que vem agora:').replace('["TV Sim"', '["NPR","https://www.npr.org/2026/12/11/nx-s1-6071977/government-funding-shutdown-deadline-senate-vote"],["TV Sim"'));
  s=patchLine(s,'ciro_nogueira_saida_senado_12',l=>l.replace('"hora":"10/12"','"hora":"11/12"').replace('"resumo":"O senador Ciro Nogueira (PP-PI) vai deixar o Senado antes do fim do mandato para assumir a Secretaria Municipal de Articulação Institucional de Teresina.','"resumo":"O senador Ciro Nogueira (PP-PI) vai deixar o Senado antes do fim do mandato para assumir a Secretaria Municipal de Articulação Institucional de Teresina, na capital piauiense, após não se reeleger em outubro.'));
  s=patchLine(s,'jeff_machado_juri_11',l=>l);
  return s;
});
fix(p2, s=>{
  s=patchLine(s,'israel_eisenkot_coalizao_19',l=>l.replace(NL+'O que vem agora:', add(P.israel)+NL+'O que vem agora:').replace('Netanyahu chamou o governo de ‘esquerda perigoso’.","fundo"','Netanyahu chamou o governo de ‘esquerda perigoso’, e a coalizão de Eisenkot assumiu com apoio de partidos árabes e ultraortodoxos.","fundo"'));
  s=patchLine(s,'sarney_internado_12',l=>l.replace('"resumo":"O ex-presidente José Sarney, de 96 anos, foi internado na noite de quinta-feira (10) em São Luís, no Maranhão, para tratar uma infecção. A filha, Roseana Sarney, disse que ele passa bem. Sarney já havia sido hospitalizado em outras ocasiões neste ano."','"resumo":"O ex-presidente José Sarney, de 96 anos, foi internado na noite de quinta-feira (10) em São Luís, no Maranhão, para tratar uma infecção, segundo a filha, Roseana Sarney, que disse que ele passa bem. Sarney já havia sido hospitalizado em outras ocasiões neste ano, e a família não informou a duração do tratamento até o momento de publicação das reportagens."'));
  s=patchLine(s,'copa_feminina_2027_grupo_brasil_12',l=>l.replace('"resumo":"A Fifa realizou o sorteio que define os grupos da Copa do Mundo Feminina de 2027. O Brasil ficou no grupo com Nova Zelândia e Coreia do Norte. A Fifa confirmou locais, datas e horários dos 64 jogos, e Brasília recebe sete partidas."','"resumo":"A Fifa realizou o sorteio que define os grupos da Copa do Mundo Feminina de 2027. O Brasil ficou no grupo com Nova Zelândia e Coreia do Norte. A Fifa confirmou locais, datas e horários dos 64 jogos do torneio, e Brasília, no Centro-Oeste, recebe sete partidas, segundo o Correio Braziliense, que detalhou o calendário da capital."'));
  s=patchLine(s,'pa_secretaria_economia_pge_12',l=>l.replace('"hora":"10/12"','"hora":"11/12"'));
  s=s.replace('ORDER.politica = _top((ORDER.politica||[]), ["sarney_internado_12"]);','');
  return s;
});
// ensure the equador source from outside Brazil
fix(p1, s=>patchLine(s,'equador_crocodilos_faccao_12',l=>l.replace('["Brasil em Folhas"','["Newsminimalist (fonte em inglês)","https://www.newsminimalist.com/articles/crocodiles-found-in-ecuador-torture-center-used-to-dispose-of-bodies-34c55ccd"],["Brasil em Folhas"')));
console.log('patched');
