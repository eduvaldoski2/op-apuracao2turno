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
