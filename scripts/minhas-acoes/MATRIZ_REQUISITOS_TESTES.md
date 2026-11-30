# Requisitos, arquivos, testes e aceite

Arquivos em `investimentos/` salvo indicação. Testes em `tests/painel/` e `scripts/modelo/tests/`.
Situação: **ok** (demonstrado em teste com dados inventados), **parcial**, **não**.

## Cenários de aceitação
| ID | Onde está | Teste | Situação |
|---|---|---|---|
| T01 migração do legado | `_migra.php`, `_livro.php` | `integridade_test`, `livro_test` | ok (banco fictício; servidor não) |
| T02 abrir não muda nada | `index.php`, telas | `web_test` | ok |
| T03 candle toca ordem antiga ou vencida | `_lib.php` | `integridade_test` | ok |
| T04 compra, venda, estorno, provento, desdobramento | `_livro.php`, `_lib.php` | `livro_test` | ok |
| T05 reserva entre carteiras | `_livro.php`, `_oms.php` | `livro_test`, `sim_test` | ok |
| T06 ordens concorrentes | `_oms.php`, `_risco.php` | `sim_test` (4 processos) | ok |
| T07 sem resposta, repetição, parcial, cancelamento | `_oms.php`, `_corretora.php` | `sim_test` | ok (corretora de mentira) |
| T08 queda e eventos fora de ordem | `_oms.php` | `sim_test` | ok |
| T09 fonte muda depois do manifesto | `scripts/modelo/snapshot.py`, `registro.py` | `test_snapshot.py` | ok |
| T10 reprovado ou parâmetro mudado | `_modelo.php`, `_laboratorio.php`, `_piloto.php` | `integridade_test`, `lab_test`, `sim_test` | ok |
| T11 dados futuros e ruído | `scripts/modelo/` | `vazamento.py`, `vazamento2.py`, `conferencia2.py` | ok (dados artificiais) |
| T12 cotação velha, feriado, corretora fora | `_risco.php`, `_calendario.php` | `sim_test` | ok |
| T13 chave de parar persiste; sem real | `_oms.php` | `sim_test` | ok |
| T14 TWR e MWR; virtual não soma | `_livro.php`, `_modalidades.php` | `livro_test`, `web_test` | ok |
| T15 telas, PWA, login, CSRF, print, aviso | `index.php`, `sw.js`, `ler.js` | `web_test` | **parcial**: sem PWA, aviso em aparelho, print e login real |
| T16 falha de cópia, restauração, volta de versão | `_migra.php`, `cron/restaura.php` | `integridade_test` | **parcial**: volta de versão descrita, não ensaiada no servidor; sem RPO/RTO medidos |
| T17 pesquisador tenta credencial, limite ou executor | `scripts/modelo/isolamento.py`, `laboratorio.py`, `_laboratorio.php` | `test_laboratorio.py`, `lab_test` | ok como proteção contra erro (não é barreira contra código hostil) |
| T18 saltos, pouca liquidez, sem execução | `_corretora.php` | `sim_test` | ok |

## Painel
| Requisito | Arquivos | Situação |
|---|---|---|
| Início: patrimônio real e acesso às carteiras com modo | `_tela_inicio.php`, `_acompanha.php`, `_modalidades.php` | ok: quadro com modo, dados e conferência (`acompanha_test`) |
| Carteira: A/B/C/S, nunca somando virtual | `_tela_carteira.php`, `_modalidades.php` | ok; consolidado = A, porque só ela tem dinheiro |
| Registro manual padrão A, estorno com motivo | `index.php`, `_lib.php` | ok |
| Sinais: situação, versão, fonte, abstenção | `_tela_oportunidades.php`, `_acompanha.php` | ok: motivo da abstenção e faixa de erro sobre a renda fixa |
| Pesquisa: hipóteses, tentativas, degraus, sem campo de código | `_tela_pesquisa.php` | ok: dados e código de cada teste e aviso de piora; não lista arquivos gerados |
| Desempenho: TWR, MWR, queda, Sharpe, Sortino, beta, giro | `_rendimento.php`, `_livro.php`, `_acompanha.php` | parcial: há faixa sobre o CDI e B x C; faltam perdas de cauda e gráfico conjunto |
| Automação: limites, aprovações, decisões, vetos, ordens, batimento, parar | `_tela_automacao.php` | ok em simulação; segundo fator opcional (`_fator.php`) |
| Aviso sem dados sensíveis por padrão | `_lib.php`, `sw.js` | ok |
| Alvo de venda na compra e na posição | `_visao.php` | ok (`web_test`) |
| Referência de venda pelo histórico | `_referencia.php` | ok (`referencia_test`, `web_test`) |

## Risco e governança
| Requisito | Arquivos | Situação |
|---|---|---|
| Negar por padrão, autorização única e assinada | `_risco.php` | ok |
| Limites do dono em branco impedem compra | `_risco.php`, `_oms.php` | ok |
| Modelo aprovado exigido para compra; saída redutora permitida | `_risco.php`, `_piloto.php` | ok |
| Pesquisa não altera limite, capital nem aprovação | `_laboratorio.php`, `isolamento.py` | ok no painel; separação de processo e credencial só antes de real |
| C = 20% de B na dotação inicial; sem transferência automática | `_oms.php` (valores fictícios), `_livro.php` | ok em simulação; dotação real não definida |
| Ambiente real | | **não existe**: sem estado, adaptador ou credencial |

## Divergências encontradas entre a especificação e o sistema
| Divergência | Como foi tratada |
|---|---|
| A tarefa lançava execução pelo preço | agora só marca "provável"; o dono confirma |
| Aprovação automática semanal de regras | retirada; aprovação é ato do dono |
| Teto por setor: 35% (risco) x 40% (pesquisa) | simulação usa 35%; pesquisa não foi reescrita; decisão aberta |
| Portões: o painel usava teste mais frouxo que os sete | mantida a candidatura; os sete passaram a ser exigidos para entrar na carteira C |
| "63 pregões / 40 operações" não é aprovação estatística | usado só como piso para pedir promoção; tempo necessário calculado em `scripts/modelo/robustez.py` |
| Rodada 2 e estudo de conjuntura posteriores ao diagnóstico | nenhum resultado aprovou estratégia; registrados no `CHANGELOG` do modelo |

## Pesquisa com dados reais (30/11)
| Requisito | Evidência | Situação |
|---|---|---|
| Fotografia conferida e duas execuções iguais | `modelo/relatorios/2026-11-30-reproducao.txt` | ok |
| Intervalo por blocos, correção para várias candidatas, Sharpe deflacionado, PBO | `modelo/relatorios/2026-11-30-rodada2-robustez.md` | ok (já existiam em 29/11) |
| Estresses de execução e tempo necessário de prova | mesmo relatório, seção "Robustez" | ok |
| Alguma estratégia aprovada | mesmo relatório | **não** |
| Mesmos números de 29/11 | comparação | parcial: iguais nas 9 versões selecionadas; candidata da rodada 1 difere pouco, causa não confirmada |

