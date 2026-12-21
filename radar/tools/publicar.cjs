// Publica uma edição do Radar: valida radar/_edicao.php, marca NOVO/ATUALIZADA em relação à edição
// anterior do arquivo e guarda uma cópia em radar/arquivo/AAAA-MM-DD-HHh.php.
// Uso (na raiz do repo): node radar/tools/publicar.cjs 2026-11-05 11h
const fs = require('fs'), path = require('path'), vm = require('vm'), crypto = require('crypto');
const raiz = path.join(__dirname, '..');
const arq = path.join(raiz, 'arquivo');
const fonte = path.join(raiz, '_edicao.php');
const [data, hh] = process.argv.slice(2);
const motivoArg = (process.argv.find(a => a.startsWith('--motivo=')) || '').slice(9);
// --publicar-mesmo-assim: último recurso para a edição sair NO HORÁRIO. Os erros viram avisos
// (gravados em arquivo/_avisos.log) e a publicação segue; o prazo da edição vale mais que o piso editorial.
// DECISÃO DO DONO (13/11): a publicação NUNCA pode falhar por regra editorial. Por padrão, qualquer regra de qualidade/volume
// vira PENDÊNCIA: a edição é publicada e as pendências são listadas ao final (e em _avisos.log) para a passada 2 corrigir e
// republicar. Só erros de integridade (dieFatal) barram. Para voltar ao modo rígido (testes), use --estrito.
const MESMO = !process.argv.includes('--estrito');
const PENDENCIAS = [];
// erros de integridade (estrutura, referências, sintaxe) NUNCA podem ser dispensados, nem por --publicar-mesmo-assim
const dieFatal = (m) => { console.error('ERRO FATAL (integridade; não dispensável): ' + m); process.exit(1); };
const die = (m) => {
  if (MESMO) {
    PENDENCIAS.push(String(m).split('\n')[0].slice(0, 220));
    console.error('PENDÊNCIA (publicada mesmo assim; corrija na passada 2 e republique): ' + m);
    try { require('fs').appendFileSync(require('path').join(__dirname, '..', 'arquivo', '_avisos.log'), new Date().toISOString() + ' ' + data + ' ' + hh + ' publicada com avisos: ' + String(m).replace(/\s+/g, ' ').slice(0, 600) + '\n'); } catch (e) {}
    return;
  }
  console.error('ERRO: ' + m); process.exit(1);
};
if (!/^\d{4}-\d{2}-\d{2}$/.test(data || '') || !/^(0[0-9]|1[0-9]|2[0-3])h$/.test(hh || '')) dieFatal('uso: node radar/tools/publicar.cjs AAAA-MM-DD HHh');
const nome = data + '-' + hh;
const dia = new Date(data + 'T12:00:00Z');
if (!Number.isFinite(dia.getTime()) || dia.toISOString().slice(0, 10) !== data) dieFatal('data de publicação inválida: ' + data);
process.on('exit', (c) => { if (c === 0 && PENDENCIAS.length) console.log('\n=== ARQUIVOS GERADOS COM ' + PENDENCIAS.length + ' PENDÊNCIA(S). PASSADA 2 OBRIGATÓRIA: pesquise, escreva e rode publicar.cjs de novo na mesma edição até zerar: ===\n - ' + PENDENCIAS.join('\n - ')); });
// Aviso (nunca bloqueia): a página A nova Esplanada precisa ser conferida a cada edição até o último ministro ser anunciado.
process.on('exit', (c) => { try { if (c !== 0) return; const ed = require('fs').readFileSync(require('path').join(__dirname, '..', '..', 'esplanada', '_dados.json'), 'utf8'); const j = JSON.parse(ed); const hoje = new Date(Date.now() - 3 * 3600e3).toISOString().slice(0, 10).split('-').reverse().join('/') + '/' + new Date(Date.now() - 3 * 3600e3).getUTCFullYear(); const dd = new Date(Date.now() - 3 * 3600e3); const hojeBR = String(dd.getUTCDate()).padStart(2, '0') + '/' + String(dd.getUTCMonth() + 1).padStart(2, '0') + '/' + dd.getUTCFullYear(); if (j.atualizado !== hojeBR) console.log('\n=== ATENÇÃO: A NOVA ESPLANADA está com data ' + j.atualizado + ' (hoje é ' + hojeBR + '). Confira os ministérios nas notícias desta edição e atualize esplanada/_dados.json (seção "Página A nova Esplanada" do INSTRUCOES.md) antes de encerrar. ==='); } catch (e) {} });

function carregar(txt) {
  const corpo = txt.replace(/^<\?php.*?\?>\s*/s, '');
  return vm.runInNewContext(corpo + '\n;({S:S,ED:ED,ORDER:ORDER,HOME_LEAD:HOME_LEAD,HOME_ROW:HOME_ROW,GIRO:GIRO,COLUNAS:COLUNAS,TRENDS:TRENDS,EDICAO:EDICAO,AMANHA:(typeof AMANHA==="undefined"?[]:AMANHA)})', {});
}
const txt = fs.readFileSync(fonte, 'utf8');
if (!/^<\?php if \(!defined\('RADAR_OK'\)\)/.test(txt)) dieFatal('primeira linha do _edicao.php foi alterada');
const fimDosDados = '/* ===== FIM DOS DADOS ===== */';
if (!txt.includes(fimDosDados)) dieFatal('marcador FIM DOS DADOS ausente');
let d; try { d = carregar(txt); } catch (e) { dieFatal("sintaxe: " + e.message + " " + String(e.stack).split("\n").slice(0,4).join(" | ")); }

const dataLonga = new Intl.DateTimeFormat('pt-BR', {
  timeZone: 'UTC', day: '2-digit', month: 'long', year: 'numeric',
}).format(dia);
const dataDaEdicao = String(d.EDICAO?.data || '').split(',').pop().trim().toLowerCase().replace(/^(\d) de /, '0$1 de ');
if (dataDaEdicao !== dataLonga) dieFatal('EDICAO.data (' + d.EDICAO?.data + ') difere de ' + data);

