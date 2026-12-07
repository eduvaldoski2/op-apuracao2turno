import sys; sys.path.insert(0,"/tmp/claude-0/s")
from mk import save
fundo = """O Banco Central decretou na sexta-feira (4) a liquidação extrajudicial de três instituições: duas empresas do grupo BMP, que atuava como fornecedor de infraestrutura bancária para outras empresas financeiras, e a Conta Pronta Instituição de Pagamento. Com as medidas, o total de liquidações em 2026 chega a 24, igualando o número de 2022, de acordo com a Rádio Itatiaia.

## O que o Banco Central decidiu

As empresas atingidas são a BMP Sociedade de Crédito ao Microempreendedor e à Empresa de Pequeno Porte e a BMP Sociedade de Crédito Direto, ambas com sede em São Paulo, além da Conta Pronta. Na liquidação extrajudicial, um liquidante nomeado pelo BC assume a administração, classifica os créditos e vende os ativos para pagar os credores. O BC citou, no caso das duas empresas BMP, descumprimento "grave e reiterado" de obrigações legais e regulamentares; no caso da Conta Pronta, apontou também grave comprometimento da situação econômico-financeira.

Os bens dos controladores e ex-administradores ficaram indisponíveis, e o BC informou que seguirá apurando responsabilidades, o que pode resultar em sanções administrativas. O conglomerado BMP responde por 0,012% dos ativos do Sistema Financeiro Nacional e está no segmento S5, o menor da classificação prudencial do BC. Segundo o BC, nenhuma das três instituições captava recursos por instrumentos cobertos pelo Fundo Garantidor de Créditos (FGC), de modo que a garantia do fundo não é acionada.

## O histórico da BMP

A BMP foi um dos principais provedores do modelo conhecido como bank as a service (BaaS), em que uma empresa oferece contas e serviços bancários a outras. De acordo com o site NeoFeed, em 30 de junho de 2025 criminosos exploraram a infraestrutura da C&M Software, fornecedora que conecta instituições ao sistema de pagamentos, e desviaram recursos mantidos no BC. A apuração posterior apontou R$ 541 milhões desviados da BMP. O fundador e controlador, Carlos Benitez, havia estimado inicialmente o desvio em R$ 400 milhões e disse ter recuperado cerca de R$ 160 milhões em menos de 48 horas.

Depois do ataque, a empresa contratou executivos e ampliou a área de governança e compliance de cerca de cinco para mais de 50 pessoas. Um mês antes da liquidação, apresentou um plano de reorganização. Em fevereiro de 2026, a Polícia Federal deflagrou a Operação Cliente Fantasma e, segundo o Estadão citado pelo NeoFeed, indiciou sete integrantes da cúpula, incluindo Benitez, por suspeitas de gestão fraudulenta, lavagem de dinheiro e sonegação de informações ao BC. Indiciamento não equivale a condenação. A BMP afirma que os fatos investigados são anteriores a março de 2026.

## O ano das liquidações

O recorde da série histórica, iniciada em 1966, é de 47 instituições liquidadas em 1985 e em 1997, segundo levantamento do Metrópoles citado pela Itatiaia. O país soma 776 casos desde 1966.

## O que ainda não está confirmado

O BC não detalhou quais irregularidades fundamentaram a medida nem informou valores de ativos e passivos, e não vinculou expressamente a liquidação ao indiciamento da PF.

NUMS 24|liquidações em 2026, igual a 2022;47|recorde anual (1985 e 1997);0,012%|fatia da BMP nos ativos do sistema;R$ 541 milhões|desvio apurado em 2025"""
o={"ed":"economia","k":"Economia · Banco Central","hora":"6/12",
"t":"Banco Central liquida duas empresas do grupo BMP e a Conta Pronta; total de 2026 chega a 24",
"sub":"Nenhuma das três captava recursos cobertos pelo FGC; o BMP foi alvo de desvio de R$ 541 milhões em 2025.",
"dado":{"n":"24","l":"liquidações decretadas pelo BC em 2026, igualando 2022"},
"resumo":"O Banco Central decretou na sexta-feira (4) a liquidação extrajudicial de duas empresas do grupo BMP e da Conta Pronta, instituição de pagamento, o que leva o total de 2026 a 24, igual a 2022. Nenhuma captava recursos cobertos pelo FGC. O BMP, que responde por 0,012% dos ativos do sistema, sofreu em 2025 desvio de R$ 541 milhões e teve a cúpula indiciada pela Polícia Federal em fevereiro.",
"fundo":fundo,
"fontes":[["Rádio Itatiaia","https://www.itatiaia.com.br/economia/bc-decreta-liquidacao-de-tres-instituicoes-e-total-chega-a-24-em-2026/"],["NeoFeed","https://neofeed.com.br/negocios/a-bmp-tentava-se-reconstruir-o-banco-central-decidiu-pela-liquidacao/"],["TN Sul","https://tnsul.com/2026/12/04/liquidacao-da-bmp-banco-central/"]]}
save("bc_liquidacao_bmp_conta_pronta_07c",o)
