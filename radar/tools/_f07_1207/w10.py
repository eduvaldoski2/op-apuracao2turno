import sys; sys.path.insert(0,"/tmp/claude-0/s")
from mk import save
fundo = """O presidente argentino Javier Milei, do partido A Liberdade Avança, de direita, completou três anos de governo em 10 de dezembro com a inflação em queda desde 2023 e as contas públicas no azul, mas com atividade fraca, salários do setor público abaixo do nível de 2023 e inadimplência recorde das famílias. Balanços publicados entre sábado (5) e segunda-feira (7) por veículos argentinos usam dados do banco central (BCRA), do instituto de estatísticas (Indec) e de consultorias.

## O que melhorou

A inflação anual caiu de 211,4% em 2023 para 117,8% em 2024 e 31,5% em 2025, de acordo com o Hoy Día, de Córdoba. A pesquisa de expectativas do BCRA, o REM, projeta 31,1% para 2026, o que indica, segundo o Diario Neuquino, que a desinflação parou. Nos dez primeiros meses de 2026, o governo registrou superávit primário de 1,4% do PIB e superávit financeiro de 0,4%, contra déficits de 2,9% e 4,6% em 2023.

O risco-país, indicador de juros cobrados da dívida argentina, passou de mais de 1.800 pontos antes da posse para 923 na última medição, mas esteve abaixo de 450 em meados do ano e chegou a 1.067 em novembro, segundo as duas publicações. A diferença entre o dólar paralelo (CCL) e o oficial caiu de cerca de 172% para 7,6%. O BCRA comprou US$ 16,49 bilhões no ano, mas, conforme a consultoria Equilibra citada pelo Diario Neuquino, faltariam US$ 1,45 bilhão para a meta de reservas acertada com o Fundo Monetário Internacional (FMI).

## O que não melhorou

O REM estima crescimento de 0,6% do PIB em 2026, contra 5% previstos no Orçamento, e o jornal El Tribuno descreve uma economia real debilitada. Houve recessão técnica no segundo e no terceiro trimestres, e a indústria deve fechar o ano com queda de cerca de 2%. Energia e mineração cresceram 13% de janeiro a setembro, enquanto indústria e comércio recuaram.

A pobreza medida pelo Indec foi de 41,7% no segundo semestre de 2023, chegou a 52,9% no primeiro de 2024, caiu a 28,2% no segundo de 2025 e subiu a 32,3% no primeiro de 2026. O desemprego passou de 5,7% no terceiro trimestre de 2023 para 7,9% no segundo de 2026. Os salários registrados do setor privado estão 2,3% abaixo de novembro de 2023 em termos reais, e os do setor público, 15,4% abaixo. A inadimplência das famílias subiu de 2,7% para 12,2% em setembro, depois de um pico de 12,9% em julho, o maior desde 2004.

## O que vem agora

O Diario Neuquino calcula vencimentos de cerca de US$ 14 bilhões por ano em 2027 e 2028 e aponta que ainda faltam cerca de US$ 10 bilhões para fechar o programa financeiro de 2027, segundo o economista Marull. O consultor Ricardo Delgado resumiu a situação na expressão "estanflação".

## O que ainda não está confirmado

Os números de pobreza do segundo semestre de 2026 e do terceiro trimestre ainda não foram divulgados pelo Indec, e as projeções do REM podem mudar nas próximas pesquisas.

NUMS 31,5%|inflação argentina em 2025;923|risco-país na última medição;32,3%|pobreza no 1º semestre de 2026 (Indec);12,2%|famílias inadimplentes em setembro"""
o={"ed":"mundo","k":"Mundo · Argentina","hora":"7/12",
"t":"Milei chega a três anos de governo com inflação em queda e contas no azul, mas com economia fraca e inadimplência recorde",
"sub":"A projeção de crescimento do PIB em 2026 é de 0,6%, e a inflação deve ficar em 31,1%, segundo o banco central argentino.",
"dado":{"n":"12,2%","l":"das famílias argentinas inadimplentes em setembro, depois de pico de 12,9% em julho"},
"resumo":"O presidente argentino Javier Milei completa três anos de governo em 10 de dezembro com inflação anual de 31,5% em 2025 (211,4% em 2023), superávit primário de 1,4% do PIB em 2026 e risco-país de 923 pontos. Em contrapartida, o PIB deve crescer 0,6% em 2026, a pobreza foi de 32,3% no primeiro semestre e a inadimplência das famílias chegou a 12,2%.",
"fundo":fundo,
"fontes":[["El Tribuno (Argentina)","https://www.eltribuno.com/nacionales/2026-12-7-0-45-0-milei-cumple-tres-anos-con-logros-macro-y-una-economia-real-debilitada"],["Hoy Día Córdoba (Argentina)","https://hoydia.com.ar/economia/la-economia-de-milei-como-evolucionaron-los-principales-indicadores-a-tres-anos-de-su-gestion/"],["Diario Neuquino (Argentina)","https://diarioneuquino.com.ar/la-economia-en-el-tercer-ano-de-javier-milei-en-10-graficos/"]]}
save("ar_milei_tres_anos_economia_07c",o)
