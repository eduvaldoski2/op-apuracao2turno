# Clear: integração (30/11/2026)

**Hoje não existe nenhuma integração.** O painel não se conecta à Clear: ordens, execuções e saldo entram pelo que o dono registra ou pelo print. A automação real continua bloqueada.

O que está escrito abaixo vem de páginas públicas, não é resposta oficial da corretora.

## Smart Trader API (https://devs.clear.com.br/index.html)
- A própria página diz que, inicialmente, está disponível somente para day trade. O envio de ordem limitada só aceita o módulo `DayTrade`.
- O cliente gera chave, segredo e par de chaves RSA; pedidos de ordem exigem assinatura RSA. Há ambiente simulador com credenciais próprias.
- Há consulta de custódia, garantias, cotações, ordens e histórico; envio, troca e cancelamento de ordens; WebSockets.
- O envio de ordem não tem identificador próprio do cliente (a proteção contra duplicidade ficaria por nossa conta). Limite de 20 pedidos a cada 5 segundos.
- Limite de negociação publicado: 10 ordens de ações por dia e 500 ações por ordem, sem opção de mudar.
- A consulta de custódia devolve módulo `DayTrade` ou `SwingTrade`, código, quantidade disponível, preço médio e quantidade bloqueada.

## Preço em tempo real (documentação lida em 30/11)
- Há consulta de cotação (`GET /v1/marketdata/quote`: último preço, abertura, máxima, mínima, hora do negócio) e WebSocket de dados de mercado.
- A consulta usa só o token obtido com a chave e o segredo (`POST /v1/auth`); a chave RSA assina os envios de ordem.
- O pedido de cancelamento (`POST /v1/orders/cancel`) não mostra assinatura na documentação: chave e segredo, mesmo sem a RSA, não devem ser tratados como acesso só de leitura.
- Credenciais: área logada da Clear, seção Smart Trader, "Ativar Grátis"; há chaves de teste (simulador) e de produção.
- Não encontrado: se o cliente que opera swing trade pode usar a cotação, e as condições de uso dos dados. Perguntar à Clear.
- Nada foi construído nem testado.

## Outras páginas
- Procedimentos de plataformas: as ferramentas da própria Clear não permitem sistemas automatizados; quem quer robô precisa de plataforma externa; não há ambiente de simulação nelas. https://web.xpi.com.br/clear/documentos/procedimentos-plataformas-clear/
- E-book antigo de MetaTrader 5: sem robôs pelo MetaTrader e MT5 só para day trade (pode estar desatualizado). https://www.clear.com.br/site/pubfiles/ebook/eBook-Instalacao-MetaTrader5.pdf

## O que isso significa
| Pergunta | Resposta |
|---|---|
| Dá para o sistema comprar e vender sozinho em swing trade? | Não pela API publicada, que é de day trade. |
| Dá para só conferir a carteira automaticamente? | Talvez, pela consulta de custódia. **Não foi testado**: depende de o dono gerar credenciais. Sem guardar a chave RSA, não é possível enviar ordem. |
| Alguma coisa foi construída? | Não. Só com autorização específica. |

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

## MetaTrader 5 como fonte só de preço (consulta de 30/11/2026, não testado)

- A página da Clear diz que o MT5 é gratuito na conta real: https://corretora.clear.com.br/plataformas/metatrader/
- Um manual antigo da Clear diz que o MT5 é só para day trade e sem robôs: https://www.clear.com.br/site/pubfiles/ebook/eBook-Instalacao-MetaTrader5.pdf. Confirmar o que vale hoje.
- Ideia: programa MQL5 **sem nenhuma função de ordem**, que envia cotações ao painel por `WebRequest` (o endereço precisa ser liberado no terminal), com um segredo próprio do painel. Nenhuma chave da Clear no servidor.
- Limites: computador ligado e MT5 aberto no pregão; no Mac roda via Wine; sem o MT5, o painel continua com a fonte atual (15 min de atraso).
- Antes de construir: escolha dele, resposta da Clear sobre o uso e autorização específica.
