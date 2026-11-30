<?php
// Restaura o banco do painel a partir de uma cópia de segurança conferida. Só pela linha de comando:
//   php investimentos/cron/restaura.php                      lista as cópias
//   php investimentos/cron/restaura.php NOME-DA-COPIA        guarda o banco atual e restaura a cópia
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('America/Sao_Paulo');
require dirname(__DIR__) . '/_lib.php';
$dir = PI_DADOS . '/backups'; $nome = basename((string)($argv[1] ?? ''));
if ($nome === '') { foreach (glob("$dir/*.sqlite") ?: [] as $a) echo basename($a), pi_backup_valido($a) ? '' : '  (NÃO CONFERE)', "\n"; exit(0); }
$trava = fopen(PI_DADOS . '/vigia.lock', 'c'); if (!$trava || !flock($trava, LOCK_EX | LOCK_NB)) { fwrite(STDERR, "A tarefa automática está rodando. Tente de novo em instantes.\n"); exit(1); }
try { $antes = pi_restaura("$dir/$nome"); echo "Restaurado de $nome.", $antes ? ' O banco anterior ficou em ' . basename($antes) . '.' : '', "\n"; }
catch (RuntimeException $e) { fwrite(STDERR, $e->getMessage() . "\n"); exit(1); }
