<?php if (!defined('ESPLANADA_OK')) { http_response_code(404); exit; }
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$conf = 0; $rum = 0; $pastasComNome = 0;
foreach ($dados['grupos'] as $g) foreach ($g['pastas'] as $p) {
  $tem = false;
  $pc = false; foreach ($p['nomes'] as $n) if (($n['status'] ?? '') === 'confirmado') $pc = true;
  foreach ($p['nomes'] as $n) { if (($n['status'] ?? '') === 'confirmado') $conf++; elseif (!$pc) $rum++; $tem = true; }
  if ($tem && $g['nome'] !== 'Nomes sem pasta definida') $pastasComNome++;
}
$atu = $dados['atualizacoes'] ?? [];
$tend = fn($t) => $t === 'alta' ? '<span class="chip up">GANHA FORÇA</span>' : ($t === 'queda' ? '<span class="chip dn">PERDE FORÇA</span>' : '');
$chip = fn($st) => $st === 'confirmado' ? '<span class="chip ok">CONFIRMADO</span>' : '<span class="chip rm">RUMOR</span>';
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>A nova Esplanada · Os rumores e os confirmados no ministério de Lula 4 · Oficina Política</title>
<meta name="description" content="Os rumores e os confirmados no ministério de Lula 4, pasta por pasta, com as atualizações das edições do Radar.">
<meta name="robots" content="noindex,nofollow">
<link rel="icon" type="image/svg+xml" href="../img/favicon.svg">
<link rel="apple-touch-icon" href="../img/apple-touch-icon.png?v=7">
<style>
@font-face{font-family:'DM Serif Display';font-style:normal;font-weight:400;font-display:swap;src:url(../fonts/dm-serif-display-latin-400-normal.woff2) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:'DM Serif Display';font-style:normal;font-weight:400;font-display:swap;src:url(../fonts/dm-serif-display-latin-ext-400-normal.woff2) format('woff2');unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}
@font-face{font-family:'Space Grotesk';font-style:normal;font-weight:300 700;font-display:swap;src:url(../fonts/space-grotesk-latin-wght-normal.woff2) format('woff2-variations');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:'Space Grotesk';font-style:normal;font-weight:300 700;font-display:swap;src:url(../fonts/space-grotesk-latin-ext-wght-normal.woff2) format('woff2-variations');unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}
:root{--roxo:#3E347E;--roxo-2:#2A2260;--roxo-3:#5a4ea6;--laranja:#F08A24;--laranja-2:#b45f06;--verde:#1E8E4E;--lilas:#D9D4F0;--creme:#FBF9F5;--tx:#1b1530;--tx2:#5d5675;--linha:#e4dfee}
*{box-sizing:border-box}
html{-webkit-text-size-adjust:100%;scroll-behavior:smooth;scroll-padding-top:76px}
body{margin:0;color:var(--tx);background:var(--creme);font:16px/1.55 'Space Grotesk',system-ui,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif}
a{color:var(--roxo-3)}a:focus-visible,summary:focus-visible,button:focus-visible{outline:3px solid var(--laranja);outline-offset:3px}
.topo{position:sticky;top:0;z-index:20;background:rgba(251,249,245,.94);backdrop-filter:blur(8px);border-bottom:1px solid var(--linha)}
.topo div{max-width:1100px;margin:0 auto;padding:10px 20px;display:flex;align-items:center;justify-content:space-between;gap:14px}
.topo img{display:block;height:30px;width:auto}
.btn{display:inline-flex;align-items:center;padding:8px 14px;border-radius:12px;background:var(--laranja);color:#2a1700;font-weight:700;font-size:14px;text-decoration:none;line-height:1.2}
.hero{background:linear-gradient(150deg,var(--roxo-2) 0%,var(--roxo) 65%,var(--roxo-3) 100%);color:#fff;overflow:hidden}
.hero .in{max-width:1100px;margin:0 auto;padding:34px 20px 30px;display:grid;grid-template-columns:minmax(0,1fr) minmax(220px,380px);gap:26px;align-items:center}
.hk{margin:0 0 8px;font-size:12px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--laranja)}
h1{margin:0;font:400 clamp(38px,6vw,64px)/1.04 'DM Serif Display',Georgia,serif;text-wrap:balance}
.sub{margin:12px 0 0;font-size:clamp(17px,2.2vw,21px);color:#e7e3fa;max-width:34ch}
.meta{margin:16px 0 0;font-size:13.5px;color:#cfc9ee}
.hero svg,.hero img{display:block;width:100%;height:auto;border-radius:18px;box-shadow:0 18px 40px -22px rgba(0,0,0,.6)}
.contagem{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px}
.cnt{display:flex;align-items:baseline;gap:8px;padding:8px 14px;border-radius:12px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16)}
.cnt b{font:400 30px/1 'DM Serif Display',Georgia,serif}.cnt span{font-size:12.5px;letter-spacing:.05em;text-transform:uppercase;color:#e7e3fa;font-weight:600}
.wrap{max-width:1100px;margin:0 auto;padding:26px 20px 60px}
.chip{display:inline-block;padding:2px 8px;border-radius:5px;font-size:11px;font-weight:700;letter-spacing:.1em;line-height:1.5;vertical-align:1px;white-space:nowrap}
.chip.rm{background:var(--laranja);color:#2a1700}.chip.ok{background:var(--verde);color:#fff}
.chip.up{background:#d9f2e3;color:#0b5a2b}.chip.dn{background:#f6dcdc;color:#8a1c1c}
.chip.nv{background:var(--lilas);color:var(--roxo-2)}
.guia{display:flex;flex-wrap:wrap;align-items:center;gap:10px 18px;margin:0 0 20px;padding:12px 16px;border-radius:14px;background:#fff;border:1px solid var(--linha);font-size:14px;color:var(--tx2)}
[hidden]{display:none!important}
.guia span{display:inline-flex;align-items:center;gap:8px}
.filtros{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 6px}
.filtros button{font:600 14px 'Space Grotesk',sans-serif;padding:8px 14px;border-radius:999px;border:1.5px solid var(--lilas);background:#fff;color:var(--roxo);cursor:pointer}
.filtros button[aria-pressed=true]{background:var(--roxo);border-color:var(--roxo);color:#fff}
h2{font:400 clamp(26px,3.4vw,36px)/1.12 'DM Serif Display',Georgia,serif;color:var(--roxo);margin:34px 0 4px}
.gnome{display:flex;align-items:center;gap:12px;margin:30px 0 12px;font-size:12.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--roxo)}
.gnome::after{content:"";flex:1;height:1px;background:var(--lilas)}
.grade{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.pasta{background:#fff;border:1.5px solid var(--linha);border-radius:16px;padding:16px 18px 14px;display:flex;flex-direction:column;gap:8px;min-width:0}
.pasta.tem{border-color:var(--lilas)}.pasta.cf{border-color:var(--verde);box-shadow:0 0 0 3px rgba(30,142,78,.12)}
.pasta h3{margin:0;font:400 23px/1.15 'DM Serif Display',Georgia,serif;color:var(--roxo-2);text-wrap:balance}
.hoje{margin:-2px 0 0;font-size:13px;color:var(--tx2)}.hoje b{color:var(--tx)}
.nota{margin:0;font-size:13.5px;color:var(--tx2);padding:8px 10px;border-left:3px solid var(--lilas);background:#f6f4fb;border-radius:0 8px 8px 0}
.vazio{margin:0;font-size:14px;color:#8b86a3;font-style:italic}
.nomes{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:12px}
.nomes li{display:flex;flex-direction:column;gap:3px;padding-top:10px;border-top:1px dashed var(--linha)}.nomes li:first-child{border-top:0;padding-top:0}
.nm{display:flex;flex-wrap:wrap;align-items:center;gap:6px 9px}.nm b{font-size:17px;color:var(--tx)}.nm .pt{font-size:13px;color:var(--tx2)}
.obs{margin:0;font-size:14px;color:var(--tx2)}.fonte{font-size:12px;color:#8b86a3}
.atu{display:flex;flex-direction:column}
.dia{margin:22px 0 4px;font-size:12.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--roxo)}
.it{display:grid;grid-template-columns:62px minmax(0,1fr);gap:4px 14px;padding:14px 0;border-top:1px solid var(--linha)}
.ed{align-self:start;justify-self:start;margin-top:3px;font:700 12.5px/1 'Space Grotesk',sans-serif;letter-spacing:.06em;padding:6px 9px;border-radius:8px;background:var(--roxo);color:#fff}
.it h3{margin:0;font:400 clamp(20px,2.6vw,25px)/1.15 'DM Serif Display',Georgia,serif;text-wrap:balance}.it h3 a{color:var(--tx);text-decoration:none}.it h3 a:hover{text-decoration:underline;text-decoration-color:var(--laranja);text-underline-offset:4px}
.it p{margin:4px 0 0;font-size:15.5px;color:var(--tx2);max-width:68ch}
details.mais summary{cursor:pointer;margin:14px 0 0;padding:12px 16px;border:1.5px solid var(--roxo);border-radius:12px;color:var(--roxo);font-weight:700;list-style:none;text-align:center}
details.mais summary::-webkit-details-marker{display:none}
.rodape{margin-top:40px;padding-top:18px;border-top:1px solid var(--linha);font-size:13.5px;color:var(--tx2)}
@media(max-width:860px){.hero .in{grid-template-columns:minmax(0,1fr)}.hero svg,.hero img{max-width:420px}.grade{grid-template-columns:minmax(0,1fr)}}
@media(max-width:480px){.it{grid-template-columns:minmax(0,1fr)}.ed{margin:0}}
@media print{.topo,.filtros,details.mais summary{display:none}}
</style>
</head>
<body>
<header class="topo"><div><a href="../" aria-label="Oficina Política, página inicial"><img src="../img/logo-cor.svg" width="1497" height="248" alt="Oficina Política"></a>
<a class="btn" href="../radar/">Voltar ao Radar</a></div></header>
<section class="hero"><div class="in">
<div><p class="hk">Radar · Governo Lula 4</p>
<h1>A nova Esplanada</h1>
<p class="sub">Os rumores e os confirmados no ministério de Lula 4</p>
<div class="contagem">
<div class="cnt"><b><?= (int)$conf ?></b><span>confirmado<?= $conf === 1 ? '' : 's' ?></span></div>
<div class="cnt"><b><?= (int)$pastasComNome ?></b><span>pastas com nomes ventilados</span></div>
<div class="cnt"><b><?= (int)$dados['pastas_hoje'] ?> → <?= (int)$dados['pastas_previsto'] ?></b><span>ministérios</span></div>
</div>
<p class="meta">Atualizado em <?= $e($dados['atualizado']) ?> às <?= $e($dados['edicao']) ?> · Oficina Política</p></div>
<img src="../img/esplanada.svg" width="240" height="140" alt="Ilustração da Esplanada dos Ministérios, com o Congresso Nacional ao centro">
</div></section>
<main class="wrap">
<p class="guia"><span><span class="chip ok">CONFIRMADO</span> oficializado por Lula, pelo Planalto ou pelo próprio nome</span><span><span class="chip rm">RUMOR</span> publicado pela imprensa, sem confirmação oficial</span><span><span class="chip up">GANHA FORÇA</span> <span class="chip dn">PERDE FORÇA</span> movimento do nome nas últimas apurações</span></p>
<div class="filtros" role="group" aria-label="Filtrar ministérios">
<button type="button" data-f="todos" aria-pressed="true">Todos os ministérios</button>
<button type="button" data-f="nomes" aria-pressed="false">Com nomes ventilados</button>
<button type="button" data-f="conf" aria-pressed="false">Só confirmados</button></div>
<?php foreach ($dados['grupos'] as $g): ?>
<div class="gnome"><?= $e($g['nome']) ?></div>
<div class="grade">
<?php foreach ($g['pastas'] as $p):
  $tem = !empty($p['nomes']); $cf = false;
  foreach ($p['nomes'] as $n) if (($n['status'] ?? '') === 'confirmado') $cf = true; ?>
<article class="pasta<?= $tem ? ' tem' : '' ?><?= $cf ? ' cf' : '' ?>">
<h3><?= $e($p['nome']) ?><?php if (!empty($p['nova'])): ?> <span class="chip nv">PASTA NOVA</span><?php endif; ?></h3>
<?php if (!empty($p['hoje'])): ?><p class="hoje">Hoje: <b><?= $e($p['hoje']) ?></b></p><?php endif; ?>
<?php if ($tem): ?><ul class="nomes">
<?php foreach ($p['nomes'] as $n): if ($cf && ($n['status'] ?? '') !== 'confirmado') continue; ?><li><div class="nm"><b><?= $e($n['nome']) ?></b><?php if (!empty($n['partido'])): ?><span class="pt"><?= $e($n['partido']) ?></span><?php endif; ?> <?= $chip($n['status'] ?? 'rumor') ?> <?= $cf ? '' : $tend($n['tendencia'] ?? '') ?></div>
<?php if (!empty($n['obs'])): ?><p class="obs"><?= $e($n['obs']) ?></p><?php endif; ?>
<?php if (!empty($n['fonte'])): ?><span class="fonte">Fonte: <?= $e($n['fonte']) ?></span><?php endif; ?></li>
<?php endforeach; ?></ul>
<?php else: ?><p class="vazio">Nenhum nome ventilado até agora.</p><?php endif; ?>
<?php if (!empty($p['nota'])): ?><p class="nota"><?= $e($p['nota']) ?></p><?php endif; ?>
</article>
<?php endforeach; ?>
</div>
<?php endforeach; ?>

<h2 id="atualizacoes">Atualizações</h2>
<p style="margin:0;color:var(--tx2)">O que saiu nas quatro edições diárias do Radar (7h, 11h, 15h e 19h) sobre a composição do ministério. As mais novas vêm primeiro.</p>
<div class="atu">
<?php
$ultimoDia = ''; $i = 0; $aberto = false; $limite = 12;
foreach ($atu as $a):
  if ($i === $limite) { echo '<details class="mais"><summary>Ver atualizações anteriores</summary>'; $aberto = true; $ultimoDia = ''; }
  if ($a['data'] !== $ultimoDia) { echo '<div class="dia">' . $e($a['data']) . '</div>'; $ultimoDia = $a['data']; } ?>
<div class="it"><span class="ed"><?= $e($a['edicao']) ?></span><div><h3><a href="<?= $e($a['url'] ?? ('../radar/#materia-' . $a['materia'])) ?>"><?= $e($a['t']) ?></a></h3><p><?= $e($a['fina']) ?></p></div></div>
<?php $i++; endforeach; if ($aberto) echo '</details>'; ?>
</div>
<p class="rodape">As informações vêm das edições do Radar da Oficina Política e da imprensa, e mudam conforme novos anúncios. Nomes marcados como rumor não foram oficializados. Esta página é atualizada a cada edição do Radar.</p>
</main>
<script>
(function(){
  var bs=document.querySelectorAll('.filtros button'),ps=document.querySelectorAll('.pasta'),gs=document.querySelectorAll('.gnome');
  function filtra(f){
    ps.forEach(function(p){p.hidden=!(f==='todos'||(f==='nomes'&&p.classList.contains('tem'))||(f==='conf'&&p.classList.contains('cf')));});
    gs.forEach(function(g){var gr=g.nextElementSibling,vis=gr.querySelector('.pasta:not([hidden])');g.hidden=gr.hidden=!vis;});
  }
  bs.forEach(function(x){x.addEventListener('click',function(){bs.forEach(function(y){y.setAttribute('aria-pressed',y===x?'true':'false')});filtra(x.dataset.f);});});
})();
</script>
</body>
</html>
