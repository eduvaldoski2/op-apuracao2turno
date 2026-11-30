<?php
// Segundo fator (código de 6 dígitos que muda a cada 30 segundos, padrão RFC 6238), pedido só nos botões que AUMENTAM
// o risco da automação. Desligado até o dono preparar. Parar, pausar e retirar nunca pedem código. Nenhum dado pessoal aqui.
declare(strict_types=1);
require_once __DIR__ . '/_lib.php';

const PI_FATOR_ACOES = ['sim_ligar', 'sim_destravar', 'sim_limites', 'lab_admitir', 'lab_promover'];
const PI_FATOR_ERROS = 5;          // erros seguidos antes de bloquear
const PI_FATOR_BLOQUEIO = 900;     // segundos
const PI_BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function pi_base32(string $bin): string {
  $bits = ''; foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
  $s = ''; foreach (str_split($bits, 5) as $g) $s .= PI_BASE32[bindec(str_pad($g, 5, '0'))];
  return $s;
}
function pi_base32_ler(string $s): string {
  $bits = ''; foreach (str_split(strtoupper(preg_replace('/\s|=/', '', $s))) as $c) { $p = strpos(PI_BASE32, $c); if ($p === false) return ''; $bits .= str_pad(decbin($p), 5, '0', STR_PAD_LEFT); }
  $bin = ''; foreach (str_split($bits, 8) as $g) if (strlen($g) === 8) $bin .= chr(bindec($g));
  return $bin;
}
function pi_totp(string $chave, int $passo, int $digitos = 6): string {
  $h = hash_hmac('sha1', pack('J', $passo), $chave, true); $o = ord($h[19]) & 0x0f;
  $n = ((ord($h[$o]) & 0x7f) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
  return str_pad((string)($n % (10 ** $digitos)), $digitos, '0', STR_PAD_LEFT);
}
function pi_fator_ativo(): bool { return pi_get('fator_segredo') !== ''; }
// confere um código contra um segredo, aceitando um passo antes ou depois; o mesmo código não vale duas vezes. Devolve o erro ou null.
function pi_fator_confere_com(string $segredo, string $codigo): ?string {
  $agora = pi_agora(); $ate = (int)pi_get('fator_bloqueado_ate', '0');
  if ($agora < $ate) return 'Muitas tentativas erradas. Tente de novo em ' . (int)ceil(($ate - $agora) / 60) . ' minuto(s).';
  $codigo = preg_replace('/\D/', '', $codigo); $chave = pi_base32_ler($segredo); $ultimo = (int)pi_get('fator_passo', '0');
  if (strlen($codigo) === 6 && $chave !== '') foreach ([0, -1, 1] as $d) {
    $passo = intdiv($agora, 30) + $d;
    if ($passo > $ultimo && hash_equals(pi_totp($chave, $passo), $codigo)) { pi_set('fator_passo', (string)$passo); pi_set('fator_erros', '0'); return null; }
  }
  $n = (int)pi_get('fator_erros', '0') + 1; pi_set('fator_erros', (string)$n);
  if ($n >= PI_FATOR_ERROS) { pi_set('fator_bloqueado_ate', (string)($agora + PI_FATOR_BLOQUEIO)); pi_set('fator_erros', '0'); pi_audita('sistema', 'segundo_fator_bloqueado'); }
  return 'Código errado ou já usado. Confira o app de senhas e digite o código atual.';
}
// para as ações da automação: null libera. Sem segundo fator preparado, nada muda.
function pi_fator_exige(string $acao, string $codigo): ?string {
  if (!in_array($acao, PI_FATOR_ACOES, true) || !pi_fator_ativo()) return null;
  return pi_fator_confere_com(pi_get('fator_segredo'), $codigo);
}
function pi_fator_prepara(): void {
  if (pi_fator_ativo()) return;
  pi_set('fator_novo', pi_base32(random_bytes(20))); pi_audita('dono', 'segundo_fator_preparado');
}
// só passa a valer depois de o dono digitar um código certo (assim não fica trancado fora)
function pi_fator_liga(string $codigo): ?string {
  $s = pi_get('fator_novo'); if ($s === '') return 'Prepare o segundo fator primeiro.';
  if ($e = pi_fator_confere_com($s, $codigo)) return $e;
  pi_set('fator_segredo', $s); pi_set('fator_novo', ''); pi_audita('dono', 'segundo_fator_ligado');
  return null;
}
function pi_fator_desliga(string $codigo): ?string {
  if (!pi_fator_ativo()) return 'O segundo fator não está ligado.';
  if ($e = pi_fator_confere_com(pi_get('fator_segredo'), $codigo)) return $e;
  pi_set('fator_segredo', ''); pi_audita('dono', 'segundo_fator_desligado');
  return null;
}
