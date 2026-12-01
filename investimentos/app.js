'use strict';
(function () {
  const $ = s => document.querySelector(s);
  const el = (tag, attrs, ...filhos) => { const n = document.createElement(tag); for (const [k, v] of Object.entries(attrs || {})) { if (k in n && k !== 'list') n[k] = v; else n.setAttribute(k, v); } n.append(...filhos); return n; };

  // ---------- login ----------
  const conta = async corpo => {
    const r = await fetch('/api/conta.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corpo) });
    return r.json();
  };
  const entrar = $('#entrar');
  if (entrar) entrar.addEventListener('submit', async ev => {
    ev.preventDefault(); const erro = $('#erro'), botao = entrar.querySelector('button'); erro.textContent = ''; botao.disabled = true;
    try {
      const j = await conta({ acao: 'entrar', contato: entrar.contato.value.trim(), senha: entrar.senha.value });
      if (j.ok && j.logado) { location.reload(); return; }
      erro.textContent = j.mensagem || 'Não foi possível entrar.';
    } catch (_) { erro.textContent = 'Sem resposta do servidor. Tente de novo.'; }
    botao.disabled = false;
  });
  const sair = $('#sair-op');
  if (sair) sair.addEventListener('click', async () => { try { await conta({ acao: 'sair' }); } finally { location.href = './'; } });

  // Atualiza apenas o resumo, preservando o restante da página e os dados da carteira.
  const inicioRadar = $('#inicio-radar');
  if (inicioRadar) {
    let atualizando = false;
    setInterval(async () => {
      if (document.hidden || atualizando) return;
      atualizando = true;
      try {
        const r = await fetch('./?inicio_radar=1', { credentials: 'same-origin', cache: 'no-store' });
        if (!r.ok) throw Error('resposta indisponível');
        const j = await r.json();
        if (typeof j.html === 'string') inicioRadar.innerHTML = j.html;
      } catch (_) {
        let aviso = inicioRadar.querySelector('[data-falha-atualizacao]');
        if (!aviso) { aviso = document.createElement('p'); aviso.className = 'aviso'; aviso.dataset.falhaAtualizacao = '1'; inicioRadar.prepend(aviso); }
        aviso.textContent = 'Não foi possível atualizar agora. Confira o horário das cotações.';
      } finally { atualizando = false; }
    }, 180000);
  }

  // ---------- notificações ----------
  const botao = $('#ativar');
  if (botao) botao.addEventListener('click', async () => {
    const est = $('#estado');
    try {
      if (!('serviceWorker' in navigator) || !('PushManager' in window)) throw Error('Este navegador não aceita notificações. No iPhone, use o app na tela inicial.');
      if (await Notification.requestPermission() !== 'granted') throw Error('Permissão negada. Libere as notificações nas configurações do navegador.');
      const reg = await navigator.serviceWorker.register('./sw.js', { scope: './' }); await navigator.serviceWorker.ready;
      const chave = Uint8Array.from(atob(botao.dataset.chave.replace(/-/g, '+').replace(/_/g, '/')), c => c.charCodeAt(0));
      let s = await reg.pushManager.getSubscription(); if (s) await s.unsubscribe();
      s = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: chave });
      const r = await fetch('./', { method: 'POST', body: new URLSearchParams({ acao: 'sub', csrf: botao.dataset.csrf, endpoint: s.endpoint }) });
      if (!r.ok) throw Error('O servidor recusou o registro.');
      est.textContent = 'Ativado neste aparelho. Toque em “Enviar teste”.';
    } catch (x) { est.textContent = x.message; }
  });

  // ---------- gráficos: leitura ponto a ponto ----------
  document.addEventListener('pointermove', ev => {
    const svg = ev.target.closest && ev.target.closest('.grafico .plano'); if (!svg) return;
    const fig = svg.closest('figure'), pts = JSON.parse(fig.dataset.pontos), r = svg.getBoundingClientRect(), x = (ev.clientX - r.left) / r.width * 600;
    const p = pts.reduce((a, b) => Math.abs(b[0] - x) < Math.abs(a[0] - x) ? b : a);
    const mira = svg.querySelector('.mira'); mira.setAttribute('x1', p[0]); mira.setAttribute('x2', p[0]); fig.querySelector('.dica').textContent = p[2];
  });

  // ---------- oportunidades desatualizadas: pede o cálculo e acompanha ----------
  const calc = $('#calculo');
  if (calc) {
    const fase = $('#calculo-fase'), repetir = calc.querySelector('button'), titulo = calc.querySelector('b'); let paradas = 0;
    const falhou = erro => { titulo.textContent = 'Não consegui atualizar as oportunidades'; fase.textContent = erro || 'O cálculo parou antes de terminar.'; repetir.hidden = false; };
    const olhar = async () => {
      try {
        const r = await fetch('./?estado=1', { cache: 'no-store', credentials: 'same-origin' }), j = await r.json();
        if (j.pronto) { location.reload(); return; }
        if (j.rodando) { paradas = 0; if (j.fase) fase.textContent = j.fase; }
        else if (j.erro || ++paradas > 3) { falhou(j.erro); return; }
      } catch (_) { if (++paradas > 6) { falhou('Sem resposta do servidor.'); return; } }
      setTimeout(olhar, 4000);
    };
    const comecar = () => {
      paradas = 0; repetir.hidden = true; titulo.textContent = 'Atualizando as oportunidades'; fase.textContent = 'Começando';
      fetch('./', { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ acao: 'atualizar', csrf: calc.dataset.csrf }) }).catch(() => {});
      setTimeout(olhar, 2500);
    };
    repetir.addEventListener('click', comecar);
    if (calc.dataset.auto === '1') comecar(); else olhar();
  }

  // ---------- logo que não veio: ficam as iniciais da ação ----------
  const semLogo = img => { const s = el('span', { className: img.className.replace('logo', img.dataset.tom || '') }, img.dataset.ini || ''); s.setAttribute('aria-hidden', 'true'); img.replaceWith(s); };
  document.addEventListener('error', ev => { if (ev.target.matches && ev.target.matches('img.avatar.logo')) semLogo(ev.target); }, true);
  const revisarLogos = raiz => { for (const img of raiz.querySelectorAll('img.avatar.logo')) if (img.complete && !img.naturalWidth && img.loading !== 'lazy') semLogo(img); };
  revisarLogos(document);

  // ---------- empresas: procura por nome, código ou setor ----------
  const semAcento = t => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  const filtrar = () => {
    const campo = $('#procura'), cat = $('#catalogo'); if (!campo || !cat) return;
    const q = semAcento(campo.value.trim()); let achou = 0; const vistos = new Set();
    cat.hidden = !q; $('#visao').hidden = !!q; $('#filtros').hidden = !!q;
    for (const grupo of cat.querySelectorAll('[data-grupo]')) {
      let n = 0;
      for (const li of grupo.querySelectorAll('li[data-busca]')) {
        const href = li.querySelector('a').getAttribute('href');
        const bate = !q || semAcento(li.dataset.busca).includes(q), vale = bate && !(q && vistos.has(href));
        li.hidden = !vale; if (vale) { n++; if (q) vistos.add(href); }
      }
      grupo.hidden = !n; achou += n;
    }
    const codigo = /^[a-z][a-z0-9]{3}\d{1,2}f?$/.test(q) ? q.toUpperCase().replace(/F$/, '') : '', abrir = $('#abrir-codigo');
    $('#nada').hidden = !q || achou > 0 || !!codigo; abrir.hidden = !(codigo && !achou);
    if (!abrir.hidden) { const a = abrir.querySelector('a'); a.textContent = 'Abrir ' + codigo; a.href = './?aba=empresa&t=' + codigo; }
  };
  document.addEventListener('input', ev => { if (ev.target.id === 'procura') filtrar(); });
  document.addEventListener('keydown', ev => {
    if (ev.key !== 'Enter' || ev.target.id !== 'procura') return; ev.preventDefault();
    const a = document.querySelector('#abrir-codigo:not([hidden]) a, #catalogo:not([hidden]) [data-grupo]:not([hidden]) li:not([hidden]) a'); if (a) location.href = a.getAttribute('href');
  });
  filtrar();

  // ---------- empresas no computador: filtros, setor, procura e ordenação ----------
  const tab = $('#tabela-empresas');
  if (tab) {
    const corpo = tab.querySelector('tbody'), linhas = [...corpo.rows], setor = $('#setor-pc'), busca = $('#procura-pc'), botoes = [...tab.querySelectorAll('[data-filtro]')];
    let filtro = tab.dataset.inicial || 'todas';
    const mostrar = () => {
      const q = semAcento(busca.value.trim()); let n = 0;
      for (const tr of linhas) {
        const dia = tr.dataset.dia === '' ? null : Number(tr.dataset.dia);
        const vale = (!q || semAcento(tr.dataset.busca).includes(q)) && (!setor.value || tr.dataset.setor === setor.value)
          && (filtro === 'todas' || (filtro === 'suas' && 'minha' in tr.dataset) || (filtro === 'quedas' && dia < 0) || (filtro === 'altas' && dia > 0));
        tr.hidden = !vale; if (vale) n++;
      }
      for (const b of botoes) b.setAttribute('aria-pressed', String(b.dataset.filtro === filtro));
      $('#nada-pc').hidden = n > 0;
    };
    const ordenar = (th, sentido) => {
      const i = th.cellIndex, num = th.dataset.ordem === 'num';
      const valor = tr => tr.cells[i].dataset.v;
      linhas.sort((a, b) => {
        const x = valor(a), y = valor(b);
        if (x === '' || y === '') return x === y ? 0 : x === '' ? 1 : -1;   // sem dado fica no fim
        return sentido * (num ? Number(x) - Number(y) : x.localeCompare(y, 'pt-BR'));
      });
      corpo.append(...linhas);
      for (const h of tab.querySelectorAll('th')) h.removeAttribute('aria-sort');
      th.setAttribute('aria-sort', sentido > 0 ? 'ascending' : 'descending');
    };
    for (const b of botoes) b.addEventListener('click', () => { filtro = b.dataset.filtro; mostrar(); });
    for (const th of tab.querySelectorAll('th[data-ordem]')) th.querySelector('button').addEventListener('click', () => {
      const atual = th.getAttribute('aria-sort'); ordenar(th, atual === 'ascending' ? -1 : atual === 'descending' ? 1 : th.dataset.ordem === 'num' ? -1 : 1);
    });
    if (filtro === 'altas') ordenar(tab.querySelectorAll('th')[3], -1);
    setor.addEventListener('change', mostrar); busca.addEventListener('input', mostrar);
    busca.addEventListener('keydown', ev => {
      if (ev.key !== 'Enter') return; ev.preventDefault();
      const q = busca.value.trim().toUpperCase().replace(/F$/, ''), tr = linhas.find(l => !l.hidden);
      if (/^[A-Z][A-Z0-9]{3}\d{1,2}$/.test(q)) location.href = './?aba=empresa&t=' + q; else if (tr) location.href = tr.querySelector('a').getAttribute('href');
    });
    mostrar();
  }

  // ---------- quem chega por um atalho vê a seção aberta ----------
  const alvo = location.hash.length > 1 && document.getElementById(location.hash.slice(1));
  if (alvo && alvo.tagName === 'DETAILS') { alvo.open = true; alvo.scrollIntoView({ block: 'center' }); }

  // ---------- período escolhido em cada gráfico fica lembrado neste aparelho ----------
  const guardado = () => { try { return JSON.parse(localStorage.getItem('periodos')) || {}; } catch (_) { return {}; } };
  const aplicarPeriodos = raiz => { for (const [nome, valor] of Object.entries(guardado())) { const r = raiz.querySelector(`input[type=radio][name="${CSS.escape(nome)}"][value="${CSS.escape(valor)}"]`); if (r) r.checked = true; } };
  document.addEventListener('change', ev => {
    const r = ev.target; if (!r.matches || !r.matches('.periodos>input')) return;
    try { localStorage.setItem('periodos', JSON.stringify(Object.assign(guardado(), { [r.name]: r.value }))); } catch (_) { /* sem armazenamento: vale só nesta visita */ }
  });
  aplicarPeriodos(document);

  // ---------- carteira se atualiza sozinha durante o pregão ----------
  if (['inicio', 'carteira', 'empresa'].includes(document.body.dataset.aba)) {
    let ultima = Date.now();
    const atualizar = async () => {
      const d = new Date(), hora = Number(new Intl.DateTimeFormat('pt-BR', { hour: 'numeric', hour12: false, timeZone: 'America/Sao_Paulo' }).format(d).replace(/\D/g, ''));
      if (document.hidden || d.getDay() % 6 === 0 || hora < 10 || hora > 18 || Date.now() - ultima < 55000) return;
      // só espera quando há alguém digitando; o que estava aberto e o período escolhido são mantidos
      const vivo = $('#vivo'), foco = document.activeElement; if (!vivo || foco && vivo.contains(foco) && foco.matches('input:not([type=radio]),select,textarea')) return;
      // quem está registrando uma execução não é interrompido
      const aberto = s => { try { return !!vivo.querySelector(s); } catch (_) { return false; } };
      if (aberto('details.executou[open]') || aberto('.janela:popover-open')) return;
      ultima = Date.now();
      try {
        const r = await fetch(location.href, { cache: 'no-store', credentials: 'same-origin' }); if (!r.ok) return;
        const novo = new DOMParser().parseFromString(await r.text(), 'text/html').querySelector('#vivo'); if (!novo) return;
        const metas = n => n.querySelectorAll('.ref-ordem, .ref-ordem details'), antigas = metas(vivo), novas = metas(novo);
        if (antigas.length === novas.length) antigas.forEach((d, i) => { novas[i].open = d.open; });
        for (const det of vivo.querySelectorAll('details[id]')) { const n = novo.querySelector('#' + CSS.escape(det.id)); if (n) n.open = det.open; }
        aplicarPeriodos(novo);
        for (const m of vivo.querySelectorAll('.periodos>input:checked')) { const n = novo.querySelector('#' + CSS.escape(m.id)); if (n) n.checked = true; }
        const y = window.scrollY; vivo.replaceWith(document.adoptNode(novo)); window.scrollTo(0, y); revisarLogos(document);
      } catch (_) { /* tenta de novo no próximo ciclo */ }
    };
    setInterval(atualizar, 60000); document.addEventListener('visibilitychange', atualizar);
  }

  // ---------- envio de print ----------
  const area = $('#print'); if (!area) return;
  const nomes = JSON.parse(area.dataset.nomes || '{}'), conhecidos = JSON.parse(area.dataset.conhecidos), jaOrdens = JSON.parse(area.dataset.ordens), jaPos = JSON.parse(area.dataset.posicoes), feitas = JSON.parse(area.dataset.feitas);
  const andamento = $('#andamento'), form = $('#conferir'), lidos = $('#lidos'), mexe = $('#mexe'), soltar = $('#soltar');
  const itens = []; let motor = null, fila = Promise.resolve(), contador = 0, rotulo = '';

  const motorOcr = () => motor || (motor = Tesseract.createWorker('por', 1, {
    workerPath: new URL('ocr/worker.min.js', location.href).href, corePath: new URL('ocr', location.href).href, langPath: new URL('ocr', location.href).href,
    gzip: true, workerBlobURL: false,
    logger: m => { if (m.status === 'recognizing text') andamento.textContent = `Lendo ${rotulo}… ${Math.round(m.progress * 100)}%`; },
  }).catch(e => { motor = null; throw e; }));

  async function tela(arquivo) {
    const img = await createImageBitmap(arquivo);
    const k = img.width < 900 ? Math.min(2, 1200 / img.width) : 1;
    const c = document.createElement('canvas'); c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
    c.getContext('2d', { willReadFrequently: true }).drawImage(img, 0, 0, c.width, c.height); img.close(); return c;
  }
  // a letra C/V fica num selo colorido à direita da linha de situação: verde é compra, vermelho é venda
  function ladoPelaCor(c, caixa) {
    const x = Math.floor(c.width * 0.8), y = Math.max(0, caixa.y0 - 6), w = c.width - x, h = Math.min(c.height - y, caixa.y1 - caixa.y0 + 12);
    if (w < 1 || h < 1) return null;
    const d = c.getContext('2d').getImageData(x, y, w, h).data; let verde = 0, vermelho = 0;
    for (let i = 0; i < d.length; i += 4) {
      const [r, g, b] = [d[i], d[i + 1], d[i + 2]];
      if (g - r > 12 && g - b > 4) verde++; else if (r - g > 14 && r - b > 4) vermelho++;
    }
    const min = w * h * 0.015; return verde > min && verde > vermelho * 2 ? 'C' : vermelho > min && vermelho > verde * 2 ? 'V' : null;
  }

  async function ler(arquivo, n, total) {
    rotulo = total > 1 ? `imagem ${n} de ${total}` : 'a imagem';
    andamento.textContent = `Preparando a leitura de ${rotulo}…`;
    const [w, c] = await Promise.all([motorOcr(), tela(arquivo)]);
    const { data } = await w.recognize(c);
    const linhas = (data.lines || []).filter(l => l.text.trim());
    const texto = linhas.length ? linhas.map(l => l.text.replace(/\n/g, ' ').trim()).join('\n') : data.text;
    return LerPrint.entende(texto, conhecidos, i => linhas[i] ? ladoPelaCor(c, linhas[i].bbox) : null);
  }

  const chaveOrdem = it => [it.lado, it.ticker, Number(it.qtd), Number(it.preco).toFixed(2)].join('|');
  // desmarca o que o painel já tem e o que já veio numa imagem anterior (capturas que se sobrepõem)
  function marcaRepetidos(novos) {
    const restantes = jaOrdens.slice(), anteriores = new Set(itens.map(i => i.tipo + '|' + chaveOrdem(i)));
    for (const it of itens) if (it.tipo === 'ordem') { const i = restantes.indexOf(chaveOrdem(it)); if (i >= 0) restantes.splice(i, 1); }
    for (const it of novos) {
      let motivo = '';
      const i = it.tipo === 'ordem' ? restantes.indexOf(chaveOrdem(it)) : -1;
      if (i >= 0) { restantes.splice(i, 1); motivo = 'já está no painel'; }
      else if (it.tipo === 'ordem' && feitas.includes(chaveOrdem(it))) motivo = 'o painel já lançou esta como executada: confira na Carteira';
      else if (it.tipo === 'posicao' && jaPos[it.ticker] === it.qtd) motivo = 'já está no painel';
      else if (anteriores.has(it.tipo + '|' + chaveOrdem(it))) motivo = 'também aparece em outra imagem';
      if (motivo) { it.marcar = false; if (!it.nota.includes(motivo)) it.nota.push(motivo); }
    }
  }

  const brl = v => Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  function seletor(opcoes, valor) { const s = el('select', {}); for (const [v, t] of opcoes) s.append(el('option', { value: v }, t)); s.value = valor; return s; }
  function cartaoItem(it) {
    const n = it.tipo === 'saldo' ? 0 : ++contador, caixa = el('input', { type: 'checkbox', checked: it.marcar });
    const cab = el('label', { className: 'cab' }, caixa, el('span', {}, it.tipo === 'saldo' ? 'Saldo na corretora' : `${n}. ${nomes[it.ticker] && nomes[it.ticker] !== it.ticker ? nomes[it.ticker] + ' (' + it.ticker + ')' : it.ticker}`));
    const grade = el('div', { className: 'grade' + (it.tipo === 'saldo' ? ' so' : '') }), no = el('div', { className: 'item' + (it.marcar ? '' : ' fora') }, cab, grade);
    const campo = (nome, controle) => grade.append(el('label', {}, nome, controle));
    const c = {};
    if (it.tipo !== 'saldo') {
      campo('O que é', c.tipo = seletor([['ordem', 'Ordem aberta'], ['operacao', 'Executado'], ['posicao', 'Já tenho']], it.tipo));
      campo('Lado', c.lado = seletor([['C', 'Compra'], ['V', 'Venda']], it.lado || 'C'));
      campo('Ação', c.ticker = el('input', { value: it.ticker, maxLength: 7, autocapitalize: 'characters' }));
      campo('Quantidade', c.qtd = el('input', { value: it.qtd, inputMode: 'numeric' }));
    }
    campo(it.tipo === 'saldo' ? 'Valor (R$)' : 'Preço (R$)', c.preco = el('input', { value: brl(it.preco), inputMode: 'decimal' }));
    if (it.nota.length) no.append(el('p', { className: 'obs' }, it.nota.join('; ')));
    caixa.addEventListener('change', () => no.classList.toggle('fora', !caixa.checked));
    it.valores = () => !caixa.checked ? null : it.tipo === 'saldo' && !c.tipo ? { tipo: 'saldo', preco: c.preco.value }
      : { tipo: c.tipo.value, lado: c.lado.value, ticker: c.ticker.value.trim().toUpperCase(), qtd: c.qtd.value.replace(/\D/g, ''), preco: c.preco.value, data: it.data || '' };
    return no;
  }

  function receber(arquivos) {
    const lista = [...arquivos].filter(a => a.type.startsWith('image/')); if (!lista.length) return;
    if (!window.Tesseract || !window.LerPrint) { andamento.textContent = 'O leitor não carregou. Atualize a página.'; return; }
    fila = fila.then(async () => {
      let achados = 0; const vazios = [], avisos = []; contador = itens.filter(i => i.tipo !== 'saldo').length;
      for (let i = 0; i < lista.length; i++) {
        try {
          const r = await ler(lista[i], i + 1, lista.length);
          if (!r.itens.length) { if (r.aviso) avisos.push(`Imagem ${i + 1}: ${r.aviso}.`); else vazios.push(i + 1); continue; }
          marcaRepetidos(r.itens);
          for (const it of r.itens) { itens.push(it); lidos.append(cartaoItem(it)); achados++; }
        } catch (e) { console.error(e); vazios.push(i + 1); }
      }
      if (itens.length) {
        form.hidden = false;
        // com o saldo vindo de um print, as compras não devem ser descontadas outra vez
        const temSaldo = itens.some(i => i.tipo === 'saldo'), temNegocio = itens.some(i => i.tipo === 'operacao');
        mexe.checked = temNegocio && !temSaldo; mexe.closest('label').hidden = !temNegocio;
      }
      andamento.textContent = (achados ? `${achados} ${achados === 1 ? 'item lido' : 'itens lidos'}. Confira antes de confirmar.` : '')
        + (avisos.length ? ' ' + avisos.join(' ') : '')
        + (vazios.length ? ` Não reconheci nada na imagem ${vazios.join(', ')}: envie a tela inteira, sem cortes, ou preencha à mão.` : '');
    });
  }

  $('#arquivos').addEventListener('change', ev => { receber(ev.target.files); ev.target.value = ''; });
  document.addEventListener('paste', ev => { if (ev.clipboardData && ev.clipboardData.files.length) { ev.preventDefault(); receber(ev.clipboardData.files); } });
  for (const t of ['dragenter', 'dragover']) soltar.addEventListener(t, ev => { ev.preventDefault(); soltar.classList.add('sobre'); });
  for (const t of ['dragleave', 'drop']) soltar.addEventListener(t, ev => { ev.preventDefault(); soltar.classList.remove('sobre'); });
  soltar.addEventListener('drop', ev => receber(ev.dataTransfer.files));
  form.addEventListener('submit', ev => {
    const escolhidos = itens.map(i => i.valores()).filter(Boolean);
    if (!escolhidos.length) { ev.preventDefault(); andamento.textContent = 'Marque ao menos um item.'; return; }
    $('#itens').value = JSON.stringify(escolhidos);
  });
})();
