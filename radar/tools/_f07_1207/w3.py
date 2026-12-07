import json
fundo = """O Comando Central dos Estados Unidos (Centcom, que responde pelas operações no Oriente Médio) informou que o caça F-16 perdido perto do Estreito de Ormuz na sexta-feira (4) foi derrubado por erro de outro avião americano, e não por fogo iraniano. Em nota divulgada no fim de domingo (6), o comando disse que o piloto ejetou "devido a identificação incorreta de alvo por outra aeronave dos EUA" e continua em boas condições. A investigação completa segue aberta.

## O que o Centcom disse

A conclusão é preliminar. Segundo a CBS News, o comando afirmou que o incidente ocorreu num ambiente descrito como altamente dinâmico, em que o Corpo da Guarda Revolucionária Islâmica do Irã (IRGC) havia iniciado várias ameaças com drones e mísseis contra navios mercantes e forças americanas no estreito. A nota não identifica o segundo avião. O avião caiu perto da costa de Omã, e um oficial militar americano disse que um barco de superfície não tripulado resgatou o piloto.

Segundo o site Newscord, que compara a cobertura de veículos, um porta-voz do Departamento de Defesa, Sean Parnell, disse que o órgão deixará de usar a expressão "fogo amigo" e passará a falar em "alvo incorreto". Ele escreveu na rede X que nada em fogo amigo é amigável.

## Da hipótese iraniana à correção

Na sexta e no sábado, o Pentágono tratava o caso como provável abate por míssil terra-ar iraniano, e o presidente Donald Trump afirmou que o avião podia ter sido atingido ou ter sofrido falha técnica. Segundo a Al Jazeera, no sábado pessoas informadas sobre a revisão inicial já avaliavam que se tratava de fogo de outro caça americano, embora um míssil não tivesse sido descartado. Três autoridades ouvidas pela CNN disseram que a inteligência não detectou clarões de lançamento em solo e que comunicações interceptadas mostravam iranianos perguntando quem havia derrubado o avião.

O analista Alexandru Hudisteanu disse à Al Jazeera, antes do anúncio do Centcom, que um ataque iraniano seguia como hipótese mais provável. A confirmação do comando foi posterior.

## A reação iraniana

O Irã mudou a versão. A agência Mehr noticiou primeiro que a defesa antiaérea do Exército havia derrubado o caça com o sistema 15 Khordad e depois retirou a informação como imprecisa, de acordo com a Al Jazeera. O quartel-general militar Khatam al-Anbiya passou a dizer que outro F-16 americano atirou por engano e que os dados da defesa aérea iraniana sustentam isso, sem apresentar provas. Um porta-voz militar iraniano chamou o episódio de sinal de caos dentro do Centcom e de grave erro operacional, conforme o Newscord.

## Ormuz em tensão

Estados Unidos e Israel iniciaram a guerra contra o Irã em 28 de fevereiro, e os americanos mantêm bloqueio naval aos portos iranianos e escoltam navios no estreito. A Al Jazeera registra que os EUA dizem interceptar mais de 12 drones iranianos por dia na área. O episódio não é inédito: em março, defesas antiaéreas do Kuwait derrubaram por engano três F-15 americanos, e os seis tripulantes ejetaram em segurança. Em dezembro de 2024, o navio USS Gettysburg atingiu por engano um F/A-18 americano sobre o Mar Vermelho.

## O que vem agora

A investigação completa do Centcom deve esclarecer qual aeronave disparou, em que condições de identificação e se houve falha de comando e controle. O governo americano ainda precisa explicar publicamente o episódio, e a leitura que Teerã fará do erro pesa sobre a tensão no estreito.

## O que ainda não está confirmado

O modelo da segunda aeronave, a unidade envolvida e o armamento usado não foram divulgados. A reação formal de Trump à conclusão do Centcom também não consta nas fontes consultadas.

NUMS 4/12|data da queda;12|drones iranianos interceptados por dia, segundo os EUA;3|F-15 derrubados por engano em março"""
o={"ed":"mundo","k":"Mundo · Oriente Médio","hora":"6/12",
"t":"EUA concluem que F-16 perdido perto de Ormuz foi atingido por engano por outro avião americano",
"sub":"Centcom fala em alvo identificado incorretamente; o Irã, que mudou a versão, diz que o episódio mostra caos no comando americano.",
"dado":{"n":"4/12","l":"data em que o piloto ejetou perto da costa de Omã"},
"resumo":"O Comando Central dos EUA informou no domingo (6), em avaliação preliminar, que o F-16 perdido perto do Estreito de Ormuz na sexta (4) foi atingido por identificação incorreta de alvo por outro avião americano. O piloto, resgatado por um barco não tripulado, está em boas condições. O Irã, que primeiro reivindicou o abate, passou a dizer que o erro foi americano. A investigação completa segue aberta.",
"fundo":fundo,
"fontes":[["CBS News","https://www.cbsnews.com/news/us-f-16-fighter-friendly-fire-confirmed-strait-of-hormuz/"],["Al Jazeera","https://www.aljazeera.com/news/2026/12/6/what-brought-down-the-us-f-16-over-hormuz-iran-or-friendly-fire"],["Newscord (comparativo de 18 veículos)","https://newscord.org/article/centcom-says-us-f-16-downed-near-strait-of-hormuz-after-incorrect-target-designa--Story_20261207_16a4fcf484"],["CBS News (queda e resgate)","https://www.cbsnews.com/news/f-16-downed-strait-of-hormuz-pilot-rescued-iran/"]],
"upd":"O Centcom afastou a hipótese de abate iraniano e atribuiu a queda a identificação incorreta de alvo por outro avião americano; o Irã mudou sua versão."}
json.dump({"id":"f16_ormuz_05","tipo":"upd","o":o},open("f16_ormuz_05.json","w"),ensure_ascii=False,indent=1)
print(len(fundo.split()))
