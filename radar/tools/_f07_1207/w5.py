import json
fundo = """Aliados europeus da Ucrânia fecharam, com enviados dos Estados Unidos, um formato para negociações de paz com a Rússia que prevê levantar sanções de forma gradual em troca do cumprimento de um acordo, e o Kremlin resiste à presença de europeus na mesa. A proposta foi noticiada no domingo (6) pelo Politico, que citou quatro autoridades europeias, e depende agora de o presidente russo, Vladimir Putin, aceitá-la.

## O formato proposto

Segundo o Politico, reproduzido pelo Yahoo News, assessores de segurança nacional europeus definiram o desenho após reuniões com os enviados americanos Steve Witkoff e Jared Kushner. Participariam representantes da Otan e da União Europeia, Ucrânia, Rússia, EUA, França, Alemanha, Reino Unido, Itália e Polônia. Grupos de trabalho tratariam de disputas territoriais, monitoramento de cessar-fogo, garantias de segurança para a Ucrânia e o futuro da segurança europeia. Ainda não há data para a próxima rodada, e Abu Dhabi está entre as sedes consideradas.

A União Europeia desenvolve ainda um mecanismo para restabelecer sanções de imediato caso a Rússia viole um acordo. Autoridades europeias querem manter a pressão econômica até o fim da guerra, enquanto os EUA já afrouxaram algumas restrições sobre o fornecimento de energia russa. Uma autoridade da UE disse ao Politico que acordos sobre território e segurança, além de um tratado de paz, seriam necessários antes de qualquer alívio.

## A reação do Kremlin

Em 4 de dezembro, segundo o site Factrail, que cita comunicado do gabinete do primeiro-ministro britânico, assessores de segurança de França, Alemanha, Itália, Polônia, Reino Unido, Ucrânia, UE e Otan se reuniram com Witkoff, Kushner e o general Alexus Grynkewich e pediram conversas entre Ucrânia, Rússia, EUA e Europa. No sábado (5), o porta-voz do Kremlin, Dmitri Peskov, disse que os governos europeus precisam esclarecer primeiro suas intenções e que conversas mais amplas podem ser improdutivas. Segundo ele, caberá a Putin decidir a posição russa. Peskov associou a resistência a uma suposta transcrição de telefonema entre os líderes britânico e francês, que os dois governos chamaram de falsa, e Moscou não apresentou provas, de acordo com AFP e CBS citadas pelo Factrail.

Londres, Paris e aliados querem assento na negociação porque ajudariam a garantir qualquer acordo, e as garantias de segurança pós-guerra são o centro da proposta europeia.

## Ataques e a rede de energia

A diplomacia avança enquanto os bombardeios continuam. Autoridades ucranianas disseram que a Rússia lançou 123 drones de longo alcance e 25 mísseis de cruzeiro, além de ataques balísticos, em número que o Factrail classifica como não auditado. O Pravda Ucraniana publicou no domingo que o presidente Volodimir Zelenski alertou que a Rússia prepara novos ataques à rede de energia do país.

## O que vem agora

O próximo passo é a resposta de Putin ao formato proposto, a definição de data e local da rodada e a decisão sobre o papel da Europa. Antes, em 10 e 11 de novembro, houve conversas trilaterais Ucrânia-Rússia-EUA em Abu Dhabi, segundo o Politico.

## O que ainda não está confirmado

Os termos de alívio de sanções são propostas, não um acordo. A Rússia não aceitou o formato multilateral, e a data da próxima reunião não existe.

NUMS 123|drones russos em um ataque, segundo Kiev;25|mísseis de cruzeiro no mesmo ataque;9|participantes previstos no formato"""
o={"ed":"mundo","k":"Mundo · Ucrânia e Rússia","hora":"6/12",
"t":"Europa e EUA fecham formato de negociação de paz com alívio gradual de sanções à Rússia, e o Kremlin resiste",
"sub":"O Kremlin diz que cabe a Putin decidir; a UE prepara mecanismo para reativar sanções em caso de violação, e Kiev alerta para novos ataques à rede de energia.",
"dado":{"n":"123","l":"drones russos lançados em um ataque, segundo autoridades ucranianas"},
"resumo":"Aliados europeus e enviados dos EUA definiram um formato para negociações de paz entre Ucrânia e Rússia, com sanções levantadas aos poucos em troca de cumprimento do acordo e um mecanismo da UE para reativá-las, noticiou o Politico no domingo (6). O Kremlin diz que cabe a Putin decidir e questiona o papel europeu. Não há data para a próxima rodada, e Kiev alerta para novos ataques à rede de energia.",
"fundo":fundo,
"fontes":[["Politico (via Yahoo News)","https://www.yahoo.com/news/world/articles/europe-outlines-framework-russia-peace-015106297.html"],["Factrail (comunicado do governo britânico, AFP e CBS)","https://factrail.ai/news/kremlin-europe-ukraine-peace-talks-december-2026"],["Ukrainska Pravda","https://www.pravda.com.ua/eng/news/2026/12/06/8066292/"]]}
json.dump({"id":"ucrania_paz_europa_07","tipo":"novo","o":o},open("ucrania_paz_europa_07.json","w"),ensure_ascii=False,indent=1)
print(len(fundo.split()))
