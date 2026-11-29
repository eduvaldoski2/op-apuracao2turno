# Estudo do modelo de ações — protocolo 1.0-referencia

Dados até 2026-11-27. Gerado em 2026-11-29T17:33:18+00:00.

## Desenvolvimento (2015–2022)

CDI líquido: +7.06% ao ano. Ibovespa: +10.99% ao ano.
Probabilidade de sobreajuste na seleção (PBO): 0.17.
Versões testadas: 198.

| Versão | ao ano | acima do CDI | queda máx. | operações | acerto | pregões |
|---|---|---|---|---|---|---|
| arvores · 15_8 · 20 · 0.03 | +21.25% | +14.19% | -25.67% | 369 | 51% | 9 |
| arvores · 10_8 · 20 · 0.03 | +16.30% | +9.24% | -21.35% | 393 | 58% | 8 |
| arvores · 10_8 · 20 · 0.01 | +14.97% | +7.91% | -24.03% | 714 | 52% | 10 |
| logistica · 25_10 · 10 · 0.02 | +14.63% | +7.57% | -25.41% | 387 | 47% | 7 |
| arvores · 10_8 · 60 · 0.005 | +14.54% | +7.48% | -25.34% | 456 | 54% | 16 |
| logistica · 15_8 · 10 · 0.02 | +14.18% | +7.12% | -29.63% | 674 | 48% | 6 |
| arvores · 10_8 · 60 · 0.02 | +13.93% | +6.87% | -26.51% | 380 | 54% | 16 |
| arvores · 15_8 · 60 · 0.005 | +13.74% | +6.68% | -23.32% | 419 | 45% | 20 |
| logistica · 5_5 · 40 · 0.01 | +13.43% | +6.37% | -15.00% | 520 | 58% | 6 |
| logistica · 20_10 · 10 · 0.01 | +13.18% | +6.12% | -29.92% | 776 | 49% | 8 |
| logistica · atr · 60 · 0.005 | +13.04% | +5.98% | -33.34% | 384 | 39% | 18 |
| logistica · atr · 10 · 0.02 | +13.04% | +5.98% | -17.92% | 449 | 50% | 9 |
| pontuacao · 10_8 · 40 · 75 | +9.69% | +2.64% | -28.02% | 508 | 51% | 11 |
| pontuacao · 10_8 · 40 · 65 | +8.60% | +1.54% | -32.28% | 690 | 50% | 12 |
| pontuacao · 15_8 · 60 · 75 | +7.93% | +0.87% | -31.29% | 280 | 42% | 18 |
| pontuacao · 20_10 · 60 · 75 | +6.92% | -0.14% | -27.37% | 227 | 43% | 24 |
| pontuacao · 20_10 · 60 · 65 | +6.23% | -0.83% | -31.13% | 396 | 40% | 22 |
| queda_com_fundamentos · atr · 60 | +4.35% | -2.71% | -34.60% | 467 | 36% | 23 |
| pontuacao · 15_8 · 60 · 65 | +3.40% | -3.66% | -34.42% | 500 | 38% | 16 |
| queda_com_fundamentos · atr · 40 | +1.64% | -5.42% | -32.45% | 509 | 38% | 20 |
| queda_com_fundamentos · 25_10 · 60 | +0.98% | -6.08% | -36.72% | 514 | 33% | 21 |
| queda_com_fundamentos · atr · 20 | +0.17% | -6.88% | -36.90% | 672 | 41% | 14 |
| queda_simples · atr · 20 | -1.40% | -8.46% | -39.36% | 747 | 40% | 13 |
| queda_com_fundamentos · 20_10 · 40 | -1.88% | -8.94% | -37.74% | 598 | 38% | 17 |
| queda_simples · atr · 60 | -2.31% | -9.36% | -37.61% | 537 | 33% | 20 |
| queda_com_fundamentos · 25_10 · 20 | -2.44% | -9.49% | -48.83% | 741 | 40% | 13 |
| queda_simples · atr · 40 | -2.81% | -9.87% | -38.69% | 593 | 35% | 18 |
| queda_simples · 25_10 · 60 | -4.24% | -11.30% | -50.87% | 588 | 31% | 19 |
| queda_simples · 20_10 · 60 | -4.83% | -11.89% | -45.93% | 661 | 34% | 16 |
| queda_simples · 15_8 · 60 | -6.49% | -13.54% | -61.25% | 926 | 36% | 11 |

