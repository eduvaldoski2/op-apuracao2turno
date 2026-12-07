import json
fundo = """A Polícia Federal informou no domingo (6) que vai abrir apuração sobre o desaparecimento de uma cerâmica atribuída a Pablo Picasso do Museu de Arte Murilo Mendes (MAMM), da Universidade Federal de Juiz de Fora (UFJF), na Zona da Mata mineira. A corporação disse que a falta da peça foi constatada em 2 de dezembro, durante conferência do acervo, e que o sumiço pode ter ocorrido em período anterior.

## O que a Polícia Federal disse

A informação foi dada ao Estado de Minas. Segundo a PF, o desaparecimento foi comunicado à corporação no sábado (5), e a universidade repassou que a ausência da peça foi percebida em 2 de dezembro, em procedimento de conferência do acervo. A polícia afirmou que a data exata do sumiço é circunstância que será objeto da apuração, o que mantém aberta a possibilidade de que a obra tenha deixado o museu muito antes de ser notada.

A UFJF, por sua vez, disse ter tomado conhecimento do caso na quinta-feira (3) e abriu processo interno. Em nota, a universidade afirmou que o setor de segurança reúne informações para subsidiar a PF e o processo interno, e que a investigação respeitará o sigilo e a independência da corporação. Há, portanto, uma pequena diferença entre as datas citadas pelas duas instituições, entre 2 e 3 de dezembro, que ainda não foi esclarecida publicamente.

## A obra e o museu

A peça é descrita pelo Estadão Conteúdo, publicado pelo O Liberal, como Sujet Poisson, de 1952, uma cerâmica policromada em forma de peixe, de uma edição de 500 exemplares produzida na oficina francesa Madoura, com a inscrição Edition Picasso na base. O Times Brasil informa que a UFJF ainda não confirmou a identificação no catálogo, a edição nem a data de produção.

A cerâmica ficava exposta havia cerca de 25 anos, protegida por vidro, segundo o TV Prefeito. Ela integra o acervo de artes visuais do poeta Murilo Mendes, nascido em Juiz de Fora, adquirido pelo governo federal em 1994 e incorporado à universidade. O caso foi noticiado primeiro pela Tribuna de Minas e repercutiu em jornais de outros estados.

## Valor e lacunas

O valor da obra não foi divulgado. Como referência, o Times Brasil registra que uma peça semelhante da mesma série foi vendida em maio, em leilão da Christie's, por US$ 10.795 (cerca de R$ 61,4 mil), com estimativa inicial de US$ 3 mil a US$ 5 mil. Não há informação pública sobre suspeitos, câmeras, alarmes ou registro de ocorrência policial anterior ao comunicado de sábado.

## O que vem agora

A PF deve começar a apuração dos fatos e adotar as providências de polícia judiciária cabíveis, o que inclui definir quando e como a peça saiu do museu. A UFJF ainda não informou se o museu seguirá aberto ao público nem se haverá revisão dos protocolos de segurança do acervo.

## O que ainda não está confirmado

Não está confirmado se houve furto, extravio ou outra causa, nem o período em que a peça deixou o museu. Também não há confirmação oficial da autoria da obra nem do exemplar da edição.

NUMS 500|exemplares da edição;25|anos exposta;US$ 10.795|peça semelhante em leilão"""
o={"ed":"regioes","reg":"mg","k":"Minas Gerais","hora":"6/12",
"t":"Polícia Federal vai apurar sumiço de cerâmica de Picasso do museu da UFJF, que pode ter ocorrido antes de 2 de dezembro",
"sub":"A PF diz que a falta da peça foi constatada em conferência do acervo e que o desaparecimento pode ser anterior; a universidade abriu processo interno.",
"dado":{"n":"25 anos","l":"tempo em que a cerâmica ficava exposta no Museu de Arte Murilo Mendes"},
"resumo":"A Polícia Federal informou no domingo (6) que vai apurar o desaparecimento de uma cerâmica atribuída a Pablo Picasso do Museu de Arte Murilo Mendes, da Universidade Federal de Juiz de Fora (UFJF), em Minas Gerais. A falta da peça foi constatada em 2 de dezembro, em conferência do acervo, e o sumiço pode ter ocorrido antes. A universidade abriu processo interno e diz apoiar a investigação. Não há informação sobre suspeitos nem sobre o valor da obra.",
"fundo":fundo,
"fontes":[["Estado de Minas","https://www.em.com.br/gerais/2026/12/7550033-juiz-de-fora-pf-vai-investigar-desaparecimento-de-obra-de-picasso-em-museu.html"],["O Liberal (Estadão Conteúdo)","https://www.oliberal.com/cultura/escultura-de-picasso-e-furtada-em-museu-de-juiz-de-fora-mg-1.1201706"],["Times Brasil","https://timesbrasil.com.br/brasil/obra-de-picasso-e-furtada-em-juiz-de-fora-mg/"],["TV Prefeito","https://tvprefeito.com/obra-de-picasso-e-furtada-do-museu-de-arte-murilo-mendes-na-ufjf"]],
"upd":"A Polícia Federal confirmou no domingo (6) que vai apurar o caso e disse que a falta foi constatada em 2 de dezembro, com indicação de que o sumiço pode ser anterior."}
json.dump({"id":"mg_picasso_furto_ufjf_06b","tipo":"upd","o":o},open("mg_picasso_furto_ufjf_06b.json","w"),ensure_ascii=False,indent=1)
print(len(fundo.split()))
