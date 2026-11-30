<?php // Preço vindo do MetaTrader 5, enviado pelo computador do dono. Só leitura: nada aqui envia ordem à corretora.
declare(strict_types=1);
const PI_MT5_FRESCO = 90;      // segundos sem envio até o painel voltar para a outra fonte
const PI_MT5_FOLGA = 0.25;     // preço mais de 25% longe da outra fonte é ignorado

function pi_mt5_arq(string $n): string { return PI_DADOS . "/mt5_$n"; }
function pi_mt5_json(string $n): ?array { $a = pi_mt5_arq($n); $j = is_file($a) ? json_decode((string)file_get_contents($a), true) : null; return is_array($j) ? $j : null; }
function pi_mt5_ligado(): bool { return is_file(pi_mt5_arq('chave')); }
// o código aparece uma vez para o dono; no servidor fica só o resumo dele
function pi_mt5_gera(): string {
  $c = bin2hex(random_bytes(20)); pi_db();
  file_put_contents(pi_mt5_arq('chave'), hash('sha256', $c), LOCK_EX); @chmod(pi_mt5_arq('chave'), 0600); @unlink(pi_mt5_arq('precos.json'));
  pi_audita('dono', 'mt5_codigo_gerado'); return $c;
}
function pi_mt5_desliga(): void { foreach (['chave', 'precos.json', 'pedido.json'] as $n) @unlink(pi_mt5_arq($n)); pi_audita('dono', 'mt5_desligado'); }
function pi_mt5_confere(string $codigo): bool {
  $h = pi_mt5_ligado() ? trim((string)file_get_contents(pi_mt5_arq('chave'))) : '';
  return $h !== '' && $codigo !== '' && strlen($codigo) <= 100 && hash_equals($h, hash('sha256', $codigo));
}
// a página de empresa aberta entra na lista por dez minutos
function pi_mt5_pede(string $t): void { if (pi_mt5_ligado()) file_put_contents(pi_mt5_arq('pedido.json'), json_encode(['t' => $t, 'ate' => pi_agora() + 600]), LOCK_EX); }
function pi_mt5_lista(): array {
  $l = pi_tickers(); $p = pi_mt5_json('pedido.json');
  if ($p && ($p['ate'] ?? 0) >= pi_agora() && pi_ticker($p['t'] ?? '')) $l[] = pi_ticker($p['t']);
  return array_values(array_unique($l));
}
// recebe {"q":[{"t":"XXXX3","p":10.5,"i":3}]}: código, preço e segundos desde a última atualização no MetaTrader
function pi_mt5_recebe(string $codigo, string $corpo): array {
  if (!pi_mt5_confere($codigo)) return [403, ['erro' => 'nao autorizado']];
  if (strlen($corpo) > 20000) return [413, ['erro' => 'grande demais']];
  $j = json_decode($corpo, true); if (!is_array($j) || !is_array($j['q'] ?? null) || count($j['q']) > 100) return [400, ['erro' => 'formato']];
  $agora = pi_agora(); $q = pi_mt5_json('precos.json')['q'] ?? [];
  foreach ($j['q'] as $x) {
    if (!is_array($x) || !is_string($x['t'] ?? null)) continue;
    $t = pi_ticker($x['t']); $p = $x['p'] ?? null; $i = $x['i'] ?? null;
    if (!$t || !(is_int($p) || is_float($p)) || $p <= 0 || $p > 100000 || !is_int($i) || $i < 0 || $i > 7 * 86400) continue;
    $q[$t] = ['p' => (float)$p, 'h' => $agora - $i, 'em' => $agora];
  }
  $q = array_filter($q, fn($x) => $agora - $x['em'] <= 86400);
  file_put_contents(pi_mt5_arq('precos.json'), json_encode(['recebido' => $agora, 'q' => $q]), LOCK_EX);
  return [200, ['ok' => true, 'pedir' => pi_mt5_lista()]];
}
// preços recebidos há pouco
function pi_mt5_frescos(): array {
  if (!pi_mt5_ligado()) return [];
  return array_filter(pi_mt5_json('precos.json')['q'] ?? [], fn($x) => pi_agora() - ($x['em'] ?? 0) <= PI_MT5_FRESCO);
}
