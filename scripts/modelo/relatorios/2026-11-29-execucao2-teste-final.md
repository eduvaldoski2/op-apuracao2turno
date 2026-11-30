# Estudo do modelo de ações — protocolo 1.0-referencia

Dados até 2026-11-27. Gerado em 2026-11-29T18:26:16+00:00.

## Desenvolvimento (2015–2022)

CDI líquido: +7.06% ao ano. Ibovespa: +10.99% ao ano.
Probabilidade de sobreajuste na seleção (PBO): 0.19.
Versões testadas: 198.

| Versão | ao ano | acima do CDI | queda máx. | operações | acerto | pregões |
|---|---|---|---|---|---|---|
| arvores · 15_8 · 20 · 0.03 | +21.42% | +14.36% | -21.65% | 346 | 53% | 9 |
| logistica · 15_8 · 10 · 0.03 | +18.25% | +11.19% | -25.14% | 485 | 50% | 6 |
| arvores · 10_8 · 60 · 0.01 | +16.23% | +9.17% | -24.81% | 318 | 58% | 14 |
| logistica · atr · 10 · 0.03 | +16.18% | +9.12% | -13.73% | 268 | 56% | 9 |
| arvores · 15_8 · 20 · 0.02 | +15.05% | +8.00% | -28.43% | 650 | 46% | 10 |
| arvores · 10_8 · 60 · 0.005 | +14.88% | +7.82% | -24.87% | 323 | 56% | 14 |
| logistica · 20_10 · 20 · 0.03 | +14.87% | +7.81% | -28.15% | 451 | 49% | 11 |
| logistica · 15_8 · 10 · 0.02 | +14.61% | +7.56% | -29.48% | 634 | 48% | 6 |
| logistica · 20_10 · 10 · 0.02 | +14.48% | +7.43% | -25.06% | 502 | 47% | 7 |
| logistica · 25_10 · 10 · 0.02 | +14.35% | +7.30% | -24.80% | 389 | 47% | 7 |
| arvores · 10_8 · 60 · 0.02 | +14.33% | +7.28% | -22.16% | 280 | 56% | 13 |
| arvores · 10_8 · 60 · 0.03 | +13.61% | +6.56% | -18.68% | 233 | 56% | 12 |
| pontuacao · 20_10 · 60 · 65 | +10.43% | +3.37% | -27.22% | 389 | 43% | 22 |
| pontuacao · 10_8 · 40 · 75 | +9.31% | +2.25% | -27.43% | 466 | 51% | 12 |
| pontuacao · 10_8 · 40 · 65 | +7.28% | +0.22% | -32.50% | 676 | 49% | 12 |
| pontuacao · 15_8 · 60 · 75 | +6.86% | -0.19% | -28.63% | 312 | 41% | 18 |
| pontuacao · 20_10 · 60 · 75 | +6.24% | -0.82% | -31.53% | 227 | 43% | 25 |
| pontuacao · 15_8 · 60 · 65 | +4.48% | -2.58% | -33.55% | 495 | 39% | 17 |
| queda_com_fundamentos · atr · 60 | +4.35% | -2.71% | -34.60% | 467 | 36% | 23 |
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

Escolhida: **arvores|15_8|20|0.03** (cumpria os filtros de seleção: sim).

### arvores · 15_8 · 20 · 0.03

Ao ano +21.42%; CDI líquido +7.06%; diferença +14.36% (intervalo de 90%: +4.48% a +24.19%). Queda máxima -21.65%. 346 operações, acerto 53%, média por operação +2.83%, duração média 9 pregões, dinheiro investido em média 18%.
Compras ao acaso que igualam: 0.425. Sem a melhor ação: +14.58%. Sem o melhor ano: +8.60%. Custo dobrado: +12.07%.
Por ano (carteira / CDI): 2015: +37.05% / +10.61%; 2016: +7.78% / +11.32%; 2017: +40.28% / +8.03%; 2018: +9.63% / +5.16%; 2019: +9.43% / +4.80%; 2020: +60.55% / +2.26%; 2021: -2.28% / +3.56%; 2022: +17.83% / +10.07%.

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

### logistica · atr · 10 · 0.03

Ao ano +16.18%; CDI líquido +7.06%; diferença +9.12% (intervalo de 90%: +3.54% a +13.88%). Queda máxima -13.73%. 268 operações, acerto 56%, média por operação +3.20%, duração média 9 pregões, dinheiro investido em média 9%.
Compras ao acaso que igualam: 0.002. Sem a melhor ação: +9.17%. Sem o melhor ano: +5.98%. Custo dobrado: +7.68%.
Por ano (carteira / CDI): 2015: +10.61% / +10.61%; 2016: +30.43% / +11.32%; 2017: +40.28% / +8.03%; 2018: +1.90% / +5.16%; 2019: +18.45% / +4.80%; 2020: +18.60% / +2.26%; 2021: +0.14% / +3.56%; 2022: +11.97% / +10.07%.

