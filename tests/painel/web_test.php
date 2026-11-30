<?php
// Testa o painel pelo servidor embutido do PHP, numa cópia temporária com dados inventados.
require __DIR__ . '/base.php';
$site = sys_get_temp_dir() . '/pi-site-' . getmypid();
passthru(escapeshellarg(__DIR__ . '/monta_site.sh') . ' ' . escapeshellarg($site), $c); if ($c) exit(1);
$porta = 8100 + getmypid() % 500;
$srv = proc_open(['php', '-d', 'display_errors=1', '-d', 'error_reporting=32767', '-S', "127.0.0.1:$porta", '-t', "$site", "$site/roteador.php"], [1 => ['file', "$site/servidor.log", 'a'], 2 => ['file', "$site/servidor.log", 'a']], $pipes);
register_shutdown_function(function () use ($srv, $site) { proc_terminate($srv); });
usleep(700000);
function pede(string $url, array $o = []): array {
  global $porta; $h = curl_init("http://127.0.0.1:$porta$url"); $cab = [];
  curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_HEADERFUNCTION => function ($c, $l) use (&$cab) { $cab[] = trim($l); return strlen($l); }, CURLOPT_COOKIE => implode('; ', $o['cookies'] ?? [])]);
  if (isset($o['post'])) curl_setopt($h, CURLOPT_POSTFIELDS, is_array($o['post']) ? http_build_query($o['post']) : $o['post']);
  $corpo = (string)curl_exec($h); $cod = curl_getinfo($h, CURLINFO_HTTP_CODE); curl_close($h);
  return [$cod, $corpo, $cab];
}
// dados: criados pelo próprio painel dentro da cópia
$dados = "$site/investimentos/dados";
$prepara = 'define("PI_DADOS", ' . var_export($dados, true) . '); date_default_timezone_set("America/Sao_Paulo"); require ' . var_export("$site/investimentos/_lib.php", true) . '; '
  . '$GLOBALS["PI_PUSH_TESTE"]=fn()=>201; $GLOBALS["PI_EMAIL_TESTE"]=fn()=>true; pi_define_caixa(5000,"teste"); pi_operacao("C","AAAA3",100,10.0,0,"2026-01-05",false); pi_operacao("C","BBBB4",10,50.0,0,"2026-01-06",false); '
  . 'pi_nova_ordem("C","CCCC3",10,1.0); $v = pi_nova_ordem("C","DDDD3",10,999.0); pi_nova_ordem("V","AAAA3",10,0.5, date("Y-m-d", time()+86400*30)); '
  . 'pi_sql("UPDATE ordens SET criado=?", [time()-3600]); pi_sql("UPDATE ordens SET estado=\'provavel\', provavel_em=?, provavel_exato=1 WHERE id=?", [time()-600, $v]); '
  . 'pi_sql("INSERT INTO ops (tipo,ticker,data,qtd,preco,auto,exato,origem,qualidade,mexeu_caixa) VALUES (\'C\',\'FFFF3\',\'2026-03-01\',4,25.0,?,1,\'inferida_pelo_preco\',\'a_conferir\',1)", [time()-7200]); pi_lanca("op:".pi_db()->lastInsertId(), pi_linhas_op(["tipo"=>"C","ticker"=>"FFFF3","qtd"=>4,"preco"=>25.0,"taxas"=>0], true), "teste"); '
  . 'pi_sql("INSERT INTO subs (endpoint,criado) VALUES (?,?)", ["https://fcm.googleapis.com/fcm/send/inventado", date("c")]); pi_enviar("Provável execução", "compra de 10 DDDD3");';
shell_exec('php -r ' . escapeshellarg($prepara));
$db = fn() => pi_abre_arquivo("$dados/painel.sqlite");
$foto = function () use ($db) { $d = $db(); $r = []; foreach (['ops', 'ordens', 'historico', 'audit_events', 'envios', 'config', 'recs', 'avisos', 'ledger_entries', 'daily_nav', 'job_runs'] as $t) $r[$t] = md5(json_encode($d->query("SELECT * FROM $t" . ($t === 'config' ? " WHERE k NOT LIKE 'vapid%'" : ''))->fetchAll())); return $r; };
$dono = ['cookies' => ['teste_login=dono']];

