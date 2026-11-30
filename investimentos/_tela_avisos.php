<?php // Tela Ajustes: avisos, saldo e conta. Incluída por index.php (acesso direto negado).
[, $vapid] = pi_vapid(); $n = (int)pi_sql('SELECT COUNT(*) FROM subs')->fetchColumn(); ?>
<h1 class="titulo-tela">Ajustes</h1>
<?php if ($desligado): ?><p class="aviso"><b>Avisos automáticos desligados.</b> A tarefa automática da hospedagem não está rodando. Sem ela, preços de ordens e alertas não são conferidos.</p><?php endif; ?>
<div class="duas">
<section class="cartao folga"><h2>Notificação no celular</h2><p class="fraco"><?= $n ?> <?= $n === 1 ? 'aparelho ativado' : 'aparelhos ativados' ?>. Abra o painel no celular e toque no botão. No iPhone, só funciona pelo app instalado na tela inicial.</p>
  <button id="ativar" class="cheio" data-chave="<?= e($vapid) ?>" data-csrf="<?= e($csrf) ?>">Ativar neste aparelho</button><?= form('testar', 'avisos') ?><button class="leve cheio">Enviar teste</button></form><p id="estado" class="fraco" role="status"></p></section>
<section class="cartao folga"><h2>E-mail e sensibilidade</h2><?= form('config', 'avisos') ?><?= campo('E-mail que recebe os avisos', 'email', pi_get('email') !== '' || pi_get('email_inicial') === '1' ? pi_get('email') : (string)$u['contato'], 'type="email"') ?><div class="campos"><?= campo('Avisar se mexer no dia (%)', 'mov1', pi_get('mov1', '3'), 'inputmode="decimal"') ?><?= campo('Avisar se mexer em 2 pregões (%)', 'mov2', pi_get('mov2', '5'), 'inputmode="decimal"') ?></div><label class="marcar"><input type="checkbox" name="detalhe" value="1"<?= pi_com_detalhe() ? ' checked' : '' ?>>Mostrar ações e valores no celular e no e-mail</label><p class="fraco">Desmarcado, o aviso só diz que há novidade no painel.</p><button class="cheio">Salvar</button></form></section>
<?php require_once __DIR__ . '/_fator.php'; $novo = pi_get('fator_novo'); ?>
<section class="cartao folga" id="segundo-fator"><h2>Segundo fator</h2>
<?php if (pi_fator_ativo()): ?><p class="fraco">Ligado. Ligar a simulação, destravar, mudar limites e promover estratégia pedem o código. Parar e pausar nunca pedem.</p>
  <?= form('fator_desliga', 'avisos') . campo('Código atual', 'codigo', '', 'inputmode="numeric" autocomplete="one-time-code" maxlength="7" required') ?><button class="leve cheio">Desligar</button></form>
<?php elseif ($novo !== ''): ?><p class="fraco">1. No app de senhas do celular, crie um código de verificação com esta chave (ou <a href="otpauth://totp/Minhas%20a%C3%A7%C3%B5es?secret=<?= e($novo) ?>&amp;issuer=Minhas%20a%C3%A7%C3%B5es">toque aqui no próprio celular</a>).</p>
  <p><b class="chave-fator"><?= e(implode(' ', str_split($novo, 4))) ?></b></p><p class="fraco">2. Digite o código de 6 dígitos que aparecer. Só então ele passa a valer.</p>
  <?= form('fator_liga', 'avisos') . campo('Código', 'codigo', '', 'inputmode="numeric" autocomplete="one-time-code" maxlength="7" required') ?><button class="cheio">Ligar</button></form>
<?php else: ?><p class="fraco">Uma confirmação extra, com um código do app de senhas do celular, antes de ligar ou ampliar a automação. Opcional. Se perder o celular, o desligamento é feito no servidor.</p>
  <?= form('fator_prepara', 'avisos') ?><button class="leve cheio">Preparar</button></form><?php endif; ?></section>
<section class="cartao sanfona">
  <details id="enviados"><summary>Avisos enviados<?= icone('seta') ?></summary><ul class="noticias"><?php $env = pi_sql('SELECT * FROM envios ORDER BY id DESC LIMIT 20')->fetchAll(); if (!$env): ?><li>Nenhum aviso enviado ainda.</li><?php endif; foreach ($env as $x): ?><li><b><?= e($x['titulo']) ?></b><br><?= nl2br(e($x['texto'])) ?><small><?= date('d/m H:i', strtotime($x['criado'])) ?>, celular <?= (int)$x['push'] ?>, e-mail <?= $x['email'] ? 'sim' : 'não' ?></small></li><?php endforeach; ?></ul></details>
  <details id="conta"><summary>Conta<?= icone('seta') ?></summary><div><p class="fraco">Acesso restrito a <?= e($u['contato']) ?>. <a href="/conta.html">Trocar a senha</a></p><button type="button" class="leve cheio" id="sair-op">Sair da conta</button></div></details>
</section>
<section class="cartao"><ul class="lista"><li class="lanc"><a href="./?aba=registrar#saldo">Saldo em dinheiro</a><span class="fraco"><?= pi_brl($caixa) ?></span></li><li class="lanc"><a href="./?aba=modelo">Como o modelo decide</a></li><li class="lanc"><a href="./?aba=automacao">Automação em simulação</a></li><li class="lanc"><a href="./?aba=pesquisa">Pesquisa de estratégias</a></li></ul></section>
</div>
<p class="nota">Tarefa automática: <?= $status ? 'rodou em ' . date('d/m H:i', strtotime($status['rodou'])) . ' (' . e($status['resultado']) . ')' : 'ainda não rodou' ?>. Cópias de segurança guardadas: <?= count(glob(PI_DADOS . '/backups/*.sqlite') ?: []) ?>.</p>