- passou: excesso sobre o CDI de pelo menos 2 pontos ao ano
- passou: 100 operações ou mais
- passou: queda máxima até 25%
- passou: melhor que compras ao acaso (p até 0,05)
- passou: positivo sem a melhor ação
- passou: positivo sem o melhor ano
- passou: positivo com custo dobrado

### pontuacao · 20_10 · 60 · 65

Ao ano +10.43%; CDI líquido +7.06%; diferença +3.37% (intervalo de 90%: -4.95% a +11.08%). Queda máxima -27.22%. 389 operações, acerto 43%, média por operação +1.46%, duração média 22 pregões, dinheiro investido em média 43%.
Compras ao acaso que igualam: 1.000. Sem a melhor ação: +1.99%. Sem o melhor ano: -1.15%. Custo dobrado: +1.37%.
Por ano (carteira / CDI): 2015: -15.23% / +10.61%; 2016: +28.16% / +11.32%; 2017: +19.52% / +8.03%; 2018: +7.75% / +5.16%; 2019: +44.19% / +4.80%; 2020: +6.44% / +2.26%; 2021: +2.88% / +3.56%; 2022: -1.33% / +10.07%.

- passou: excesso sobre o CDI de pelo menos 2 pontos ao ano
- passou: 100 operações ou mais
- FALHOU: queda máxima até 25%
- FALHOU: melhor que compras ao acaso (p até 0,05)
- passou: positivo sem a melhor ação
- FALHOU: positivo sem o melhor ano
- passou: positivo com custo dobrado

## O que acontece ao retirar cada parte (desenvolvimento)

- logistica · atr · 10 · 0.03 (completa: +9.12%): sem preco: +5.44%; sem volume: +8.19%; sem relativo: +6.52%; sem mercado: +7.20%; sem macro: -0.94%; sem fundamentos: +9.24%; sem eventos: +8.80%
- pontuacao · 20_10 · 60 · 65 (completa: +3.37%): sem saude: -0.47%; sem desconto: -1.18%; sem probabilidade: -0.25%; sem retorno_risco: -3.00%; sem catalisadores: +1.75%; sem dividendos: -2.46%; sem liquidez: -0.24%
- arvores · 15_8 · 20 · 0.03 (completa: +14.36%): sem preco: +14.02%; sem volume: +13.08%; sem relativo: +15.58%; sem mercado: +9.23%; sem macro: +3.68%; sem fundamentos: +5.93%; sem eventos: +9.83%

## Teste final (2023 em diante)

CDI líquido: +10.71% ao ano. Ibovespa: +13.99% ao ano.

### arvores · 15_8 · 20 · 0.03

Ao ano +3.11%; CDI líquido +10.71%; diferença -7.59% (intervalo de 90%: -14.00% a -0.49%). Queda máxima -24.20%. 160 operações, acerto 36%, média por operação -0.79%, duração média 10 pregões, dinheiro investido em média 19%.
Compras ao acaso que igualam: 0.695. Sem a melhor ação: -8.91%. Sem o melhor ano: -10.99%. Custo dobrado: -9.45%.
Por ano (carteira / CDI): 2023: +15.12% / +10.60%; 2024: -2.50% / +8.81%; 2025: +7.14% / +11.58%; 2026: -6.38% / +10.38%.

- FALHOU: excesso sobre o CDI de pelo menos 2 pontos ao ano
- passou: 100 operações ou mais
- passou: queda máxima até 25%
- FALHOU: melhor que compras ao acaso (p até 0,05)
- FALHOU: positivo sem a melhor ação
- FALHOU: positivo sem o melhor ano
- FALHOU: positivo com custo dobrado

**Resultado: REPROVADA** pelos critérios registrados.

## Avisos

- FRED indisponível para brent; usado o Yahoo como reserva
- FRED indisponível para vix; usado o Yahoo como reserva
- FRED indisponível para sp500; usado o Yahoo como reserva
- FRED indisponível para us10; usado o Yahoo como reserva
- FRED indisponível para minerio; usado o Yahoo como reserva
- https://fred.stlouisfed.org/graph/fredgraph.csv?id=DCOILBRENTEU&cosd=2009-01-01: HTTPSConnectionPool(host='fred.stlouisfed.org', port=443): Read timed out. (read timeout=30)
- https://fred.stlouisfed.org/graph/fredgraph.csv?id=VIXCLS&cosd=2009-01-01: HTTPSConnectionPool(host='fred.stlouisfed.org', port=443): Read timed out. (read timeout=30)
- https://fred.stlouisfed.org/graph/fredgraph.csv?id=SP500&cosd=2009-01-01: HTTPSConnectionPool(host='fred.stlouisfed.org', port=443): Read timed out. (read timeout=30)
- https://fred.stlouisfed.org/graph/fredgraph.csv?id=DGS10&cosd=2009-01-01: HTTPSConnectionPool(host='fred.stlouisfed.org', port=443): Read timed out. (read timeout=30)
- https://fred.stlouisfed.org/graph/fredgraph.csv?id=PIORECRUSDM&cosd=2009-01-01: HTTPSConnectionPool(host='fred.stlouisfed.org', port=443): Read timed out. (read timeout=30)
