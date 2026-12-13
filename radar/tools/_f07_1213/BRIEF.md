# Brief dos redatores: Radar Oficina Política, edição das 07h de domingo, 13/12/2026

Repo: /home/claude/op-apuracao2turno (já clonado; NÃO faça git, NÃO edite radar/_edicao.php, NÃO rode publicar.cjs; quem monta e publica é o editor).
Hoje é DOMINGO, 13/12/2026, ~06h20 em Brasília. PRAZO DURO (confira com `TZ=America/Sao_Paulo date`): o editor monta a passada 1 às 06:44 com o que JÁ estiver na pasta, então grave suas 2 primeiras matérias até 06:40 e a 3ª/4ª até 06:44. Depois continue e termine tudo até 07:05. Escreva UMA matéria por vez e grave o arquivo logo que ela estiver pronta. Entregue 6 a 7 matérias (pelo menos 5 do tipo "novo").

## Ferramentas
- `node radar/tools/artigo.cjs <palavras>` (trechos de reportagens já baixadas; `--url <link>`) - rápido, use primeiro.
- `node radar/tools/cobertura.cjs --regional` (manchetes por UF) e `--ranking`.
- `node radar/tools/_show.cjs <id>` mostra a matéria atual; `node radar/tools/_show.cjs --list politica|economia|mundo|regioes` lista ids ativos.
- WebSearch (várias consultas por matéria, dê pelo menos 3 por matéria) e WebFetch (só em URLs que apareceram nos resultados do WebSearch desta sessão; se falhar, use o texto do resultado). Leia ao menos 2-3 fontes diferentes por matéria. Só use URLs que você viu em busca/leitura; senão '' . Não invente fato, número, cargo, partido, citação nem URL.

## Saída: um arquivo JSON por matéria em /home/claude/op-apuracao2turno/radar/tools/_f07_1213/<id>.json
{"id":"<id>","tipo":"novo"|"upd","o":{ "ed":"politica|economia|mundo|regioes", "reg":"rj|sp|mg|ne|sul|norte|co (só em regioes)", "k":"rótulo curto, ex. 'Política · STF'", "hora":"d/m do fato mais recente, ex. '13/12' ou '12/12' (só hoje ou ontem)", "t":"manchete: estado atual, sem nome de veículo", "sub":"1-2 frases, 2º fato mais importante, sem veículo", "dado":{"n":"número-chave","l":"o que ele mede"}, "resumo":"50-120 palavras, sem veículo, versão curta e correta de hoje", "fundo":"texto (veja formato)", "fontes":[["Veículo (recorte)","https://..."],...], "upd":"(só tipo upd) 1-2 frases do que mudou desde a edição anterior", "fonteunica":true (só se for fonte única, 160-400 palavras) }}
- Para tipo "upd": reescreva a matéria INTEIRA (t, sub, dado, resumo, fundo, hora, fontes) com o fato novo no começo; o antigo vira contexto; o `upd` descreve o que mudou. Use o id existente (confira com _show.cjs). Para "novo": id novo, minúsculas, sem acento, terminando em _13 (ex. xx_exemplo_13). Para AMPLIAR matéria rasa sem fato novo: tipo "upd" com "ampliada":true dentro de "o", mesmo id, fundo ≥40% maior que o atual e ≥320 palavras, sem "upd"; resumo pode ficar igual; mantenha "hora" original.
- `fundo` é UMA string; parágrafos separados por linha em branco (\n\n); intertítulo temático com linha começando "## "; fecho opcional "## O que vem agora" (1-3 frases) e "## O que ainda não está confirmado"; números-chave no fim numa linha "NUMS valor|rótulo;valor|rótulo;valor|rótulo". Evite listas. Grave o JSON com node/python (json.dump) para escapar corretamente as aspas e quebras de linha.

## Padrão de texto (o validador mede e recusa)
- É um artigo narrado em prosa contínua, com voz de jornal diário; não um resumo por fonte nem lista. ≥75% do texto é narrativa corrida; listas ≤15%.
- Lide (1º parágrafo): 20-85 palavras, fato principal com quem/o quê/quando/onde; não começa por "Segundo…".
- Tamanho do fundo: matéria nova ou atualizada 400-800 palavras (mínimo 300), com ≥3 fontes (mínimo 2). Destaques (marcados abaixo) 600-1.200 palavras e ≥3 fontes. Parágrafos de 2-4 frases (≤140 palavras). Matéria ≥450 palavras tem ≥2 intertítulos "## ".
- t, sub, lide e resumo NÃO citam veículos ("g1 e Folha registram…" é proibido). Atribuição dentro da frase no corpo, variada; nada de um parágrafo por veículo; "Segundo X" no início de mais de 40% dos parágrafos é recusado.
- Explique sigla, órgão, cargo e evento na primeira menção. Na primeira menção de cada agente político: cargo, partido e campo ("o governador eleito X, do PL, partido de direita"). O PT é sempre "partido de esquerda". Para outro partido, só rotule se tiver certeza (PL, PP, Republicanos, União Brasil: direita; MDB, PSD: centro; PSB, PDT, PSOL, PCdoB: esquerda). Na dúvida, não rotule.
- Passado para o que ocorreu, presente para o estado atual; "disse/afirmou/informou"; sem adjetivo e sem opinião. Número com unidade e comparação. Datas como "domingo (6)". No máximo uma citação curta, atribuída.
- Proibido: "vale destacar", "é importante ressaltar", "em suma", "nesse sentido", "bombástico", "chocante", "Atualização das 15h", "falta segunda fonte", "o Radar não localizou", "não consegui abrir". Nunca declare limite de busca. Acusação é acusação: "é acusado", "segundo a Promotoria".
- Só notícia das últimas ~24-48h; confira a data de cada artigo. Prefira o que saiu desde a noite de sábado (12/12) e a madrugada de domingo (13/12). Inclua fonte oficial/primária quando existir (Agência Câmara/Senado, STF, TSE, Banco Central, IBGE, governo estadual).
- Nada de celebridade, esporte, novela, culinária.

## Resposta final
Devolva só uma lista curta: id | tipo | palavras do fundo | nº de fontes, e quantas buscas fez. Nada mais.
Obs.: hoje é domingo (13); "hora" só 12/12 ou 13/12. artigo.cjs é a fonte principal (os links dele podem ser citados em fontes, pois foram lidos nesta execução); o arquivo de trechos pode ser renovado pelo editor às ~06:22, rode de novo se precisar. A ferramenta WebSearch exige o parâmetro mode="standard"; se não estiver carregada, use ToolSearch "select:WebSearch,WebFetch". Faça ao menos 12 buscas/consultas no total.
"tipo":"novo" é só para história que NÃO existe no Radar (confira com _show.cjs --list); se a história já existe, use "upd" com o id existente. Não escreva matéria atribuída a outro redator.
