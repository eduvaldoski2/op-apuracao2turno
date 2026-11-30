# Mudanças no modelo de ações

## Resistência dos resultados e tempo de prova (30/11/2026, ramo de desenvolvimento)
Nenhuma estratégia nova, nenhum portão afrouxado, nenhuma operação real. As regras foram gravadas em `protocolo_robustez.json` antes de qualquer resultado.
- `robustez.py`: atraso de um pregão, preço pior nos dois lados, saltos de preço, ordens que não executam, limite pela liquidez, e quantos meses de teste seriam precisos para distinguir uma vantagem da sorte. Só eliminam ou informam.
- `carteira_ranking.py`: aceita os estresses; sem eles a conta é a mesma de antes (conferido).
- `tarefa.sh`: dados reais passam por fotografia conferida, duas execuções comparadas e registro que não é apagado.
- `politica_fontes.json`: fontes obrigatórias e reservas aceitas.

### Resultado com dados reais (30/11, execução `46366337340` no GitHub; dados até 27/11)
**Nenhuma estratégia aprovada.** Relatório em `relatorios/2026-11-30-rodada2-robustez.md`; conferência em `relatorios/2026-11-30-reproducao.txt`.
- Duas execuções sobre a mesma fotografia deram resultado idêntico; os dados são os mesmos de 29/11; o registro encadeado confere.
- 1.512 versões (1.710 tentativas acumuladas); PBO 0,69: em cerca de 7 de cada 10 divisões do histórico, a melhor versão de uma metade ficou abaixo da mediana na outra.
- As 9 versões selecionadas em 2015–2022 reprovaram de 2023 em diante. Os números delas são os mesmos de 29/11.
- A candidata da rodada 1 também reprovou, nos mesmos critérios, com números um pouco diferentes de 29/11 (excesso de -1,19 para -1,53 ponto). **Causa não confirmada**: dados e versões de bibliotecas são os mesmos e não achei mudança de cálculo no código; a execução de hoje foi sem rede, sobre a fotografia.
- Estresses: de 2023 em diante, 4 das 9 ficaram acima do CDI sem estresse; com atraso de um pregão ou preço pior, uma delas passa a ficar abaixo do CDI. Isso não muda a reprovação.
- Tempo de prova: para distinguir uma vantagem de 5 pontos ao ano seriam de 338 a 2.082 meses; em 6 meses de teste sem dinheiro só apareceria uma vantagem de 43 a 141 pontos ao ano. O teste sem dinheiro serve para achar defeito de funcionamento, não para provar vantagem em meses.
- O período de 2023 em diante já tinha sido visto: esta execução confirma a conta, não é prova nova.

## Laboratório de pesquisa (29/11/2026, ramo de desenvolvimento)
Nenhuma estratégia aprovada, nenhum portão afrouxado, nenhuma operação real.
- `laboratorio.py`: hipótese registrada antes de rodar (campos fixos, repetição recusada, registro encadeado), só estudos já existentes, com cotas.
- `isolamento.py`: o estudo roda sem rede, sem outros processos, sem as variáveis de ambiente e sem ler ou gravar fora das pastas dadas; tentativa vira incidente e a execução é interrompida. É proteção contra erro, **não** contra código hostil: separação de verdade exige ambiente sem credenciais.
- Teste semanal do painel: passa a guardar todas as 504 combinações tentadas, a marca dos dados e a conferência dos sete portões das candidatas (a regra de candidatura não mudou; os portões são uma exigência a mais para entrar na simulação automática).
- Degraus no painel: candidata → carteira C → carteira B, sempre por ato do dono, com motivo, validade de 90 dias e cotas (de teste, a confirmar).


