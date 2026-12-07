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

  function posicoes(linhas, conhecidos) {
    const saida = []; let t = null, qtd = null;
    for (const l of linhas) {
      const c = codigo(l, conhecidos); if (c) { t = c; qtd = null; }
      const q = l.match(/^\s*Quantidade\s+([\dOo.]+)\s*$/i); if (q) qtd = inteiro(q[1]);
      const p = l.match(/Pre[çc]o\s+m[ée]dio\s+R\s?\$\s?([\d.]+,\d{2})/i);
      if (p && t) {
        if (qtd === null) { const x = l.match(/(\d+)\s*Qtd/i); qtd = x ? inteiro(x[1]) : null; }
        if (qtd > 0) saida.push({ tipo: 'posicao', ticker: t[0], lado: 'C', qtd, preco: num(p[1]), marcar: true, nota: t[1] ? [] : ['confira o código'] });
        t = null; qtd = null;
      }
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

  function entende(texto, lista, ladoDe) {
    const conhecidos = new Set(lista || []);
    const linhas = String(texto).split('\n').map(l => l.trim());
    const tudo = linhas.join('\n');
    if (/Pre[çc]o enviado|Quantidade enviada/i.test(tudo)) { const x = detalhe(linhas, conhecidos); if (x.itens.length || x.aviso) return { formato: 'detalhe da ordem', itens: x.itens, aviso: x.aviso }; }
    if (/Q[tl]d[.,:]?\s*[\dOo]+\s*de\s*[\dOo]+/i.test(tudo) && SITUACAO.test(tudo)) return { formato: 'ordens', itens: ordens(linhas, conhecidos, ladoDe) };
    if (/Pre[çc]o\s+m[ée]dio\s+R/i.test(tudo) && /Pre[çc]o atual|Posi[çc][ãa]o|Resultado/i.test(tudo)) return { formato: 'posições', itens: posicoes(linhas, conhecidos) };
    const b = boleta(linhas, conhecidos); if (b.length) return { formato: 'boleta', itens: b };
    const s = saldo(linhas); if (s.length) return { formato: 'saldo', itens: s };
    return { formato: '', itens: [] };
  }

  const api = { entende };
  if (typeof module !== 'undefined' && module.exports) module.exports = api; else raiz.LerPrint = api;
})(typeof self !== 'undefined' ? self : this);
