import json
fundo = """Familiares de presos políticos protestaram no sábado (5) em Caracas para cobrar da presidente interina da Venezuela, Delcy Rodríguez, o cumprimento da promessa de indultos feita na terça-feira (1). A manifestação reuniu cerca de 20 pessoas na Praça Venezuela, com uma faixa de seis metros em que se lia "Natal sem presos políticos". Até agora o governo não divulgou nomes, prazos nem o número de beneficiados.

## O protesto

Segundo reportagem do jornal venezuelano La Prensa de Lara, publicada no domingo (6), o ato foi organizado pelo Comitê pela Liberdade dos Presos Políticos da Venezuela (Clippve). A porta-voz Hiowanka Ávila e a dirigente Andreina Baduel disseram que 400 famílias seguem à espera de libertações. Baduel lembrou que o governo fez mais de cinco anúncios de solturas ao longo do ano.

Os manifestantes querem que Rodríguez cumpra o que disse na semana. A presidente interina afirmou na terça que concederá indultos em dezembro a pessoas ligadas a violência política de natureza partidária e a presos que descreveu como afetados por seletividade socioeconômica. Ela não citou nomes, cronograma nem o número de beneficiários, segundo o jornal El Diario.

## Os números e as cobranças

A ONG Foro Penal, que contabiliza presos políticos no país, registrava 321 pessoas nessa condição em 11 de novembro, das quais 306 homens e 15 mulheres, 181 civis e 140 militares, conforme o El Diario. A reportagem do La Prensa de Lara cita 319. O vice-presidente da organização, Gonzalo Himiob, pediu em 2 de dezembro que o governo publique os critérios de quem será indultado e de quem ficará de fora. Ele escreveu que os presos e suas famílias merecem transparência e pediu prioridade para quem tem problemas graves de saúde, mulheres e detidos sem julgamento há mais de dois anos.

O governo diz que uma lei de anistia beneficiou mais de 9.000 pessoas, mas a reportagem do La Prensa de Lara observa que a maioria já estava com liberdade restrita. Em outubro, Rodríguez afirmou que mais de 1.000 presos foram soltos neste ano.

## Dívida e reformas

O anúncio dos indultos veio junto com um plano de reestruturação da dívida externa, que o governo estima em 242% do PIB, e com promessas de abertura política. As cobranças de transparência agora testam se as reformas terão efeito prático antes do fim do ano.

## O que vem agora

Dezembro é o prazo informado pela presidente interina. Foro Penal e familiares devem acompanhar a lista oficial de beneficiados e comparar com os 321 nomes que a ONG contabiliza.

## O que ainda não está confirmado

O governo não informou quantos presos serão indultados nem quando, e os critérios continuam desconhecidos. Também não há confirmação de que os presos políticos reconhecidos pelo Foro Penal estarão entre os beneficiados.

NUMS 321|presos políticos, segundo o Foro Penal (11/11);400|famílias à espera, segundo o Clippve;242% do PIB|dívida externa estimada pelo governo"""
o={"ed":"mundo","k":"Mundo · Venezuela","hora":"6/12",
"t":"Familiares de presos políticos protestam em Caracas e cobram de Delcy Rodríguez os indultos prometidos para dezembro",
"sub":"O governo não divulgou nomes, prazos nem critérios; o Foro Penal contava 321 presos políticos em 11 de novembro.",
"dado":{"n":"321","l":"presos políticos no país, segundo o Foro Penal (11/11)"},
"resumo":"Cerca de 20 familiares de presos políticos protestaram no sábado (5) na Praça Venezuela, em Caracas, e cobraram da presidente interina, Delcy Rodríguez, os indultos prometidos para dezembro. O governo não divulgou nomes, prazos nem critérios. O Foro Penal contava 321 presos políticos em 11 de novembro, e o comitê de familiares diz que 400 famílias aguardam libertações.",
"fundo":fundo,
"fontes":[["La Prensa de Lara","https://laprensadelara.com/nacionales/familiares-de-presos-politicos-protesta/"],["El Diario (Foro Penal)","https://eldiario.com/2026/12/03/indultos-venezuela/"],["Diario Libre","https://www.diariolibre.com/mundo/america-latina/2026/12/01/delcy-rodriguez-anuncia-indultos-a-presos-politicos-en-venezuela/3737133"]],
"upd":"Familiares de presos políticos protestaram no sábado (5) em Caracas para cobrar os indultos; o Foro Penal pediu critérios transparentes."}
json.dump({"id":"venezuela_indultos_delcy_06","tipo":"upd","o":o},open("venezuela_indultos_delcy_06.json","w"),ensure_ascii=False,indent=1)
print(len(fundo.split()))
