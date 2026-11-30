# Clear: o que dá para afirmar sobre automação (29/11/2026)

**Conclusão: não há confirmação de que a Clear permita automatizar compra e venda de ações à vista em swing trade. A automação real fica bloqueada.** Nada disto é posição oficial recebida da corretora.

- Página de procedimentos de plataformas: quem quer robôs ou algoritmos deve contratar plataformas externas com esse suporte. https://corretora.clear.com.br/documentos/procedimentos-plataformas-clear/
- Página de plataformas: lista plataformas de terceiros (como Profit) para day trade e swing trade, o que não demonstra execução automatizada. https://corretora.clear.com.br/plataformas/
- Documentação "Smart Trader API" (https://devs.clear.com.br/index.html): segundo o documento de especificação, inicialmente só day trade. **Não consegui abrir a página para conferir.**
- Relatos antigos em fóruns sobre robôs bloqueados não foram usados como evidência.

## Perguntas para mandar à Clear (texto pronto)
> Sou cliente e quero entender as possibilidades de automação para ações à vista, em operações que duram mais de um dia (swing trade). Podem responder por escrito?
> 1. Posso enviar ordens automaticamente por API ou plataforma para ações à vista em swing trade? Por qual meio (REST, WebSocket, FIX ou plataforma homologada)?
> 2. Vale para o mercado fracionário?
> 3. A Smart Trader API tem restrição a day trade? Há previsão de mudança?
> 4. Como são emitidas e renovadas as credenciais? Há permissão só de consulta?
> 5. Consigo consultar saldo, posições, ordens e execuções? E cancelar ordens?
> 6. Há identificador próprio de ordem que impeça envio em duplicidade? Quais os limites de chamadas?
> 7. Existe ambiente de teste (sandbox)?
> 8. Posso usar os dados de mercado da API? Há custo ou licença?
> 9. Quais os custos totais?
> 10. É possível separar o dinheiro e as ações usados pela automação (subconta)?
> 11. Que controles de risco a corretora aplica a ordens automáticas?
> 12. Qual o canal de suporte em caso de falha?
