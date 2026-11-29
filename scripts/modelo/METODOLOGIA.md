# Como o estudo funciona

Parâmetros, experimentos e critérios de aprovação estão em `protocolo.json`, gravado antes da primeira execução com dados reais.

## Dados (todos gratuitos e públicos)
| Dado | Fonte | Observação |
|---|---|---|
| Cotações diárias desde 2010, inclusive de ações que saíram da bolsa | B3, arquivo COTAHIST | mercado à vista, ações e units |
| Balanços, capital social, cadastro, setor, fatos relevantes | CVM, dados abertos | cada balanço só vale a partir do dia seguinte à entrega |
| CDI, Selic, dólar, IPCA, IBC-Br, inadimplência | Banco Central (SGS) | com o atraso de publicação |
| Expectativas de juro, inflação, PIB e câmbio | Banco Central (Focus) | 5 dias de atraso |
| Juro de 3 anos | Tesouro Direto (prefixado) | aproximação da curva; não é a curva de mercado |
| Petróleo, minério, VIX, S&P 500, juro dos EUA | FRED | um pregão de atraso |
| Ibovespa e conferência do ajuste de preços | Yahoo | não é a fonte principal de preços |

## Decisões
- **Ajuste de preços** feito só com o arquivo da B3: nos dias "ex" o salto de abertura é anulado, descontado o salto mediano do mercado no mesmo dia. Salto sem marca da bolsa só é tratado como desdobramento em dia de abertura normal. A conferência com o Yahoo sai no relatório.
- **Universo**: mediana de 60 pregões de volume de pelo menos R$ 5 milhões, um ano de histórico, lote padrão, uma classe por empresa.
- **Entrada** na abertura do pregão seguinte, só se abrir até 2% acima do fechamento do sinal. Sem venda no dia da compra. Alvo e limite no mesmo dia contam como limite. Abertura além de um deles sai no preço de abertura.
- **Treino**: para o ano Y, aprende com resultados terminados antes de Y-1, calibra as probabilidades em Y-1 e prevê Y.
- **Número de ações** (para o valor de mercado): composição do capital da CVM (2020 em diante); antes, lucro ÷ lucro por ação do mesmo balanço (média ponderada do período; pode diferir em até cerca de 10% quando as preferenciais recebem mais).
- **Reapresentação de balanço**: o arquivo aberto traz a versão mais recente; ela só passa a valer na data em que foi entregue.
- **Carteira**: no máximo 6 posições, 20% por empresa, 40% por setor, 25% de reserva, risco de 1% por operação, custos por liquidez, imposto de 15% quando as vendas do mês passam de R$ 20 mil.
- **Contra a sorte**: 1.000 sorteios de compras ao acaso; intervalo por blocos de meses; probabilidade de sobreajuste da seleção (Bailey e outros).

## Limitações
- Sem consenso de analistas, preço-alvo de corretoras, indicadores operacionais por setor, aluguel de ações e leitura de notícias: não há fonte gratuita e confiável.
- A empresa de cada código vem do formulário cadastral da CVM; códigos antigos podem ficar sem balanço (a cobertura sai no relatório).
- Troca de código encerra a série antiga pelo último preço.
- No dia da compra não há limite de perda (não há venda no mesmo dia), o que favorece um pouco os resultados.
- Pessoas e programas já viram o mercado de 2023 a 2026; o teste final reduz, mas não elimina, esse viés. A confirmação vem da simulação daqui para a frente.
