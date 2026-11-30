# Curto prazo com cruzamentos (curto-2), 30/11/2026

Pergunta: cruzar conjuntura, setor, fundamentos contra preço e eventos muda o resultado em 2, 5 e 10 pregões? Regras em `protocolo_curto2.json`, gravadas antes do resultado. Execução `46431842950`; tabelas no ramo `modelo-curto` (`curto2.md`). Dados da B3 até 27/11; FRED não respondeu e as séries externas vieram do Yahoo (reserva).

## Resultado
- 900 combinações de situação, prazo e saída: nenhuma passou.
- Modelo que usa todas as variáveis juntas (36 tentativas): nenhuma passou. De 2023 em diante, comprando sem alvo, ganho líquido médio por rodada: -0,22% a -0,14% (2 pregões), -0,13% a -0,04% (5), -0,06% a +0,23% (10). Média de todas as ações: -0,37%, -0,27%, -0,10%. CDI: +0,10%, +0,24%, +0,49%.
- Ou seja: o cruzamento ordena as ações melhor que a média, de forma consistente nos dois períodos, mas a diferença não paga o custo suposto nem alcança o CDI. Nos últimos 12 meses foi mais fraco e irregular.
- Correlações mais estáveis (positivas): saúde financeira, lucro sobre o preço (também contra o setor), dividendos, crescimento do lucro. "Barata contra o próprio histórico" foi negativa.
- Situações que ficaram abaixo da média do dia nos dois períodos: empresa fraca que caiu 5% na semana (em todos os prazos); cara contra o setor.
- "Saudável e barata contra o setor" ficou acima da média do dia nos dois períodos, mas abaixo do CDI.

## Limites
- 2023 em diante já tinha sido visto em outros estudos.
- Setor é o do cadastro atual da CVM aplicado ao passado; três empresas com grafia diferente de "construção civil" ficaram fora das duas condições de construção.
- Custo inclui suposição de diferença de preço na execução; não foi medido com ordens reais. Sem imposto.