caso('Sem login: não mostra nada da carteira; aviso do celular recusado');
[$cod, $html] = pede('/investimentos/'); igual($cod, 200, 'porta'); ok(!str_contains($html, 'AAAA3') && str_contains($html, 'Entre para continuar'), 'só a tela de entrada');
[$cod] = pede('/investimentos/?push=1', ['post' => json_encode(['endpoint' => 'https://fcm.googleapis.com/fcm/send/inventado'])]); igual($cod, 403, 'push sem login');
[$cod] = pede('/investimentos/?push=1', $dono + ['post' => json_encode(['endpoint' => 'https://fcm.googleapis.com/fcm/send/outro'])]); igual($cod, 403, 'push com inscrição desconhecida');
[$cod, $j] = pede('/investimentos/?push=1', $dono + ['post' => json_encode(['endpoint' => 'https://fcm.googleapis.com/fcm/send/inventado'])]); igual($cod, 200, 'push do dono');
ok(!str_contains($j, 'DDDD3') && str_contains($j, 'aviso novo'), 'por padrão, o aviso não leva dados');

caso('T02: abrir todas as páginas não muda ordens, saldo, histórico nem envia aviso');
[, , $cab] = pede('/investimentos/', $dono); $sessao = '';
foreach ($cab as $l) if (preg_match('/^Set-Cookie: (PAINELB3SID=[^;]+)/i', $l, $m)) $sessao = $m[1];
ok($sessao !== '', 'sessão criada');
$antes = $foto();
$urls = ['', '?aba=carteira', '?aba=carteira&v=ordens', '?aba=carteira&v=historico', '?aba=carteira&v=rendimento', '?aba=registrar', '?aba=oportunidades', '?aba=desempenho', '?aba=avisos', '?aba=modelo', '?aba=empresas', '?aba=empresa&t=VALE3', '?aba=fichas'];
foreach ($urls as $u) {
  [$cod, $html] = pede("/investimentos/$u", ['cookies' => ['teste_login=dono', $sessao]]);
  igual($cod, 200, "página $u");
  ok(!preg_match('/(Warning|Fatal error|Notice|Deprecated)(<\/b>)?:/', $html), "sem erro do PHP em '$u': " . (preg_match('/(?:Warning|Fatal error|Notice|Deprecated).{0,200}/s', $html, $m) ? strip_tags($m[0]) : ''));
  $paginas[$u] = $html;
}
$depois = $foto(); foreach ($antes as $t => $h) igual($depois[$t], $h, "tabela $t igual depois de navegar");
ok(str_contains($paginas['?aba=carteira&v=ordens'], 'Confirme a execução'), 'mostra o que confirmar');
ok(str_contains($paginas['?aba=carteira&v=ordens'], 'vale até cancelar'), 'mostra a validade');
ok(str_contains($paginas['?aba=carteira'], 'Lançados só pelo preço'), 'mostra o que conferir');
ok(str_contains($paginas['?aba=carteira&v=historico'], 'Estornar') && !str_contains($paginas['?aba=carteira&v=historico'], '>Excluir<'), 'histórico estorna, não exclui');

caso('T15: sem o código de segurança (CSRF), nenhuma ação é aceita');
preg_match('/name="csrf" value="([a-f0-9]+)"/', $paginas['?aba=carteira&v=ordens'], $m); $csrf = $m[1] ?? ''; ok($csrf !== '', 'código na página');
$id = (int)$db()->query("SELECT id FROM ordens WHERE estado='provavel'")->fetchColumn();
[$cod] = pede('/investimentos/', ['cookies' => ['teste_login=dono', $sessao], 'post' => ['acao' => 'confirma_ordem', 'id' => $id, 'mexe' => '1']]); igual($cod, 403, 'sem código');
[$cod] = pede('/investimentos/', ['cookies' => ['teste_login=dono', $sessao], 'post' => ['csrf' => 'errado', 'acao' => 'del_ordem', 'id' => $id]]); igual($cod, 403, 'código errado');
[$cod] = pede('/investimentos/', ['post' => ['csrf' => $csrf, 'acao' => 'del_ordem', 'id' => $id]]); ok($cod !== 302, 'sem login não age');
igual($db()->query("SELECT estado FROM ordens WHERE id=$id")->fetchColumn(), 'provavel', 'ordem intacta');