const lista = fs.existsSync(arq) ? fs.readdirSync(arq).filter(f => /^\d{4}-\d{2}-\d{2}-\d{2}h\.php$/.test(f)).map(f => f.slice(0, -4)).sort() : [];
if (lista.at(-1) > nome) dieFatal('já existe uma edição mais recente (' + lista.at(-1) + '). Gerar ' + nome + ' substituiria a edição atual.');

// validação
const regs = ['rj', 'sp', 'mg', 'ne', 'sul', 'norte', 'co'], erros = [], errosEd = [];
if (d.EDICAO.hora !== hh) erros.push('EDICAO.hora (' + d.EDICAO.hora + ') difere de ' + hh);
Object.keys(d.ORDER).forEach(k => d.ORDER[k].forEach(i => { if (!d.S[i]) erros.push('ORDER.' + k + ': id inexistente ' + i); else if (d.S[i].ed !== k) erros.push(i + ': ed ≠ ' + k); }));
Object.keys(d.S).forEach(i => { const s = d.S[i];
  if (!d.S[i].velha && !Object.values(d.ORDER).some(l => l.includes(i))) erros.push('matéria fora do ORDER: ' + i);
  if (s.reg && !regs.includes(s.reg)) erros.push(i + ': reg inválido');
  ['t', 'sub', 'resumo', 'hora'].forEach(c => { if (!s[c]) erros.push(i + ': falta ' + c); });
  if (!Array.isArray(s.fundo) || !Array.isArray(s.fontes) || !s.fontes.length) erros.push(i + ': fundo/fontes'); });
[d.HOME_LEAD].concat(d.HOME_ROW).forEach(i => { if (!d.S[i]) erros.push('home: ' + i); });
d.GIRO.forEach(g => { if (g[5] && !d.S[g[5]]) erros.push('GIRO relacionado: ' + g[5]); });
d.COLUNAS.forEach(g => { if (g[5] && !d.S[g[5]]) erros.push('COLUNAS relacionado: ' + g[5]); });
d.TRENDS.forEach(g => { if (g[3] && !d.S[g[3]]) erros.push('TRENDS relacionado: ' + g[3]); });
if (hh === '19h' || (d.AMANHA && d.AMANHA.length)) {
  const tp = ['congresso', 'agenda', 'economia', 'justica', 'eleicao', 'mundo'];
  if (hh === '19h' && (!Array.isArray(d.AMANHA) || d.AMANHA.length < 3)) errosEd.push('edição das 19h exige a seção AMANHA (Para ficar de olho) com ao menos 3 itens: [quando, tipo, título, nota, url, idRel]');
  else d.AMANHA.forEach((a, n) => { if (!a[0] || !a[2] || !a[3] || String(a[3]).length < 30) errosEd.push('AMANHA[' + n + ']: faltam quando, título ou nota (mín. 30 caracteres)'); if (!tp.includes(a[1])) errosEd.push('AMANHA[' + n + ']: tipo deve ser ' + tp.join('|')); if (a[5] && !d.S[a[5]]) errosEd.push('AMANHA[' + n + ']: idRel inexistente'); });
}
Object.keys(d.S).forEach(i => { if (!/^[a-z0-9_]{1,64}$/i.test(i)) erros.push('id inválido (use a-z, 0-9 e _, até 64 caracteres): ' + i); });
[d.HOME_LEAD].concat(d.HOME_ROW || []).forEach(i => { if (d.S[i] && d.S[i].velha) erros.push('capa com matéria aposentada (velha): ' + i); });
if (erros.length) dieFatal('\n - ' + erros.join('\n - '));
if (errosEd.length) die('\n - ' + errosEd.join('\n - '));

// COBERTURA: o que as capas dos grandes veículos dão tem que estar no Radar (manchetes.json vem do branch "manchetes")
{
  const mf = path.join(__dirname, '_manchetes.json');
  if (!fs.existsSync(mf)) die('sem radar/tools/_manchetes.json: as manchetes das capas (O Globo, Folha, Estadão, g1, Agência Brasil...) não foram lidas. Rode: git fetch origin manchetes && git show origin/manchetes:manchetes.json > radar/tools/_manchetes.json, depois node radar/tools/cobertura.cjs, e cubra as lacunas.');
  else {
    let man = JSON.parse(fs.readFileSync(mf, 'utf8'));
    const hf = path.join(__dirname, '_historico.json');
    if (fs.existsSync(hf)) { try { const h = JSON.parse(fs.readFileSync(hf, 'utf8')); if (Date.parse(h.ate) >= Date.parse(man.coletado) - 60e3) { const cb = require('./cobertura.cjs'); const mm = cb.mesclar(h); mm.coletado = man.coletado; man = mm; } } catch (e) {} }
    const idadeH = (Date.now() - Date.parse(man.coletado)) / 3600e3;
    if (idadeH > 5) die('manchetes.json com ' + idadeH.toFixed(1) + ' h (coletado em ' + man.coletado_brt + '): baixe de novo (git fetch origin manchetes). Se o coletor estiver parado, use WebSearch para ler as manchetes do dia de cada veículo e rode com --aceitar-lacunas.');
    else if (man.fontes_ok < 8) die('manchetes.json com só ' + man.fontes_ok + ' fontes lidas: leitura insuficiente das capas.');
    const dd = new Date(data + 'T12:00:00Z'), ontem = new Date(dd.getTime() - 864e5), fmt = x => String(x.getUTCDate()).padStart(2, '0') + '/' + String(x.getUTCMonth() + 1).padStart(2, '0');
    const horas = [fmt(dd), dd.getUTCDate() + '/' + (dd.getUTCMonth() + 1)].concat(hh === '07h' ? [fmt(ontem), ontem.getUTCDate() + '/' + (ontem.getUTCMonth() + 1)] : []);   // só matéria do dia conta como cobertura
    const cob = require('./cobertura.cjs').analisar(man, d.S, horas);
    global.__cob = cob;
    const fortes = cob.lacunas.filter(l => l.nfontes >= 4 || l.capas.length >= 3);
    if (fortes.length && !process.argv.includes('--aceitar-lacunas')) die('o Radar NÃO cobre o que as capas dão (' + fortes.length + ' pautas em 4+ veículos ou 3+ capas). Escreva matéria (NOVA) sobre cada uma, buscando o fato em outros veículos se houver paywall:\n' + fortes.map(l => ' • ' + (l.acao === 'atualizar' ? 'ATUALIZE a matéria ' + l.materia + ' (reescreva com o fato novo, upd e resumo novos)' : 'ESCREVA matéria nova') + ' [' + l.nfontes + ' veículos] ' + l.titulo.slice(0, 150) + ' (' + l.fontes.slice(0, 5).join(', ') + ') ' + l.url).join('\n') + '\n(outras lacunas menores: node radar/tools/cobertura.cjs)');
    else console.log('Cobertura das capas: ' + cob.cobertas + ' fatos cobertos; ' + fortes.length + ' lacunas fortes; ' + (cob.lacunas.length - fortes.length) + ' menores (node radar/tools/cobertura.cjs).');
  }
}

