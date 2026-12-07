import json,re
D='/home/claude/op-apuracao2turno/radar/tools/_f07_1207/'
def save(id,o):
    o['ed']='regioes'
    json.dump({"id":id,"tipo":"novo","o":o},open(D+id+'.json','w'),ensure_ascii=False,indent=1)
    print(id,len(re.sub(r'NUMS.*','',o['fundo']).split()),len(o['fontes']))

save('to_palmas_impeachment_08_07',{
'reg':'norte','k':'Tocantins · Palmas','hora':'7/12',
't':'Câmara de Palmas vota na terça (8) se abre processo de impeachment contra o prefeito Eduardo Siqueira Campos',
'sub':'Pedido protocolado por vereador cita omissão na transição das UPAs; base aliada exibe rachaduras e prefeito diz encarar o cenário com serenidade.',
'dado':{'n':'terça (8)','l':'data da sessão em que a Câmara Municipal de Palmas analisa a abertura do processo'},
'resumo':'A Câmara Municipal de Palmas analisa na terça-feira (8) o pedido de impeachment contra o prefeito Eduardo Siqueira Campos, do Podemos. O requerimento, protocolado pelo vereador Vinícius Pires, aponta omissão na transição das Unidades de Pronto Atendimento (UPAs), retomadas pela prefeitura em 1º de dezembro após decisão judicial. Uma carta de apoio ao prefeito, assinada por vereadores da base, vazou e expôs divisões; o prefeito disse na sexta-feira (4) que guarda tudo com serenidade.',
'fundo':'''A Câmara Municipal de Palmas analisa na terça-feira (8) o pedido de impeachment contra o prefeito da capital do Tocantins, Eduardo Siqueira Campos, do Podemos. O requerimento, protocolado pelo vereador Vinícius Pires, é motivado pela transição das Unidades de Pronto Atendimento (UPAs), e a sessão deve mostrar se a base governista na Casa se mantém unida ou se divide.

## O que motiva o pedido

O pedido de abertura do processo foi anunciado da tribuna da Câmara no fim de novembro por Vinícius Pires e depois protocolado, como registraram o Jornal Opção e outros veículos locais. O texto atribui ao prefeito omissão na transição da gestão das UPAs Norte e Sul. A prefeitura informou que assumiu a administração direta das duas unidades na terça-feira (1º), encerrando o modelo de gestão compartilhada com a Irmandade Santa Casa de Misericórdia de Itatiba. A mudança decorreu de decisão judicial.

Com a retomada, a Secretaria Municipal de Saúde deixou de ofertar pediatria, ortopedia, sala de gesso e ultrassonografia nas UPAs, que voltaram a atender apenas clínica geral durante uma transição que a prefeitura descreveu como gradual. É essa redução de serviços, em meio a denúncias na saúde pública, que alimenta o argumento do requerimento.

## A base aliada sob pressão

A tentativa da gestão de reforçar o apoio na Câmara por meio de uma carta de apoio ao prefeito acabou ampliando o desgaste. A vereadora Thamires, do Coletivo Somos, ligado ao PT, partido de esquerda, relatou na quinta-feira (3) que a reunião em que as assinaturas foram colhidas teria sido convocada sob outro pretexto. Segundo ela, o documento vazou para a imprensa na mesma noite. A parlamentar também cobrou o pagamento de emendas de vereadores e disse acreditar que o pedido será aceito na terça.

Thamires afirmou ainda que o suplente Eudes Assis poderia voltar à Câmara e assumir a liderança do governo para reforçar a defesa do prefeito. A Gazeta do Cerrado registrou que um grupo de 18 vereadores discutia a abertura do processo.

Na sexta-feira (4), durante a entrega do ponto de apoio para motoristas de aplicativo chamado Parada Certa, Eduardo Siqueira Campos disse que "guarda tudo com serenidade". O prefeito afirmou que o líder do governo segue na função e defendeu transparência na análise dos pedidos pelo Legislativo.

## O que vem agora

A votação de terça decide apenas se o processo é aberto. Se for aceito, o rito segue na Câmara, com direito de defesa ao prefeito, e a cassação só ocorreria ao fim dessa etapa.

## O que ainda não está confirmado

Não há contagem oficial de votos favoráveis ou contrários à abertura. A avaliação de que o pedido será aceito partiu de uma vereadora de oposição, e a prefeitura não divulgou estimativa própria.

NUMS terça (8)|sessão que analisa a abertura do processo;1º/12|retomada das UPAs pela prefeitura;18|vereadores em grupo que discute o impeachment''',
'fontes':[['T1 Notícias (entrevista da vereadora Thamires, 3/12)','https://t1noticias.com.br/politica/thamires-ve-impeachment-aceito-na-terca-eudes-pode-voltar-e-liderar-base-do-governo/144974/'],['T1 Notícias (fala do prefeito, 4/12)','https://t1noticias.com.br/politica/guardo-tudo-com-serenidade-diz-eduardo-siqueira-campos-sobre-pedido-de-impeachment/144986/'],['T1 Notícias (UPAs de Palmas, 2/12)','https://t1noticias.com.br/cidades/prefeitura-de-palmas-reassume-upas-e-suspende-atendimentos-de-pediatria-e-ortopedia/144942/'],['Jornal Opção Tocantins (protocolo do pedido)','https://tocantins.jornalopcao.com.br/noticias/vinicius-pires-protocola-pedido-de-impeachment-de-eduardo-siqueira-605673/'],['Gazeta do Cerrado (grupo de 18 vereadores)','https://gazetadocerrado.com.br/noticias/grupo-de-18-vereadores-discute-abertura-de-processo-de-impeachment-em-palmas/']]})

