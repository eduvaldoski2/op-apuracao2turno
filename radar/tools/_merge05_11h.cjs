// Mescla os fragmentos da edição das 11h de 05/12/2026 em radar/_edicao.php (idempotente: corta o bloco anterior).
const fs=require('fs');
let src=fs.readFileSync('radar/_edicao.php','utf8');
const mark="\n/* ---- Edição 11h 05/12 ---- */";
const i0=src.lastIndexOf(mark); if(i0>=0) src=src.slice(0,i0);
const d='radar/tools/_frag11h_05/';
let code=mark+"\nEDICAO = {hora:'11h', data:'Sábado, 05 de dezembro de 2026'};\n";
const N={}, ord={politica:[],economia:[],mundo:[],regioes:[]};
for(const f of fs.readdirSync(d).filter(f=>f.endsWith('.js')).sort()){
  const t=fs.readFileSync(d+f,'utf8');
  new Function('_UO',t)((i,o)=>{
    N[i]=o; ord[o.ed].push(i);
    const o2=Object.assign({},o);
    if(Array.isArray(o.fundo)) o2.fundo=o.fundo.map(b=>b[0]==='h'?'## '+b[1]:b[1]).join('\n\n');
    code+='_UO('+JSON.stringify(i)+', '+JSON.stringify(o2)+');\n';
  });
}
for(const k in ord){
  if(ord[k].length) code+=`ORDER.${k} = _top(ORDER.${k}, ${JSON.stringify(ord[k])});\n`;
}
code+=`HOME_LEAD = 'pgr_denuncia_inss_stefanutto_05';\nHOME_ROW = ['tse_contas_lula_alckmin_04_12','ibge_pobreza_2025_04','moraes_ciro_violencia_genero_03_12'];\n`;
const GIRO=[
["Mpox: segunda morte no RJ","O Rio confirmou a segunda morte por mpox em 2026 e soma 634 casos da doença, segundo o O Liberal.","O Liberal","https://www.oliberal.com/saude/rio-de-janeiro-confirma-segunda-morte-por-mpox-em-2026-estado-soma-634-casos-da-doenca-1.1201236","","rj_mpox_morte_04"],
["Pará: PF nos incêndios","A Justiça mandou a PF investigar as queimadas criminosas no estado, que teve 14.582 focos em novembro, segundo a Agência Brasil.","Agência Brasil","https://agenciabrasil.ebc.com.br/meio-ambiente/noticia/2026-12/justica-determina-que-pf-investigue-incendios-criminosos-no-para","","pa_incendios_pf_05"],
["Ciro segue inelegível","O TRE-CE manteve a condenação por violência política de gênero, por 5 votos a 1, segundo o Correio do Povo.","Correio do Povo","https://www.correiodopovo.com.br/not%C3%ADcias/pol%C3%ADtica/tre-ce-mantem-ciro-gomes-inelegivel-por-violencia-de-genero-1.1770672","","moraes_ciro_violencia_genero_03_12"],
["Pobreza no menor nível","A pobreza caiu para 24,8% em 2025, o menor percentual da série iniciada em 2012, segundo o IBGE.","A Crítica","https://www.acritica.com/economia/ibge-pobreza-atinge-menor-valor-da-serie-historica-2/","","ibge_pobreza_2025_04"],
["Sem Desconto: 20 denunciados","A PGR denunciou o ex-presidente do INSS e mais 19 investigados, entre eles um deputado federal.","Estadão","https://www.estadao.com.br/politica/blog-do-fausto-macedo/pgr-denuncia-ex-presidente-do-inss-por-lavagem-de-dinheiro-e-organizacao-criminosa/","","pgr_denuncia_inss_stefanutto_05"],
["Trump e Lula","Trump disse que gosta de Lula e voltou a questionar a eleição brasileira, sem apresentar provas, segundo o Correio Braziliense.","Correio Braziliense","https://www.correiobraziliense.com.br/mundo/2026/12/7549266-trump-diz-que-gosta-de-lula-mas-volta-a-questionar-eleicao-sem-provas.html","","trump_lula_eleicao_04"]
];
code+="GIRO = "+JSON.stringify(GIRO)+".concat(GIRO).slice(0,20);\n";
code+="";
fs.writeFileSync('radar/_edicao.php', src.replace(/\s*$/,'\n')+code);
console.log('ok; ids:', Object.entries(ord).map(([k,v])=>k+':'+v.length).join(' '));
