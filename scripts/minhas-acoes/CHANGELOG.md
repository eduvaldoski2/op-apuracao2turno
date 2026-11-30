# Mudanças no painel

29/11, noite: publicados F1, F3 e a situação dos sinais (`1c377b77`). O resto segue no ramo.

## 30/11/2026, página da empresa e balanços
- Publicado (`52dc8c6b`, autorização do dono): ao abrir a página de uma empresa, o preço dela é buscado na hora (cópia vale 15 s) e as notícias valem 5 minutos; aviso de atraso junto do preço.
- Balanços (`fundamentos.yml`) atualizados toda terça, 07h23 de Brasília, com travas (download falhado, empresas sumindo, balanço mais antigo, lucro sumindo mantêm o arquivo anterior e a execução aparece como falha). Execução manual na `main` passou, sem novidade; a publicação automática de um arquivo novo ainda não foi observada.
- Para desligar o agendamento: apagar o bloco `schedule` do workflow. Para desfazer tudo: `git revert 52dc8c6b`.

## 30/11/2026
- Publicado (autorização do dono, `dd87eb78` e `f02353b0` na `main`; o servidor não atualizou no primeiro envio e um commit vazio `f6ab08fe` refez): metas de venda em 2, 5, 10 e 20 pregões; botão “Executou” em cada ordem aberta; leitura da tela de detalhes de uma ordem pelo envio de print (a falha foi relatada pelo dono); a atualização automática não fecha o que está sendo preenchido.
- Estudo de prazos curtos (2, 5 e 10 pregões), com dados reais: nenhuma das 780 combinações passou (ver `scripts/curto/README.md` no ramo `modelo-dev`).
- Estudo de prazos curtos com setor, fundamentos, conjuntura e eventos, e modelo com todas as variáveis: nada aprovado; o cruzamento ordena melhor que a média, mas não paga o custo (ver `scripts/curto2/README.md`).
- Publicado (autorização do dono): alvo de venda nas compras em aberto e na carteira (`12b3d00d` na `main`).
- Publicado (autorização do dono): referência de venda pelo histórico (`3bbfdd3d` na `main`): até onde a ação chegou em metade das janelas de 20 pregões nos últimos 5 anos, com queda no caminho, comparação com segurar e botão para usar como alvo. Desfazer: `git revert 3bbfdd3d`.
- Só no ramo: quadro das carteiras no Início e motivo de não haver indicação; faixa de erro sobre a renda fixa em Sinais, Desempenho e Rendimento; comparação B x C; dados usados em cada teste e aviso de piora (na simulação, estratégia que piora não compra mais); capital fictício de B escolhido antes de começar; segundo fator opcional; confirmação do ponto de partida contra o extrato; avisos separados por situação da ordem simulada.
- Só no ramo: testes automáticos, análise estática e busca de segredos.
- Pesquisa com dados reais, com estresses e tempo de prova: nenhuma estratégia aprovada (ver `scripts/modelo/CHANGELOG.md`).

## 29/11/2026
- F1: cópia de segurança, migrações, validade de ordens, "provável execução", confirmação do dono, estorno, auditoria, fim da aprovação automática, aviso de falha, aviso sem dados sensíveis.
- F3: livro-caixa em centavos, carteiras A, B, C e S, proventos, desdobramentos, rendimento, visão "Carteiras".
- F4: corretora de mentira, motor de risco, ordens, conciliação, chave de parar, piloto e tela Automação.
- F5: registro de tentativas, sete portões, degraus, tela Pesquisa; laboratório isolado em Python.
- Sinais: situação, versão da regra e fonte em cada indicação.
- Correção (achada na simulação de dias completos): a corretora de mentira contava a mesma barra de 5 minutos em ciclos seguidos quando a ordem saía em partes, inflando a execução. Cada barra agora vale uma vez por ordem.

Pesquisa e modelo: `scripts/modelo/CHANGELOG.md`.