caso('Confirmar, anotar com validade e estornar pelo formulário');
$posta = fn(array $c) => pede('/investimentos/', ['cookies' => ['teste_login=dono', $sessao], 'post' => ['csrf' => $csrf] + $c]);
$caixa = fn() => (float)($db()->query("SELECT SUM(debit_minor - credit_minor) FROM ledger_entries WHERE portfolio_id='A' AND account='caixa'")->fetchColumn() / 100); $c0 = $caixa();
[$cod] = $posta(['acao' => 'confirma_ordem', 'id' => $id, 'qtd' => '10', 'preco' => '9,00', 'data' => date('Y-m-d'), 'mexe' => '1', 'volta' => 'carteira']); igual($cod, 302, 'confirmado');
igual($caixa(), $c0 - 90.0, 'saldo');
[$cod] = $posta(['acao' => 'ordem', 'tipo' => 'C', 'ticker' => 'EEEE3', 'qtd' => '5', 'preco' => '3,00', 'validade' => '2020-01-01']); igual((int)$db()->query("SELECT COUNT(*) FROM ordens WHERE ticker='EEEE3'")->fetchColumn(), 0, 'validade passada recusada');
$posta(['acao' => 'ordem', 'tipo' => 'C', 'ticker' => 'EEEE3', 'qtd' => '5', 'preco' => '3,00', 'validade' => '']); igual($db()->query("SELECT validade_tipo FROM ordens WHERE ticker='EEEE3'")->fetchColumn(), 'cancelar', 'vazia = até cancelar');
$op = (int)$db()->query('SELECT MAX(id) FROM ops')->fetchColumn(); $posta(['acao' => 'estorna', 'id' => $op]); igual($caixa(), $c0, 'estorno devolve');
$posta(['acao' => 'config', 'email' => 'dono@teste.invalid', 'mov1' => '3', 'mov2' => '5', 'detalhe' => '1']);
[, $j] = pede('/investimentos/?push=1', $dono + ['post' => json_encode(['endpoint' => 'https://fcm.googleapis.com/fcm/send/inventado'])]); ok(str_contains($j, 'DDDD3'), 'com a opção ligada, o aviso mostra o detalhe');

caso('Provento, desdobramento, retirada e aporte pelo formulário');
$c0 = $caixa(); $qtd = fn() => (int)$db()->query("SELECT SUM(quantity) FROM ledger_entries WHERE account='acoes' AND ticker='BBBB4'")->fetchColumn(); $q0 = $qtd();
$posta(['acao' => 'provento', 'ticker' => 'BBBB4', 'valor' => '2,50', 'data' => date('Y-m-d'), 'mexe' => '1']); igual(round($caixa() - $c0, 2), 2.5, 'provento');
$posta(['acao' => 'desdobra', 'ticker' => 'BBBB4', 'qtd' => '10', 'sentido' => 'entrou', 'data' => date('Y-m-d')]); igual($qtd(), $q0 + 10, 'quantidade');
$posta(['acao' => 'desdobra', 'ticker' => 'BBBB4', 'qtd' => '10', 'sentido' => 'saiu', 'data' => date('Y-m-d')]); igual($qtd(), $q0, 'grupamento');
$posta(['acao' => 'retirada', 'valor' => '2,50']); igual(round($caixa(), 2), round($c0, 2), 'retirada');
$posta(['acao' => 'retirada', 'valor' => '999999']); igual(round($caixa(), 2), round($c0, 2), 'retirada maior que o saldo recusada');
[, $html] = pede('/investimentos/?aba=carteira&v=historico', ['cookies' => ['teste_login=dono', $sessao]]);
ok(str_contains($html, 'Provento de') && str_contains($html, 'Quantidade ajustada') && !preg_match('/(Warning|Fatal error|Notice|Deprecated)(<\/b>)?:/', $html), 'histórico mostra os novos tipos sem erro');

