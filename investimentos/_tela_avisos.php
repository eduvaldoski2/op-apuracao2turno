<?php // Tela Ajustes: avisos, saldo e conta. Incluída por index.php (acesso direto negado).
[, $vapid] = pi_vapid(); $n = (int)pi_sql('SELECT COUNT(*) FROM subs')->fetchColumn(); ?>
<h1 class="titulo-tela">Ajustes</h1>
<?php if ($desligado): ?><p class="aviso"><b>Avisos automáticos desligados.</b> A tarefa automática da hospedagem não está rodando. Sem ela, preços de ordens e alertas não são conferidos.</p><?php endif; ?>
<div class="duas">
<section class="cartao folga"><h2>Notificação no celular</h2><p class="fraco"><?= $n ?> <?= $n === 1 ? 'aparelho ativado' : 'aparelhos ativados' ?>. Abra o painel no celular e toque no botão. No iPhone, só funciona pelo app instalado na tela inicial.</p>
  <button id="ativar" class="cheio" data-chave="<?= e($vapid) ?>" data-csrf="<?= e($csrf) ?>">Ativar neste aparelho</button><?= form('testar', 'avisos') ?><button class="leve cheio">Enviar teste</button></form><p id="estado" class="fraco" role="status"></p></section>
<section class="cartao folga"><h2>E-mail e sensibilidade</h2><?= form('config', 'avisos') ?><?= campo('E-mail que recebe os avisos', 'email', pi_get('email') !== '' || pi_get('email_inicial') === '1' ? pi_get('email') : (string)$u['contato'], 'type="email"') ?><div class="campos"><?= campo('Avisar se mexer no dia (%)', 'mov1', pi_get('mov1', '3'), 'inputmode="decimal"') ?><?= campo('Avisar se mexer em 2 pregões (%)', 'mov2', pi_get('mov2', '5'), 'inputmode="decimal"') ?></div><label class="marcar"><input type="checkbox" name="detalhe" value="1"<?= pi_com_detalhe() ? ' checked' : '' ?>>Mostrar ações e valores no celular e no e-mail</label><p class="fraco">Desmarcado, o aviso só diz que há novidade no painel.</p><button class="cheio">Salvar</button></form></section>
<?php $mt5Lig = pi_mt5_ligado(); $mt5 = pi_mt5_json('precos.json'); $mt5Vivo = $mt5Lig && $mt5 && pi_agora() - $mt5['recebido'] <= PI_MT5_FRESCO; ?>
<section class="cartao folga" id="mt5"><h2>Preço pela Clear (MetaTrader 5)</h2>
  <p class="fraco"><?= !$mt5Lig ? 'Desligado. O preço vem de fonte gratuita, com cerca de 15 minutos de atraso.' : ($mt5Vivo ? 'Recebendo: ' . ($n5 = count(pi_mt5_frescos())) . ($n5 === 1 ? ' ação' : ' ações') . ', último envio às ' . date('H:i:s', $mt5['recebido']) . '.' : 'Sem sinal do seu computador' . ($mt5 ? ' desde ' . date('d/m H:i', $mt5['recebido']) : '') . '. Enquanto isso, o preço vem da fonte com atraso.') ?></p>
  <?php if ($mt5Cod): ?><label>Código (copie agora)<input type="text" readonly value="<?= e($mt5Cod) ?>" autocomplete="off"></label><?php endif; ?>
  <p class="fraco">O programa só lê preços e não envia ordens. Seu computador precisa ficar ligado, com o MetaTrader aberto. <a href="mt5/PainelCotacoes.mq5" download>Baixar o programa</a></p>
  <?= form('mt5_gera', 'avisos') ?><button class="<?= $mt5Lig ? 'leve cheio' : 'cheio' ?>"><?= $mt5Lig ? 'Gerar outro código' : 'Gerar código' ?></button></form>
  <?php if ($mt5Lig): ?><?= form('mt5_desliga', 'avisos') ?><button class="leve cheio">Desligar</button></form><?php endif; ?></section>
<section class="cartao sanfona">
  <details id="enviados"><summary>Avisos enviados<?= icone('seta') ?></summary><ul class="noticias"><?php $env = pi_sql('SELECT * FROM envios ORDER BY id DESC LIMIT 20')->fetchAll(); if (!$env): ?><li>Nenhum aviso enviado ainda.</li><?php endif; foreach ($env as $x): ?><li><b><?= e($x['titulo']) ?></b><br><?= nl2br(e($x['texto'])) ?><small><?= date('d/m H:i', strtotime($x['criado'])) ?>, celular <?= (int)$x['push'] ?>, e-mail <?= $x['email'] ? 'sim' : 'não' ?></small></li><?php endforeach; ?></ul></details>
  <details id="conta"><summary>Conta<?= icone('seta') ?></summary><div><p class="fraco">Acesso restrito a <?= e($u['contato']) ?>. <a href="/conta.html">Trocar a senha</a></p><button type="button" class="leve cheio" id="sair-op">Sair da conta</button></div></details>
</section>
<section class="cartao"><ul class="lista"><li class="lanc"><a href="./?aba=registrar#saldo">Saldo em dinheiro</a><span class="fraco"><?= pi_brl($caixa) ?></span></li><li class="lanc"><a href="./?aba=modelo">Como o modelo decide</a></li></ul></section>
</div>
<p class="nota">Tarefa automática: <?= $status ? 'rodou em ' . date('d/m H:i', strtotime($status['rodou'])) . ' (' . e($status['resultado']) . ')' : 'ainda não rodou' ?>. Cópias de segurança guardadas: <?= count(glob(PI_DADOS . '/backups/*.sqlite') ?: []) ?>.</p>
