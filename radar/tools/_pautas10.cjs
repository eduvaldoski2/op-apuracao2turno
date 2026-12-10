const fs=require('fs');const f='radar/tools/pautas.json';const p=JSON.parse(fs.readFileSync(f,'utf8'));const E='2026-12-10-07h';
const U={
'paraguai-pena':['Em 9-10/12: o Banco Central do Paraguai avançou no leilão dos ativos do Ueno Bank; Santiago Peña, destituído, segue em prisão preventiva e Pedro Alliana governa desde 6/11.','Resultado final do leilão do Ueno e projetos de lei no Congresso paraguaio.',true],
'transicao-lula':['Em 9-10/12: Lula condiciona ministérios do Centrão à votação do ajuste; Trabuco monta equipe na Fazenda; TSE diploma Lula e Alckmin nesta quinta (10), às 17h.','Diplomação no TSE (10/12, 17h) e anúncio de novos ministros.',true],
'tse-acoes':['Em 10/12: TSE diploma Lula e Alckmin às 17h, após a Meta informar que não preservou parte dos dados pedidos na ação de Flávio Bolsonaro.','Decisão do relator sobre a ação; diplomação nesta quinta.',true],
'flavio-senado':['Em 10/12: Valdemar Costa Neto viaja aos EUA para encontrar Eduardo Bolsonaro e tentar reaproximar Flávio da liderança do PL; decisão de Dino sobre o mandato à distância segue pendente.','Encontro Valdemar-Eduardo nos EUA e decisão de Flávio Dino.',true],
'congresso-novo':['Em 9/12: o Senado aprovou a CBS a 10,5%; a CCJ aprovou a imprescritibilidade de estupro e feminicídio; o relator do ajuste na Câmara apresentou parecer que poupa o agro.','Votação do ajuste no plenário da Câmara e LDO no Congresso antes do recesso.',true],
'seguranca-publica':['Em 9/12: a PF entregou ao STF relatórios antes barrados pelo diretor-geral Andrei Rodrigues com menções a Moraes, Toffoli e Kassio no celular de Vorcaro, e outro sem indícios contra André Mendonça.','Análise de Fachin e do plenário do STF, sem data.',true],
'economia-mercado':['Em 9/12: o Copom manteve a Selic em 13,75% pela segunda vez seguida; o dólar voltou a fechar abaixo de R$ 5,70.','IPCA de novembro na sexta (11) e votação do ajuste fiscal.',true],
'ucrania-paz':['Em 10/12: Putin fala na Linha Direta anual e repete metas territoriais; não há rodada de negociação marcada.','Desdobramentos da fala de Putin e posição da UE.',true],
'israel-governo':['Em 10/12: o Knesset vota às 17h30 locais (12h30 de Brasília) o governo de Gadi Eisenkot, que precisa de 61 votos para tirar Netanyahu.','Resultado da votação no Knesset nesta quinta.',true],
'minas-teto-propag':['Em 9/12: a Assembleia de Minas aprovou em segundo turno, por 36 a 0, o teto de gastos exigido pelo Propag.','Sanção do governador e adesão formal ao Propag.',true],
'brb-federalizacao':['Em 9/12: a Câmara Legislativa aprovou em primeiro turno, por 17 a 7, o projeto que autoriza federalizar ou privatizar o BRB, depois da fala do presidente do banco.','Segundo turno na CLDF.',true],
'libano-hezbollah':['Em 9/12: apoiadores do Hezbollah fizeram greve e bloquearam acessos ao aeroporto de Beirute; o Exército foi acionado.','Decisão do Conselho Judicial e novas mobilizações.',true],
};
for(const x of p.pautas){if(x.aberta===false)continue;const u=U[x.id];x.verificada=E;if(u){x.ultimo_fato=u[0];x.proximo=u[1];x.fato_novo=u[2];}else{x.fato_novo=false;}}
const V={0:'Siegmund (AfD) eleito chefe de governo da Saxônia-Anhalt em 8/12; Knesset vota governo Eisenkot nesta quinta (10); drone em Pasto na área do presidente colombiano Abelardo de la Espriella. Nenhuma queda ou prisão nova de chefe de Estado.',
1:'Colômbia: drone em Pasto (9/12); Paraguai: leilão do Ueno avança, Peña segue preso; Argentina/Chile/Venezuela sem fato novo de peso.',
2:'Putin na Linha Direta (10/12) reafirma metas na Ucrânia; Líbano: greve e bloqueio do aeroporto pelo Hezbollah (9/12).',
3:'França: Lecornu e o 49.3 no orçamento; Alemanha: AfD governa a Saxônia-Anhalt; Israel: voto no Knesset.',
4:'Fed elevou juros para 4%-4,25% (9/12); Copom manteve 13,75%; Nvidia: Huang com salário de US$ 1.',
5:'Lula liga ministérios do Centrão ao ajuste; diplomação no TSE nesta quinta às 17h; PT orienta caravanas da posse.',
6:'Senado aprovou CBS a 10,5%; CCJ aprova imprescritibilidade de estupro e feminicídio; comissão aprova CNH aos 16; relator do ajuste poupa agro.',
7:'PF entrega ao STF relatórios com menções a Moraes, Toffoli e Kassio; TCU empossa Jorge Oliveira; diplomação no TSE.',
8:'Grupo de Boulos e Erika Hilton vai ao PT; racha Nikolas x Bolsonaros e viagem de Valdemar; Republicanos e emendas. Sem pesquisa nova de aprovação em 9-10/12.',
9:'Copom manteve Selic em 13,75%; dólar abaixo de R$ 5,70; emprego na indústria no menor nível em dois anos (CNI); IPCA sai na sexta (11).',
10:'RJ: Rio Bonito e taxa de turismo; MG: teto de gastos aprovado e torre em Bocaiuva; Sul: Rosangela Moro; NE: salário da governadora de PE; Norte: Santarém; CO: BRB.',
11:'Todas as pautas P0/P1 verificadas na edição 10/12 07h; fatos novos em Paraguai, transição, TSE, PL, Congresso, Vorcaro, Copom, Ucrânia, Israel, Minas, BRB e Líbano.'};
p.varredura.forEach((v,i)=>{v.feita=E;v.achado=V[i]||'Nada novo';});
fs.writeFileSync(f,JSON.stringify(p,null,2));console.log('pautas ok');