## Pesquisa reproduzível (29/11/2026, ramo de desenvolvimento)
Nenhuma mudança de regra, protocolo, portão ou resultado.
- `snapshot.py`: fotografia dos arquivos brutos com manifesto (SHA-256, tamanho, origem, horário, falhas, reservas, versões fixadas, commit). Um byte diferente, arquivo a mais ou a menos bloqueia o experimento.
- `registro.py`: todas as tentativas (reprovadas, inconclusivas, interrompidas, adiadas e repetidas) em registro encadeado, com log e saída por execução; reprodução compara o resumo da saída; `--abre-teste` é recusado.
- `fontes.py` passou a anotar a origem de cada download, as falhas e o uso de fonte reserva. Fonte obrigatória ausente ou reserva não prevista: o experimento é **adiado**.
- `rodar2.py` grava `estado.json` (testes e amostra) para o registro. Aprovação em pesquisa não autoriza operação.
- Substitui a marca `CONGELADO_r2` como garantia de dados congelados: a marca só evitava baixar de novo, sem conferir conteúdo.

### Como usar
```
python3 rodar2.py --dados DADOS --saida /tmp/primeira          # baixa as fontes
python3 snapshot.py criar --dados DADOS --destino FOTOS        # congela
python3 registro.py executar --foto FOTOS/<id> --registro REG --hipotese "..." --semente 1 \
    -- python3 $PWD/rodar2.py --dados {dados} --saida {saida} --offline
python3 registro.py reproduzir --registro REG --execucao <id>
python3 registro.py conferir --registro REG
```

### Limites
- Conferido só com dados artificiais: o ambiente de desenvolvimento não alcança a B3, e a fotografia de dados reais ainda não foi feita.
- Os arquivos ficam no computador onde a foto foi criada; não há cópia externa. O registro encadeado revela alteração, mas não a impede.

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

## Resultado da rodada 2 (29/11/2026): nenhuma aprovada
Execução com o código de `15cb08fb`, dados até 27/11/2026, congelados nesta execução. Relatórios em `relatorios/2026-11-29-rodada2.*`.
- 1.512 versões; 1.710 tentativas acumuladas. No desenvolvimento (2015–2022), 1.162 ficaram acima do CDI líquido (mediana +3,1 pontos ao ano) e 9 foram selecionadas, uma por família.
- Probabilidade de sobreajuste (PBO): 0,69. Escolher a melhor do passado tende a dar resultado abaixo da mediana fora dele.
- Sharpe deflacionado das selecionadas: de 0,07 a 0,61 (a régua é 0,95).
- Segunda barreira (2023 em diante): CDI líquido +10,71% ao ano. Das 9, três ficaram 2 pontos ou mais acima (depois do balanço +5,9; saudável em alta +4,6; lucro/preço +3,7), nenhuma passou nas carteiras ao acaso (p até 0,0056) e no Sharpe deflacionado. A média das nove ficou 2,4 pontos abaixo do CDI.
- Candidata da rodada 1 (`logistica|atr|10|0.03`): −1,2 ponto na barreira, 48 operações, 2% do tempo investida. Reprovada.
- Limites: 2023 em diante já tinha sido visto; os dados congelados dependem do cache do GitHub (o relatório guarda o SHA-256 de cada arquivo); sem revisão independente.
- Nada muda no painel.

## Teste sem dinheiro (29/11/2026)
- `papel.py` grava cada decisão antes da abertura (`decisoes.jsonl`, só acréscimo, branch `modelo-papel`) e recalcula o resultado a partir do registro. Decisão gravada depois da abertura não conta.
- Entram (`liga.json`): as 9 selecionadas, a candidata da rodada 1 e, só como referência, a árvore reprovada. Todas já reprovadas no passado: o teste mede se alguma se comporta diferente daqui para a frente.
- **Emenda 2.1, antes da primeira decisão:** o p contra as carteiras ao acaso passa de 0,05 para 0,05 dividido pelo número de concorrentes (10). Regra mais dura, nunca mais frouxa.
- Os arquivos diários da B3 completam o anual. Em janeiro, o arquivo do ano anterior ainda é atualizado.
- Sem horário automático até aprovação: cada gravação depende de um envio ao branch.
