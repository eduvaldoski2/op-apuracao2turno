# Minhas Ações: situação da implementação

Atualizado em 30/11/2026. Ramo `investimentos-agentes-dev`. No ar (cada publicação com autorização própria): F1, F3 e a situação dos sinais (`1c377b77`), o alvo de venda (`12b3d00d`) e a referência de venda (`3bbfdd3d`). F4, F5, a tela das quatro carteiras e as demais telas de 30/11 continuam só no ramo. **Não existe operação com dinheiro real** em nenhuma parte do código.

## Por fase
| Fase | Situação | Commit | Falta para o próximo degrau |
|---|---|---|---|
| F0 base | feita: comparação com o código, matriz, decisões, runbook | este conjunto | conferir o servidor (versão do SQLite e extensões do PHP) |
| F1 integridade | feita em ambiente de teste | `96f04106` | homologar com cópia no servidor; autorização para migrar o banco real |
| F2 pesquisa reproduzível | feita; fotografia e duas execuções com dados reais em 30/11 | `be6cf2ec` | cópia externa das fotos |
| F3 várias carteiras | feita, com lacunas (abaixo) | `d33bc107`, `59130fbb` | conciliação do histórico pelo dono |
| F4 sinal e ordens em simulação | feita | `ae64ebe3` | quatro limites do dono; uma estratégia admitida |
| F5 laboratório adaptativo | feita, com limites (abaixo) | `8aa0e23d` | candidata de verdade; quotas definidas pelo dono |
| F6 corretora | só pesquisa documental, sem confirmação | ver `CORRETORA_CLEAR.md` | resposta escrita da corretora |
| F7 validação prospectiva | não iniciada: depende de tempo e de estratégia | | |
| F8 e F9 dinheiro real | **não autorizadas, não implementadas** | | |

Estado das estratégias: **nenhuma aprovada**. Sem aprovação, o painel não recomenda compra e a simulação se abstém.

## Testes executados em 30/11/2026
| Comando | Resultado |
|---|---|
| `sh tests/painel/roda.sh` no ramo | acompanhamento 74, integridade 91, laboratório 90, livro 78, referência 14, simulação 116, telas 152: **615 verificações, nenhuma falha** |
| `sh tests/painel/roda.sh` sobre a `main`, antes de publicar a referência | integridade 91, livro 78, referência 14, telas 102: nenhuma falha |
| Análise estática e busca de segredos (GitHub) | sem problemas na última execução conferida; análise básica, sem PHPStan (instalação bloqueada no ambiente) |
| Telas no Chrome, computador e celular, dados inventados | sem rolagem lateral depois de corrigir o quadro do Início |
| No ar, após publicar a referência | Carteira e Início sem erro; referência nas posições e nas compras em aberto; nada gravado |
| Tempo de resposta das telas, no ambiente de desenvolvimento | 3 a 20 ms. **Não medido no servidor** |
| Cópia e restauração do banco, banco inventado pequeno | 7 ms e 8 ms. Ponto de recuperação: até 24 h (cópia diária). Tempo real de volta no servidor não medido |

Os testes de 29/11 com dados artificiais (dias completos da tarefa automática) não foram repetidos.

## Pesquisa com dados reais (30/11)
Executada no GitHub (`46366337340`, dados até 27/11): duas execuções idênticas sobre a mesma fotografia, dados iguais aos de 29/11, registro conferido. **Nenhuma estratégia aprovada.** Detalhes em `scripts/modelo/CHANGELOG.md` e `scripts/modelo/relatorios/2026-11-30-*`. Em aberto: causa das diferenças pequenas na candidata da rodada 1 (não confirmada) e cópia externa da fotografia (o cache do GitHub some em cerca de 7 dias sem uso).

## Não executado
- Nada no servidor da hospedagem para o que está só no ramo (cópia de segurança, migração, telas).
- Aviso em celular real, aplicativo instalado e login real. Leitura de print: sem teste novo (código não mudou na leitura; só conferida a sintaxe).
- O período final antigo **não** foi reaberto.
- O estudo isolado do laboratório não foi rodado no GitHub Actions, só no ambiente de desenvolvimento.
- Medição de tempo de processamento no servidor (o teste semanal ficou mais pesado: conferência dos portões).

## Lacunas conhecidas
- Carteiras: B e C não têm tela própria de posições com preço médio; caixa real "bloqueado" não é separado; imposto de renda fora das contas; não há tela de dotação de capital real.
- Dados: sem cadastro de instrumentos, eventos societários automáticos, `benchmark_returns` ou `model_versions` como tabelas próprias.
- Desempenho: sem perdas de cauda e sem gráfico conjunto de B e C.
- Vigia externo da tarefa automática: não criado (precisa de nova tarefa agendada).
- Laboratório: o isolamento protege contra erro, não contra código hostil. Não há agente pesquisador autônomo escrevendo código.
- Itens de segurança de acesso: registrados na nota privada do Projeto, não neste repositório público.

## Como retomar
1. Ler este arquivo, `MATRIZ_REQUISITOS_TESTES.md`, `DECISOES.md` e `DECISOES_ABERTAS.md`.
2. Rodar os testes (ver `RUNBOOK.md`).
3. Commit com código **sem** `[skip ci]`, para os testes rodarem. Nada vai para `main` sem autorização específica.

## Publicação de 29/11
- No ar: `1c377b77` (anterior: `e5455449`). Montado sobre a `main`, sem simulação, laboratório, tela das carteiras (dependia da simulação) e quadro do teste sem dinheiro.
- Antes: 245 verificações sem falha; conversão ensaiada com banco criado pelo código anterior, inclusive no formato do painel real (lançamentos sem data); código anterior funciona sobre o banco convertido.
- No ar: 13 páginas sem erro; ordens, saldo, posições e lançamentos iguais aos de antes; cópia antes da conversão feita; tarefa automática rodou com o código novo às 22:45 e fez a cópia diária.
- Não conferido no ar: confirmação de uma execução, aviso no celular, leitura de print, um dia de pregão.
- Volta atrás: reverter o commit. O código anterior ignora o estado das ordens: se alguma já tiver sido cancelada ou confirmada no novo, restaurar também a cópia `painel-*-antes-v3.sqlite` (pelo gerenciador de arquivos ou `cron/restaura.php` antes de reverter).
- **Próxima publicação:** montar sobre a `main` (cherry-pick); não juntar o ramo inteiro às cegas.

## Antes de publicar as demais telas de 30/11
Elas dependem de F4 e F5 (simulação e laboratório), que não estão na `main`. Publicar juntas exige ensaio da criação dos bancos da simulação no servidor e autorização específica.
