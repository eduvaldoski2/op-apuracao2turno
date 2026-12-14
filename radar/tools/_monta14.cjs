// Monta o bloco da edição das 07h de 14/12 a partir de radar/tools/_f07_1214/*.json (idempotente).
const fs=require('fs');const dir='radar/tools/_f07_1214/';
const by={};fs.readdirSync(dir).filter(f=>f.endsWith('.json')).forEach(f=>{const a=JSON.parse(fs.readFileSync(dir+f,'utf8'));by[a.id]=a});
const arts=Object.values(by);
const lead={politica:['dino_6x1','lula_g20_19','congresso_ultima_semana_13','supersalarios_projeto_teto_14','stf_delegados_gabinetes_14','alckmin_seguranca_estrutura_14','portos_republicanos_pomini_14','pl_votos_ajuste_14','cleitinho_missao_14','posse_lula_5_jan_19'],
economia:['semana_orcamento_copom_13','portaria_5x2_compensacao_folgas_12','bolsas_asia_petroleo_14','meta_instabilidade_global_14','cade_meta_processo_ia_whatsapp_14','salario_minimo_2027_1744_02','china_frigorificos_habilitacao_14','decimo_terceiro_segunda_parcela_14'],
mundo:['eua_china_jantar_g20_13','china_terremoto_gansu_14','ucrania_russia_ondas_drones_13','paraguai_ueno_leilao_09','colombia_drones_militares_14','israel_lapid_chanceler_19','eua_cuba_exilio_invasao_13'],
regioes:['sul_naufragio_pesqueiro_tramandai_12','sp_incendio_25_de_marco_14','rio_bonito_prefeito_morto_09','greve_onibus_bh_mpmg_11','ba_byd_chineses_telhado_protesto_14','pa_santarem_fumaca_aulas_06','co_ms_chuva_rodovias_13']};
const extras=fs.existsSync(dir+'_velhas.txt')?JSON.parse(fs.readFileSync(dir+'_velhas.txt','utf8')):[];
let out='\n/* ===== PASSADA EDITORIAL 2026-12-14 07h ===== */\nEDICAO = {hora:\'07h\', data:\'Segunda, 14 de dezembro de 2026\'};\nAMANHA = [];\n';
arts.forEach(a=>{const o=Object.assign({},a.o);if(a.tipo!=='upd'||o.ampliada)delete o.upd;if(a.tipo==='upd'&&!o.ampliada)o.ampliada=false;out+='_UO('+JSON.stringify(a.id)+', '+JSON.stringify(o)+');\n'});
extras.forEach(([i,m])=>{out+='if(S['+JSON.stringify(i)+']){S['+JSON.stringify(i)+'].velha=true;S['+JSON.stringify(i)+'].velhaMotivo='+JSON.stringify(m)+';}\n'});
const ord={};arts.filter(a=>!a.o.ampliada).forEach(a=>{(ord[a.o.ed]=ord[a.o.ed]||[]).push(a.id)});
for(const ed of Object.keys(ord)){const l=(lead[ed]||[]).filter(i=>ord[ed].includes(i));const rest=ord[ed].filter(i=>!l.includes(i));
 out+='ORDER.'+ed+' = _top((ORDER.'+ed+'||[]), '+JSON.stringify(l.concat(rest))+');\n';}
out+='HOME_LEAD = "dino_6x1";\nHOME_ROW = ["lula_g20_19","eua_china_jantar_g20_13"];\n';
const gids=['dino_6x1','lula_g20_19','eua_china_jantar_g20_13','china_terremoto_gansu_14','stf_delegados_gabinetes_14','portos_republicanos_pomini_14','bolsas_asia_petroleo_14','sp_incendio_25_de_marco_14','semana_orcamento_copom_13','ucrania_russia_ondas_drones_13','paraguai_ueno_leilao_09','greve_onibus_bh_mpmg_11','congresso_ultima_semana_13','alckmin_seguranca_estrutura_14'];
const g=gids.map(i=>by[i]).filter(Boolean).map(a=>{const f=a.o.fontes[0];const r=a.o.resumo.split(/(?<=\.)\s+(?=[A-ZÀ-Ú])/)[0];const t=a.o.t.length>90?a.o.t.slice(0,87).replace(/\s\S*$/,'')+'…':a.o.t;return [t,r,f[0].replace(/\s*\(.*$/,''),f[1],a.o.sub,a.id]});
out+='GIRO = '+JSON.stringify(g)+'.concat(GIRO.filter(function(x){return '+JSON.stringify(g.map(x=>x[0]))+'.indexOf(x[0])<0;})).slice(0,20);\n';
const f='radar/_edicao.php';let src=fs.readFileSync(f,'utf8');const tag='\n/* ===== PASSADA EDITORIAL 2026-12-14 07h';const s0=src.indexOf(tag);
if(s0>=0)src=src.slice(0,s0);if(!src.endsWith('\n'))src+='\n';fs.writeFileSync(f,src+out);console.log('ok',arts.length);
