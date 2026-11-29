# Mudanças no modelo de ações

## 1.0-referencia (29/11/2026)
Protocolo registrado antes de qualquer execução com dados reais: universo, saídas, experimentos, período de teste final e critérios de aprovação em `protocolo.json`.

### Correções de dados antes de qualquer resultado final (29/11/2026)
Nenhuma mudança de regra, corte ou critério de aprovação; o período de teste final continua fechado.
- Fontes externas: espera menor por fonte que não responde; quando o FRED falha, dólar, petróleo, índice americano e VIX vêm do Yahoo. A primeira execução foi interrompida por lentidão, sem resultados.
- Ajuste de preços: o limite para tratar um salto sem marca da bolsa como desdobramento ficou mais curto para baixo e deixou de valer em dia de abertura geral fora do normal. Em 26/10/2026 (queda de 13,88% do Ibovespa) o programa estava apagando quedas reais de cerca de 50% como se fossem desdobramentos (18 papéis líquidos). A segunda execução foi interrompida por isso, sem resultados.
- Em dia "ex", passa a ser anulado só o salto próprio do papel; a parte comum a todo o mercado permanece.
- Valor de mercado antes de 2020: o arquivo da CVM com a composição do capital só existe a partir de 2020, e os indicadores de preço (lucro/preço, patrimônio/preço, EV) ficavam vazios de 2015 a 2019. Passa a ser usado o número de ações implícito no próprio balanço (lucro ÷ lucro por ação), só para o valor de mercado; a nota de saúde não muda. A conferência entre as duas fontes, onde há ambas, sai no registro da execução. A execução em andamento foi interrompida e refeita antes de qualquer resultado.
- Registro: espera menor pelo FRED (que não responde) e sem o aviso repetido do otimizador. Nenhum efeito nos resultados.

## Abertura do teste final (29/11/2026)
Registrado antes de calcular qualquer número de 2023 em diante. Código, dados de referência e protocolo sem mudança desde `fee138de`.

Desenvolvimento (2015–2022), 198 versões, PBO 0,17:
- Escolhida pela regra do protocolo: `arvores|10_8|20|0.03` (excesso de +9,24 pontos ao ano sobre o CDI líquido, queda máxima 21,3%, 393 operações).
- Ela **já reprova** o critério contra compras ao acaso: nos mesmos dias, ações sorteadas igualam ou superam (p = 0,999); só a escolha das datas se destaca (p = 0,001).
- `logistica|5_5|40|0.01` cumpriu os sete critérios no desenvolvimento (+6,37 pontos), mas **não** é a escolhida pela regra. Ela não é calculada no teste final; seu período de 2023 em diante continua sem uso.

A regra de seleção não foi alterada depois de ver os resultados.

## Teste final: reprovado (29/11/2026)
**Correção do registro acima.** Os dados não estavam congelados entre as duas execuções: o Tesouro Direto, que recusou a conexão na primeira, respondeu na segunda e preencheu `juro3a`, `juro3a_d20` e `inclinacao`. Com isso a regra de seleção escolheu `arvores|15_8|20|0.03`, e não a `arvores|10_8|20|0.03` anotada em ABRIR_TESTE. O período final foi calculado só para a `15_8`.

Teste final, 2023 a 27/11/2026, `arvores|15_8|20|0.03`: +3,11% ao ano contra +10,71% do CDI líquido (excesso de −7,59 pontos; intervalo de 90% de −14,0 a −0,5); queda máxima 24,2%; 160 operações; acerto 36%. **REPROVADA** (5 de 7 critérios).

- Nenhuma estratégia é aprovada. Nada muda no painel.
- O período de 2023 em diante foi usado para a família de árvores; um novo teste nele não é mais independente. A confirmação de qualquer versão nova tem de vir de dados daqui para a frente.
- Pendência: congelar os arquivos de entrada (com hash) antes de qualquer nova comparação.
- O arquivo ABRIR_TESTE foi removido para que novas execuções não recalculem o período final. Os relatórios das duas execuções estão em `relatorios/`.

## 2.0 (29/11/2026) — rodada 2
Pedido: testar muitas estratégias e refinar; testar sem dinheiro para o aprendizado. `protocolo2.json` foi gravado e enviado antes do programa (commit `d1560370`).
- Novo: carteira por colocação (`carteira_ranking.py`), 25 critérios (`sinais.py`) e três colocações aprendidas que reaprendem a cada trimestre (`ranking_ml.py`); 1.512 versões (`rodar2.py`).
- Contra a sorte: Sharpe deflacionado contando as 198 tentativas da rodada 1, probabilidade de sobreajuste, carteiras ao acaso com as mesmas trocas, outras fases de rebalanceamento.
- 2023 em diante é segunda barreira (elimina, não aprova). Aprovação só com teste sem dinheiro e autorização.
- Dados congelados na primeira execução (chave fixa no cache) e SHA-256 de cada arquivo no relatório.
- Testes: casos da carteira nova, vazamento dos critérios e das previsões, e ponta a ponta com dados artificiais (antes feito à mão).
- A rodada 1 não é mais recalculada.
