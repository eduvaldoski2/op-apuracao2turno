<?php
// Recuperação: desliga o segundo fator quando o aparelho com o app de senhas se perde. Só pela linha de comando, no servidor.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('America/Sao_Paulo');
require dirname(__DIR__) . '/_lib.php';
pi_set('fator_segredo', ''); pi_set('fator_novo', ''); pi_set('fator_bloqueado_ate', '0');
pi_audita('servidor', 'segundo_fator_desligado_pela_recuperacao');
echo "segundo fator desligado\n";
