// Entende o texto lido de um print da corretora. Sem dependências; roda no navegador (e no Node, para teste).
'use strict';
(function (raiz) {
  const num = s => { const v = parseFloat(String(s).replace(/\s/g, '').replace(/\./g, '').replace(',', '.')); return Number.isFinite(v) ? v : null; };
  const inteiro = s => { const v = parseInt(String(s).replace(/[Oo]/g, '0').replace(/\./g, ''), 10); return Number.isFinite(v) ? v : null; };
  const DINHEIRO = /R\s?\$\s?(-?[\d.]+,\d{2})/;

  // distância de edição até 1 (uma letra a mais, a menos ou trocada)
  function quase(a, b) {
    if (a === b) return true; if (Math.abs(a.length - b.length) > 1) return false;
    let i = 0, j = 0, d = 0;
    while (i < a.length && j < b.length) {
      if (a[i] === b[j]) { i++; j++; continue; }
      if (++d > 1) return false;
      if (a.length > b.length) i++; else if (a.length < b.length) j++; else { i++; j++; }
    }
    return d + (a.length - i) + (b.length - j) <= 1;
  }
  // devolve [código, certeza] do primeiro código de ação na linha, ou null
  function codigo(linha, conhecidos) {
    const cands = linha.toUpperCase().match(/\b[A-Z][A-Z0-9]{4,7}\b/g) || [];
    for (const c of cands) {
      if (!/\d/.test(c)) continue;
      const semF = c.replace(/(\d)F$/, '$1');
      if (conhecidos.has(semF)) return [semF, true];
    }
    for (const c of cands) {
      const semF = c.replace(/(\d)F$/, '$1'); if (!/\d$/.test(semF)) continue;
      const final = semF.match(/\d+$/)[0];
      const parecidos = [...conhecidos].filter(k => k.endsWith(final) && k.slice(0, 2) === semF.slice(0, 2) && quase(k, semF));
      if (parecidos.length === 1) return [parecidos[0], false];
      if (/^[A-Z]{4}(3|4|5|6|11)$/.test(semF)) return [semF, true];
    }
    return null;
  }

  const SITUACAO = /\b(Agendada|Aberta|Executada|Parcial\w*|Cancelada|Rejeitada|Expirada|Pendente)\b/i;

  // ladoDe(índiceDaLinha) -> 'C', 'V' ou null (a letra C/V dentro do selo colorido costuma sair errada; a cor resolve)
  function ordens(linhas, conhecidos, ladoDe) {
    const itens = []; let atual = null;
    linhas.forEach((l, i) => {
      const s = l.match(SITUACAO);
      if (s) { atual = { situacao: s[1].toLowerCase(), hora: (l.match(/\b([0-2O][0-9O])\s?h\s?([0-5O][0-9O])\b/i) || [''])[0].replace(/O/gi, '0'), lado: (ladoDe && ladoDe(i)) || (/\bV(enda)?\s*$/.test(l) ? 'V' : 'C') }; return; }
      if (!atual) return;
      const t = codigo(l, conhecidos);
      if (t && !atual.ticker) { atual.ticker = t[0]; atual.certo = t[1]; }
      const q = l.match(/Q[tl]d[.,:]?\s*([\dOo.]+)\s*de\s*([\dOo.]+)/i);
      if (q) { atual.feito = inteiro(q[1]); atual.total = inteiro(q[2]); }
      const p = l.match(/Pre[çc]o\s*R\s?\$\s?([\d.]+,\d{2})/i);
      if (p) atual.preco = num(p[1]);
      if (atual.ticker && atual.total && atual.preco) { itens.push(atual); atual = null; }
    });
    const vistos = new Set(); const saida = [];
    for (const o of itens) {
      const chave = [o.hora, o.ticker, o.total, o.preco, o.lado].join('|'); const repetida = vistos.has(chave); vistos.add(chave);
      const base = { ticker: o.ticker, lado: o.lado, preco: o.preco, marcar: !repetida, nota: [] };
      if (repetida) base.nota.push('aparece duas vezes no print');
      if (!o.certo) base.nota.push('confira o código');
      if (/cancel|rejeit|expir/.test(o.situacao)) continue;
      const feito = o.situacao === 'executada' ? (o.feito || o.total) : (o.feito || 0);
      if (feito > 0) saida.push(Object.assign({}, base, { tipo: 'operacao', qtd: feito, nota: base.nota.slice() }));
      if (o.situacao !== 'executada' && o.total - feito > 0) saida.push(Object.assign({}, base, { tipo: 'ordem', qtd: o.total - feito, nota: base.nota.slice() }));
    }
    return saida;
  }

  // Carteira Clear: aceita cartão expandido, recorte e tela de detalhes em colunas.
  const normaliza = s => String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/\u00a0/g,' ').replace(/[ \t]+/g,' ').trim();
  const MOEDA_POS = '(?:R\\s*\\$?\\s*|\\$\\s*)?([0-9][0-9.]*[,][0-9]{2})';
  const QTD_POS = '([0-9Oo][0-9Oo.]*(?:,0+)?)';
  function qtdPos(s) {
    const v = Number(String(s).replace(/[Oo]/g,'0').replace(/\./g,'').replace(',','.'));
    return Number.isSafeInteger(v) && v > 0 && v <= 1000000 ? v : null;
  }
  function posicoes(linhas, conhecidos) {
    const blocos = []; let bloco = null;
    for (const l of linhas) {
      const n = normaliza(l);
      // Reconhece códigos mesmo junto de logotipo ou preço. Menções repetidas ao mesmo ativo não reiniciam o bloco.
      const c = codigo(n, conhecidos);
      if (c && (!bloco || c[0] !== bloco.ticker)) {
        bloco = {ticker:c[0], certo:c[1], linhas:[]}; blocos.push(bloco);
      }
      if (bloco) bloco.linhas.push(n);
    }
    const saida = [];
    const campo = (txt, nome, valor) => {
      const m = txt.match(new RegExp('(?:^|\\n)\\s*'+nome+'\\s*:?\\s*(?:\\n\\s*)?'+valor+'(?=\\s|$)','im'));
      return m ? m[1] : null;
    };
    for (const b of blocos) {
      const txt = b.linhas.join('\n');
      let q = campo(txt,'Quantidade',QTD_POS);
      let p = campo(txt,'Preco\\s+medio',MOEDA_POS);
      // Detalhes: "Quantidade Preço médio Preço atual" seguido de uma linha com 3 valores.
      const col = txt.match(new RegExp('Quantidade\\s+Preco\\s+medio\\s+Preco\\s+atual\\s*\\n\\s*'+QTD_POS+'\\s+'+MOEDA_POS+'\\s+'+MOEDA_POS,'i'));
      if (col) { q = col[1]; p = col[2]; }
      // No cartão há também a quantidade no cabeçalho: "25 Qtd".
      const cab = txt.match(new RegExp('\\b'+QTD_POS+'\\s*Q(?:t|l)d\\b','i'));
      if (!q && cab) q = cab[1];
      const qtd = q === null ? null : qtdPos(q), preco = p === null ? null : num(p);
      if (!qtd || !preco || preco <= 0 || preco > 1000000) continue;
      const nota = b.certo ? [] : ['confira o código'];
      let marcar = b.certo;
      if (cab && qtdPos(cab[1]) !== qtd) { nota.push('quantidades divergentes no cartão; confira'); marcar = false; }
      const a = col ? col[3] : campo(txt,'Preco\\s+atual',MOEDA_POS);
      const total = campo(txt,'Posicao',MOEDA_POS);
      if (a && total && Math.abs(qtd*num(a)-num(total)) > Math.max(0.02,qtd*0.005+0.01)) {
        nota.push('quantidade × cotação não confere com a posição; revise'); marcar = false;
      }
      saida.push({tipo:'posicao',ticker:b.ticker,lado:'C',qtd,preco,marcar,nota});
    }
    return saida;
  }

  // Não confundir patrimônio, garantias ou limite operacional com dinheiro.
  function saldo(linhas) {
    const valorApos = re => {
      const i = linhas.findIndex(l => re.test(l)); if (i < 0) return null;
      const m = linhas[i].match(DINHEIRO);
      if (m) return num(m[1]);
      const proxima = linhas[i+1] || '';
      const v = proxima.match(/^\s*R\s?\$\s?(-?[\d.]+,\d{2})\s*$/i);
      return v ? num(v[1]) : null;
    };
    const campos = [
      ['patrimonio',/^Patrim[ôo]nio(?: total)?(?:\s*:|\s+R\s?\$|\s*$)/i],
      ['saldo_atual',/^Saldo (?:atual|em conta)(?:\s*:|\s+R\s?\$|\s*$)/i],
      ['garantia_livre',/^Garantia livre(?:\s*:|\s+R\s?\$|\s*$)/i],
      ['garantia_usada',/^Garantia (?:usada|utilizada)(?:\s*:|\s+R\s?\$|\s*$)/i],
      ['disponivel_negociar',/^Dispon[íi]vel para negociar(?:\s*:|\s+R\s?\$|\s*$)/i],
      ['proventos_receber',/^Proventos a receber(?:\s*:|\s+R\s?\$|\s*$)/i],
    ];
    const itens = [];
    for (const [campo,re] of campos) {
      const v = valorApos(re); if (v !== null) itens.push({tipo:'info_clear',campo,ticker:'',lado:'',qtd:0,preco:v,marcar:true,nota:['Informativo; não altera o saldo']});
    }
    const direto = valorApos(/^Saldo (?:projetado|final)(?:\s*:|\s+R\s?\$|\s*$)/i);
    const s = valorApos(/^Saldo(?:\s*:|\s+R\s?\$|\s*$)/i) ?? valorApos(/^Saldo (?:atual|em conta)(?:\s*:|\s+R\s?\$|\s*$)/i);
    const f = valorApos(/^Lan[çc]amentos futuros(?:\s*:|\s+R\s?\$|\s*$)/i);
    if (direto !== null || (s !== null && (f !== null || /^Saldo(?:\s*:|\s+R\s?\$|\s*$)/im.test(linhas.join('\n')) && !linhas.some(l=>/lan[çc]amentos futuros/i.test(l))))) {
      const preco = direto ?? Math.round((s+ (f ?? 0))*100)/100;
      itens.unshift({tipo:'saldo',ticker:'',lado:'',qtd:0,preco,marcar:true,nota:direto !== null ? ['Saldo projetado informado'] : f !== null ? ['Saldo + lançamentos futuros'] : ['Confira se é o saldo projetado']});
    }
    return itens;
  }

  // boleta ou comprovante de uma única negociação
  function boleta(linhas, conhecidos) {
    const tudo = linhas.join('\n');
    let t = null, linhaT = -1;
    for (let i = 0; i < linhas.length; i++) { t = codigo(linhas[i], conhecidos); if (t) { linhaT = i; break; } }
    if (!t) return [];
    const q = tudo.match(/(?:Quantidade(?: executada)?|Qtde?\.?(?: executada)?)\s*:?\s*([\dOo.]+)/i);
    const p = tudo.match(/Pre[çc]o(?: m[ée]dio)?(?: de execu[çc][ãa]o| executado| unit[áa]rio| limite)?\s*:?\s*R\s?\$\s?([\d.]+,\d{2})/i)
      || tudo.match(/Pre[çc]o[^\d\n]{0,25}([\d.]+,\d{2})/i);
    if (!q || !p) return [];
    const perto = linhas.slice(Math.max(0, linhaT - 4), linhaT + 3).join(' ') + ' ' + tudo;
    const lado = (perto.match(/\b(compra|venda)\b/i) || ['', 'compra'])[1].toLowerCase() === 'venda' ? 'V' : 'C';
    const aberta = /\b(agendada|aberta|pendente|enviada|em aberto)\b/i.test(tudo) && !/\bexecutad/i.test(tudo);
    const d = tudo.match(/\b([0-3]\d)\/([01]\d)\/(20\d\d)\b/);
    return [{ tipo: aberta ? 'ordem' : 'operacao', ticker: t[0], lado, qtd: inteiro(q[1]), preco: num(p[1]), data: d ? `${d[3]}-${d[2]}-${d[1]}` : '', marcar: true,
      nota: ['confira compra/venda' + (t[1] ? '' : ' e o código')] }];
  }

  // tela "Detalhes da ordem": uma ordem só, com a situação num selo e os campos "enviado"
  function detalhe(linhas, conhecidos) {
    const tudo = linhas.join('\n');
    let t = null; for (const l of linhas) { t = codigo(l, conhecidos); if (t) break; }
    const dinheiro = re => { const m = tudo.match(new RegExp(re + '[^\\d\\n]{0,8}([\\d.]+,\\d{2})', 'i')); return m ? num(m[1]) : null; };
    const quantos = re => { const m = tudo.match(new RegExp(re + '[^\\d\\n]{0,8}([\\d.]+)', 'i')); return m ? inteiro(m[1]) : null; };
    const enviado = dinheiro('Pre[çc]o enviado'), estimado = dinheiro('Valor estimado');
    let total = quantos('Quantidade enviada');
    if (!total && enviado && estimado) { const q = Math.round(estimado / enviado); if (q > 0 && Math.abs(q * enviado - estimado) < 0.011) total = q; }
    if (!t || !total || !enviado) return { itens: [] };
    const situacao = (tudo.match(SITUACAO) || ['', ''])[1].toLowerCase();
    const lado = (tudo.match(/Opera[çc][ãa]o\s+(Compra|Venda)/i) || tudo.match(/\b(Compra|Venda)\b/) || ['', ''])[1].toLowerCase();
    let feito = quantos('Quantidade executada') || 0;
    if (/^executada/.test(situacao) && !feito) feito = total;
    const real = dinheiro('Pre[çc]o (?:m[ée]dio|executado|de execu[çc][ãa]o)');
    const MESES = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    const d = tudo.match(/\b(\d{1,2}) de ([a-zç]{3})[a-zç]* de (20\d\d)/i), mes = d ? MESES.indexOf(d[2].toLowerCase()) + 1 : 0;
    const data = mes ? `${d[3]}-${String(mes).padStart(2, '0')}-${d[1].padStart(2, '0')}` : '';
    const nota = [];
    if (!t[1]) nota.push('confira o código');
    if (!lado) nota.push('confira compra/venda');
    if (!situacao) nota.push('confira se está aberta ou executada');
    if (estimado && Math.abs(total * enviado - estimado) >= 0.011) nota.push('confira quantidade e preço');
    const item = (tipo, qtd, preco, extra) => ({ tipo, ticker: t[0], lado: lado === 'venda' ? 'V' : 'C', qtd, preco, data, marcar: true, nota: nota.concat(extra || []) });
    const itens = [];
    if (feito > 0) itens.push(item('operacao', feito, real || enviado, real ? [] : ['confira o preço em que saiu']));
    const encerrada = /cancel|rejeit|expir/.test(situacao);
    if (!encerrada && !/^executada/.test(situacao) && total - feito > 0) itens.push(item('ordem', total - feito, enviado));
    return { itens, aviso: !itens.length && encerrada ? `essa ordem está ${situacao}: não há o que registrar` : '' };
  }

  function entende(texto, lista, ladoDe, modo = 'auto') {
    const conhecidos = new Set(lista || []);
    const linhas = String(texto).split('\n').map(l => l.trim());
    const tudo = linhas.join('\n');
    if (modo !== 'posicoes' && /Pre[çc]o enviado|Quantidade enviada/i.test(tudo)) { const x = detalhe(linhas, conhecidos); if (x.itens.length || x.aviso) return { formato: 'detalhe da ordem', itens: x.itens, aviso: x.aviso }; }
    if (modo !== 'posicoes' && /Q[tl]d[.,:]?\s*[\dOo]+\s*de\s*[\dOo]+/i.test(tudo) && SITUACAO.test(tudo)) return { formato: 'ordens', itens: ordens(linhas, conhecidos, ladoDe) };
    const textoPos = normaliza(tudo);
    if (modo === 'posicoes' || (/Preco\s+medio/i.test(textoPos) && /Preco\s+atual|Posicao|Resultado|Voce aplicou/i.test(textoPos))) {
      const itens = posicoes(linhas, conhecidos);
      return {formato:'posições',itens,aviso:itens.length?'':'posição detectada, mas quantidade ou preço médio não foram lidos com segurança'};
    }
    const b = boleta(linhas, conhecidos); if (b.length) return { formato: 'boleta', itens: b };
    const s = saldo(linhas); if (s.length) return { formato: 'saldo', itens: s };
    return { formato: '', itens: [] };
  }

  const api = { entende };
  if (typeof module !== 'undefined' && module.exports) module.exports = api; else raiz.LerPrint = api;
})(typeof self !== 'undefined' ? self : this);
