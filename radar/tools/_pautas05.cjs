const fs=require('fs');const p=JSON.parse(fs.readFileSync('radar/tools/pautas.json','utf8'));const ed='2026-12-05-07h';
const U={
'paraguai-pena':[true,['paraguai_pena_declaracao_05'],'Em 4/12 a defesa anunciou que Santiago Peña voltará a depor ao Ministério Público, ainda sem data.','Acompanhar a data do depoimento e a análise das ofertas pelas carteiras do Ueno.'],
'transicao-lula':[true,['stf_ministra_negra_lula_05','posse_lula_roger_waters_05','bb_presidencia_cotados_05','lula_prerrogativas_janones_05'],'Em 4/12 Lula disse que não precisa ter pressa sobre uma ministra negra no STF; o Planalto detalhou atrações da posse; apurações apontam cotados para o Banco do Brasil.','Acompanhar anúncios formais de ministros e estatais.'],
'tse-acoes':[true,['tse_contas_lula_alckmin_04_12'],'Em 4/12 o TSE aprovou por unanimidade, sem ressalvas, as contas da chapa Lula-Alckmin.','Acompanhar a diplomação e as ações de investigação eleitoral.'],
'flavio-senado':[false,[],null,null],
'congresso-novo':[true,['pec_violencia_mulher_cargos_05','dino_6x1'],'Em 4/12 foi noticiada PEC que veda cargos públicos a condenados por violência contra mulheres.','Acompanhar a tramitação, a reunião sobre maioridade penal e o Orçamento.'],
'seguranca-publica':[false,[],null,null],
'escala-6x1':[true,['dino_6x1'],'Em 4/12 o governo publicou portaria com regras de transição da escala 6x1 para categorias específicas.','Acompanhar a vigência da jornada em 16/12 e as ações no STF.'],
'economia-mercado':[true,['mercado_fechamento_04_12_19','copom_superquarta_dezembro_05','payroll_eua_novembro_05','ibge_pobreza_2025_04'],'Em 4/12 o dólar fechou em alta, na faixa de R$ 5,70, com o payroll dos EUA e o adiamento do pacote fiscal.','Acompanhar a decisão do Copom e do Fed na próxima semana e o pacote fiscal.'],
'eua-meio-mandato':[true,['waltz_porta_voz_05'],'Em 4/12 Trump anunciou Mike Waltz como porta-voz da Casa Branca a partir de 1º/1.','Acompanhar a instalação do novo Congresso e mudanças no governo.'],
'ucrania-paz':[true,['ucrania_paz_kiev_05'],'Na madrugada de 5/12 novo ataque a Kiev feriu ao menos cinco, no quinto dia seguido; na véspera, aliados cobraram de Moscou data para negociar.','Acompanhar a resposta russa e os balanços.'],
'israel-governo':[true,['israel_governo_prazo_05'],'Em 4/12 Eisenkot recusou a união proposta por Netanyahu e prometeu governo na próxima semana.','Mandato inicial vence em 6/12, com extensão possível de 14 dias.'],
'ira-oriente-medio':[true,['f16_ormuz_05'],'Em 4/12 um F-16 dos EUA caiu perto do Estreito de Ormuz; causa sob investigação.','Acompanhar a investigação e as ações no Golfo.'],
'projeto-antifaccoes-contratos':[false,[],null,null],
};
for(const q of p.pautas){if(!q.aberta)continue;q.verificada=ed;const u=U[q.id];
 if(u){q.fato_novo=u[0];q.materias=[...u[1].filter(i=>!q.materias.includes(i)),...q.materias];if(u[2])q.ultimo_fato=u[2];if(u[3])q.proximo=u[3];}else q.fato_novo=false;}
const V=[
'Paraguai: Peña voltará a depor; EUA: Trump troca porta-voz.',
'Cúpula do Mercosul termina com choque Lula–Milei; Paraguai: depoimento de Peña; Venezuela: Edmundo González.',
'Quinto dia de ataques a Kiev; F-16 cai perto de Ormuz; impasse em Israel.',
'Waltz porta-voz, execução de Nidal Hasan marcada, Bolton condenado, Lagarde no Fórum Econômico Mundial.',
'Payroll dos EUA, Superquarta à frente, trigo no Mar Negro.',
'Lula fala sobre vaga no STF, vai ao jantar do Prerrogativas; planos da posse.',
'PEC sobre condenados por violência contra mulheres; Estatuto do Aprendiz no Senado.',
'Dosimetria no STF, contas da chapa no TSE, denúncia da PGR no caso INSS, caso Master, Ciro no TRE-CE.',
'Cotados para o Banco do Brasil e bastidor do caso Master.',
'Dólar na casa de R$ 5,70, pobreza (IBGE), balança, FGC, bets, 6x1.',
'RJ, SP, MG, Centro-Oeste, Nordeste, Sul e Norte com matérias novas de veículos locais.',
'Pautas revisadas; sem fato novo verificado em segurança pública, Flávio/Senado, Interpol, Chile, indultos, Propag, UPAs e saúde no Rio.'];
p.varredura.forEach((v,i)=>{v.feita=ed;v.achado=V[i]||v.achado});
fs.writeFileSync('radar/tools/pautas.json',JSON.stringify(p,null,2)+'\n');
