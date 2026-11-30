# Decisões de implementação (ADRs curtos)

1. **Continuar em PHP + SQLite.** Sem serviço novo nem custo. Reavaliar antes de qualquer operação real.
2. **Bancos separados:** painel (`painel.sqlite`), simulação (`paper.sqlite`), corretora de mentira e pesquisa (`pesquisa.sqlite`). O banco da simulação só aceita ambiente `paper`.
3. **Migrações numeradas com cópia conferida antes** (`VACUUM INTO`). Se a cópia falhar, o banco não é alterado.
4. **Preço atingido não é execução.** Vira "provável" e espera o dono. Muda o comportamento anterior.
5. **Ordens antigas entram com validade desconhecida**; o dono informa (há um botão "Todas valem até eu cancelar").
6. **Livro em centavos inteiros**, com lançamentos que só crescem. Registra caixa e quantidade, não custo. O preço digitado nas operações continua como antes.
7. **Histórico antigo de patrimônio fora do rendimento**, porque não separava aportes.
8. **Virtual nunca soma ao real.** O livro real recusa lançamento na carteira S e dotação para B e C sem autorização.
9. **Motor de risco nega por padrão.** Aprovação de recomendação (A) não autoriza carteira automática; B e C têm aprovações próprias.
10. **Desligar cancela o que não executou; pausar cancela só compras. Nada é vendido por isso.**
11. **Ordens da simulação valem um dia.** A corretora de mentira executa no máximo 1% do volume de cada intervalo.
12. **Preços gratuitos com atraso só valem para simulação.**
13. **Pesquisa registra todas as combinações tentadas**, também as ruins. Mesmos dados e mesmo programa não contam duas vezes.
14. **Degraus manuais:** candidata (sete portões, teste com até 30 dias) → C → B. Validade de 90 dias. Quotas de teste: 2 na C, 3 admissões em 30 dias; promoção com 40 operações, 63 pregões, média positiva e acima da atual. São valores de teste.
15. **Estratégia que passa a reprovar não é retirada sozinha.** A tela mostra o resultado; retirar é ato do dono (ver decisão aberta).
16. **Sandbox por gancho de auditoria do Python:** sem rede, processos, variáveis de ambiente ou arquivos fora do permitido. Guarda contra erro, não contra ataque.
17. **Sem LLM em operação.** O sistema roda sem conversa aberta.
18. **Documentação em `scripts/minhas-acoes/`**, pasta que o servidor não entrega pela web.
19. **Referência de venda não é recomendação.** É a mediana da maior alta em 20 pregões (5 anos, preços sem ajuste de proventos). Em compra em aberto, conta só as vezes em que a ordem teria executado em até 10 pregões. A tela mostra o que ela não faz: não prevê e pode render menos que segurar. Nada é gravado sem o toque do dono.
20. **Piora suspende compras novas só na simulação** e avisa. Limites usados: teste semanal deixa de ser candidata, ou 20 operações encerradas com média negativa. São valores de teste.
21. **Segundo fator é opcional**, pedido só no que aumenta risco. Parar, pausar e retirar nunca pedem código.
22. **Resistência e tempo de prova** seguem o protocolo `robustez-1` (`scripts/modelo/protocolo_robustez.json`), fixado antes de rodar.
23. **Metas por prazo curto** (2, 5, 10 e 20 pregões) usam a mesma conta da decisão 19. São referência do que o preço costumou alcançar, não metas aprovadas por teste.
24. **Na tabela do computador, formulários longos abrem em janela** (atributo `popover`, sem script), para não alargar a tabela.
25. **Leitor de print:** toda tela nova que falhar vira um caso de teste com valores inventados; a imagem do dono não entra no repositório.
