import json,re
D='/home/claude/op-apuracao2turno/radar/tools/_f07_1207/'
def save(id,o):
    o['ed']='regioes'
    json.dump({"id":id,"tipo":"novo","o":o},open(D+id+'.json','w'),ensure_ascii=False,indent=1)
    print(id,len(re.sub(r'NUMS.*','',o['fundo']).split()),len(o['fontes']))

save('ma_desembargadores_reus_stj_07',{
'reg':'ne','k':'Maranhão · Justiça','hora':'5/12',
't':'STJ torna réus quatro desembargadores do Maranhão em ação sobre suposta venda de decisões que teria lesado o Banco do Nordeste em R$ 54 milhões',
'sub':'Denúncia do MPF na Operação 18 Minutos inclui dois juízes e três assessores e aponta 1.522 atos de lavagem de dinheiro; os acusados são presumidos inocentes.',
'dado':{'n':'R$ 54 mi','l':'prejuízo estimado ao Banco do Nordeste, segundo a denúncia do MPF'},
'resumo':'A Corte Especial do Superior Tribunal de Justiça (STJ) aceitou a denúncia do Ministério Público Federal e tornou réus quatro desembargadores do Tribunal de Justiça do Maranhão na Operação 18 Minutos. Eles são acusados de integrar esquema de venda de decisões judiciais que teria causado prejuízo estimado em R$ 54 milhões ao Banco do Nordeste. A denúncia inclui dois juízes e três assessores e cita 1.522 atos de lavagem de dinheiro. O recebimento da denúncia não é condenação.',
'fundo':'''Quatro desembargadores do Tribunal de Justiça do Maranhão passaram à condição de réus no Superior Tribunal de Justiça (STJ), que aceitou denúncia do Ministério Público Federal (MPF) sobre suposta venda de decisões judiciais. Segundo a acusação, o esquema causou prejuízo estimado em R$ 54 milhões ao Banco do Nordeste, e o caso foi revelado pelos veículos maranhenses neste fim de semana.

## Quem são os acusados

A Corte Especial do STJ, colegiado que julga ações penais contra desembargadores, recebeu a denúncia no âmbito da Operação 18 Minutos, nome que alude ao intervalo entre a expedição de um alvará judicial e o saque dos valores em um dos episódios investigados. Segundo O Imparcial, o recebimento ocorreu no dia 18. Tornaram-se réus os desembargadores Antonio Pacheco Guerreiro Júnior, Luiz Gonzaga Almeida Filho, Marcelino Everton Chaves e Nelma Sarney, cunhada do ex-presidente José Sarney.

A denúncia alcança ainda dois juízes do Judiciário estadual, entre eles Alice de Souza Rocha, e três assessores. O MPF atribui aos acusados 1.522 atos de lavagem de dinheiro, o que indica, segundo a acusação, a movimentação sistemática dos recursos obtidos com as decisões.

## O que o MPF afirma

O Banco do Nordeste é a instituição financeira federal de fomento à região, e o prejuízo estimado de R$ 54 milhões é o valor atribuído pela acusação ao conjunto dos episódios apurados. O nome da operação vem de um dos casos, em que o saque ocorreu 18 minutos depois da expedição de um alvará judicial. A CartaCapital e a Revista Oeste também noticiaram que o STJ tornou réus quatro desembargadores e dois juízes.

Ao aceitar a denúncia, o STJ reconhece apenas que há indícios suficientes para abrir a ação penal. Os acusados são presumidos inocentes até eventual sentença definitiva e têm direito de apresentar defesa ao longo do processo.

## O que vem agora

Com a denúncia recebida, começa a fase de instrução, na qual a defesa se manifesta, testemunhas são ouvidas e provas são produzidas, antes do julgamento pela Corte Especial.

## O que ainda não está confirmado

As defesas dos acusados não constam do material consultado, e não há informação sobre eventual afastamento dos desembargadores das funções ou data para o julgamento.

NUMS R$ 54 mi|prejuízo estimado ao Banco do Nordeste;1.522|atos de lavagem de dinheiro apontados;4|desembargadores réus no STJ''',
'fontes':[['O Imparcial (MA)','https://oimparcial.com.br/sao-luis/justica/2026/12/quatro-desembargadores-do-maranhao-viram-reus-por-suspeita-de-venda-de-sentencas/'],['CartaCapital','https://www.cartacapital.com.br/justica/quatro-desembargadores-e-dois-juizes-do-maranhao-viram-reus-por-suposta-venda-de-decisoes/'],['Revista Oeste','https://revistaoeste.com/brasil/quatro-desembargadores-do-ma-viram-reus-por-suspeita-de-venda-de-sentencas/'],['NC News','https://ncnews.com.br/2026/12/05/desembargadores-maranhao-venda/']]})

