// Edição 29/12 19h, passada 2e: aposenta matérias paradas (não P0) com motivo honesto; P0 nunca é aposentada.
const fs = require('fs');
const fonte = 'radar/_edicao.php';
let src = fs.readFileSync(fonte, 'utf8');
const mark = '\n/* ---- Edição 19h 29/12 (passada 2e) ---- */';
const i0 = src.lastIndexOf(mark); if (i0 >= 0) src = src.slice(0, i0);
const P = JSON.parse(fs.readFileSync('radar/tools/pautas.json', 'utf8'));
const p0 = new Set([].concat(...P.pautas.filter(p => p.aberta && p.prio === 'P0').map(p => p.materias || [])));
const cand = ['maioridade','dino_6x1','tse_novo','flavio_senado','ministerio_idoso_lula_20','brb_caixa_celina_fazenda_nega_26','pa_santarem_emergencia_saude_fumaca_28','gilmar_sumula_pautas_bomba_28','boulos_migracao_pt_01_12','paraguai_ocampos_ueno_02','tse_contas_lula_alckmin_04_12','bolsonaro_fake_news_arquivado_04_12','anvisa_diretor_insumos_pf_04_12','bolsa_familia_unificado_10_dez_04','ibge_pobreza_2025_04','sp_covid_1871_04','ucrania_acordo','israel_eisenkot_governo_23'];
const aposentar = cand.filter(i => !p0.has(i));
let code = '\n/* ---- Edição 19h 29/12 (passada 2e) ---- */\nEDICAO = {hora:\'19h\', data:\'Terça, 29 de dezembro de 2026\'};\n';
for (const i of aposentar) {
  code += "if (S[" + JSON.stringify(i) + "]) { S[" + JSON.stringify(i) + "].velha = true; S[" + JSON.stringify(i) + "].velhaMotivo = 'sem desdobramento novo nas buscas de 29/12'; }\n";
}
fs.writeFileSync(fonte, src.replace(/\s*$/, '\n') + code);
console.log('OK passada 2e: aposentadas', aposentar.length, 'puladas (P0):', cand.length - aposentar.length, aposentar.join(','));