caso('Tarefa automática: cópia diária, batimento e provável execução sem tocar no saldo');
$c0 = $caixa(); $n0 = (int)$db()->query('SELECT COUNT(*) FROM ops')->fetchColumn();
$dia = strtotime('next monday 11:00');
$vig = 'define("PI_DADOS", ' . var_export($dados, true) . '); $GLOBALS["PI_AGORA_TESTE"]=' . $dia . '; $GLOBALS["PI_EMAIL_TESTE"]=fn()=>true; $GLOBALS["PI_PUSH_TESTE"]=fn()=>201; '
  . '$GLOBALS["PI_FONTE_TESTE"]=function(array $t){ $o=[]; foreach($t as $x) $o[$x]=["price"=>0.9,"time"=>' . $dia . '-60,"prev"=>1.0,"points"=>[[' . $dia . '-86400,1.0],[' . $dia . '-60,0.9]],"barras"=>[[' . $dia . '-60,0.9,0.92,0.88,0.9]]]; return $o; }; '
  . '$GLOBALS["PI_RSS_TESTE"]=fn()=>""; $GLOBALS["PI_RADAR_TESTE"]=fn()=>""; pi_roda(); function pi_roda(){ require ' . var_export("$site/investimentos/cron/vigia.php", true) . '; }';
file_put_contents("$dados/modelo.json", json_encode(['quando' => date('c'), 'regras' => [], 'curtas' => []]));
foreach (glob("$dados/cot-*.json") as $a) unlink($a);   // a tarefa não pode usar a cotação guardada pelas páginas
$saida = (string)shell_exec('php -d error_reporting=32767 -r ' . escapeshellarg($vig) . ' 2>&1');
ok(!preg_match('/(Warning|Fatal|Notice|Deprecated)/', $saida), "vigia sem erro: $saida");
$st = json_decode((string)@file_get_contents("$dados/vigia_status.json"), true); ok(($st['ok'] ?? false) === true, 'batimento ok: ' . ($st['resultado'] ?? 'sem status'));
igual(count(glob("$dados/backups/*diaria*.sqlite")), 1, 'cópia do dia');
igual($db()->query("SELECT estado FROM ordens WHERE ticker='CCCC3'")->fetchColumn(), 'provavel', 'CCCC3 provável');
igual($caixa(), $c0, 'saldo intacto'); igual((int)$db()->query('SELECT COUNT(*) FROM ops')->fetchColumn(), $n0, 'nenhum lançamento');

caso('Falha da fonte de cotações gera um aviso por dia e marca o batimento');
$vig2 = str_replace('$o=[]; foreach', '$o=[]; return $o; foreach', $vig);
foreach (glob("$dados/cot-*.json") as $a) unlink($a);
$n1 = (int)$db()->query("SELECT COUNT(*) FROM envios WHERE titulo='Falha no painel'")->fetchColumn();
shell_exec('php -r ' . escapeshellarg($vig2) . ' 2>&1'); shell_exec('php -r ' . escapeshellarg($vig2) . ' 2>&1');
$st = json_decode((string)file_get_contents("$dados/vigia_status.json"), true); igual($st['ok'], false, 'batimento marca falha');
igual((int)$db()->query("SELECT COUNT(*) FROM envios WHERE titulo='Falha no painel'")->fetchColumn(), $n1 + 1, 'um aviso só');
caso('Sinais: cada indicação diz a situação, a versão da regra e a fonte');
$sinal = ['ticker' => 'AAAA3', 'nome' => 'Alfa', 'setor' => 'S1', 'regra' => 'Regra de teste', 'entrada' => 'queda15', 'aprovada' => false, 'forca' => 1, 'data' => date('Y-m-d'), 'idade' => 0, 'preco' => 10.0, 'alvo' => 10.5, 'perda' => 9.6, 'alvo_pct' => 0.05, 'perda_pct' => 0.04, 'prazo' => 5, 'dia' => 0.0, 'acerto' => 55, 'media' => 1.0, 'dy' => null, 'fatores' => [], 'noticias' => [], 'ficha' => ['horizontes' => []]];
file_put_contents("$dados/sinais.json", json_encode(['data' => date('Y-m-d'), 'itens' => [$sinal], 'quedas' => []]));
file_put_contents("$dados/modelo.json", json_encode(['quando' => date('c'), 'regras' => [], 'curtas' => []]));
[, $html] = pede('/investimentos/?aba=oportunidades', ['cookies' => ['teste_login=dono', $sessao]]);
ok(str_contains($html, 'exploratória: sem aprovação') && str_contains($html, 'Versão da regra') && str_contains($html, 'Yahoo, com atraso'), 'situação, versão e fonte');
ok(str_contains($html, 'Nenhuma regra está aprovada') && !str_contains($html, 'Comprei: registrar'), 'sem aprovação, sem botão de compra');
ok(!preg_match('/(Warning|Fatal error|Notice|Deprecated)(<\/b>)?:/', $html), 'sem erro');