// edição anterior = a mais recente do arquivo, anterior a esta
const ant = lista.filter(n => n < nome).pop();
const hash = s => crypto.createHash('sha1').update(JSON.stringify([s.t, s.sub, s.resumo, s.fundo, (s.fontes || []).map(f => f[1])])).digest('hex');
const flags = {};
const giroFlags = {};
if (ant) {
  const pg = carregar(fs.readFileSync(path.join(arq, ant + '.php'), 'utf8')).GIRO || [];
  const pm = {}; pg.forEach(g => { pm[g[0]] = g[1]; });
  (d.GIRO || []).forEach(g => { if (!(g[0] in pm)) giroFlags[g[0]] = 'novo'; else if (pm[g[0]] !== g[1]) giroFlags[g[0]] = 'atualizada'; });
  { const nGiro = Object.keys(giroFlags).length; if (nGiro < 5) die('Giro OP sem renovação: só ' + nGiro + ' notas novas ou atualizadas em relação à edição anterior (mínimo 5). Escreva notas curtas dos fatos novos desta edição (título, nota de 1 frase, veículo, link lido, id da matéria) e coloque-as no topo do GIRO.'); }
  const p = carregar(fs.readFileSync(path.join(arq, ant + '.php'), 'utf8'));
  Object.keys(d.S).forEach(i => { if (!p.S[i]) flags[i] = 'novo'; else if (hash(p.S[i]) !== hash(d.S[i])) flags[i] = 'atualizada'; });
}
// HIST: para cada matéria, edição em que apareceu pela primeira vez e edição da última atualização (varre o arquivo)
const HIST = {};
{ let prev = null;
  lista.filter(n => n < nome).concat([nome]).forEach(n => {
    const S2 = n === nome ? d.S : carregar(fs.readFileSync(path.join(arq, n + '.php'), 'utf8')).S;
    Object.keys(S2).forEach(i => {
      const h = hash(S2[i]);
      if (!HIST[i]) HIST[i] = { p: n, a: n, h };
      else if (HIST[i].h !== h) { HIST[i].a = n; HIST[i].h = h; }
    });
  }); }
