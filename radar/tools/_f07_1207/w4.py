import json
fundo = """Um drone lançado pelos houthis, grupo armado do Iêmen apoiado pelo Irã, atingiu no domingo (6) a Torre Faisaliah, arranha-céu de 250 metros no centro comercial de Riyadh, capital da Arábia Saudita. Não houve feridos. A defesa civil saudita falou em danos limitados, e os houthis reivindicaram o ataque, que diziam ser resposta a bombardeios da coalizão liderada pelos sauditas no Iêmen.

## O ataque

Segundo a Reuters, um repórter da agência viu o drone voar baixo sobre a cidade e explodir contra a fachada leste da torre. O complexo reúne um prédio de escritórios, um shopping de luxo e residências. A Reuters disse não ter conseguido determinar de imediato a extensão dos danos.

A agência AFP, em texto publicado pela rede australiana SBS, ouviu duas testemunhas que confirmaram o impacto e viu fumaça subir do edifício. A Agência de Imprensa Saudita (SPA) divulgou foto com danos em um dos lados da estrutura. O porta-voz da coalizão, Turki al-Malki, disse que não houve feridos. Um gerente de restaurante no prédio disse à AFP que as operações seguiram normais naquela noite, e um diplomata ocidental informou que funcionários da torre estavam em trabalho remoto.

## A reivindicação houthi

O porta-voz militar dos houthis, Yahya Saree, disse que as forças do grupo fizeram uma operação direcionada contra a torre e chamou Riyadh de capital inimiga. A Reuters registra que o grupo havia ameaçado o prédio de 250 metros um dia antes, em reação a um ataque da coalizão contra uma instalação petrolífera em Sanaa, capital do Iêmen sob controle houthi. Segundo a AFP, o grupo ameaçou também o centro de operações da petroleira estatal Aramco em Riyadh, e a agência não conseguiu confirmar se o local em Sanaa foi atingido. A mídia ligada aos houthis afirmou que bombardeios sauditas contra a infraestrutura de telecomunicações em Hodeida mataram três pessoas.

## Escalada desde o verão

O ataque se insere numa guerra que voltou a se intensificar. Segundo a Reuters, os combates entre os houthis e o governo iemenita apoiado pela Arábia Saudita foram retomados no verão, e o grupo obteve avanços territoriais amplos e passou a atirar contra cidades sauditas. Outro prédio, a poucos quarteirões da torre, foi danificado por um ataque houthi alguns dias antes. Em novembro, o grupo atacou a sede do fundo soberano saudita e a da Aramco.

## O que vem agora

Até a manhã de segunda (7) não havia anúncio de resposta saudita, e a trajetória dos ataques contra a capital é o principal ponto de atenção. A Reuters e a AFP mostram que os alvos dos houthis passaram de instalações energéticas para símbolos urbanos na capital saudita.

## O que ainda não está confirmado

A extensão exata dos danos à torre e se o local de Sanaa citado pelos houthis foi realmente atingido não estão confirmados. O governo saudita também não detalhou a origem do drone além de atribuí-lo aos houthis.

NUMS 250 m|altura da Torre Faisaliah;3|mortos em Hodeida, segundo mídia houthi;0|feridos em Riyadh"""
o={"ed":"mundo","k":"Mundo · Oriente Médio","hora":"6/12",
"t":"Houthis atacam com drone arranha-céu de 250 metros em Riyadh, sem vítimas",
"sub":"A Torre Faisaliah teve danos limitados; o grupo diz agir em resposta a bombardeios da coalizão saudita no Iêmen, e a guerra se intensifica desde o verão.",
"dado":{"n":"250 m","l":"altura da Torre Faisaliah, em Riyadh"},
"resumo":"Um drone dos houthis, grupo armado do Iêmen apoiado pelo Irã, atingiu no domingo (6) a Torre Faisaliah, arranha-céu de 250 metros em Riyadh, na Arábia Saudita. Não houve feridos, e a defesa civil saudita falou em danos limitados. O grupo reivindicou o ataque como resposta a bombardeios da coalizão no Iêmen. A guerra voltou a se intensificar desde o verão.",
"fundo":fundo,
"fontes":[["Reuters (via Business Recorder)","https://www.brecorder.com/news/40452373/riyadhs-faisaliah-tower-struck-by-drone-in-houthi-attack"],["AFP (via SBS)","https://www.sbs.com.au/news/article/riyadh-skyscraper-faisaliah-tower-struck-by-houthis/s7q3asyip"],["CNBC","https://www.cnbc.com/amp/2026/12/06/drone-strikes-riyadhs-faisaliah-tower-no-injuries-reported.html"]]}
json.dump({"id":"houthis_drone_arabia_07","tipo":"novo","o":o},open("houthis_drone_arabia_07.json","w"),ensure_ascii=False,indent=1)
print(len(fundo.split()))
