import sys; sys.path.insert(0,"/tmp/claude-0/s")
from mk import save
f1 = """O Palácio do Planalto ainda não definiu quem vai conduzir a base do governo no Senado depois que o senador Camilo Santana (PT-CE), de um partido de esquerda, foi escolhido por Lula para a Casa Civil no quarto mandato. A informação é do portal ND Mais, em reportagem de sábado (5), e se apoia em relatos de interlocutores, sem que o Planalto tenha confirmado a sucessão.

Segundo o portal, Camilo voltou ao Senado em abril, depois de deixar o Ministério da Educação, e assumiu em julho a liderança do PT na Casa, no lugar de Teresa Leitão (PT-PE). Ele deve deixar também a presidência da Comissão de Educação e Cultura, e sua cadeira ficará com a suplente Augusta Brito, do PT. O texto atribui a ele o papel de mediador entre Lula e o presidente do Senado, Davi Alcolumbre (União Brasil-AP), partido de direita, e diz que isso ajudou a aprovar votações difíceis, como a do fim da escala 6x1.

Para o lugar de Camilo na articulação com o Senado, o ND Mais cita dois nomes. Um é o do senador eleito Rui Costa (PT-BA), ex-ministro da Casa Civil. O outro é o do ex-ministro dos Transportes Renan Filho (MDB-AL), que, de acordo com o portal, foi sondado para liderar o governo na Casa e seria um gesto ao Centrão. A Secretaria de Relações Institucionais também é disputada: o PSD, partido de centro de Gilberto Kassab, indicou o deputado Antônio Brito (PSD-BA), mas o PT quer manter a articulação política com quadros próprios, conforme a reportagem.

## O que ainda não está confirmado

O PT não anunciou o novo líder no Senado, e o governo não confirmou nenhum dos nomes citados nem o critério de distribuição das pastas."""
o1={"ed":"politica","k":"Política · Bastidor","hora":"5/12","fonteunica":True,
"t":"Bastidor: com Camilo na Casa Civil, o governo busca quem vai liderar a base no Senado; Rui Costa e Renan Filho são cotados",
"sub":"A Secretaria de Relações Institucionais também está em disputa entre PT e PSD, segundo relatos de interlocutores.",
"dado":{"n":"2","l":"nomes cotados para a articulação do governo no Senado: Rui Costa e Renan Filho"},
"resumo":"O governo Lula ainda não definiu quem vai liderar a base no Senado depois que Camilo Santana (PT-CE) foi escolhido para a Casa Civil, segundo relatos de interlocutores. Rui Costa (PT-BA) e Renan Filho (MDB-AL) são os nomes cotados, e a Secretaria de Relações Institucionais é disputada por PT e PSD. Nada foi confirmado pelo Planalto.",
"fundo":f1,"fontes":[["ND Mais","https://ndmais.com.br/politica/camilo-santana-casa-civil-vazio-senado-congresso/"]]}
save("bastidor_senado_lideranca_camilo_07c",o1)

f2 = """A disputa pela presidência do Senado, marcada para fevereiro de 2027, pode abrir fissuras na oposição de direita, segundo a coluna de Bertha Maakaroun publicada no sábado (5) no jornal Estado de Minas. O texto é uma análise da colunista, com informações atribuídas a bastidores, e não houve confirmação pública dos parlamentares citados.

De acordo com a coluna, o senador Rogério Marinho (PL-RN), do partido de direita PL, disputa a presidência da Casa contra Davi Alcolumbre (União Brasil-AP), que conta com o apoio do presidente Lula. Efraim Filho, coordenador da campanha de Marinho, defendeu o presidente do PL, Valdemar Costa Neto, e disse que as conversas dele com o governo não comprometem a oposição.

A coluna afirma que informações de bastidor apontam para possíveis deserções entre os 29 senadores do PL e os 3 do Novo: Eduardo Gomes, que poderia apoiar Alcolumbre, e a senadora eleita Michelle Bolsonaro (PL-DF), que poderia votar na senadora Tereza Cristina (PP-MS), o que seria um rompimento com o senador Flávio Bolsonaro (PL-RJ). Michelle é descrita como uma figura em ascensão, próxima de Nikolas Ferreira (PL-MG) e em contato com o governador Tarcísio de Freitas (Republicanos-SP), que, segundo a coluna, prepara uma candidatura à Presidência em 2030.

## O que ainda não está confirmado

Nem Eduardo Gomes nem Michelle Bolsonaro confirmaram voto, e a coluna não cita fontes nominais para essas informações."""
o2={"ed":"politica","k":"Política · Bastidor","hora":"5/12","fonteunica":True,
"t":"Bastidor: eleição para a presidência do Senado pode rachar a oposição, com Michelle e Eduardo Gomes citados como possíveis dissidentes",
"sub":"A informação vem de uma coluna publicada no sábado (5) e não foi confirmada pelos parlamentares.",
"dado":{"n":"29","l":"senadores do PL, que disputa a presidência do Senado com Rogério Marinho"},
"resumo":"Segundo coluna publicada no sábado (5), a disputa pela presidência do Senado, em fevereiro, pode dividir a oposição: Rogério Marinho (PL-RN) enfrenta Davi Alcolumbre, e Michelle Bolsonaro (PL-DF) e Eduardo Gomes são citados como possíveis dissidentes. A informação não foi confirmada pelos parlamentares.",
"fundo":f2,"fontes":[["Estado de Minas (coluna de Bertha Maakaroun)","https://www.em.com.br/colunistas/bertha-maakaroun/2026/12/7549629-a-guerra-pelo-espolio-antes-do-fim-do-ciclo.html"]]}
save("bastidor_senado_oposicao_michelle_07c",o2)
