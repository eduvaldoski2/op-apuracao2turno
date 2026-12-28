const fs=require('fs');const f='radar/tools/pautas.json';const P=JSON.parse(fs.readFileSync(f,'utf8'));const E='2026-12-28-07h';
const up={
'cuba-eua-guantanamo':{prio:'P0',fato_novo:true,materias:['cuba_trump_decisao_27','cuba_navio_williams_26'],ultimo_fato:'28/12 (madrugada): Trump anuncia na Truth Social ataque de precisão a instalação militar e estaleiro no Porto de Havana; a AFP ouviu seis explosões. Rubio defende a ação, o Irã fala em crime, o Canadá pede saída diplomática; sem confirmação independente dos danos.',proximo:'Resposta oficial de Havana, confirmação independente dos danos e debate no Congresso dos EUA.'},
'transicao-lula':{fato_novo:true,ultimo_fato:'27/12: Lula confirma Kassab (PSD) nas Cidades, Fátima Bezerra (PT) nas Mulheres, Camilo Santana na Casa Civil e Benedita da Silva para a pasta dos idosos; 20 de 41 pastas com nome.',proximo:'Lista restante em 30 ou 31/12; posse em 5/1/2027.'},
'caso-master-stf':{fato_novo:true,ultimo_fato:'27/12: em entrevista, Fachin nega acordão com o Congresso e diz que o plenário aprecia a investigação sobre ministros entre a segunda quinzena de fevereiro e o fim de março; prazo de cinco dias de Mendonça começa em 7/1.',proximo:'Resposta de Mendonça à PGR a partir de 7/1 e data da sessão do plenário.'},
'libano-hezbollah':{fato_novo:true,ultimo_fato:'27/12: Israel bombardeia o Bekaa e o sul do Líbano um dia após matar o chefe militar do Hezbollah; o presidente Aoun fala em escalada perigosa.',proximo:'Resposta do Hezbollah e sucessor do chefe morto.'},
'ucrania-paz':{fato_novo:true,ultimo_fato:'27/12: ao menos 13 mortos em ataques russos; Zelenski alerta para ataque em massa antes da trégua de Ano Novo, que começa em 30/12.',proximo:'Trégua de 30/12 a 1/1 e monitoramento liderado pelos EUA.'},
'ira-oriente-medio':{fato_novo:true,ultimo_fato:'27/12: centros marítimos contam centenas de incidentes no Golfo desde março; as minas citadas pelo Irã não foram confirmadas de forma independente.',proximo:'Confirmação independente e resposta americana.'},
'economia-mercado':{fato_novo:true,ultimo_fato:'28/12: futuros de Nova York recuam e o dólar sobe após o anúncio do ataque a Cuba; Focus de 21/12 vê IPCA 2026 em 5,20%.',proximo:'Focus de 28/12 e pregões curtos da semana.'},
'posse-ataques':{fato_novo:false},'flavio-senado':{fato_novo:false},'tse-acoes':{fato_novo:false},'congresso-novo':{fato_novo:false}
};
for(const p of P.pautas){if(!p.aberta)continue;const u=up[p.id];
 if(u){Object.assign(p,u)} else if(/^Sem fato novo/.test(p.ultimo_fato||'')===false&&p.fato_novo){p.fato_novo=false}
 if(p.prio!==undefined&&(p.prio==='P0'||p.prio==='P1'))p.verificada=E; else p.verificada=E;
 if(!u)p.fato_novo=false;}
const ach={0:'Sem queda ou prisão de chefe de Estado nas buscas de 28/12; Sérvia elegeu presidente (Saicic, 84,7%) e Bangladesh vive o retorno de Hasina; Coreia do Sul: impeachment da presidente do Supremo, Tribunal Constitucional delibera em 29/12.',1:'Sem quebra de governo nos vizinhos sul-americanos em 28/12.',2:'Cuba: ataque dos EUA a Havana na madrugada de 28/12. Ucrânia: 13 mortos em ataques russos. Líbano: Israel bombardeia Bekaa e sul. Irã: incidentes em Ormuz sem confirmação independente.',3:'EUA: Trump x Fed e lei de chips sem assinatura; Sérvia: eleição presidencial.',4:'Mercado abre em baixa por Cuba; dólar sobe; Kospi -2,05% e Nasdaq 100 -1,4% nos futuros.'};
P.varredura.forEach((v,i)=>{v.feita=E;v.achado=ach[i]||'Nada novo de relevo além do que está nas matérias desta edição (buscas de 28/12).'});
fs.writeFileSync(f,JSON.stringify(P,null,1));
