# Prazos curtos (curto-1), 30/11/2026

Pergunta: há ganho repetível em 2, 5 ou 10 pregões? Regras em `protocolo_curto.json`, gravadas antes do primeiro resultado (a separação “quanto é custo” foi acrescentada depois, só para descrever). Execução e tabelas completas no ramo `modelo-curto` (`curto.md`), dados da B3 até 27/11.

## Resultado
- 780 combinações (janela, condição, saída): nenhuma passou nem em 2015–2022.
- De 2023 em diante, todas as ações: alta alcançada em metade dos casos +2,0% (2 pregões), +3,2% (5), +4,7% (10); queda alcançada em metade dos casos -1,9%, -3,0% e -4,2%.
- Antes dos custos, a média por operação com alvo (sem limite de perda) foi de +0,03% a +0,22% nesses prazos. O custo de ida e volta suposto é de 0,27% (mais negociadas) a 0,43% (todas). Depois dele, a média de todas as ações ficou negativa em todas as saídas.
- Escolher a condição pelo passado recente: só 3 de 60 variações ficaram acima do CDI, por pouco e sem se repetir. Olhar apenas os últimos 21 pregões esteve entre as piores.
- Há correlações pequenas (quanto a ação oscila, distância da máxima de um ano), insuficientes para pagar os custos.

## Limites
- Preços diários: dentro do dia não se sabe a ordem entre alta e queda (a perda vale primeiro).
- O custo inclui uma suposição de diferença de preço na execução; não foi medido com ordens reais.
- Sem imposto.
