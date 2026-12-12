const fs=require('fs');const NL='\\n\\n';
const p1='radar/tools/_bloco15h_p1.js', p2='radar/tools/_bloco15h_p2.js';
function patchLine(s,id,fn){ const re=new RegExp('^_UO\\("'+id+'",.*$','m'); const m=s.match(re); if(!m){console.log('NO LINE',id);return s;} return s.replace(m[0], fn(m[0])); }
function before(l, marker, insert){ if(!l.includes(marker)){console.log('marker not found:', marker.slice(0,40)); return l;} return l.replace(marker, insert+marker); }
const H=(t)=>'## '+t+NL;
let s1=fs.readFileSync(p1,'utf8');
s1=patchLine(s1,'dino_6x1',l=>{
  l=before(l,'A mudança está na Emenda Constitucional 141', H('O que muda com a emenda'));
  l=before(l,'Pelo parecer, a maior dificuldade', H('Por que a PGR pede prazo comum'));
  return l;});
s1=patchLine(s1,'pgr_instituto_mendonca_venda_influencia_10',l=>{
  l=before(l,'O caso nasceu de elementos', H('O caso e as acusações'));
  l=before(l,'Em comunicado, Mendonça', H('A versão de Mendonça'));
  l=before(l,'Segundo a PF, o esquema', H('O que a PF apontou'));
  return l;});
s1=patchLine(s1,'salario_minimo_2027_1744_02',l=>{
  l=before(l,'A conta segue a Lei 14.663', H('Como o valor é calculado'));
  l=before(l,'Segundo o Exame, o valor final', H('Quando passa a valer e quem é afetado'));
  return l;});
s1=patchLine(s1,'eua_shutdown_prazo_senado_11',l=>{
  l=before(l,'Com a aprovação, o texto vai', H('O que a lei cobre'));
  l=before(l,'Trump já havia manifestado', H('Trump e a agenda do Senado'));
  l=l.replace(NL+'O que vem agora:', NL+'Pelo calendário fixado, o financiamento até março dá ao Congresso cerca de três meses para negociar um novo texto antes de a lei perder a vigência. Enquanto isso, a votação desta semana mostra que a maioria no Senado aprovou o texto com ampla margem, o que reduz a chance de travamento na Casa.'+NL+'O que vem agora:');
  return l;});
fs.writeFileSync(p1,s1);
let s2=fs.readFileSync(p2,'utf8');
s2=patchLine(s2,'israel_eisenkot_coalizao_19',l=>{
  l=before(l,'O voto de confiança teve', H('Como foi a votação'));
  l=before(l,'O novo governo prometeu', H('O que o novo governo prometeu'));
  l=l.replace(NL+'O que vem agora:', NL+'Para a oposição, a convocação de Netanyahu marca o início de uma disputa que deve ocupar as próximas semanas, com o Likud fora do governo pela primeira vez desde a volta ao poder. A Lista Conjunta, que se absteve, afirmou que será um “terceiro bloco” independente, sem compromisso com o programa do governo.'+NL+'O que vem agora:');
  return l;});
fs.writeFileSync(p2,s2);
console.log('ok');