caso('Alvo de venda: na compra em aberto, na posição, com ordem de venda anotada e depois de vender tudo');
$ve = function (string $u) use ($dono, $sessao) { [, $h] = pede("/investimentos/$u", ['cookies' => ['teste_login=dono', $sessao]]); ok(!preg_match('/(Warning|Fatal error|Notice|Deprecated)(<\/b>)?:/', $h), "sem erro em $u"); return $h; };
$regra = fn() => $db()->query("SELECT * FROM regras WHERE ticker='GGGG3'")->fetch();
$posta(['acao' => 'ordem', 'tipo' => 'C', 'ticker' => 'GGGG3', 'qtd' => '10', 'preco' => '20,00', 'validade' => '']);
$h = $ve('?aba=carteira&v=ordens'); ok(str_contains($h, 'Sem alvo de venda') && str_contains($h, 'Definir o alvo de venda'), 'ordem de compra sem alvo, com onde definir');
$posta(['acao' => 'regra', 'ticker' => 'GGGG3', 'alvo' => '21,00', 'limite' => '19,00', 'volta' => 'carteira', 'v' => 'ordens']);
igual((float)$regra()['alvo'], 21.0, 'alvo guardado'); igual((float)$regra()['limite'], 19.0, 'limite guardado');
$h = $ve('?aba=carteira&v=ordens'); ok(str_contains($h, 'Vender em') && str_contains($h, '21,00') && str_contains($h, 'sobre a compra') && str_contains($h, 'Mudar o alvo de venda'), 'ordem mostra o alvo');
$ordemC = (int)$db()->query("SELECT id FROM ordens WHERE ticker='GGGG3' AND tipo='C'")->fetchColumn();
$posta(['acao' => 'confirma_ordem', 'id' => $ordemC, 'qtd' => '10', 'preco' => '20,00', 'data' => date('Y-m-d'), 'mexe' => '1']);
$bloco = function () use ($ve) { $h = $ve('?aba=carteira'); preg_match('/id="pos-GGGG3".*?<\/details><\/li>/s', $h, $m); return $m[0] ?? ''; };
ok(str_contains($bloco(), 'Alvo R$') && str_contains($bloco(), '21,00'), 'posição mostra o alvo planejado');
$posta(['acao' => 'ordem', 'tipo' => 'V', 'ticker' => 'GGGG3', 'qtd' => '10', 'preco' => '22,50', 'validade' => '']);
$b = $bloco(); ok(str_contains($b, 'Ordem de venda') && str_contains($b, 'Venda R$') && str_contains($b, '22,50') && str_contains($b, 'alvo anotado'), 'com ordem de venda, ela é o preço mostrado');
$ordemV = (int)$db()->query("SELECT id FROM ordens WHERE ticker='GGGG3' AND tipo='V'")->fetchColumn();
$posta(['acao' => 'confirma_ordem', 'id' => $ordemV, 'qtd' => '10', 'preco' => '22,50', 'data' => date('Y-m-d'), 'mexe' => '1']);
igual($regra()['alvo'], null, 'vendeu tudo: o alvo não sobra para a próxima compra');

