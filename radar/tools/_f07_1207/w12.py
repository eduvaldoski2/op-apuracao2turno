import sys; sys.path.insert(0,"/tmp/claude-0/s")
from mk import save
fundo = """O primeiro-ministro francês, Sébastien Lecornu, pode recorrer nesta semana ao artigo 49.3 da Constituição para aprovar sem votação o orçamento de 2027, e o destino do governo depende de socialistas e do Reagrupamento Nacional (RN, partido de extrema direita) não apresentarem ou não aprovarem uma moção de censura. A Assembleia Nacional examina nesta segunda-feira (7) o orçamento da Seguridade Social, em nova leitura, e o Senado tem votação sobre o orçamento do Estado marcada para quarta-feira (9).

## Como funciona o 49.3

O artigo permite ao governo adotar um projeto sem voto dos deputados. Em contrapartida, os grupos têm 24 horas para apresentar uma moção de censura, e, se ela for aprovada por maioria dos deputados, o governo cai e o texto é abandonado. O Conselho de Ministros autorizou o uso do mecanismo na quarta-feira (2), mas o porta-voz Mathieu Lefèvre afirmou que isso "não prejulga em nada" a escolha final, informou a agência Reuters, em despacho reproduzido pelo portal Boursorama. O governo não tem maioria absoluta na Assembleia.

Lecornu quer o orçamento aprovado "antes do Natal", com meta de déficit público de 5% do PIB em 2027 e sem aumento da carga tributária total, segundo entrevista ao jornal Le Figaro. A Assembleia havia rejeitado em 4 de novembro a parte de receitas do projeto, de acordo com o site Parlons Politique.

## O cenário econômico

A França entrou oficialmente em recessão: o PIB recuou 0,2% no terceiro trimestre, depois de ficar estagnado no segundo, segundo o instituto de estatísticas Insee. O governo já não espera crescimento de 1% em 2027. O plano prevê economias de € 43 bilhões.

## Os votos que decidem

Os socialistas ameaçam censurar o governo e cobram contrapartidas em temas como justiça fiscal. Patrick Kanner, líder dos senadores do PS, disse que Lecornu está "de costas para a parede", de acordo com a Reuters. No RN, a líder parlamentar Marine Le Pen disse preferir deixar passar um orçamento, ainda que "imperfeito", segundo o Ouest-France. Sébastien Chenu, chefe dos deputados do partido, afirmou que o aumento de impostos e o fim da indexação das aposentadorias à inflação são linhas vermelhas e que o RN não exclui a censura se o governo optar por orçamento por ordenança, instrumento que Lecornu chama de último recurso. Lecornu nega haver acordo formal de não censura.

Se a censura passar, as alternativas são uma lei especial, que mantém serviços existentes sem novas medidas, como ocorreu no fim de 2025, ou um orçamento por ordenança. Qualquer desfecho ocorreria a cerca de quatro meses e meio da eleição presidencial, marcada para 18 de abril e 2 de maio de 2027.

## O que vem agora

A nova leitura da Seguridade Social na segunda-feira (7) e o voto do Senado em 9 de dezembro são as próximas etapas. A imprensa francesa trata terça-feira (8) como data possível para o 49.3.

## O que ainda não está confirmado

O governo não decidiu oficialmente invocar o 49.3, e nem socialistas nem RN anunciaram o voto sobre uma eventual moção de censura.

NUMS 5%|meta de déficit do PIB em 2027;€ 43 bi|economias previstas;-0,2%|PIB no 3º trimestre;24 h|prazo para moção de censura"""
o={"ed":"mundo","k":"Mundo · França","hora":"7/12",
"t":"Lecornu avalia usar o 49.3 para aprovar o orçamento da França, e socialistas e extrema direita decidem a sorte do governo",
"sub":"A França está em recessão, com PIB em queda de 0,2% no 3º trimestre, e o governo prevê € 43 bilhões em economias.",
"dado":{"n":"5%","l":"meta de déficit público em relação ao PIB da França em 2027"},
"resumo":"O primeiro-ministro francês, Sébastien Lecornu, avalia usar o artigo 49.3 para aprovar o orçamento de 2027 sem votação, o que expõe o governo a uma moção de censura. Socialistas ameaçam censurar e o RN, de extrema direita, sinaliza que pode não censurar. A França está em recessão, com PIB em queda de 0,2% no terceiro trimestre, e o Senado vota o orçamento do Estado em 9 de dezembro.",
"fundo":fundo,
"fontes":[["Reuters via Boursorama (França)","https://www.boursorama.com/impots/actualites/face-a-l-impasse-budgetaire-lecornu-n-ecarte-plus-un-49-3-et-le-risque-d-une-censure-f2ece02247375a587faad79686dba39c"],["Ouest-France (MCE TV)","https://mcetv.ouest-france.fr/2026/lecornu-49-3-budget-2027-rn/"],["Parlons Politique (França)","https://www.parlons-politique.fr/actualite-nacional/budget-2027-le-rn-peut-il-combattre-le-texte-sans-provoquer-une-crise-politique-qui-peserait-sur-les-citoyens_32582/"]]}
o["fontes"][2][1]="https://www.parlons-politique.fr/actualite-nationale/budget-2027-le-rn-peut-il-combattre-le-texte-sans-provoquer-une-crise-politique-qui-peserait-sur-les-citoyens_32582/"
save("fr_lecornu_orcamento_49_3_07c",o)