save('se_poxim_racionamento_07',{
'reg':'ne','k':'Sergipe · Crise hídrica','hora':'7/12',
't':'Barragem do Poxim cai a 16,9% e Sergipe amplia alerta de racionamento na Grande Aracaju',
'sub':'Estiagem sob efeito do El Niño atinge mais de 1 milhão de pessoas e 23 municípios estão em situação de emergência; concessionária não descarta rodízio mais rigoroso.',
'dado':{'n':'16,9%','l':'volume útil da Barragem do Poxim na sexta-feira (4), abaixo de 17% pela primeira vez'},
'resumo':'O volume útil da Barragem do Poxim, em Sergipe, caiu para 16,9% na sexta-feira (4), a primeira vez abaixo de 17%. O reservatório responde por 30% da água consumida em Aracaju, onde há racionamento. A estiagem, associada ao El Niño, afeta mais de 1,02 milhão de pessoas e 23 municípios estão em emergência. A concessionária Iguá Sergipe não descarta rodízio mais rigoroso, e a previsão para 4 a 8 de dezembro é de calor e pouca chuva.',
'fundo':'''O volume útil da Barragem do Poxim, principal reservatório da Grande Aracaju, caiu para 16,9% na sexta-feira (4), ficando pela primeira vez abaixo da marca de 17%. O dado consta do boletim de monitoramento dos efeitos do El Niño, fenômeno climático associado a períodos de seca no Nordeste, e agrava o racionamento de água em vigor na capital sergipana e municípios vizinhos.

## Um reservatório decisivo

A Barragem Sindicalista Jaime Umbelino de Souza, conhecida como Poxim, responde por cerca de 30% da água consumida em Aracaju. Por isso, cada ponto percentual perdido afeta diretamente o abastecimento. A previsão meteorológica para o período de 4 a 8 de dezembro indica temperaturas elevadas e pouca chuva, o que reduz a chance de recuperação no curto prazo.

O governo estadual pediu que a população economize água. A concessionária Iguá Sergipe, responsável pelo serviço, não descarta adotar um rodízio mais rigoroso, medida que, segundo informou, depende da evolução do nível do reservatório.

## Alcance da estiagem

Segundo o boletim, mais de 1,02 milhão de pessoas são afetadas pela estiagem em Sergipe, e 23 municípios estão em situação de emergência. Outros veículos locais citam estimativas maiores de população atingida, mas o número que consta do boletim divulgado pelo governo é o de 1,02 milhão. O governo federal reconheceu a emergência por estiagem na Grande Aracaju, o que facilita o repasse de recursos e a adoção de medidas excepcionais pelos entes públicos.

A crise já teve efeitos fora do abastecimento. Após o anúncio do racionamento, a prefeitura de Aracaju suspendeu a programação de réveillon e das festas de verão, e o governo estadual cancelou um evento de verão, conforme registraram veículos locais. O governo de Sergipe também marcou reuniões sobre reservatórios e estiagem.

## O que vem agora

A decisão sobre endurecer ou não o rodízio depende do comportamento do Poxim nos próximos dias, sob previsão de tempo seco. Novos boletins do monitoramento do El Niño devem mostrar a evolução dos demais reservatórios do estado.

## O que ainda não está confirmado

A Iguá não informou data nem desenho de um eventual rodízio mais rigoroso; a empresa apenas disse que não descarta a medida. Também não há projeção oficial de quando o Poxim pode voltar a subir.

NUMS 16,9%|volume útil do Poxim em 4/12;30%|do consumo de Aracaju abastecido pelo Poxim;23|municípios em emergência''',
'fontes':[['g1 SE (níveis dos reservatórios, 4/12)','https://g1.globo.com/se/sergipe/noticia/2026/12/04/nivel-da-barragem-do-poxim-continua-caindo-veja-situacao-de-todos-os-reservatorios-de-sergipe.ghtml'],['Sergipe Notícias (Poxim abaixo de 17%)','https://www.sergipenoticias.com/cotidiano/2026/12/45492/barragem-do-poxim-cai-abaixo-dos-17-pela-primeira-vez.html'],['Cinform Online (racionamento na Grande Aracaju)','https://cinformonline.com.br/racionamento-de-agua-na-grande-aracaju-comeca-nesta-segunda-feira/'],['93 Notícias (emergência reconhecida pelo governo federal)','https://93noticias.com.br/governo-federal-reconhece-emergencia-por-estiagem-na/'],['Correio da Manhã (evento de verão cancelado)','https://www.correiodamanha.com.br/nacional/nordeste/2026/11/amp/334874-crise-hidrica-leva-sergipe-a-cancelar-o-evento-de-verao.html']]})