Object.keys(HIST).forEach(i => { if (!d.S[i]) delete HIST[i]; else HIST[i] = [HIST[i].p, HIST[i].a]; });
const nN = Object.values(flags).filter(v => v === 'novo').length, nA = Object.values(flags).filter(v => v === 'atualizada').length;
if (ant && !process.argv.includes('--aceitar-poucas') && (nN < (hh === '07h' ? 15 : 8) || nN + nA < (hh === '07h' ? 25 : 16))) {
  die('edição quase igual à anterior (' + nN + ' NOVO, ' + nA + ' ATUALIZADA). Exigido: ao menos '+(hh === '07h' ? '15 NOVO e 25' : '8 NOVO e 16')+' NOVO+ATUALIZADA (a edição das 7h é a primeira do dia e precisa de mais novidades: pesquise o que saiu à noite e de madrugada). Busque mais notícias publicadas depois de ' + ant + ' em TODAS as editorias e sub-regiões. Só use --aceitar-poucas se tiver pesquisado de verdade e realmente não houver mais nada (e diga isso no resumo).');
}
// matéria ATUALIZADA precisa dizer o que mudou (campo upd) e o texto não pode repetir o da edição anterior
if (ant) {
  const pa = carregar(fs.readFileSync(path.join(arq, ant + '.php'), 'utf8'));
  const semUpd = Object.keys(flags).filter(i => flags[i] === 'atualizada' && d.S[i].semAviso !== true && (!d.S[i].upd || String(d.S[i].upd).length < 12 || d.S[i].upd === (pa.S[i] || {}).upd));
  if (semUpd.length) die('matérias ATUALIZADAS sem o campo upd novo (1–2 frases dizendo o que mudou desde a edição anterior): ' + semUpd.join(', '));
}
// a capa só pode ter matéria NOVA ou ATUALIZADA nesta edição
if (ant) {
  const naCapa = [d.HOME_LEAD].concat(d.HOME_ROW || []).filter(i => !flags[i]);
  if (naCapa.length) die('capa com matéria que não é nova nem atualizada nesta edição: ' + naCapa.join(', ') + '. Troque HOME_LEAD/HOME_ROW por matérias NOVAS ou ATUALIZADAS.');
  // ATUALIZAÇÕES: matéria de dias anteriores que os veículos voltaram a noticiar hoje tem que ser atualizada
  if (global.__cob) {
    const cand = {}; global.__cob.todas.filter(x => x.acao === 'atualizar' && x.nfontes >= 2 && x.materia).forEach(x => { cand[x.materia] = Math.max(cand[x.materia] || 0, x.nfontes); });
    const ids = Object.keys(cand), feitas = ids.filter(i => flags[i]), minimo = Math.min(5, ids.length);
    if (feitas.length < minimo && !process.argv.includes('--aceitar-lacunas')) die('só ' + feitas.length + ' matérias antigas foram ATUALIZADAS e os veículos voltaram a noticiar ' + ids.length + ' delas hoje (exigido: ' + minimo + '). Atualize com o fato novo (reescreva resumo e fundo, upd novo): ' + ids.sort((a, b) => cand[b] - cand[a]).slice(0, 12).map(i => i + ' (' + cand[i] + ' veíc.)').join(', ') + '. Veja as manchetes em: node radar/tools/cobertura.cjs --ranking');
    else console.log('Atualizações: ' + feitas.length + ' de ' + ids.length + ' matérias antigas com novidade nos veículos.');
  }
  // matéria idêntica em várias edições seguidas está parada: aposente (velha:true) ou atualize com fato novo.
  // Até 07/11 19h eram 3 edições (levava a aposentar matéria ainda quente); a partir daí, 6 edições (cerca de um dia e meio).
  const ncorte = (nome >= '2026-11-07-19h' || process.env.RADAR_REGRAS === '1') ? 6 : 3;
  const ants = lista.filter(n => n < nome).slice(-(ncorte - 1));
  if (ants.length === ncorte - 1) {
    const ps = ants.map(n => carregar(fs.readFileSync(path.join(arq, n + '.php'), 'utf8')));
    // matéria regional com até 2 dias de idade não é "parada": regiões precisam de 5 matérias e a cobertura local não muda a cada edição
    const idadeDias = s => { const m = String(s.hora || '').match(/^(\d{1,2})\/(\d{1,2})$/); if (!m) return 99; const hoje = new Date(data + 'T12:00:00'); const dt = new Date(hoje.getFullYear(), +m[2] - 1, +m[1], 12); return Math.round((hoje - dt) / 864e5); };
    const paradas = Object.keys(d.S).filter(i => !d.S[i].velha && !flags[i] && !(d.S[i].ed === 'regioes' && idadeDias(d.S[i]) <= 2) && ps.every(p => p.S[i] && hash(p.S[i]) === hash(d.S[i])));
    if (paradas.length) die('matérias paradas há ' + ncorte + ' edições sem fato novo (' + paradas.length + '): ' + paradas.join(', ') + '. Para cada uma: acrescente o desdobramento novo (vira ATUALIZADA, com upd) ou marque velha:true com velhaMotivo (sai das editorias e continua acessível por link compartilhado).');
  }
}
// cada sub-região precisa de ao menos 5 matérias ativas (RJ, SP, MG, Nordeste, Sul, Norte, Centro-Oeste)
{
  const nomes = { rj: 'Rio de Janeiro', sp: 'São Paulo', mg: 'Minas Gerais', ne: 'Nordeste', sul: 'Sul', norte: 'Norte', co: 'Centro-Oeste' };
  const falta = Object.keys(nomes).map(r => [r, (d.ORDER.regioes || []).filter(i => d.S[i] && !d.S[i].velha && d.S[i].reg === r).length]).filter(x => x[1] < 5);
  if (falta.length && !process.argv.includes('--aceitar-poucas')) die('regiões com menos de 5 matérias: ' + falta.map(x => nomes[x[0]] + ' (' + x[1] + ')').join(', ') + '. Cada sub-região exige ao menos 5 matérias (Nordeste e Norte: cubra vários estados, não só um). Pesquise mais; só use --aceitar-poucas se realmente não houver mais nada.');
}

