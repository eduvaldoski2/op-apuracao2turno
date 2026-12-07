import sys; sys.path.insert(0,"/tmp/claude-0/s")
from mk import save
fundo = """O Tribunal Superior Eleitoral (TSE) diploma na quinta-feira (10), às 17h, no plenário da corte, em Brasília, o presidente Luiz Inácio Lula da Silva, do PT, partido de esquerda, e o vice-presidente Geraldo Alckmin, do PSB, partido de esquerda, reeleitos no segundo turno de outubro. A cerimônia é o último ato formal da Justiça Eleitoral antes da posse, marcada para 5 de janeiro de 2027.

## O que libera a cerimônia

A data foi confirmada depois que o plenário virtual do TSE aprovou, na sexta-feira (4), as contas de campanha da chapa. Segundo o Mix Vale, a votação terminou em 7 a 0, com relatoria do ministro Dias Toffoli, e a aprovação ocorreu sem ressalvas e sem determinação de devolução de valores. A Procuradoria-Geral Eleitoral havia sugerido aprovação com ressalvas e devolução de R$ 394,8 mil, e a área técnica do tribunal apontava cerca de R$ 1,1 milhão. No mesmo dia, de acordo com a TV Sim Brasil, o tribunal aprovou a totalização do segundo turno, na qual a chapa venceu com 51,79% dos votos.

O calendário eleitoral fixa o dia 18 de dezembro como limite para a diplomação dos eleitos. A data de 10 de dezembro já vinha sendo tratada como provável pelo tribunal, e em 2022 a cerimônia de Lula e Alckmin ocorreu em 12 de dezembro.

## Rito e convidados

A diplomação consiste na entrega do diploma, documento que certifica a eleição e é assinado pelo presidente do tribunal. A corte é presidida pelo ministro Kassio Nunes Marques, que enviou convites a entidades da sociedade civil. O Instituto dos Advogados Brasileiros (IAB) informou, em nota publicada no sábado (5), que está entre os convidados para a solenidade.

Até a manhã de segunda-feira (7), as reportagens consultadas não divulgavam a lista completa de convidados, a ordem dos discursos nem o esquema de segurança. Em 2022, a cerimônia teve discursos do então presidente do TSE e de Lula e foi seguida, à noite, por atos violentos de manifestantes em Brasília, episódio que a Revista Fórum relembrou em reportagem desta segunda-feira.

## Outras diplomações em aberto

A diplomação presidencial é a mais próxima, mas o tribunal ainda tem pendências. Segundo a TV Sim Brasil, o presidente do TSE adiou a decisão sobre o deputado estadual eleito Márcio Canella, do União Brasil, partido de direita, que está preso sob acusação de articular um grupo criminoso ligado a milícias e ao Comando Vermelho. O recurso contra a candidatura do senador eleito Deltan Dallagnol, do Novo, parado desde 6 de novembro, também segue sem data de julgamento, e a diplomação dele está prevista para 17 de dezembro, em Curitiba.

## O que vem agora

Depois da diplomação, Lula e Alckmin aguardam a posse no Congresso Nacional, em 5 de janeiro, data fixada pela Constituição desde a Emenda Constitucional 111, de 2021. Os senadores eleitos tomam posse em 1º de fevereiro.

## O que ainda não está confirmado

O TSE não divulgou a lista de convidados nem a programação detalhada da solenidade, e não há informação oficial sobre o esquema de segurança.

NUMS 17h|horário da cerimônia na quinta (10);51,79%|votos da chapa no 2º turno;7 a 0|placar da aprovação das contas;5/1/2027|data da posse"""
o={"ed":"politica","k":"Política · TSE","hora":"7/12",
"t":"TSE diploma Lula e Alckmin na quinta-feira (10), às 17h, em Brasília",
"sub":"A cerimônia vem depois da aprovação das contas da chapa por 7 a 0; a posse está marcada para 5 de janeiro de 2027.",
"dado":{"n":"10/12, 17h","l":"data e hora da diplomação de Lula e Alckmin no plenário do TSE"},
"resumo":"O TSE diploma o presidente Lula e o vice Geraldo Alckmin na quinta-feira (10), às 17h, no plenário da corte, em Brasília. A cerimônia foi liberada após a aprovação das contas da chapa, por 7 a 0, e da totalização do segundo turno, em que a chapa teve 51,79% dos votos. A posse é em 5 de janeiro de 2027. O tribunal não divulgou a lista completa de convidados.",
"fundo":fundo,
"fontes":[["Revista Fórum","https://revistaforum.com.br/politica/tse-diplomacao-lula-alckmin"],["TV Sim Brasil","https://tvsimbrasil.com.br/brasil/eleicoes-2026/noticia/2026/12/04/tse-confirma-vitoria-lula-marca-diplomacao"],["Mix Vale","https://www.mixvale.com.br/2026/12/05/tse-aprova-contas-de-lula-e-alckmin-sem-ressalvas-e-libera-diplomacao-em-10-de-dezembro/"],["IAB","https://iabnacional.org.br/iab-recebe-convite-do-tse-para-diplomacao-de-lula-e-alckmin/"]]}
save("tse_diplomacao_lula_alckmin_07c",o)
