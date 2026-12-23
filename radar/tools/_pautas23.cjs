const fs=require('fs');const f='radar/tools/pautas.json';const p=JSON.parse(fs.readFileSync(f,'utf8'));
const ED='2026-12-23-07h';
const nov={
 'flavio-senado':[['pf_aposta_fugaz_flavio_22'],'23/12: PF abre nova frente da Aposta Fugaz com advogado de Curitiba; Flávio e aliados reagem e falam em perseguição seletiva.','Análise do material apreendido e defesas no STF.'],
 'tse-acoes':[['tse_onibus_salvador_flavio_21'],'23/12: TSE admitiu a Aije de Flávio Bolsonaro contra a chapa Lula-Alckmin; defesa tem cinco dias.','Defesas e instrução da ação.'],
 'transicao-lula':[['lula_ministerio_mdb_randolfe_23','marcos_pereira_recusa_ministerio_22','brasil_eua_embaixadores_23'],'23/12: Lula faz convites ao MDB e discute o cargo de Randolfe; Marcos Pereira recusou o convite; Brasil aceitou Daniel Perez como embaixador dos EUA.','Definição das pastas restantes.'],
 'congresso-novo':[['recesso_comissao_representativa_23'],'23/12: Congresso entra em recesso com pautas adiadas para 2027 e Comissão Representativa em funcionamento.','Sanção ou veto dos cargos de TRF e calendário de 2027.'],
 'economia-mercado':[['reforma_tributaria_adiada_22','neon_pix_vazamento_23','selic_2027_estagflacao_23'],'23/12: adiamento da reforma tributária segue em análise no STF; mercado projeta Selic e estagflação em 2027; PCE dos EUA na quarta.','Plenário físico do STF, IPCA-15 e PCE.'],
 'ucrania-paz':[['ucrania_ataques_pre_tregua_23'],'23/12: ataques russos e ucranianos antes da trégua de Natal de 24/12.','Teste da trégua e resposta russa.'],
 'israel-governo':[['israel_eisenkot_trump_22_20'],'22/12: Trump diz que não há plano imediato sobre o Irã após reunião com o premier Eisenkot.','Formação do governo e posição sobre o Irã.'],
 'transicao-bc-chile':[['chile_fontaine_banco_central_23'],'23/12: processo da indicação de Fontaine ao Banco Central do Chile.','Resultado da votação no Senado.'],
 'indultos-venezuela':[['venezuela_indulto_foro_penal_23'],'23/12: Foro Penal reporta desdobramentos dos indultos na Venezuela.','Anúncio do novo Tribunal Supremo.'],
 'brb-federalizacao':[['co_brb_estatal_cldf_22'],'23/12: CLDF vota às 15h o projeto da estatal para as obrigações do BRB.','Votação na CLDF e sanção.'],
 'minas-teto-propag':[['mg_propag_stf_simoes_23'],'23/12: Propag em Minas chega ao STF.','Decisão do STF e adesão formal.'],
 'cuba-eua':[['cuba_exercicios_eua_22'],'','']
};
for(const x of p.pautas){ if(x.aberta===false)continue; x.verificada=ED;
 const n=nov[x.id]; if(n&&n[0].length&&n[1]){x.fato_novo=true;x.ultimo_fato=n[1];x.proximo=n[2];for(const id of n[0])if(!x.materias.includes(id))x.materias.push(id);}
 else{x.fato_novo=false;if(!/^Sem fato novo em 23\/12/.test(x.ultimo_fato||''))x.ultimo_fato='Sem fato novo em 23/12 (capas e buscas das editorias). Último: '+(x.ultimo_fato||'').replace(/^Sem fato novo em \d+\/12 \([^)]*\)\. Último: /,'');}}
const ach={
 'Mundo: chefes':'Peru: deslizamento em Puno; Venezuela: indultos e Foro Penal; Israel: premier Eisenkot recebido por Trump. Sem queda de chefe de Estado nova.',
 'Mundo: vizinhos':'Chile: Fontaine e o Banco Central; Venezuela: Foro Penal e indultos; Peru: deslizamento em Puno; Argentina: sentença de Maradona.',
 'Mundo: guerras':'Ucrânia: ataques antes da trégua de Natal; Israel/Irã: Trump diz não haver plano imediato; Cuba: exercícios dos EUA.',
 'Mundo: EUA':'EUA: exercícios perto de Cuba e reunião de Trump com Eisenkot; morte de Clint Eastwood.',
 'Mundo: economia':'Nada novo de peso além de petróleo e expectativa do PCE dos EUA (23/12).',
 'Política: Planalto':'Convites do MDB, recusa de Marcos Pereira, agrément a Daniel Perez e visto de Viotti restaurado.',
 'Política: Congresso':'Recesso, Comissão Representativa e pautas adiadas para 2027; sanção dos TRFs sem notícia.',
 'Política: Judiciário':'PF/Aposta Fugaz com nova frente; TSE admite Aije de Flávio; STF liminares (2 a 1, vista de Mendonça); Motta e caso Master.',
 'Política: partidos':'Quaest dos governadores já coberta; nada novo de pesquisa nacional nesta edição.',
 'Economia: Banco':'Neon/Pix, reforma tributária, Selic 2027, Petrobras, dividendos; IPCA-15 e PCE na quarta.',
 'Regiões: cada':'RJ, SP, MG, Sul, Nordeste, Norte e Centro-Oeste cobertos; Norte com só uma matéria nesta passada.',
 'Pautas abertas':'Todas verificadas nesta edição.'};
for(const v of p.varredura){const k=Object.keys(ach).find(k=>v.tema.startsWith(k));v.feita=ED;v.achado=k?ach[k]:'nada novo';}
fs.writeFileSync(f,JSON.stringify(p,null,1));
