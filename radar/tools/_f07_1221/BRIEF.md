# Brief dos redatores: Radar Oficina Política, edição das 07h de segunda, 21/12/2026

Repo: /home/claude/op-apuracao2turno (já clonado; NÃO faça git, NÃO edite radar/_edicao.php nem pautas.json, NÃO rode publicar.cjs; quem monta e publica é o editor).
Hoje é SEGUNDA, 21/12/2026, ~06h32 em Brasília (a edição anterior é a de ontem, domingo 20/12 19h). PRAZO DURO (confira com `TZ=America/Sao_Paulo date`): grave cada matéria assim que ficar pronta (uma por vez), na ordem de prioridade da sua lista. A passada 1 já foi publicada (06:30); esta é a passada 2. TERMINE E RESPONDA até 07:08, sem exceção. Seja rápido: ~3 min por matéria. Escreva UMA matéria por vez e grave o arquivo logo que estiver pronta.

## Ferramentas
- `node radar/tools/artigo.cjs <palavras>` (trechos de reportagens já baixadas ; o editor atualiza o arquivo se o coletor trouxer coleta nova; `--url <link>`) - rápido, use primeiro.
- `node radar/tools/cobertura.cjs --regional` e `--ranking`; `radar/tools/_manchetes.json`.
- `node radar/tools/_show.cjs <id>` mostra a matéria atual (JSON). O arquivo /tmp/claude-0/-home-claude-op-apuracao2turno/701ba3dd-c74e-5f20-83c9-a445db00559a/scratchpad/ativas.txt lista as ativas (id|editoria|data|palavras|título; use grep); confira antes de criar id novo.
- WebSearch (carregue com ToolSearch "select:WebSearch,WebFetch"; use mode "standard") e WebFetch (só em URLs que apareceram nos resultados). Leia ao menos 3 fontes diferentes por matéria. Só use URLs que você viu nesta execução (artigo.cjs ou busca); nunca monte URL. Não invente fato, número, cargo, partido, citação nem URL. Confira a data de cada artigo (cuidado com texto antigo e com dia da semana errado em resumos de site).

## Saída: um JSON por matéria em radar/tools/_f07_1221/<id>.json
{"id":"<id>","tipo":"novo"|"upd","o":{"ed":"politica|economia|mundo|regioes","reg":"rj|sp|mg|ne|sul|norte|co (só em regioes)","k":"ex. 'Política · STF'","hora":"d/m do fato mais recente: '21/12' ou '20/12'","t":"manchete com o estado atual, sem nome de veículo","sub":"1-2 frases, 2º fato mais importante, sem veículo","dado":{"n":"número-chave","l":"o que mede"},"resumo":"50-120 palavras, sem veículo","fundo":"texto","fontes":[["Veículo (recorte)","https://..."],...],"upd":"(só upd) 1-2 frases do que mudou desde domingo 19h","fonteunica":true (só se fonte única, 160-400 palavras)}}
- "upd": reescreva a matéria INTEIRA com o fato novo no começo, antigo como contexto, mesmo id; o `upd` não repete o anterior. Só use upd se há fato novo (ou "ampliada":true em "o", sem "upd", fundo ≥40% maior e ≥320 palavras, para ampliar matéria rasa sem fato novo).
- "novo": id novo, minúsculas, sem acento, terminando em _21. Só para história que NÃO existe no Radar.
- `fundo` é UMA string; parágrafos separados por linha em branco; intertítulo temático em linha começando "## "; fecho opcional "## O que vem agora" (1-3 frases) e "## O que ainda não está confirmado"; números no fim numa linha "NUMS valor|rótulo;valor|rótulo;valor|rótulo". Evite listas. Grave com python json.dump ou node.

## Padrão de texto (o validador mede)
- Artigo narrado em prosa contínua, não resumo por fonte. ≥75% narrativa; listas ≤15%.
- Lide (1º parágrafo): 30-80 palavras, fato, quem, data e lugar; não começa por "Segundo".
- Tamanho do fundo: DESTAQUE (marcado na sua lista) 600-900 palavras e ≥4 fontes; demais 400-600 palavras (nunca <300) e ≥3 fontes (mínimo 2). 5-8 parágrafos de 60-90 palavras: fato de hoje; como se chegou aqui; personagens; o que cada lado diz; números; contexto; o que vem agora. Matéria ≥450 palavras tem ≥2 "## ". Se faltar fato, pesquise mais, não encurte nem encha.
- t, sub, lide e resumo NÃO citam veículos. Atribuição dentro da frase, variada; "Segundo X" no início de no máximo 40% dos parágrafos.
- Explique sigla/órgão/cargo na 1ª menção. Agente político: cargo, partido e campo. PT é sempre "partido de esquerda". PL, PP, Republicanos, União Brasil, Novo: direita; MDB, PSD: centro; PSB, PDT, PSOL, PCdoB: esquerda; outros, na dúvida não rotule.
- Passado para o ocorrido; "disse/afirmou/informou"; sem adjetivo/opinião. No máximo uma citação curta.
- Proibido: "vale destacar", "é importante ressaltar", "em suma", "nesse sentido", "bombástico", "chocante", "Atualização das", "falta segunda fonte", "não localizou", "não consegui". Acusação é acusação.
- Mundo: ao menos uma fonte fora da imprensa brasileira quando possível. Nada de celebridade, esporte, novela, culinária.

## Resposta final
Só uma lista curta: id | tipo | palavras | nº fontes, e quantas buscas/consultas fez. Faça ao menos 10 buscas/consultas.
Atenção: o WebFetch pode pedir permissão que ninguém responde (perde-se tempo); prefira artigo.cjs e o texto dos resultados do WebSearch.

## Passada 2 (leia)
- Manchetes novas (coleta de 06:15 de hoje) já estão em `_manchetes.json` e `_artigos.json`.
- NÃO apague arquivos desta pasta (são de outros redatores); auxiliares só no scratchpad.
- Todo `resumo` tem de ter 60 a 100 palavras. Toda "upd" sem "ampliada" precisa do campo `upd`. `hora` = 20/12 ou 21/12 (data do fato mais recente); sem fato de 20 ou 21/12, não escreva (salvo "ampliada").
- Fontes: mínimo 2 veículos diferentes com link. Lide não cita veículo.
- Verifique no scratchpad/ativas.txt e com `ls radar/tools/_f07_1221/` para não duplicar.
