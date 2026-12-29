// Edição 29/12 19h, passada 2c: atualiza matérias já existentes SEM perder o texto anterior (novo lide + corpo antigo),
// e acrescenta a nova matéria de Goiânia com id próprio. Roda depois de p1, p2 e p3.
const fs = require('fs'), vm = require('vm'), cp = require('child_process');
const fonte = 'radar/_edicao.php';
let src = fs.readFileSync(fonte, 'utf8');
const mark = '\n/* ---- Edição 19h 29/12 (passada 2c) ---- */';
const i0 = src.lastIndexOf(mark); if (i0 >= 0) src = src.slice(0, i0);

// Texto anterior (edição das 15h, commit bcab6861): para preservar o corpo já apurado.
const prevTxt = cp.execSync('git show bcab6861:radar/_edicao.php', { maxBuffer: 200 * 1024 * 1024 }).toString().replace(/^<\?php.*?\?>\s*/s, '');
const pc = {}; vm.runInNewContext(prevTxt + '\n;this.R={S:S};', pc);
const PS = pc.R.S;

const dedupe = (arr) => { const seen = new Set(); return arr.filter(([n, u]) => { if (seen.has(u)) return false; seen.add(u); return true; }); };
const restoreBody = (id, lede, o) => {
  const prev = PS[id]; if (!prev) throw new Error('sem texto anterior: ' + id);
  const corpo = prev.fundo.filter((b, i) => !(i === 0 && b[0] === 'p'));
  return Object.assign({}, o, {
    fundo: [['p', lede]].concat(corpo),
    fontes: dedupe((o.fontes || []).concat(prev.fontes || [])),
  });
};