caso('Vender parte mantém o alvo');
$posta(['acao' => 'op', 'tipo' => 'C', 'ticker' => 'GGGG3', 'qtd' => '10', 'preco' => '20,00', 'alvo' => '23,00', 'data' => date('Y-m-d')]);
$posta(['acao' => 'op', 'tipo' => 'V', 'ticker' => 'GGGG3', 'qtd' => '4', 'preco' => '21,00', 'data' => date('Y-m-d')]);
igual((float)$regra()['alvo'], 23.0, 'alvo mantido na venda parcial');
$posta(['acao' => 'op', 'tipo' => 'V', 'ticker' => 'GGGG3', 'qtd' => '6', 'preco' => '21,00', 'data' => date('Y-m-d')]);
igual($regra()['alvo'], null, 'lançamento à mão que zera também limpa');


caso('Referência de venda: na posição e na compra em aberto, e um toque grava o alvo sem mexer no resto');
$posta(['acao' => 'op', 'tipo' => 'C', 'ticker' => 'GGGG3', 'qtd' => '10', 'preco' => '20,00', 'data' => date('Y-m-d')]);
$posta(['acao' => 'ordem', 'tipo' => 'C', 'ticker' => 'HHHH3', 'qtd' => '10', 'preco' => '5,00', 'validade' => '']);
$posta(['acao' => 'ordem', 'tipo' => 'C', 'ticker' => 'GGGG3', 'qtd' => '5', 'preco' => '1000,00', 'validade' => '']);
$posta(['acao' => 'regra', 'ticker' => 'GGGG3', 'limite' => '18,00', 'volta' => 'carteira']);
$b = $bloco(); ok(str_contains($b, 'Metas de venda por prazo') && str_contains($b, '2 dias') && str_contains($b, '1 semana') && str_contains($b, 'se cair:') && str_contains($b, 'class="usar-ref"') && str_contains($b, 'como alvo') && str_contains($b, 'Não é previsão nem recomendação'), 'posição mostra as metas por prazo, o botão e o aviso');
ok(str_contains($b, 'Meta de 2 dias: R$'), 'resumo da posição sem alvo mostra a meta curta');
$antesRef = $foto(); $h = $ve('?aba=carteira&v=ordens'); ok(str_contains($h, 'Meta de 2 dias:'), 'ordem de compra mostra as metas');
$depoisRef = $foto(); igual($depoisRef['ordens'], $antesRef['ordens'], 'abrir não muda ordens');
preg_match('/class="usar-ref">(.*?)<\/form>/s', $bloco(), $m); preg_match_all('/name="([a-z]+)" value="([^"]*)"/', $m[1] ?? '', $c);
$campos = array_combine($c[1], $c[2]) ?: [];
ok(($campos['alvo'] ?? '') !== '' && ($campos['limite'] ?? '') === '18,00', 'o botão leva o alvo e preserva o limite');
$posta($campos);
ok(abs((float)$regra()['alvo'] - (float)str_replace(',', '.', $campos['alvo'])) < 0.001, 'alvo gravado');
igual((float)$regra()['limite'], 18.0, 'limite preservado');
$b = $bloco(); ok(str_contains($b, 'Alvo R$') && str_contains($b, 'seu alvo'), 'depois de usar, mostra o alvo e marca o prazo escolhido');

caso('Executou: qualquer ordem aberta pode ser registrada na própria lista');
$posta(['acao' => 'deposito', 'valor' => '1000,00']);
$posta(['acao' => 'ordem', 'tipo' => 'C', 'ticker' => 'JJJJ3', 'qtd' => '10', 'preco' => '7,00', 'validade' => '']);
$h = $ve('?aba=carteira&v=ordens'); ok(str_contains($h, '<summary>Executou</summary>') && str_contains($h, 'value="confirma_ordem"'), 'cada ordem tem o botão Executou');
ok(str_contains($h, 'popovertarget="executou-') && str_contains($h, 'class="janela"'), 'no computador o formulário abre em janela, sem alargar a tabela');
$o = $db()->query("SELECT * FROM ordens WHERE ticker='JJJJ3'")->fetch();
$posta(['acao' => 'confirma_ordem', 'id' => (string)$o['id'], 'qtd' => '4', 'preco' => '6,90', 'data' => date('Y-m-d'), 'mexe' => '1']);
$h = $ve('?aba=carteira&v=ordens'); ok(str_contains($h, 'Compra de 6 JJJJ3'), 'execução parcial deixa o restante em aberto');
$posta(['acao' => 'confirma_ordem', 'id' => (string)$o['id'], 'qtd' => '6', 'preco' => '7,00', 'data' => date('Y-m-d'), 'mexe' => '1']);
$h = $ve('?aba=carteira&v=ordens'); ok(!str_contains($h, 'JJJJ3, R$'), 'executada por inteiro, sai da lista');
ok(str_contains($ve('?aba=carteira'), 'JJJJ3'), 'a ação aparece na carteira');

