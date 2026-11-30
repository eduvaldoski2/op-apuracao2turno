# Mudanças no painel

29/11, noite: publicados F1, F3 e a situação dos sinais (`1c377b77`). O resto segue no ramo.

## 29/11/2026
- F1: cópia de segurança, migrações, validade de ordens, "provável execução", confirmação do dono, estorno, auditoria, fim da aprovação automática, aviso de falha, aviso sem dados sensíveis.
- F3: livro-caixa em centavos, carteiras A, B, C e S, proventos, desdobramentos, rendimento, visão "Carteiras".
- F4: corretora de mentira, motor de risco, ordens, conciliação, chave de parar, piloto e tela Automação.
- F5: registro de tentativas, sete portões, degraus, tela Pesquisa; laboratório isolado em Python.
- Sinais: situação, versão da regra e fonte em cada indicação.
- Correção (achada na simulação de dias completos): a corretora de mentira contava a mesma barra de 5 minutos em ciclos seguidos quando a ordem saía em partes, inflando a execução. Cada barra agora vale uma vez por ordem.

Pesquisa e modelo: `scripts/modelo/CHANGELOG.md`.