const up = {
  sarney_internado_12: restoreBody('sarney_internado_12',
    'O ex-presidente José Sarney, de 96 anos, segue estável no Hospital Sírio-Libanês, em São Paulo, e os médicos já falam em tirá-lo da UTI e levá-lo para um quarto, informou a assessoria dele nesta terça-feira (29). Ele está conversando, fazendo fisioterapia e se alimentando bem, segundo a nota.',
    { ed: 'politica', k: 'Política · Saúde', hora: '29/12',
      t: 'Sarney segue estável no Sírio-Libanês e pode deixar a UTI, diz assessoria',
      sub: 'Ex-presidente, de 96 anos, foi transferido de São Luís para São Paulo com insuficiência cardíaca e pneumonia.',
      resumo: 'O ex-presidente José Sarney, de 96 anos, se mantém estável no Hospital Sírio-Libanês, em São Paulo, e os médicos já falam em levá-lo da UTI para um quarto, segundo nota da assessoria. Ele foi internado em São Luís no dia 17 deste mês com insuficiência cardíaca e pneumonia.',
      fontes: [['DGABC', 'https://www.dgabc.com.br/Noticia/4376899/ex-presidente-jose-sarney-se-mantem-estavel-e-pode-deixar-a-uti-diz-assessoria'], ['Imirante', 'https://imirante.com/noticias/brasil/2026/12/29/ipolitica-sarney-segue-estavel-pode-deixar-uti']],
      upd: 'Sarney está estável e os médicos falam em deixá-lo da UTI; ele foi transferido de São Luís para São Paulo.' }),
  esplanada_confirmados_lula4_23: restoreBody('esplanada_confirmados_lula4_23',
    'Lula já confirmou 20 dos 41 ministros previstos para o quarto mandato e prepara a maior Esplanada desde a redemocratização, segundo o Folha do Estado. Camilo Santana foi anunciado para a Casa Civil, e Chagas Vieira e Gilberto Carvalho completam a equipe, segundo anúncio do próprio Camilo nas redes sociais.',
    { ed: 'politica', k: 'Política', hora: '29/12',
      t: 'Lula confirma 20 de 41 ministros e prepara a maior Esplanada desde a redemocratização',
      sub: 'Camilo Santana vai para a Casa Civil; faltam 21 nomes e a posse está marcada para 5 de janeiro de 2027.',
      resumo: 'Lula já confirmou 20 dos 41 ministros previstos para o quarto mandato, segundo o Folha do Estado. Camilo Santana vai para a Casa Civil, e Chagas Vieira e Gilberto Carvalho completam a equipe. Faltam 21 nomes, e a posse está marcada para 5 de janeiro de 2027.',
      fontes: [['Folha do Estado', 'https://www.folhadoestado.com.br/politica-nacional/lula-confirma-20-dos-41-ministros-previstos-para-quarto-mandato-e-prepara-maior-esplanada-desde-a-redemocratizacao/647348'], ['Diário de Pernambuco', 'https://www.diariodepernambuco.com.br/brasil/2026/12/11732694-camilo-santana-anuncia-chagas-vieira-e-gilberto-carvalho-para-a-equipe-da-casa-civil.html']],
      upd: 'Lula confirma 20 de 41 ministros; Camilo Santana na Casa Civil; faltam 21 nomes.' }),
  bolsonaro_pede_reducao_pena_17: restoreBody('bolsonaro_pede_reducao_pena_17',
    'O ministro Alexandre de Moraes negou o pedido de redução de pena do ex-deputado Daniel Silveira. A defesa pediu o benefício com base na dosimetria, revisão de penas aplicada a condenados pelos atos de 8 de janeiro, mas o ministro disse que a regra não se aplica ao caso.',
    { ed: 'politica', k: 'Política', hora: '29/12',
      t: 'Moraes nega redução de pena a Daniel Silveira e diz que a dosimetria não se aplica ao caso',
      sub: 'Defesa do ex-deputado pediu o benefício com base na dosimetria; ministro do STF rejeitou o argumento.',
      resumo: 'O ministro Alexandre de Moraes negou o pedido de redução de pena do ex-deputado Daniel Silveira. A defesa tinha se apoiado na dosimetria aplicada a condenados pelos atos de 8 de janeiro, mas o ministro afirmou que ela não se aplica ao caso.',
      fontes: [['Veja', 'https://veja.abril.com.br/politica/alexandre-de-moraes-nega-reducao-de-pena-ao-ex-deputado-daniel-silveira/']],
      upd: 'Moraes nega pedido de Daniel Silveira com base na dosimetria; ministro diz que a regra não se aplica ao caso.' }),
  ne_onda_calor_grande_perigo_24: restoreBody('ne_onda_calor_grande_perigo_24',
    'A umidade do ar pode cair a 20% em 78 cidades do Maranhão nesta terça-feira (29), segundo o alerta amarelo do Inmet, válido até as 21h. O aviso abrange três regiões do estado, e a lista de municípios está na reportagem do Imirante.',
    { ed: 'regioes', reg: 'ne', k: 'Regiões · Nordeste', hora: '29/12',
      t: 'Umidade pode cair a 20% em 78 cidades do Maranhão; alerta amarelo vale até as 21h',
      sub: 'Inmet mantém alerta para três regiões do estado nesta terça-feira.',
      resumo: 'A umidade do ar pode cair a 20% em 78 cidades do Maranhão nesta terça-feira (29), segundo o Inmet. O alerta amarelo vale até as 21h e abrange três regiões do estado.',
      fontes: [['Imirante', 'https://imirante.com/noticias/maranhao/2026/12/29/baixa-umidade-coloca-78-cidades-maranhao-alerta']],
      upd: 'Alerta amarelo do Inmet vale até as 21h e atinge três regiões do Maranhão.' }),
  papa_leao_cao_max_d29: restoreBody('papa_leao_cao_max_d29',
    'O Vaticano diz que Max, chow-chow de seis meses que o papa Leão XIV ganhou de presente, está sob cuidados de toda a família pontifícia. O cão, doado por uma pessoa que não quis se identificar, não será animal de estimação do papa, segundo o Vatican News.',
    { ed: 'mundo', k: 'Mundo', hora: '28/12',
      t: 'Papa Leão XIV recebe o chow-chow Max, que vai ficar aos cuidados da equipe da Santa Sé',
      sub: 'Filhote de seis meses foi doado de forma anônima; o Vaticano diz que o cão não será animal de estimação do papa.',
      resumo: 'O papa Leão XIV recebeu no Vaticano um filhote de chow-chow de seis meses chamado Max, doado por uma pessoa que não quis se identificar. O Vaticano informa que o cão não será animal de estimação do papa e que os cuidados serão divididos entre a equipe pessoal dele.',
      fontes: [['Folha (Bom pra Cachorro)', 'https://www1.folha.uol.com.br/blogs/bom-pra-cachorro/2026/12/conheca-max-cachorro-dado-ao-papa-leao-14-e-que-agora-mora-no-vaticano.shtml']],
      upd: 'Vaticano confirma que Max não será pet do papa; cuidados ficam com a rotina da Santa Sé.' }),
  lula_kassab_fatima_26: restoreBody('lula_kassab_fatima_26',
    'O presidente Lula anunciou no sábado (26), em live nas redes sociais, Gilberto Kassab para o Ministério das Cidades e Fátima Bezerra, do PT, para a pasta das Mulheres. Com os dois nomes, são 20 indicações confirmadas para o primeiro escalão do quarto mandato, que começa em 5 de janeiro de 2027.',
    { ed: 'politica', k: 'Política', hora: '28/12',
      t: 'Lula anuncia Kassab no Ministério das Cidades e Fátima Bezerra na pasta das Mulheres',
      sub: 'Com os dois nomes, são 20 indicações confirmadas para o primeiro escalão do quarto mandato, que começa em 5 de janeiro.',
      resumo: 'Lula anunciou Gilberto Kassab para o Ministério das Cidades e Fátima Bezerra, do PT, para a pasta das Mulheres. Kassab disse à CNN que o governo será de união nacional. Com os dois, são 20 nomes confirmados.',
      fontes: [['Agência Brasil', 'https://agenciabrasil.ebc.com.br/politica/noticia/2026-12/lula-anuncia-kassab-em-cidades-e-fatima-bezerra-na-pasta-de-mulheres'], ['CNN Brasil', 'https://www.cnnbrasil.com.br/politica/a-cnn-kassab-explica-decisao-de-assumir-ministerio-no-lula-4-governo-de-uniao-nacional/']],
      upd: 'Kassab (Cidades) e Fátima Bezerra (Mulheres) confirmados; já são 20 nomes do primeiro escalão.' }),
};