Escolhida: **arvores|10_8|20|0.03** (cumpria os filtros de seleção: sim).

### arvores · 10_8 · 20 · 0.03

Ao ano +16.30%; CDI líquido +7.06%; diferença +9.24% (intervalo de 90%: +0.99% a +17.52%). Queda máxima -21.35%. 393 operações, acerto 58%, média por operação +1.78%, duração média 8 pregões, dinheiro investido em média 18%.
Compras ao acaso que igualam: 0.999. Sem a melhor ação: +9.65%. Sem o melhor ano: +4.12%. Custo dobrado: +6.97%.
Por ano (carteira / CDI): 2015: +9.67% / +10.61%; 2016: +8.95% / +11.32%; 2017: +22.25% / +8.03%; 2018: +10.38% / +5.16%; 2019: +13.25% / +4.80%; 2020: +50.69% / +2.26%; 2021: +5.86% / +3.56%; 2022: +12.46% / +10.07%.

- passou: excesso sobre o CDI de pelo menos 2 pontos ao ano
- passou: 100 operações ou mais
- passou: queda máxima até 25%
- FALHOU: melhor que compras ao acaso (p até 0,05)
- passou: positivo sem a melhor ação
- passou: positivo sem o melhor ano
- passou: positivo com custo dobrado

### queda_simples · atr · 20

Ao ano -1.40%; CDI líquido +7.06%; diferença -8.46% (intervalo de 90%: -15.34% a +0.12%). Queda máxima -39.36%. 747 operações, acerto 40%, média por operação -0.44%, duração média 13 pregões, dinheiro investido em média 42%.
Compras ao acaso que igualam: 1.000. Sem a melhor ação: -9.49%. Sem o melhor ano: -11.28%. Custo dobrado: -12.17%.
Por ano (carteira / CDI): 2015: -23.41% / +10.61%; 2016: +2.31% / +11.32%; 2017: +8.94% / +8.03%; 2018: -1.24% / +5.16%; 2019: +5.08% / +4.80%; 2020: +16.28% / +2.26%; 2021: -14.40% / +3.56%; 2022: +1.49% / +10.07%.

- FALHOU: excesso sobre o CDI de pelo menos 2 pontos ao ano
- passou: 100 operações ou mais
- FALHOU: queda máxima até 25%
- FALHOU: melhor que compras ao acaso (p até 0,05)
- FALHOU: positivo sem a melhor ação
- FALHOU: positivo sem o melhor ano
- FALHOU: positivo com custo dobrado

### queda_com_fundamentos · atr · 60

Ao ano +4.35%; CDI líquido +7.06%; diferença -2.71% (intervalo de 90%: -12.20% a +7.88%). Queda máxima -34.60%. 467 operações, acerto 36%, média por operação +0.45%, duração média 23 pregões, dinheiro investido em média 47%.
Compras ao acaso que igualam: 0.916. Sem a melhor ação: -2.59%. Sem o melhor ano: -5.97%. Custo dobrado: -5.15%.
Por ano (carteira / CDI): 2015: -21.72% / +10.61%; 2016: +25.38% / +11.32%; 2017: +18.10% / +8.03%; 2018: +1.67% / +5.16%; 2019: +11.22% / +4.80%; 2020: +24.71% / +2.26%; 2021: -4.42% / +3.56%; 2022: -10.57% / +10.07%.

- FALHOU: excesso sobre o CDI de pelo menos 2 pontos ao ano
- passou: 100 operações ou mais
- FALHOU: queda máxima até 25%
- FALHOU: melhor que compras ao acaso (p até 0,05)
- FALHOU: positivo sem a melhor ação
- FALHOU: positivo sem o melhor ano
- FALHOU: positivo com custo dobrado

### logistica · 5_5 · 40 · 0.01

Ao ano +13.43%; CDI líquido +7.06%; diferença +6.37% (intervalo de 90%: +1.31% a +11.01%). Queda máxima -15.00%. 520 operações, acerto 58%, média por operação +0.63%, duração média 6 pregões, dinheiro investido em média 23%.
Compras ao acaso que igualam: 0.013. Sem a melhor ação: +4.94%. Sem o melhor ano: +3.99%. Custo dobrado: +2.84%.
Por ano (carteira / CDI): 2015: +17.26% / +10.61%; 2016: +18.87% / +11.32%; 2017: +31.63% / +8.03%; 2018: +5.04% / +5.16%; 2019: +4.80% / +4.80%; 2020: +17.42% / +2.26%; 2021: +1.22% / +3.56%; 2022: +12.13% / +10.07%.