save('pa_ap_queimadas_prisoes_07',{
'reg':'norte','k':'Norte · Queimadas','hora':'6/12',
't':'Operação em Mosqueiro, em Belém, prende cinco por incêndios criminosos, e Amapá notifica dono de área queimada na AP-70',
'sub':'Hospital de Mosqueiro teve 500 atendimentos respiratórios em 30 dias; no Amapá, fogo destruiu cerca de 300 hectares e a proibição do uso de fogo vale até 31/12.',
'dado':{'n':'500','l':'atendimentos respiratórios no hospital de Mosqueiro em 30 dias'},
'resumo':'A segunda fase da Operação Mosqueiro Sem Chamas prendeu cinco pessoas no sábado (5) no distrito de Mosqueiro, em Belém, suspeitas de provocar incêndios criminosos. A primeira fase, em 28 de novembro, havia prendido quatro. No Amapá, um incêndio na rodovia AP-70 destruiu cerca de 300 hectares na quarta-feira (2), e a Secretaria de Meio Ambiente e o Ibama notificaram o proprietário da área. A proibição do uso de fogo no estado vale até 31 de dezembro.',
'fundo':'''A segunda fase da Operação Mosqueiro Sem Chamas prendeu cinco pessoas no sábado (5) no distrito de Mosqueiro, em Belém, suspeitas de envolvimento em incêndios criminosos. A ação reúne a Prefeitura de Belém e o Governo do Pará e deu continuidade ao trabalho iniciado em 28 de novembro, quando quatro pessoas foram presas em flagrante por queimadas na região.

## A fumaça e a saúde

O motivo da operação é o impacto sanitário das queimadas. Nos últimos 30 dias, o hospital de Mosqueiro registrou 500 atendimentos por síndromes respiratórias, e a fumaça agrava os riscos para a população. A iniciativa prevê fiscalização ambiental e orientação aos moradores, além das prisões. Os presos são investigados, e a conclusão sobre a autoria dos incêndios depende da apuração policial e da Justiça.

A prefeitura também atendeu comunidades afetadas por um incêndio controlado no distrito, segundo a Agência Belém. O Liberal e o Diário do Pará registraram as duas fases da operação, a primeira com quatro prisões e a segunda com cinco.

## O caso do Amapá

A cerca de 75 quilômetros de Macapá, na divisa com o município de Itaubal, um incêndio iniciado na quarta-feira (2) às margens da rodovia AP-70 destruiu aproximadamente 300 hectares de vegetação, área equivalente a cerca de 420 campos de futebol oficiais. Um motorista flagrou um homem ateando fogo à mata, e a Polícia investiga o caso. O Corpo de Bombeiros controlou as chamas na quarta e fez o rescaldo na quinta-feira (3).

A Secretaria de Meio Ambiente (Sema) e o Instituto Brasileiro do Meio Ambiente e dos Recursos Naturais Renováveis (Ibama) notificaram o proprietário da área. O governo do Amapá lembrou que a proibição do uso de fogo no estado vale até 31 de dezembro de 2026 e que a prática configura crime ambiental.

## O que vem agora

Mosqueiro deve manter a fiscalização, e o período de proibição do fogo no Amapá segue até o fim do mês, com possibilidade de novas autuações.

## O que ainda não está confirmado

Não foi divulgado se os cinco presos em Mosqueiro foram identificados como autores de focos específicos, nem se o proprietário da área da AP-70 será responsabilizado.

NUMS 5|presos na 2ª fase em Mosqueiro (5/12);500|atendimentos respiratórios em 30 dias;300 ha|área queimada na AP-70''',
'fontes':[['g1 PA (Operação Mosqueiro Sem Chamas, 6/12)','https://g1.globo.com/pa/para/noticia/2026/12/06/operacao-mosqueiro-sem-chamas-prende-5-suspeitos-de-incendios-criminosos-em-belem.ghtml'],['O Liberal (segunda fase)','https://www.oliberal.com/belem/segunda-fase-da-operacao-mosqueiro-sem-chamas-encerra-com-5-prisoes-em-flagr-1.1201787'],['O Liberal (500 atendimentos)','https://www.oliberal.com/belem/queimadas-provocam-500-atendimentos-de-sindromes-respiratorias-no-mosqueiro-1.1199514'],['Diário do Pará (primeira fase)','https://diariodopara.com.br/policia/megaoperacao-contra-queimadas-une-prefeitura-e-governo-do-estado-e-prende-quatro-pessoas-em-mosqueiro/'],['g1 AP (incêndio na AP-70, 5/12)','https://g1.globo.com/ap/amapa/noticia/2026/12/05/area-no-ap-onde-suspeito-foi-flagrado-ateando-fogo-teve-o-equivalente-a-420-campos-de-futebol-destruidos-pelas-chamas.ghtml']]})