caso('Preço pelo MetaTrader: código em Ajustes, envio sem login e preço na página');
[$cod] = pede('/investimentos/mt5.php', ['post' => '{"q":[]}']); igual($cod, 403, 'sem código não entra');
[$cod] = pede('/investimentos/mt5.php'); igual($cod, 405, 'só por envio');
$h = $ve('?aba=avisos'); ok(str_contains($h, 'Preço pela Clear (MetaTrader 5)') && str_contains($h, 'Desligado.'), 'começa desligado');
$posta(['acao' => 'mt5_gera', 'volta' => 'avisos']);
$h = $ve('?aba=avisos'); preg_match('/readonly value="([a-f0-9]{40})"/', $h, $m); $codigo = $m[1] ?? ''; ok($codigo !== '', 'o código aparece');
ok(!str_contains($ve('?aba=avisos'), $codigo), 'só uma vez');
$envia = function (string $c, array $q) use (&$porta) { $h = curl_init("http://127.0.0.1:$porta/investimentos/mt5.php"); curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_POSTFIELDS => json_encode(['q' => $q]), CURLOPT_HTTPHEADER => ['Content-Type: application/json', "X-Codigo: $c"]]); $r = (string)curl_exec($h); $cod = curl_getinfo($h, CURLINFO_HTTP_CODE); curl_close($h); return [$cod, json_decode($r, true)]; };
$ve('?aba=empresa&t=VALE3');
[$cod, $j] = $envia($codigo, []); igual($cod, 200, 'com o código, entra'); ok(in_array('VALE3', $j['pedir'], true) && in_array('AAAA3', $j['pedir'], true), 'pede as acompanhadas e a página aberta');
$base = json_decode((string)file_get_contents("$dados/cot-agora-VALE3.json"), true)['quotes']['VALE3']['price'];
sleep(1); $envia($codigo, [['t' => 'VALE3', 'p' => round($base * 1.01, 2), 'i' => 0]]);
$h = $ve('?aba=empresa&t=VALE3'); ok(str_contains($h, 'class="fraco atraso">Preço da Clear, pelo MetaTrader'), 'a página diz que o preço é da Clear');
ok(str_contains($ve('?aba=avisos'), 'Recebendo: 1 ação,'), 'Ajustes mostra que está recebendo');
$posta(['acao' => 'mt5_desliga', 'volta' => 'avisos']);
igual($envia($codigo, [])[0], 403, 'desligado, o código não vale mais');

caso('Página da empresa: busca a cotação na hora e diz de quando é o preço');
foreach (glob("$dados/cot-agora-*.json") as $a) unlink($a);
$h = $ve('?aba=empresa&t=VALE3'); ok(is_file("$dados/cot-agora-VALE3.json"), 'cotação própria da empresa aberta');
ok(preg_match('/class="fraco atraso">(Preço com cerca de 15 minutos de atraso|Pregão fechado|A fonte ainda não tem negócio de hoje)/', $h) === 1, 'aviso junto do preço');
ok(count(glob("$dados/cot-agora-*.json")) === 1, 'só a empresa aberta');
$arq = "$dados/cot-agora-VALE3.json"; $j = json_decode((string)file_get_contents($arq), true); $j['fetched'] = time() - 20; $j['quotes']['VALE3']['price'] = 1234.0; file_put_contents($arq, json_encode($j));
$h = $ve('?aba=empresa&t=VALE3'); ok(!str_contains($h, '1.234'), 'depois de 15 segundos, a cópia guardada não é mais usada');

fim();