- passou: excesso sobre o CDI de pelo menos 2 pontos ao ano
- passou: 100 operações ou mais
- passou: queda máxima até 25%
- passou: melhor que compras ao acaso (p até 0,05)
- passou: positivo sem a melhor ação
- passou: positivo sem o melhor ano
- passou: positivo com custo dobrado

### pontuacao · 10_8 · 40 · 75

Ao ano +9.69%; CDI líquido +7.06%; diferença +2.64% (intervalo de 90%: -4.04% a +9.26%). Queda máxima -28.02%. 508 operações, acerto 51%, média por operação +0.70%, duração média 11 pregões, dinheiro investido em média 33%.
Compras ao acaso que igualam: 1.000. Sem a melhor ação: +1.86%. Sem o melhor ano: +0.09%. Custo dobrado: -0.43%.
Por ano (carteira / CDI): 2015: +0.80% / +10.61%; 2016: +31.63% / +11.32%; 2017: +5.09% / +8.03%; 2018: +3.29% / +5.16%; 2019: +20.85% / +4.80%; 2020: +23.03% / +2.26%; 2021: -0.08% / +3.56%; 2022: -3.31% / +10.07%.

- passou: excesso sobre o CDI de pelo menos 2 pontos ao ano
- passou: 100 operações ou mais
- FALHOU: queda máxima até 25%
- FALHOU: melhor que compras ao acaso (p até 0,05)
- passou: positivo sem a melhor ação
- passou: positivo sem o melhor ano
- FALHOU: positivo com custo dobrado

## O que acontece ao retirar cada parte (desenvolvimento)

- logistica · 5_5 · 40 · 0.01 (completa: +6.37%): sem preco: -1.26%; sem volume: +4.75%; sem relativo: +1.89%; sem mercado: -2.48%; sem macro: -2.00%; sem fundamentos: +4.76%; sem eventos: +5.34%
- pontuacao · 10_8 · 40 · 75 (completa: +2.64%): sem saude: -1.06%; sem desconto: +1.86%; sem probabilidade: +3.12%; sem retorno_risco: +4.27%; sem catalisadores: +2.23%; sem dividendos: -3.09%; sem liquidez: -0.52%
- arvores · 10_8 · 20 · 0.03 (completa: +9.24%): sem preco: +0.58%; sem volume: +5.68%; sem relativo: +2.69%; sem mercado: +3.06%; sem macro: +0.69%; sem fundamentos: +3.20%; sem eventos: +2.93%

O período final (2023 em diante) não foi calculado nesta execução.

## Avisos

- Tesouro Direto indisponível
- FRED indisponível para brent; usado o Yahoo como reserva
- FRED indisponível para vix; usado o Yahoo como reserva
- FRED indisponível para sp500; usado o Yahoo como reserva
- FRED indisponível para us10; usado o Yahoo como reserva
- FRED indisponível para minerio; usado o Yahoo como reserva
- https://www.tesourotransparente.gov.br/ckan/dataset/df56aa42-484a-4a59-8184-7676580c81e3/resource/796d2059-14e9-44e3-80c9-2d9e30b405c1/download/PrecoTaxaTesouroDireto.csv: ('Connection aborted.', ConnectionResetError(104, 'Connection reset by peer'))
- https://fred.stlouisfed.org/graph/fredgraph.csv?id=DCOILBRENTEU&cosd=2009-01-01: HTTPSConnectionPool(host='fred.stlouisfed.org', port=443): Read timed out. (read timeout=30)
- https://fred.stlouisfed.org/graph/fredgraph.csv?id=VIXCLS&cosd=2009-01-01: HTTPSConnectionPool(host='fred.stlouisfed.org', port=443): Read timed out. (read timeout=30)
- https://fred.stlouisfed.org/graph/fredgraph.csv?id=SP500&cosd=2009-01-01: HTTPSConnectionPool(host='fred.stlouisfed.org', port=443): Read timed out. (read timeout=30)
- https://fred.stlouisfed.org/graph/fredgraph.csv?id=DGS10&cosd=2009-01-01: HTTPSConnectionPool(host='fred.stlouisfed.org', port=443): Read timed out. (read timeout=30)
- https://fred.stlouisfed.org/graph/fredgraph.csv?id=PIORECRUSDM&cosd=2009-01-01: HTTPSConnectionPool(host='fred.stlouisfed.org', port=443): Read timed out. (read timeout=30)