save('pi_feriado_metro_refis_07',{
'reg':'ne','k':'Piauí · Serviços','hora':'6/12',
't':'Teresina limita VLTs do metrô até 11 de dezembro e suspende circulação no feriado; Refis do Piauí vai até dia 15',
'sub':'Obras na via férrea alteram o Ramal Itararé; programa estadual dá desconto de até 95% em juros e multas; Inmet alerta para baixa umidade em 165 cidades.',
'dado':{'n':'até 95%','l':'desconto em juros e multas no Refis 2026 do Piauí, com adesão até 15 de dezembro'},
'resumo':'O metrô de Teresina opera com circulação limitada a partir de segunda-feira (7) até 11 de dezembro, por obras na via, e não terá viagens de VLT na terça (8), feriado de Nossa Senhora da Conceição. Os contribuintes piauienses têm até 15 de dezembro para aderir ao Refis 2026, com desconto de até 95% sobre juros e multas. O Inmet também emitiu alerta de baixa umidade para 165 cidades do estado.',
'fundo':'''O metrô de Teresina passa a operar com circulação limitada a partir desta segunda-feira (7) e até 11 de dezembro, por causa de obras na via férrea, e não terá viagens de VLT, o veículo leve sobre trilhos, na terça-feira (8), feriado de Nossa Senhora da Conceição. A Companhia Ferroviária afirma que os serviços têm o objetivo de melhorar o atendimento.

## Mudanças no metrô

As intervenções de remodelação e interligação ferroviária ocorrem entre a Estação Parque Ideal e a passagem de nível da Rua Dr. Pedro Teixeira. Por isso, os VLTs do Ramal Itararé circulam com percurso reduzido. Na segunda (7), os veículos vão até a Estação Alberto Silva; a circulação segue limitada até 11 de dezembro, e a empresa orientou os usuários a ficarem atentos às alterações. Durante as obras, os trens do ramal chegam apenas à Estação Renascença nos dias de percurso reduzido.

O feriado de terça-feira também muda a rotina na capital, e o g1 Piauí publicou o guia do que abre e do que fecha em Teresina no dia de Nossa Senhora da Conceição.

## Refis e clima seco

Em outra frente, o governo do Piauí abriu o Refis 2026, programa de renegociação de dívidas, e os contribuintes têm até 15 de dezembro para aderir. O desconto pode chegar a 95% sobre juros e multas, com condições especiais de parcelamento para pessoas físicas e jurídicas. Entram no programa débitos do Imposto sobre Circulação de Mercadorias e Serviços (ICMS), do Imposto sobre a Propriedade de Veículos Automotores (IPVA), do Imposto sobre Transmissão Causa Mortis e Doação (ITCMD) e da taxa de licenciamento do Detran. Débitos inscritos em dívida ativa, inclusive em cobrança judicial, podem ser incluídos, desde que atendam aos critérios da legislação. As condições variam conforme o tributo e a modalidade de pagamento.

O Instituto Nacional de Meteorologia (Inmet) emitiu alerta de baixa umidade do ar para 165 cidades do Piauí, em aviso divulgado no domingo (6).

## O que vem agora

O metrô retoma o desenho normal depois de 11 de dezembro, se as obras forem concluídas, e o prazo do Refis termina em 15 de dezembro.

## O que ainda não está confirmado

A companhia não detalhou o horário de cada viagem durante as obras.

NUMS 11/12|fim das alterações no metrô;15/12|prazo do Refis 2026;165|cidades sob alerta de baixa umidade''',
'fontes':[['g1 PI (metrô de Teresina, 6/12)','https://g1.globo.com/pi/piaui/noticia/2026/12/06/metro-de-teresina-viagens-suspensas.ghtml'],['Meio Norte (Refis 2026)','https://www.meionews.com/piaui/refis-2026-contribuintes-do-piaui-tem-ate-15-de-dezembro-para-renegociar-dividas-583155'],['g1 PI (alerta de baixa umidade, 6/12)','https://g1.globo.com/pi/piaui/noticia/2026/12/06/inmet-alerta-baixa-umidade.ghtml'],['g1 PI (feriado em Teresina, 4/12)','https://g1.globo.com/pi/piaui/noticia/2026/12/04/feriado-nossa-senhora-da-conceicao-abre-fecha-teresina.ghtml']]})
