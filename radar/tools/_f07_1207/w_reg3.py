import json,re
D='/home/claude/op-apuracao2turno/radar/tools/_f07_1207/'
def save(id,o):
    o['ed']='regioes'
    json.dump({"id":id,"tipo":"novo","o":o},open(D+id+'.json','w'),ensure_ascii=False,indent=1)
    print(id,len(re.sub(r'NUMS.*','',o['fundo']).split()),len(o['fontes']))

save('ro_tjro_custas_ciberataque_07',{
'reg':'norte','k':'Rondônia · Justiça','hora':'4/12',
't':'TJ de Rondônia suspende penalidades a advogados e partes que não conseguiram emitir guias de custas durante incidente cibernético',
'sub':'Ato conjunto atende pedido da OAB-RO e garante prazo para regularizar custas e preparo recursal sem pagamento em dobro e sem deserção.',
'dado':{'n':'Ato 36/2026','l':'ato conjunto da Presidência e da Corregedoria do TJRO, publicado em 4/12'},
'resumo':'O Tribunal de Justiça de Rondônia (TJRO) publicou na sexta-feira (4) o Ato Conjunto nº 36/2026, que impede penalidades processuais a partes e advogados que não conseguiram emitir guias de custas durante a indisponibilidade do sistema do tribunal. A medida atende pedido feito pela OAB Rondônia na quinta (3). O texto reconhece o incidente de segurança cibernética como justa causa e garante prazo para regularizar o pagamento, sem dobra e sem deserção.',
'fundo':'''O Tribunal de Justiça de Rondônia (TJRO) publicou na sexta-feira (4) o Ato Conjunto nº 36/2026, que impede a aplicação de penalidades processuais a partes e advogados que não conseguiram emitir guias de custas durante a indisponibilidade do sistema do tribunal. O ato é assinado pelo presidente do TJRO, desembargador Alexandre Miguel, e pelo corregedor-geral da Justiça, desembargador Glodner Luiz Pauletto.

## O que o ato prevê

A medida atende a pedido apresentado na quinta-feira (3) pela Ordem dos Advogados do Brasil, Seccional Rondônia (OAB-RO). O texto reconhece que a indisponibilidade do Sistema de Controle de Custas, causada por incidente de segurança cibernética, caracteriza justa causa e justo impedimento para o recolhimento no prazo, nos termos dos artigos 223 e 1.007, parágrafo 6º, do Código de Processo Civil.

Na prática, quem não conseguiu pagar custas ou preparo recursal, a taxa necessária para que um recurso seja analisado, dentro do prazo terá nova oportunidade para regularizar a situação. O ato afirma que não haverá pagamento em dobro nem deserção, termo que designa o não conhecimento de um recurso por falta de preparo. Sem a medida, a falha poderia custar a advogados e clientes o direito de ver recursos julgados.

## O contexto técnico

A OAB-RO havia divulgado avisos sobre a indisponibilidade do portal do TJRO e, em outro comunicado, informou que órgãos reconheceram a instabilidade no sistema do Processo Judicial Eletrônico (PJe) e certificaram a indisponibilidade.

O Tudo Rondônia, o Rondônia Dinâmica e o Rondoniagora noticiaram o ato.

## O que vem agora

Advogados e partes que tiveram prazos afetados devem usar o prazo garantido pelo ato para recolher custas e preparo. O tribunal ainda precisa divulgar quando o sistema de custas estará totalmente normalizado.

## O que ainda não está confirmado

O material consultado não informa o número de processos afetados nem a data em que o incidente cibernético começou.

NUMS 36/2026|ato conjunto do TJRO;4/12|publicação do ato;3/12|pedido da OAB-RO''',
'fontes':[['Tudo Rondônia','https://www.tudorondonia.com/noticias/tjro-atende-oab-e-suspende-penalidades-por-falha-nas-custas,165669.shtml'],['Rondônia Dinâmica','https://www.rondoniadinamica.com/noticias/2026/12/tjro-atende-pedido-da-oab-rondonia-e-afasta-penalidades-por-falha-no-sistema-de-custas,260419.shtml'],['OAB Rondônia (PJe indisponível)','https://www.oab-ro.org.br/apos-oficio-da-oab-rondonia-orgaos-reconhecem-instabilidade-no-pje-e-certificam-indisponibilidade-do-sistema/'],['Rondoniagora','https://www.rondoniagora.com/geral/tjro-atende-pedido-da-oab-rondonia-e-afasta-penalidades-por-falha-no-sistema-de-custas']]})

save('pb_tse_flavio_brasileiro_07',{
'reg':'ne','k':'Paraíba · Justiça Eleitoral','hora':'6/12',
't':'TSE forma maioria de 4 a 0 contra recurso de Dinho Dowsley e mantém Flávio Brasileiro na Assembleia da Paraíba',
'sub':'Julgamento no plenário virtual ainda não terminou; votos de Dinho, 22.611, foram anulados após o indeferimento do registro de candidatura.',
'dado':{'n':'4 a 0','l':'placar no TSE contra o recurso de Dinho Dowsley (MDB)'},
'resumo':'O Tribunal Superior Eleitoral (TSE) formou maioria de 4 a 0, no domingo (6), contra o recurso do vereador de João Pessoa Dinho Dowsley, do MDB, que teve o registro de candidatura a deputado estadual indeferido. Se o resultado for confirmado ao fim do julgamento no plenário virtual, fica mantido Flávio Brasileiro, do PT, na Assembleia Legislativa da Paraíba. Dinho teve 22.611 votos, considerados nulos.',
'fundo':'''O Tribunal Superior Eleitoral (TSE) formou maioria de 4 a 0, neste domingo (6), para rejeitar o recurso do vereador de João Pessoa Dinho Dowsley, do MDB, partido de centro, que teve o registro de candidatura a deputado estadual indeferido pela Justiça Eleitoral. O julgamento ocorre no plenário virtual, ambiente em que os ministros depositam os votos por escrito durante um período.

## O placar e o que ele decide

O recurso já tinha três votos pelo desprovimento quando o ministro Sebastião Reis votou no mesmo sentido, o que completou a maioria necessária. O resultado mantém, até o momento, a decisão do Tribunal Regional Eleitoral da Paraíba (TRE-PB) e assegura a permanência de Flávio Brasileiro, do PT, partido de esquerda, na Assembleia Legislativa, caso o placar seja confirmado ao fim do julgamento.

Dinho obteve 22.611 votos nas eleições deste ano, mas o registro dele foi indeferido e os votos foram considerados nulos. Uma eventual validação dessa votação provocaria nova totalização do resultado, com efeito sobre a distribuição das vagas na Assembleia, segundo o Jornal da Paraíba.

## O que vem agora

O plenário virtual só encerra o julgamento no fim do prazo previsto para a sessão. Até lá, algum ministro pode mudar o voto ou pedir destaque para levar o caso a julgamento presencial, o que reabriria a discussão.

## O que ainda não está confirmado

O resultado só é definitivo quando o julgamento termina; a reportagem consultada não detalha o motivo do indeferimento do registro nem o prazo final da sessão virtual.

NUMS 4 a 0|placar contra o recurso;22.611|votos de Dinho Dowsley, anulados''',
'fonteunica':True,
'fontes':[['Jornal da Paraíba','https://jornaldaparaiba.com.br/politica/pleno-poder/tse-forma-maioria-contra-recurso-de-dinho-e-mantem-flavio-brasileiro-na-assembleia']]})
