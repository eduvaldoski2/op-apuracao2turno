<?php
// Apoio dos testes do painel. Tudo roda numa pasta temporária, com ações e valores inventados.
declare(strict_types=1);
date_default_timezone_set('America/Sao_Paulo');
error_reporting(E_ALL);
set_error_handler(function ($n, $m, $f, $l) { if (!(error_reporting() & $n)) return false; throw new ErrorException($m, 0, $n, $f, $l); });
$TMP = getenv('PI_TMP') ?: sys_get_temp_dir() . '/pi-teste-' . getmypid() . '-' . bin2hex(random_bytes(3));
if (!is_dir($TMP)) mkdir($TMP, 0700, true);
define('PI_DADOS', $TMP);
$RAIZ = dirname(__DIR__, 2) . '/investimentos';
require $RAIZ . '/_lib.php';
$GLOBALS['PI_EMAIL_TESTE'] = function () { return true; };
$GLOBALS['PI_PUSH_TESTE'] = function () { return 201; };
$FEITOS = 0; $FALHAS = [];
function ok(bool $c, string $o): void { global $FEITOS, $FALHAS; $FEITOS++; if (!$c) { $FALHAS[] = $o; echo "  FALHOU: $o\n"; } }
function igual($a, $b, string $o): void { ok($a === $b, $o . ' (esperado ' . json_encode($b) . ', veio ' . json_encode($a) . ')'); }
function caso(string $n): void { echo "- $n\n"; }
function fim(): void { global $FEITOS, $FALHAS, $TMP; echo "\n" . ($FALHAS ? count($FALHAS) . " de $FEITOS verificações falharam" : "$FEITOS verificações, nenhuma falha") . "\n"; exit($FALHAS ? 1 : 0); }
// banco como o painel publicado hoje o cria, com dados inventados
function banco_antigo(int $agora): void {
  $db = new PDO('sqlite:' . PI_DADOS . '/painel.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
  $db->exec("CREATE TABLE recs (id INTEGER PRIMARY KEY, data TEXT, ticker TEXT, entrada TEXT, nome TEXT, aprovada INTEGER, preco REAL, alvo REAL, perda REAL, prazo INTEGER, prob REAL, esperado REAL, status TEXT DEFAULT 'aguardando', compra_em TEXT, venda_em TEXT, resultado REAL, UNIQUE(data, ticker))");
  $db->exec('CREATE TABLE noticias (data TEXT, ticker TEXT, titulo TEXT, url TEXT, tom TEXT, UNIQUE(ticker, url))');
  $db->exec('CREATE TABLE historico (data TEXT PRIMARY KEY, patrimonio REAL, resultado REAL)');
  $db->exec('CREATE TABLE ops (id INTEGER PRIMARY KEY, tipo TEXT, ticker TEXT, data TEXT, qtd INTEGER, preco REAL, taxas REAL DEFAULT 0, auto INTEGER, exato INTEGER)');
  $db->exec('CREATE TABLE ordens (id INTEGER PRIMARY KEY, tipo TEXT, ticker TEXT, qtd INTEGER, preco REAL, criado INTEGER)');
  $db->exec('CREATE TABLE regras (ticker TEXT PRIMARY KEY, compra REAL, alvo REAL, alvo2 REAL, limite REAL, prazo TEXT)');
  $db->exec('CREATE TABLE config (k TEXT PRIMARY KEY, v TEXT)');
  $db->exec('CREATE TABLE subs (endpoint TEXT PRIMARY KEY, criado TEXT)');
  $db->exec('CREATE TABLE avisos (id INTEGER PRIMARY KEY, chave TEXT UNIQUE, criado TEXT, texto TEXT)');
  $db->exec('CREATE TABLE envios (id INTEGER PRIMARY KEY, criado TEXT, titulo TEXT, texto TEXT, push INTEGER, email INTEGER)');
  $db->exec("INSERT INTO config VALUES ('caixa','1000.00')");
  $db->exec("INSERT INTO ops (id,tipo,ticker,data,qtd,preco,taxas,auto,exato) VALUES (3,'C','AAAA3','2026-01-05',100,10.0,1.5,NULL,NULL),(7,'C','BBBB4','2026-01-06',10,50.0,0," . ($agora - 86400) . ",1),(9,'V','AAAA3','2026-01-07',40,12.0,0,NULL,NULL)");
  $db->exec('INSERT INTO ordens (id,tipo,ticker,qtd,preco,criado) VALUES (4,\'C\',\'CCCC3\',20,8.0,' . ($agora - 30 * 86400) . "),(5,'V','AAAA3',10,15.0," . ($agora - 86400) . ')');
  foreach (['AAAA3', 'BBBB4', 'CCCC3'] as $t) $db->exec("INSERT INTO regras (ticker) VALUES ('$t')");
  $db->exec("INSERT INTO historico VALUES ('2026-01-07', 2000, 10)");
}
function barra(int $ts, float $baixa, float $alta, float $fim): array { return [$ts, $fim, $alta, $baixa, $fim]; }
