<?php // Tela Registrar. Incluída por index.php (acesso direto negado).
$g = fn($k) => substr((string)($_GET[$k] ?? ''), 0, 12);
$prazo = ''; if ((int)$g('n') > 0) { $d = time(); for ($i = 0; $i < min(60, (int)$g('n'));) { $d += 86400; if (date('N', $d) <= 5) $i++; } $prazo = date('Y-m-d', $d); }
$conhecidos = array_values(array_unique(array_merge(array_keys($uni), $tickers)));
$chave = fn($o) => $o['tipo'] . '|' . $o['ticker'] . '|' . (int)$o['qtd'] . '|' . number_format((float)$o['preco'], 2, '.', '');
$jaOrdens = array_map($chave, $ordens);
$jaPos = []; foreach ($cart['posicoes'] as $t => $p) $jaPos[$t] = $p['qtd'];
$feitas = array_map($chave, pi_a_conferir());
$nomes = []; foreach ($conhecidos as $t) $nomes[$t] = pi_nome($t);
$abre = icone('seta'); ?>
<h1 class="titulo-tela">Registrar</h1>
<div class="duas registrar-duas">
<section class="cartao folga" id="print" data-nomes="<?= e(json_encode((object)$nomes, JSON_UNESCAPED_UNICODE)) ?>" data-conhecidos="<?= e(json_encode($conhecidos)) ?>" data-ordens="<?= e(json_encode($jaOrdens)) ?>" data-posicoes="<?= e(json_encode((object)$jaPos)) ?>" data-feitas="<?= e(json_encode($feitas)) ?>">
  <h2>Enviar print da corretora</h2>
  <p class="fraco">Boleta, ordens, posição ou saldo. A leitura acontece no seu aparelho: a imagem não é enviada a lugar nenhum. Ordens lidas do print ficam como valendo até cancelar.</p>
  <label class="soltar" id="soltar"><?= icone('camera') ?><b>Escolher imagens</b><span>ou arraste para cá, ou cole com Ctrl+V</span><input type="file" id="arquivos" accept="image/*" multiple></label>
  <p id="andamento" role="status" aria-live="polite"></p>
  <?= form('importar_print', 'registrar', 'id="conferir" hidden') ?><h2>Confira antes de registrar</h2><div id="lidos"></div><input type="hidden" name="itens" id="itens"><label class="marcar"><input type="checkbox" name="mexe" value="1" id="mexe">Descontar (ou somar) as compras e vendas no saldo</label><button class="grande cheio">Confirmar e registrar</button></form>
</section>

<section class="cartao sanfona"><div class="titulo"><h2>Ou preencha à mão</h2></div>
<details id="compra"<?= $g('ticker') && !$g('ordem') ? ' open' : '' ?>><summary>Compra ou venda feita<?= $abre ?></summary><?= form('op', 'carteira') ?><div class="campos"><label>Tipo<select name="tipo"><option value="C">Compra</option><option value="V">Venda</option></select></label><?= campo('Ação', 'ticker', $g('ordem') ? '' : $g('ticker'), 'required maxlength="7" autocapitalize="characters" placeholder="VALE3"') ?><?= campo('Quantidade', 'qtd', $g('qtd') ?: '', 'required inputmode="numeric"') ?><?= campo('Preço (R$)', 'preco', $g('preco'), 'required inputmode="decimal"') ?><?= campo('Taxas (R$)', 'taxas', '', 'inputmode="decimal"') ?><?= campo('Data', 'data', date('Y-m-d'), 'type="date"') ?><?= campo('Se compra: vender em', 'alvo', $g('alvo'), 'inputmode="decimal"') ?><?= campo('Se compra: sair se cair a', 'limite', $g('limite'), 'inputmode="decimal"') ?><?= campo('Se compra: vender até', 'prazo', $prazo, 'type="date"') ?></div><label><input type="checkbox" name="mexe" value="1" checked>Atualizar o saldo</label><button class="cheio">Registrar</button></form></details>
<details id="nova-ordem"<?= $g('ordem') ? ' open' : '' ?>><summary>Ordem em aberto na corretora<?= $abre ?></summary><?= form('ordem', 'carteira') . oculto('v', 'ordens') ?><div class="campos"><label>Tipo<select name="tipo"><option value="C">Compra</option><option value="V">Venda</option></select></label><?= campo('Ação', 'ticker', $g('ordem') ? $g('ticker') : '', 'required maxlength="7" autocapitalize="characters"') ?><?= campo('Quantidade', 'qtd', '', 'required inputmode="numeric"') ?><?= campo('Preço (R$)', 'preco', '', 'required inputmode="decimal"') ?><?= campo('Vale até (vazio: até cancelar)', 'validade', '', 'type="date" min="' . date('Y-m-d') . '"') ?></div><button class="cheio">Anotar</button></form><p class="fraco">O painel só anota; não envia nada à corretora.</p></details>
<details id="saldo"><summary>Saldo em dinheiro<?= $abre ?></summary><div><p class="fraco">Saldo no painel: <?= pi_brl($caixa) ?></p><?= form('deposito', 'carteira') ?><div class="lado"><?= campo('Somar um aporte (R$)', 'valor', '', 'inputmode="decimal"') ?><button>Somar</button></div></form><?= form('caixa', 'carteira') ?><div class="lado"><?= campo('Ou corrigir o saldo total (R$)', 'valor', nbr($caixa), 'inputmode="decimal"') ?><button class="leve">Corrigir</button></div></form></div></details>
<details id="acompanhar"><summary>Acompanhar uma ação<?= $abre ?></summary><?= form('regra', 'carteira') ?><div class="campos"><?= campo('Ação', 'ticker', '', 'required maxlength="7" autocapitalize="characters"') ?><?= campo('Avisar se chegar a (opcional)', 'compra', '', 'inputmode="decimal"') ?></div><button class="cheio">Acompanhar</button></form></details>
<details id="importar"><summary>Importar várias linhas<?= $abre ?></summary><?= form('importar', 'registrar') ?><label>Uma por linha<textarea name="texto" placeholder="SALDO;1000,00&#10;COMPRA;VALE3;10;50,00&#10;ORDEM;COMPRA;ITUB4;10;40,00"></textarea></label><label><input type="checkbox" name="substituir" value="1">Substituir tudo (os lançamentos atuais ficam guardados como estornados; antes é feita uma cópia de segurança)</label><button class="cheio">Importar</button></form></details>
</section>
</div>
<p class="nota">Os lançamentos já feitos ficam em <a href="./?aba=carteira&amp;v=historico">Carteira, Histórico</a>.</p>
