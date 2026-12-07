import json
fundo = """Michael Waltz, embaixador dos Estados Unidos na ONU, disse no domingo (6), em entrevista a um programa de televisão, que o presidente Donald Trump, do Partido Republicano, de direita, quer "um lutador" no púlpito da sala de imprensa da Casa Branca. Trump anunciou na sexta-feira (4) que Waltz será o novo secretário de imprensa a partir de 1º de janeiro de 2027, o terceiro a ocupar o cargo no segundo mandato.

## O anúncio

Trump comunicou a escolha numa publicação na rede Truth Social, escrita a bordo do avião presidencial Air Force One, segundo o Irish Times. "Mike foi excelente em todos os níveis, e não tenho dúvida de que será um grande secretário de imprensa", escreveu o presidente. O jornal lembra que Trump havia dito não ter pressa em escolher alguém para o posto porque costuma responder às perguntas dos repórteres ele mesmo. Uma substituição para Waltz na ONU será anunciada, segundo o presidente, "em momento apropriado".

Waltz é ex-deputado republicano pela Flórida e ex-boina-verde. Trump o tirou do cargo de conselheiro de Segurança Nacional em 1º de maio de 2025, depois que ele incluiu por engano o editor da revista The Atlantic num grupo do aplicativo Signal em que se discutiam bombardeios americanos no Iêmen. O Senado confirmou Waltz como embaixador na ONU em setembro de 2025, e Marco Rubio, secretário de Estado, seguiu como conselheiro de segurança interino.

## O que Waltz disse

No sábado (5), no Fórum de Defesa Reagan, em Simi Valley, na Califórnia, Waltz afirmou que o presidente sabe que precisará de "um bloqueador, um desarmador, um lutador" nessa função, segundo o site Political. Disse que, quando o presidente pede algo, a resposta é "bater continência e seguir em frente", e que seu papel será ajudar os americanos a entender "o porquê e os resultados" das ações da Casa Branca. Contou também que Trump lhe ofereceu o posto no Air Force One.

Na entrevista de domingo, de acordo com o mesmo site, Waltz comparou o trato com repórteres ao enfrentamento de Cuba, Coreia do Norte, Irã e terroristas, e prometeu cooperação com democratas no Congresso.

## Um posto instável

Karoline Leavitt deixou a função no fim de agosto. A sucessora, Katie Zacharia, saiu em 16 de outubro, após poucos dias no cargo, segundo o Political; o Irish Times diz que ela renunciou depois de ser questionada sobre sua trajetória. Desde então o posto estava vago.

## O que vem agora

Waltz assume em 1º de janeiro, e a Casa Branca ainda deve indicar o novo embaixador na ONU.

## O que ainda não está confirmado

Não há data para a indicação do substituto de Waltz na ONU, e a Casa Branca não detalhou como serão as coletivas diárias a partir de janeiro.

NUMS 1º/1/2027|data de posse de Waltz;3º|secretário de imprensa do segundo mandato;16/10|saída de Katie Zacharia"""
o={"ed":"mundo","k":"Mundo · Estados Unidos","hora":"6/12",
"t":"Waltz diz que Trump quer um \"lutador\" na sala de imprensa e promete cooperar com democratas",
"sub":"O embaixador na ONU será o terceiro secretário de imprensa do segundo mandato, a partir de 1º de janeiro; o substituto na ONU ainda não foi indicado.",
"dado":{"n":"1º/1/2027","l":"data em que Waltz assume como secretário de imprensa da Casa Branca"},
"resumo":"Michael Waltz, embaixador dos EUA na ONU, disse no domingo (6) que o presidente Donald Trump quer um \"lutador\" na sala de imprensa da Casa Branca e prometeu cooperação com democratas. Trump anunciou a escolha na sexta (4), e Waltz assume em 1º de janeiro, como terceiro secretário de imprensa do segundo mandato. O substituto de Waltz na ONU ainda não foi indicado.",
"fundo":fundo,
"fontes":[["Irish Times","https://www.irishtimes.com/world/us/2026/12/05/trump-appoints-michael-waltz-as-white-house-press-secretary/"],["Political.org","https://political.org/2026/12/06/incoming-press-secretary-mike-waltz-says-trump-wants-a-fighter-in-the-briefing-room/"],["Spokesman-Review","https://www.spokesman.com/stories/2026/dec/04/trump-appoints-michael-waltz-as-white-house-press-/"]],
"upd":"Waltz falou no sábado e domingo sobre o novo cargo; as fontes datam o anúncio de Trump em sexta (4) e indicam que Katie Zacharia deixou o posto em outubro, não que tenha sido nomeada."}
json.dump({"id":"eua_waltz_porta_voz_06","tipo":"upd","o":o},open("eua_waltz_porta_voz_06.json","w"),ensure_ascii=False,indent=1)
print(len(fundo.split()))
