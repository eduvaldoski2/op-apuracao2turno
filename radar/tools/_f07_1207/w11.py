import sys; sys.path.insert(0,"/tmp/claude-0/s")
from mk import save
fundo = """A organização Human Rights Watch (HRW) afirmou nesta segunda-feira (7) que autoridades dos Emirados Árabes Unidos treinaram e deram instruções a combatentes colombianos que atuam ao lado das Forças de Apoio Rápido (RSF), grupo paramilitar em guerra com o Exército do Sudão. Os Emirados negam vínculos com a RSF, e a HRW diz que enviou um resumo das conclusões às autoridades emiradenses em 3 de dezembro, sem receber resposta.

## O que a HRW diz ter apurado

O relatório se baseia em entrevistas com 11 ex-oficiais da RSF, dez deles desertores que passaram ao lado do Exército sudanês, com patentes de capitão a major-general, e com sete combatentes colombianos. As entrevistas com ex-oficiais ocorreram em novembro. Segundo a HRW, grupos de cerca de 50 e cerca de 40 colombianos treinaram com drones na base militar de Ghiyathi, em Abu Dhabi, em 2025, e dois deles disseram ter treinado em abril de 2026 na base de Hatta, perto da fronteira com Omã, onde havia símbolos da Guarda Presidencial emiradense. Um desertor da RSF afirmou que mais de 40 sudaneses foram treinados em Ghiyathi em maio de 2025 e levados em aviões de carga via Líbia.

A organização diz que as ordens eram passadas por um aplicativo criptografado e que o ex-militar colombiano Alvaro Andrés Quijano Becerra, sancionado pela ONU, pelos Estados Unidos, pelo Reino Unido e pela União Europeia, coordenava os colombianos a partir dos Emirados. A HRW sustenta que a lei emiradense, que concentra o controle de armas no governo federal, torna improvável que o treinamento ocorresse sem conhecimento das autoridades. Essa é uma conclusão da organização, não uma decisão judicial.

## Um ataque com drone em Kordofan Ocidental

Na noite de sexta-feira (4), um drone atingiu um veículo que levava civis de volta de um evento social no estado de Kordofan Ocidental, em área controlada em grande parte pela RSF. O grupo Emergency Lawyers, que atua pelos direitos humanos no Sudão, contabilizou 23 mortos, entre eles cinco crianças e cinco mulheres, segundo o site The New Arab, que cita a agência AFP. A Tasis, aliança política ligada à RSF que declarou uma administração própria, acusa o Exército e fala em 30 mortos. O Exército não comentou, e a AFP não conseguiu verificar os números de forma independente.

## O pano de fundo

A guerra entre o Exército e a RSF começou em abril de 2023. A HRW lembra que a RSF cercou a cidade de El Fasher, em Darfur, por cerca de 18 meses e a tomou em outubro de 2025, com assassinatos, estupros e saques. A missão independente de apuração da ONU disse que os eventos tinham "características de genocídio". Estimativas da ONU citadas pela AFP indicam que ataques com drones mataram mais de 1.100 pessoas no primeiro semestre do ano.

## O que vem agora

A HRW recomenda que governos exijam o fim do apoio militar emiradense à RSF, suspendam a cooperação militar e as vendas de armas aos Emirados e investiguem entidades emiradenses para eventual aplicação de sanções.

## O que ainda não está confirmado

Os Emirados não responderam publicamente às conclusões do relatório, e os números do ataque em Kordofan Ocidental seguem sem verificação independente.

NUMS 23|mortos no ataque, segundo Emergency Lawyers;11|ex-oficiais da RSF entrevistados;1.100|mortos por drones no 1º semestre (ONU);abril de 2023|início da guerra"""
o={"ed":"mundo","k":"Mundo · Sudão","hora":"7/12",
"t":"Human Rights Watch diz que Emirados treinaram combatentes colombianos que lutam ao lado da RSF no Sudão",
"sub":"Ataque de drone matou 23 civis em Kordofan Ocidental na sexta (4), segundo um grupo de direitos humanos; Exército não comentou.",
"dado":{"n":"11","l":"ex-oficiais da RSF entrevistados pela HRW, 10 deles desertores"},
"resumo":"A organização Human Rights Watch afirmou na segunda-feira (7) que autoridades dos Emirados Árabes Unidos treinaram e instruíram colombianos que lutam ao lado da RSF, grupo paramilitar sudanês. Os Emirados negam vínculos com o grupo e não responderam à HRW. Na sexta (4), um drone matou 23 civis em Kordofan Ocidental, segundo o grupo Emergency Lawyers; os números não foram verificados de forma independente.",
"fundo":fundo,
"fontes":[["Human Rights Watch","https://www.hrw.org/news/2026/12/07/sudan-uae-trained-instructed-colombian-and-rsf-fighters"],["The New Arab (com AFP)","https://www.newarab.com/news/drone-strike-kills-23-sudans-west-kordofan-rights-group"]]}
save("sudao_hrw_emirados_colombianos_07c",o)