// Nova matéria: Goiânia (id próprio; o id ro_tce_seduc_compras_21 é de outra história e não é tocado).
const goiania = {
  ed: 'regioes', reg: 'co', k: 'Regiões · Centro-Oeste', hora: '29/12',
  t: 'Goiânia tem 605,3 mil carros e é a 6ª maior frota do país, aponta estudo',
  sub: 'O levantamento põe a capital goiana entre as cidades com maior número de veículos no Brasil.',
  resumo: 'Goiânia tem 605,3 mil carros e ocupa a sexta posição entre as maiores frotas do país, segundo um estudo divulgado nesta terça-feira (29). O levantamento compara a frota da capital goiana com outras grandes cidades brasileiras.',
  fundo: [
    ['p', 'Goiânia tem 605,3 mil carros e ocupa a sexta posição entre as maiores frotas do país, segundo um estudo divulgado nesta terça-feira (29). O levantamento compara a frota da capital goiana com outras grandes cidades brasileiras.'],
    ['h', 'O que o estudo mostra'],
    ['p', 'A frota de automóveis é um dos indicadores usados para medir a pressão sobre o trânsito e o transporte urbano. A capital tem a sexta maior frota entre as cidades brasileiras.'],
    ['h', 'O que vem agora'],
    ['p', 'As reportagens não trazem medidas do poder público nem projeções para 2027. O crescimento da frota depende de renda, crédito e transporte coletivo.'],
  ].map(b => b[0] === 'h' ? '## ' + b[1] : b[1]).join('\n\n'),
  fontes: [['g1 Goiás', 'https://g1.globo.com/go/goias/transito/noticia/goiania-tem-6053-mil-carros-e-possui-a-6-maior-frota-do-pais-aponta-estudo.ghtml']],
  upd: undefined,
};
delete goiania.upd;

let code = '\n/* ---- Edição 19h 29/12 (passada 2c) ---- */\n';
code += "EDICAO = {hora:'19h', data:'Terça, 29 de dezembro de 2026'};\n";
for (const id of Object.keys(up)) {
  const o = up[id];
  const o2 = Object.assign({}, o, { fundo: o.fundo.map(b => b[0] === 'h' ? '## ' + b[1] : (b[0] === 'ul' ? b[1].map(x => '- ' + x).join('\n') : b[1])).join('\n\n') });
  code += '_UO(' + JSON.stringify(id) + ', ' + JSON.stringify(o2) + ');\n';
}
code += '_UO("goiania_frota_carros_29", ' + JSON.stringify(goiania) + ');\n';
code += "ORDER.regioes = _top(ORDER.regioes, " + JSON.stringify(['goiania_frota_carros_29']) + ");\n";

fs.writeFileSync(fonte, src.replace(/\s*$/, '\n') + code);
console.log('OK passada 2c: atualizadas', Object.keys(up).length, '+ nova Goiânia');
