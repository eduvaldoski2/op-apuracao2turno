import json
fundo = """Israel anunciou no domingo (6) que matou Nafez Sabih, chefe do braço armado do Hamas na Faixa de Gaza, num bombardeio aéreo antes do amanhecer contra um prédio residencial na Cidade de Gaza. O Hamas, movimento islamista palestino que governa o território, confirmou a morte. O ataque ocorre com o cessar-fogo de outubro de 2025 formalmente em vigor.

## O ataque e a confirmação

A ação foi anunciada em comunicado conjunto do primeiro-ministro Binyamin Netanyahu, do Likud, partido de direita, e do ministro da Defesa, Israel Katz. Segundo o texto, citado pela agência Wafa e pelo Il Sole 24 Ore, as Forças de Defesa de Israel atingiram Sabih, apontado como responsável por ataques contra civis e soldados israelenses. O Exército o descreveu como figura central da cúpula do Hamas depois da morte de seus antecessores, informou o Boston Globe, em texto da agência AP.

O Boston Globe registra que Bassem Naim, dirigente do Hamas, disse que Sabih foi morto junto com outros líderes. Fontes próximas ao grupo confirmaram a morte à agência AFP. Os números de vítimas divergem. A agência Wafa, de notícias palestina, contou quatro mortos e vários feridos. O Boston Globe, citando o hospital Al-Shifa, registrou seis mortos e oito feridos. Nem o hospital nem o Hamas identificaram as outras vítimas.

## Uma sucessão de comandantes mortos

O governo israelense chama Sabih de quinto chefe consecutivo do braço armado morto desde o ataque de 7 de outubro de 2023, quando cerca de 1.200 pessoas morreram e 251 foram levadas como reféns, segundo o Boston Globe. A AP conta de outra forma: ele seria o terceiro líder da ala militar morto por Israel desde Yahya Sinwar, em outubro de 2024. Sabih estava no posto havia cerca de seis meses. Seus dois antecessores imediatos, Mohammed Odeh e Izz al-Din al-Haddad, foram mortos num intervalo de cerca de duas semanas, segundo a mesma reportagem.

O Times of Israel noticiou, no mesmo dia, outro ataque israelense contra um apartamento no bairro de Sheikh Radwan, em Gaza, que matou ao menos duas pessoas, segundo médicos do Al-Shifa. Os relatos dizem que o alvo era o vice-comandante do batalhão de Jabalia do Hamas.

## A trégua e os mediadores

Israel e Hamas acertaram o cessar-fogo, mediado pelos Estados Unidos, em outubro de 2025. A trégua interrompeu os combates mais intensos, mas Israel mantém ataques quase diários contra o que chama de alvos militantes. O Ministério da Saúde de Gaza, que não separa civis de combatentes, contabiliza mais de 74.800 mortos desde o início da guerra e mais de 1.700 desde o cessar-fogo, segundo o Boston Globe. Em outras ocasiões, Catar e Egito, mediadores da trégua, disseram que assassinatos de dirigentes reduzem as chances de avanço do acordo, conforme reportado em dezembro de 2025; as fontes consultadas hoje não registram nova declaração deles.

O Boston Globe lembra que Nickolay Mladenov, chefe do Conselho da Paz criado pelos EUA, disse que uma força internacional de estabilização deve entrar em Gaza em um ou dois meses. Ele afirmou também que uma polícia palestina selecionada deve começar a treinar no Egito em breve, passo que abriria caminho para um comitê técnico palestino assumir a administração cotidiana no lugar do Hamas.

## O que vem agora

O Hamas ainda precisa indicar um sucessor para o comando militar, e o grupo não anunciou retaliação nem a suspensão de negociações. A resposta dos mediadores e o ritmo do plano de estabilização dirão se a trégua resiste a mais um ataque contra a cúpula.

## O que ainda não está confirmado

Não há confirmação independente do número de mortos no prédio, nem de quem substituirá Sabih. A contagem de quinto ou terceiro chefe militar morto depende do critério de cada fonte.

NUMS 74.800|mortos em Gaza desde 2023, segundo o ministério local;1.700|mortos desde o cessar-fogo;6 meses|tempo de Sabih no posto"""
o={"ed":"mundo","k":"Mundo · Israel e Palestina","hora":"6/12",
"t":"Hamas confirma a morte do chefe do braço armado em Gaza, e o cessar-fogo segue sob pressão",
"sub":"O ataque israelense a um prédio residencial na Cidade de Gaza deixou entre quatro e seis mortos, conforme a fonte; o Hamas ainda não anunciou sucessor nem retaliação.",
"dado":{"n":"74.800","l":"mortos em Gaza desde 2023, segundo o Ministério da Saúde local"},
"resumo":"Israel anunciou no domingo (6) que matou Nafez Sabih, chefe do braço armado do Hamas em Gaza, num bombardeio a um prédio residencial na Cidade de Gaza. O Hamas confirmou a morte. A contagem de vítimas varia entre quatro e seis mortos, conforme a fonte. O ataque ocorre com o cessar-fogo de outubro de 2025 em vigor, e o grupo não anunciou sucessor nem retaliação.",
"fundo":fundo,
"fontes":[["Boston Globe (AP)","https://www.bostonglobe.com/2026/12/06/world/hamas-death-military-chief-israeli-strike-gaza/"],["Il Sole 24 Ore (em inglês, com AFP)","https://en.ilsole24ore.com/art/israel-kills-hamas-military-leader-in-gaza-AJwTuedC"],["Times of Israel (blog ao vivo)","https://www.timesofisrael.com/liveblog-december-7-2026/"],["Al Jazeera (histórico de comandantes mortos)","https://www.aljazeera.com/news/2026/5/27/israel-claims-head-of-hamas-military-wing-killed-in-gaza-strike"]],
"upd":"O Hamas confirmou a morte de Sabih; relatos divergem sobre o número de vítimas e sobre se ele é o terceiro ou o quinto chefe militar morto."}
json.dump({"id":"gaza_sabih_hamas_06","tipo":"upd","o":o},open("gaza_sabih_hamas_06.json","w"),ensure_ascii=False,indent=1)
print(len(fundo.split()))
