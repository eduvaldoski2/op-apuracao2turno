# Mudanças no modelo de ações

## 1.0-referencia (29/11/2026)
Protocolo registrado antes de qualquer execução com dados reais: universo, saídas, experimentos, período de teste final e critérios de aprovação em `protocolo.json`.

### Correções de dados antes de qualquer resultado final (29/11/2026)
Nenhuma mudança de regra, corte ou critério de aprovação; o período de teste final continua fechado.
- Fontes externas: espera menor por fonte que não responde; quando o FRED falha, dólar, petróleo, índice americano e VIX vêm do Yahoo. A primeira execução foi interrompida por lentidão, sem resultados.
- Ajuste de preços: o limite para tratar um salto sem marca da bolsa como desdobramento ficou mais curto para baixo e deixou de valer em dia de abertura geral fora do normal. Em 26/10/2026 (queda de 13,88% do Ibovespa) o programa estava apagando quedas reais de cerca de 50% como se fossem desdobramentos (18 papéis líquidos). A segunda execução foi interrompida por isso, sem resultados.
- Em dia "ex", passa a ser anulado só o salto próprio do papel; a parte comum a todo o mercado permanece.