// ===== REGRAS DE CURADORIA E PROFUNDIDADE (valem a partir da edição de 07/11/2026 19h) =====
// Objetivo: matéria escrita como texto jornalístico único (não diário de atualizações nem resumo por fonte),
// com fontes variadas, pautas importantes acompanhadas a cada edição e sem aposentar matéria recente.
const CORTE = '2026-11-07-19h';
const NARRATIVA = '2026-11-13-07h';   // a partir daqui: matéria narrada (75%+ de texto corrido); "O que vem agora", "não confirmado", nums e "Quem é quem" deixam de ser obrigatórios
const NOVAS = nome >= CORTE || process.env.RADAR_REGRAS === '1';
const relaxa = process.argv.includes('--aceitar-poucas');
const curtas = process.argv.includes('--aceitar-curtas');   // último recurso: afrouxa só o piso de palavras/veículos das matérias que NÃO são destaque
const CFG = {
  piso: { politica: 10, economia: 3, mundo: 6 },          // matérias ativas por editoria
  pisoDepois: { '2026-11-09-07h': { politica: 14, economia: 4, mundo: 6 } },
  destaque: { palavras: 600, veiculos: 3 },                // capa + primeira de política/economia/mundo
  tocada: { palavras: 300, veiculos: 2 },                  // toda matéria NOVA ou ATUALIZADA
  fonteUnica: { palavras: 160, maxFracao: 0.25 },          // bastidor/exclusivo/local com um só veículo (campo fonteunica:true)
  medianaTocadas: 380,
  acervo: { palavras: 250, reducao: 6 },                   // dívida de profundidade: matéria ativa abaixo disso tem de ser ampliada, ao menos 6 por edição
  lide: { min: 20, max: 85 }, paragrafoMax: 140, resumo: { min: 50, max: 120 },
  maxVelhasPorEdicao: 80,                                  // aposentar é livre; o limite só evita limpeza em massa por engano
  maxCascata: 0.4,                                         // parágrafos que começam por "Segundo X…"
  maxVeiculo: 0.25, minVeiculos: 12
};
if (NOVAS) {
  const e2 = [];
  const p2 = ant ? carregar(fs.readFileSync(path.join(arq, ant + '.php'), 'utf8')) : { S: {} };
  const vv = x => String(x).split(/[(:,]|\svia\s/)[0].trim().toLowerCase();
  const comUrl = s => (s.fontes || []).filter(f => f[1] && /^https?:\/\//.test(f[1]));
  const veic = s => new Set(comUrl(s).map(f => vv(f[0])));
  const BR_COM = /(^|\.)(metropoles\.com|brasil247\.com|exame\.com|jota\.info|globo\.com|oliberal\.com|oriobranco\.net|plantaobrasil\.net|revistaoeste\.com|pleno\.news|terra\.com|uol\.com)$/;
  const estrangeira = u => { try { const h = new URL(u).hostname.replace(/^www\./, ''); return !/\.br$/.test(h) && !BR_COM.test(h); } catch (e) { return false; } };
  const txtBlocos = s => (s.fundo || []).filter(b => b[0] === 'p' || b[0] === 'h').map(b => b[1]).concat((s.fundo || []).filter(b => b[0] === 'ul').flatMap(b => b[1]));
  const palavras = s => txtBlocos(s).join(' ').split(/\s+/).filter(Boolean).length;
  const ATRIB = /^(Segundo|De acordo com|Conforme|Para (o|a|os|as) [A-ZÁÉÍÓÚ]|Em (entrevista|nota|comunicado) )/;
  const dia = h => { const m = /^(\d{1,2})\/(\d{1,2})$/.exec(String(h || '')); if (!m) return null; const [Y] = data.split('-').map(Number); let dt = Date.UTC(Y, +m[2] - 1, +m[1]); const ed = Date.UTC(...data.split('-').map((x, i) => i === 1 ? +x - 1 : +x)); if (dt - ed > 30 * 864e5) dt = Date.UTC(Y - 1, +m[2] - 1, +m[1]); return Math.round((ed - dt) / 864e5); };
  const tocadas = Object.keys(flags).filter(i => !d.S[i].velha);
  const destaques = [...new Set([d.HOME_LEAD].concat(d.HOME_ROW || [], ['politica', 'economia', 'mundo'].map(k => (d.ORDER[k] || [])[0]).filter(Boolean)))].filter(i => d.S[i] && !d.S[i].velha);
  const unicas = tocadas.filter(i => d.S[i].fonteunica === true);
  if (unicas.length > Math.max(2, Math.floor(tocadas.length * CFG.fonteUnica.maxFracao))) e2.push('fonteunica:true em ' + unicas.length + ' matérias novas/atualizadas (máx. 25%): ' + unicas.join(', '));
  new Set(tocadas.concat(destaques)).forEach(i => {
    const s = d.S[i], ehD = destaques.includes(i), w = palavras(s), nv = veic(s).size, uni = s.fonteunica === true && !ehD;
    const minW = ehD ? CFG.destaque.palavras : uni ? CFG.fonteUnica.palavras : CFG.tocada.palavras;
    const minV = ehD ? CFG.destaque.veiculos : uni ? 1 : CFG.tocada.veiculos;
    const rot = i + (ehD ? ' [destaque]' : '');
    if (!s.fundo.length || s.fundo[0][0] !== 'p') e2.push(rot + ': o fundo deve começar por parágrafo com o lide (fato principal, quem, o quê, quando)');
    const diario = (s.fundo || []).filter(b => b[0] === 'h' && /^(atualiza[çc][ãa]o|\d{1,2}h\b|[àa]s \d)/i.test(b[1]));
    if (diario.length) e2.push(rot + ': o fundo tem intertítulo de diário ("' + diario[0][1] + '"). Reescreva a matéria inteira como um texto único com o estado atual; não acrescente blocos "Atualização das Xh"');
    if (!(curtas && !ehD)) {
      if (w < minW) e2.push(rot + ': fundo com ' + w + ' palavras (mínimo ' + minW + ')');
      if (nv < minV) e2.push(rot + ': ' + nv + ' veículo(s) distinto(s) com link (mínimo ' + minV + ')');
    }
    const ps = s.fundo.filter(b => b[0] === 'p');
    // lide, parágrafos e estrutura (padrão de redação)
    if (ps.length) {
      const lw = ps[0][1].split(/\s+/).filter(Boolean).length;
      if (lw < CFG.lide.min || lw > CFG.lide.max) e2.push(rot + ': o lide (1º parágrafo) tem ' + lw + ' palavras; deve ter ' + CFG.lide.min + ' a ' + CFG.lide.max + ' e trazer o fato principal. O contexto vai nos parágrafos seguintes');
      if (ATRIB.test(ps[0][1])) e2.push(rot + ': o lide começa pela fonte ("Segundo…"). Abra pelo fato: quem fez o quê, quando; a fonte entra na frase');
      const longo = ps.find(b => b[1].split(/\s+/).filter(Boolean).length > CFG.paragrafoMax);
      if (longo) e2.push(rot + ': parágrafo com mais de ' + CFG.paragrafoMax + ' palavras ("' + longo[1].slice(0, 40) + '…"). Quebre em parágrafos de 2 a 4 frases');
    }
    if (!(curtas && !ehD)) {
      if (w >= 300 && ps.length < 4) e2.push(rot + ': ' + w + ' palavras em só ' + ps.length + ' parágrafo(s); escreva ao menos 4 (lide, por que importa, desenvolvimento, o que vem agora)');
      if (w >= 450 && s.fundo.filter(b => b[0] === 'h').length < 2) e2.push(rot + ': matéria longa sem ao menos 2 intertítulos temáticos (h)');
    }
    const rw = String(s.resumo || '').split(/\s+/).filter(Boolean).length;
    if (rw < CFG.resumo.min || rw > CFG.resumo.max) e2.push(rot + ': resumo com ' + rw + ' palavras; deve ter ' + CFG.resumo.min + ' a ' + CFG.resumo.max);
    if (ps.length && String(s.resumo || '').trim() === ps[0][1].trim()) e2.push(rot + ': o resumo é igual ao 1º parágrafo; o resumo é a versão curta (fato, número central, o que está pendente), o lide é o começo do artigo');
    if (ehD && nome < NARRATIVA) {
      const hs = s.fundo.filter(b => b[0] === 'h').map(b => b[1]);
      if (!hs.some(x => /o que vem|pr[óo]ximos passos|e agora|o que esperar/i.test(x))) e2.push(rot + ': destaque sem intertítulo "O que vem agora" (próximos passos, prazos, quem decide)');
      if (!hs.some(x => /n[ãa]o est[áa] confirmado|n[ãa]o se sabe|ainda n[ãa]o|em aberto|o que falta/i.test(x))) e2.push(rot + ': destaque sem intertítulo "O que ainda não está confirmado" (divergências e lacunas)');
      if (!s.fundo.some(b => b[0] === 'nums' || b[0] === 'tl')) e2.push(rot + ': destaque sem bloco de números (nums) ou cronologia (tl)');
    }
    // atores políticos: matéria de Mundo ou destaque político situa quem são os agentes (partido, campo ideológico, alianças, quem acusou quem)
    if (nome >= '2026-11-08-15h' && nome < NARRATIVA && s.semAtores !== true && (s.ed === 'mundo' || (ehD && s.ed === 'politica'))) {
      const hs2 = s.fundo.filter(b => b[0] === 'h').map(b => b[1]);
      if (!hs2.some(x => /quem [ée] quem|quem s[ãa]o|os atores|mapa d|campos? (pol[íi]tic|ideol)|quem disputa|quem governa|quem acusa|alian[çc]as|os partidos|o campo/i.test(x))) e2.push(rot + ': falta o intertítulo que situa os atores políticos ("Quem é quem", "Os partidos e as alianças"…): partido e campo ideológico de cada agente, alianças locais, quem acusou quem e se é do mesmo partido (se não houver ator político, use semAtores:true)');
    }
    // estilo: clichês e adjetivação não entram; frase repetida é enchimento
    const corpo = txtBlocos(s).join(' ');
    const CLICHE = /(vale (a pena )?(destacar|ressaltar|lembrar|mencionar)|é importante (destacar|ressaltar|notar|frisar)|cabe (destacar|ressaltar|lembrar)|em suma|nesse sentido|no cen[áa]rio atual|sem sombra de d[úu]vida|bomb[áa]stic|esc[âa]ndalo (absurdo|total)|chocante|pol[êe]mica envolvendo|diante (disso|desse cen[áa]rio)|como j[áa] dito|ficou marcado|n[ãa]o poderia ser diferente)/i.exec(corpo);
    if (CLICHE) e2.push(rot + ': expressão de enchimento ou adjetivação ("' + CLICHE[0] + '"). Escreva o fato, sem adjetivo nem muleta');
    const frases = corpo.split(/(?<=[.!?])\s+/).map(x => x.trim()).filter(x => x.split(/\s+/).length >= 9);
    const rep1 = frases.find((x, k) => frases.indexOf(x) !== k);
    if (rep1) e2.push(rot + ': frase repetida no texto ("' + rep1.slice(0, 50) + '…"); é enchimento. Pesquise mais em vez de repetir');
    if (nome >= '2026-11-13-11h') {   // orientação editorial: o PT é partido de esquerda, nunca centro-esquerda
      const mPT = /\bPT\)?,? (?:é )?(?:um )?(?:partido )?(?:de )?centro-esquerda/i.exec(txtBlocos(s).join(' '));
      if (mPT) e2.push(rot + ': o PT é partido de esquerda, não centro-esquerda ("' + mPT[0] + '")');
    }
    if (nome >= '2026-11-13-11h') {   // abertura traz fatos, não veículos: a fonte entra no contexto e na lista final
      const VEIC = /\b(g1|O Globo|Folha de S\.? ?Paulo|Folha|Estadão|UOL|Valor Econômico|CNN Brasil|Metrópoles|Correio Braziliense|Agência Brasil|Agência Câmara|Agência Senado|InfoMoney|Reuters|Poder360|ConJur|Conjur|Gazeta do Povo|Jovem Pan|Band News|GloboNews)\b/;
      const mSub = VEIC.exec(String(s.sub || '')), mT = VEIC.exec(String(s.t || '')), mLide = ps.length ? VEIC.exec(ps[0][1]) : null;
      if (mSub) e2.push(rot + ': o subtítulo cita veículo ("' + mSub[0] + '"). Traga o segundo fato mais importante; quem informa entra no corpo da matéria e na lista de fontes');
      if (mT) e2.push(rot + ': a manchete cita veículo ("' + mT[0] + '"). Escreva o fato');
      if (mLide) e2.push(rot + ': o lide cita veículo ("' + mLide[0] + '"). Abra pelo fato; a atribuição vem no desenvolvimento, quando for necessária');
    }
    if (nome >= NARRATIVA && w >= 300 && !(curtas && !ehD)) {   // matéria narrada: o grosso é texto corrido; fichas e listas são fecho curto
      const FICHA = /por que importa|quem [ée] quem|quem s[ãa]o|os atores|o que vem|pr[óo]ximos passos|e agora|o que esperar|n[ãa]o est[áa] confirmado|n[ãa]o se sabe|em aberto|o que falta|os n[úu]meros|em n[úu]meros|n[úu]meros-chave|o que importa/i;
      const nw = t => String(t).split(/\s+/).filter(Boolean).length;
      let emFicha = false, narr = 0, ficha = 0, lista = 0;
      (s.fundo || []).forEach(b => {
        if (b[0] === 'h') { emFicha = FICHA.test(b[1]); return; }
        if (b[0] === 'ul') { const n = nw((b[1] || []).join(' ')); lista += n; ficha += n; return; }
        if (b[0] === 'p') { if (emFicha) ficha += nw(b[1]); else narr += nw(b[1]); }
      });
      const tot = narr + ficha;
      if (tot && narr / tot < 0.75) e2.push(rot + ': só ' + Math.round(100 * narr / tot) + '% do texto é narrativo (mínimo 75%). As seções de ficha (por que importa, quem é quem, o que vem agora, não confirmado) e as listas ocupam demais; conte a história em parágrafos encadeados e deixe só um fecho curto');
      if (tot && lista / tot > 0.15) e2.push(rot + ': listas (ul) ocupam ' + Math.round(100 * lista / tot) + '% do texto (máximo 15%). Transforme os tópicos em parágrafos narrativos');
    }
    if (ps.length >= 4 && ps.filter(b => ATRIB.test(b[1])).length / ps.length > CFG.maxCascata) e2.push(rot + ': mais de 40% dos parágrafos começam por "Segundo X…": isso é resumo por fonte. Reescreva fato a fato, atribuindo dentro da frase');
    if (s.ed === 'mundo' && !comUrl(s).some(f => estrangeira(f[1]))) e2.push(rot + ': matéria de Mundo precisa de ao menos uma fonte fora da imprensa brasileira (agência, veículo internacional ou do país do fato)');
    if (flags[i]) {
      const dd = dia(s.hora);
      if (dd === null) e2.push(rot + ': hora deve ser "d/m" (ex.: 7/11)'); else if (dd < 0 || dd > 1) e2.push(rot + ': hora ' + s.hora + ' não é de hoje nem de ontem; matéria nova ou atualizada deve trazer a data do fato mais recente');
      const a = p2.S[i];
      if (s.ampliada === true && a && palavras(s) < 1.4 * palavras(a)) e2.push(rot + ': ampliada:true exige o fundo ao menos 40% maior que o da edição anterior (' + palavras(a) + ' → ' + palavras(s) + ' palavras)');
      if (flags[i] === 'atualizada' && a && !s.ampliada && JSON.stringify(a.fundo) !== JSON.stringify(s.fundo) && a.resumo === s.resumo) e2.push(rot + ': o fundo mudou mas o resumo ficou igual: reescreva t, sub e resumo com o estado atual da matéria');
    }
  });
  // conjunto da edição: mediana, concentração e variedade de fontes
  if (tocadas.length >= 5 && !curtas) {
    const ws = tocadas.map(i => palavras(d.S[i])).sort((a, b) => a - b), med = ws[ws.length >> 1];
    if (med < CFG.medianaTocadas) e2.push('mediana do fundo das matérias novas/atualizadas é ' + med + ' palavras (mínimo ' + CFG.medianaTocadas + '). Aprofunde: lide, contexto, desdobramentos, o que vem a seguir');
    const cont = {}; let tot = 0;
    tocadas.forEach(i => comUrl(d.S[i]).forEach(f => { const k = vv(f[0]); cont[k] = (cont[k] || 0) + 1; tot++; }));
    const top = Object.entries(cont).sort((a, b) => b[1] - a[1])[0];
    if (Object.keys(cont).length < CFG.minVeiculos) e2.push('só ' + Object.keys(cont).length + ' veículos diferentes nas matérias novas/atualizadas (mínimo ' + CFG.minVeiculos + '). Amplie as fontes (veja radar/tools/FONTES.md)');
    if (tot >= 20 && top && top[1] / tot > CFG.maxVeiculo) e2.push('concentração de fontes: ' + top[0] + ' responde por ' + Math.round(100 * top[1] / tot) + '% das citações (máx. ' + Math.round(100 * CFG.maxVeiculo) + '%)');
  }
  // dívida de profundidade: toda matéria ativa tem de chegar ao piso de palavras; ao menos 6 por edição saem da lista de rasas
  if (!curtas) {
    const rasa = (S, i) => S[i] && !S[i].velha && palavras(S[i]) < (S[i].fonteunica === true ? CFG.fonteUnica.palavras : CFG.acervo.palavras);
    const ativas = (D) => [...new Set(Object.values(D.ORDER).flat())];
    const antes = ant ? ativas(p2).filter(i => rasa(p2.S, i)).length : 0, agora = ativas(d).filter(i => rasa(d.S, i));
    const alvo = Math.max(0, antes - CFG.acervo.reducao);
    if (agora.length > alvo) e2.push('acervo raso: ' + agora.length + ' matéria(s) ativa(s) com menos de ' + CFG.acervo.palavras + ' palavras (a edição anterior tinha ' + antes + '; o máximo agora é ' + alvo + '). Amplie ao menos ' + (agora.length - alvo) + ' (pesquise mais fontes, escreva contexto, reações e o que vem a seguir; marque ampliada:true se não houver fato novo) ou aposente a que já esgotou: ' + agora.slice(0, 12).join(', '));
  }
  // retirada de matéria (velha): limitada, e matéria de ontem/hoje só sai com motivo
  const novasVelhas = Object.keys(d.S).filter(i => d.S[i].velha && p2.S[i] && !p2.S[i].velha);
  if (novasVelhas.length > CFG.maxVelhasPorEdicao) e2.push('foram aposentadas ' + novasVelhas.length + ' matérias nesta edição (máx. ' + CFG.maxVelhasPorEdicao + '). Matéria só envelhece depois de 48 h sem fato novo; o que ainda tem desdobramento fica e é atualizado');
  novasVelhas.forEach(i => { const dd = dia(d.S[i].hora); if (dd !== null && dd <= 1 && !(typeof d.S[i].velhaMotivo === 'string' && d.S[i].velhaMotivo.length >= 12)) e2.push(i + ': matéria de ' + d.S[i].hora + ' aposentada sem velhaMotivo (fato encerrado ou "superada por <id>")'); });
  // piso de matérias ativas por editoria
  let piso = Object.assign({}, CFG.piso); Object.keys(CFG.pisoDepois).sort().forEach(k => { if (nome >= k) piso = CFG.pisoDepois[k]; });
  const abaixo = Object.keys(piso).map(k => [k, (d.ORDER[k] || []).filter(i => d.S[i] && !d.S[i].velha).length]).filter(x => x[1] < piso[x[0]]);
  const pisoErro = abaixo.length ? 'poucas matérias ativas: ' + abaixo.map(x => x[0] + ' ' + x[1] + '/' + piso[x[0]]).join(', ') + '. Recoloque no ORDER matéria ainda quente das últimas 48 h (tire velha:true) ou escreva novas' : '';
  // pautas em curso e varreduras obrigatórias (radar/tools/pautas.json)
  const pj = path.join(__dirname, 'pautas.json'); let PJ = null;
  try { PJ = JSON.parse(fs.readFileSync(pj, 'utf8')); } catch (e) { e2.push('radar/tools/pautas.json ausente ou inválido: ' + e.message); }
  if (PJ) {
    const vf = (PJ.varredura || []).filter(v => v.feita !== nome || !v.achado || String(v.achado).length < 3);
    if (vf.length) e2.push(vf.length + ' varredura(s) de pautas.json sem registro nesta edição (faça a busca e preencha feita:"' + nome + '" e achado, que pode ser "nada novo"): ' + vf.map(v => v.tema.split(':')[0] + ':' + (v.tema.split(':')[1] || '').trim().slice(0, 30)).join(' | '));
    const naoVerif = [];
    (PJ.pautas || []).forEach(p => {
      if (!p.aberta) { if (!p.motivo) e2.push('pauta ' + p.id + ' fechada sem motivo'); return; }
      if (!['P0', 'P1', 'P2'].includes(p.prio)) e2.push('pauta ' + p.id + ': prio deve ser P0, P1 ou P2');
      const ms = p.materias || [];
      if (p.prio !== 'P2') {
        if (p.verificada !== nome) naoVerif.push(p.id + ' (' + p.prio + ')');
        if (!p.ultimo_fato || String(p.ultimo_fato).length < 10) e2.push('pauta ' + p.id + ': ultimo_fato vazio');
        if (!ms.length || ms.some(i => !d.S[i])) e2.push('pauta ' + p.id + ': materias inexistentes ou vazias');
        else if (p.prio === 'P0' && ms.length && ms.every(i => !d.S[i] || d.S[i].velha)) e2.push('pauta P0 ' + p.id + ' com matéria aposentada: reative-a (tire velha:true) ou feche a pauta');
        else if (p.fato_novo === true && !ms.some(i => flags[i])) e2.push('pauta ' + p.id + ' tem fato novo, mas nenhuma matéria dela é NOVA ou ATUALIZADA nesta edição');
      }
    });
    if (naoVerif.length) e2.push(naoVerif.length + ' pauta(s) aberta(s) sem verificação nesta edição: busque o fato mais recente de cada uma e atualize verificada:"' + nome + '", ultimo_fato e fato_novo (ou feche com aberta:false e motivo): ' + naoVerif.join(', '));
  }
  if (pisoErro) { if (relaxa) console.warn('AVISO (relaxado): ' + pisoErro); else e2.push(pisoErro); }
  if (e2.length) die('regras de curadoria e profundidade (radar/tools/INSTRUCOES.md):\n - ' + e2.join('\n - '));
  if (relaxa || curtas) {
    const usados = [relaxa ? '--aceitar-poucas' : '', curtas ? '--aceitar-curtas' : ''].filter(Boolean).join(' ');
    if (motivoArg.length < 20) die(usados + ' exige --motivo="…" (mín. 20 caracteres) explicando o que foi pesquisado e por que não foi possível cumprir a regra; o motivo vai para radar/arquivo/_avisos.log');
    fs.mkdirSync(arq, { recursive: true });
    fs.appendFileSync(path.join(arq, '_avisos.log'), nome + ' · ' + usados + ' · ' + motivoArg + '\n');
  }
}
const bloco = '/* FLAGS (gerado por publicar.js; não editar) */\nvar FLAGS = ' + JSON.stringify(flags) + ';\nvar GIRO_FLAGS = ' + JSON.stringify(giroFlags) + ';\nvar HIST = ' + JSON.stringify(HIST) + ';\n';
let novo = txt.replace(/\/\* FLAGS \(gerado[^\n]*\nvar FLAGS = [^\n]*\n(var GIRO_FLAGS = [^\n]*\n)?(var HIST = [^\n]*\n)?/, '');
novo = novo.replace(fimDosDados, bloco + fimDosDados);
fs.mkdirSync(arq, { recursive: true });
fs.writeFileSync(fonte, novo);
fs.writeFileSync(path.join(arq, nome + '.php'), novo);
// versão por matéria, usada para abrir ao visitante a matéria que alguém compartilhou (só com código de quem enviou)
const pub = {}; Object.keys(d.S).forEach(i => { const s = d.S[i]; pub[i] = { k: s.k, t: s.t, sub: s.sub, resumo: s.resumo, fundo: s.fundo, fontes: s.fontes, hora: s.hora }; });
fs.writeFileSync(path.join(raiz, '_publico.php'), "<?php if (!defined('RADAR_OK')) { http_response_code(404); exit; } ?>\n" + JSON.stringify(pub).replace(/</g, '\\u003c'));
// dados para o boletim por e-mail (lidos pelo cron em PHP): só o necessário
// O boletim é o RESUMO DO DIA: junta todas as edições do dia e escolhe o que mais pesou (radar/tools/resumo_dia.cjs).
try { const rd = require('./resumo_dia.cjs'); const mail = rd.resumoDoDia(data); if (!mail) throw new Error('sem edições do dia'); rd.gravar(mail); }
catch (e) { console.warn('AVISO: resumo do dia não gerado (' + e.message + '); usando só esta edição no boletim');
  const mail = { dia: data, hora: hh, data: d.EDICAO.data, lead: d.HOME_LEAD, order: d.ORDER, amanha: d.AMANHA || [], stories: {} };
  Object.keys(d.S).forEach(i => { const s = d.S[i]; mail.stories[i] = { ed: s.ed, reg: s.reg || '', t: s.t, sub: s.sub }; });
  fs.writeFileSync(path.join(raiz, '_dados_email.php'), "<?php if (!defined('RADAR_OK')) { http_response_code(404); exit; } ?>\n" + JSON.stringify(mail).replace(/</g, '\\u003c')); }
const n = Object.values(flags).filter(v => v === 'novo').length, a = Object.values(flags).filter(v => v === 'atualizada').length;
const estado = { edicao: nome, sha256: crypto.createHash('sha256').update(novo).digest('hex') };
fs.writeFileSync(path.join(raiz, '_estado_edicao.json'), JSON.stringify(estado) + '\n');
console.log('OK ' + nome + ': ' + Object.keys(d.S).length + ' matérias, ' + n + ' NOVO, ' + a + ' ATUALIZADA' + (ant ? ' (vs ' + ant + ')' : ' (sem edição anterior)'));
