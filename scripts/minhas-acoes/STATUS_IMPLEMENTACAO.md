# Minhas Ações: situação da implementação

Atualizado em 29/11/2026. Ramo `investimentos-agentes-dev`. **Publicado em 29/11 à noite, com autorização do dono, só uma parte** (commit `1c377b77` na `main`): F1, F3 (livro-caixa e rendimento) e a situação dos sinais. F4, F5 e a tela das quatro carteiras continuam só no ramo. **Não existe operação com dinheiro real** em nenhuma parte do código.

## Por fase
| Fase | Situação | Commit | Falta para o próximo degrau |
|---|---|---|---|
| F0 base | feita: comparação com o código, matriz, decisões, runbook | este conjunto | conferir o servidor (versão do SQLite e extensões do PHP) |
| F1 integridade | feita em ambiente de teste | `96f04106` | homologar com cópia no servidor; autorização para migrar o banco real |
| F2 pesquisa reproduzível | feita com dados artificiais | `be6cf2ec` | primeira fotografia com dados reais; cópia externa das fotos |
| F3 várias carteiras | feita, com lacunas (abaixo) | `d33bc107`, `59130fbb` | conciliação do histórico pelo dono |
| F4 sinal e ordens em simulação | feita | `ae64ebe3` | quatro limites do dono; uma estratégia admitida |
| F5 laboratório adaptativo | feita, com limites (abaixo) | `8aa0e23d` | candidata de verdade; quotas definidas pelo dono |
| F6 corretora | só pesquisa documental, sem confirmação | ver `CORRETORA_CLEAR.md` | resposta escrita da corretora |
| F7 validação prospectiva | não iniciada: depende de tempo e de estratégia | | |
| F8 e F9 dinheiro real | **não autorizadas, não implementadas** | | |

Estado das estratégias: **nenhuma aprovada**. Sem aprovação, o painel não recomenda compra e a simulação se abstém.

## Testes executados em 29/11/2026
| Comando | Resultado |
|---|---|
| `sh tests/painel/roda.sh` (PHP 8.3.6, SQLite 3.45.1) | integridade 91, laboratório 90, livro 78, simulação 116, telas 126: **501 verificações, nenhuma falha** |
| `scripts/modelo/tests/test_laboratorio.py` | 22, nenhuma falha |
| `scripts/modelo/tests/test_snapshot.py` | 23, nenhuma falha |
| `test_casos.py`, `test_ranking.py`, `test_papel.py` | sem falha |
| `vazamento.py`, `vazamento2.py`, `test_saude.py`, `conferencia2.py` (dados artificiais) | nenhum critério mudou com dados futuros; padrão plantado encontrado; ruído sem candidata |
| Telas no Chromium (computador e celular) | sem erro de console, sem rolagem lateral |
| Dias completos da tarefa automática (dados artificiais, 01/12/2026 a 05/01/2027, preços parados) | 88 ciclos do piloto sem falha, conciliação sem divergência; 4 compras e 4 saídas por prazo, contando só pregões; sem sinal atualizado, abstenção. Achou e levou à correção da barra contada duas vezes |

## Não executado
- Nada no servidor da hospedagem (cópia de segurança, migração, cron, tela).
- Aviso em celular real, aplicativo instalado e login real. Leitura de print: sem teste novo (código não mudou na leitura; só conferida a sintaxe).
- Pesquisa nova com dados reais; teste final antigo **não** foi reaberto.
- O estudo isolado não foi rodado no GitHub Actions, só no ambiente de desenvolvimento.
- Medição de tempo de processamento no servidor (o teste semanal ficou mais pesado: conferência dos portões).

## Lacunas conhecidas
- Carteiras: B e C não têm tela própria de posições com preço médio; caixa real "bloqueado" não é separado; imposto de renda fora das contas.
- Dados: sem cadastro de instrumentos, eventos societários automáticos, `benchmark_returns` ou `model_versions` como tabelas próprias.
- Desempenho: sem comparação B x C no mesmo gráfico, sem intervalo de confiança, sem perdas de cauda.
- Avisos: o celular e o e-mail distinguem recomendação, provável execução, execução simulada e incidente; não há aviso separado de ordem proposta, aceita, recusada ou divergência (ficam na tela Automação).
- Simulação: o "kill switch" é por tela; não há segunda confirmação nem segundo fator.
- Laboratório: o isolamento protege contra erro, não contra código hostil. Não há agente pesquisador autônomo escrevendo código: a pesquisa semanal é código fixo. Sem alerta automático de deriva nem suspensão automática de estratégia.
- Itens de segurança de acesso: registrados na nota privada do Projeto, não neste repositório público.

## Como retomar
1. Ler este arquivo, `MATRIZ_REQUISITOS_TESTES.md`, `DECISOES.md` e `DECISOES_ABERTAS.md`.
2. Rodar os testes (ver `RUNBOOK.md`).
3. Todo commit neste ramo leva `[skip ci]`. Nada vai para `main` sem autorização específica.

## Publicação de 29/11
- No ar: `1c377b77` (anterior: `e5455449`). Montado sobre a `main`, sem simulação, laboratório, tela das carteiras (dependia da simulação) e quadro do teste sem dinheiro.
- Antes: 245 verificações sem falha; conversão ensaiada com banco criado pelo código anterior, inclusive no formato do painel real (lançamentos sem data); código anterior funciona sobre o banco convertido.
- No ar: 13 páginas sem erro; ordens, saldo, posições e lançamentos iguais aos de antes; cópia antes da conversão feita; tarefa automática rodou com o código novo às 22:45 e fez a cópia diária.
- Não conferido no ar: confirmação de uma execução, aviso no celular, leitura de print, um dia de pregão.
- Volta atrás: reverter o commit. O código anterior ignora o estado das ordens: se alguma já tiver sido cancelada ou confirmada no novo, restaurar também a cópia `painel-*-antes-v3.sqlite` (pelo gerenciador de arquivos ou `cron/restaura.php` antes de reverter).
- **Próxima publicação:** montar sobre a `main` (cherry-pick); não juntar o ramo inteiro às cegas.
