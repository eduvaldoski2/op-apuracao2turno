<?php // Contas usadas por Início e Carteira. Incluído pelas telas (acesso direto negado).
$ganho = $valorAcoes - $custo;
// posições, da maior para a menor; a cor de cada ação segue a ordem em que entrou na carteira
$valores = []; foreach ($cart['posicoes'] as $t => $p) $valores[$t] = $p['qtd'] * ($cot[$t]['preco'] ?? $p['custo'] / $p['qtd']); arsort($valores);
$cores = []; foreach (pi_sql('SELECT ticker, MIN(id) i FROM ops_validas GROUP BY ticker ORDER BY i') as $o) if (isset($valores[$o['ticker']])) $cores[$o['ticker']] = 'f' . min(count($cores), 4);
$fatias = []; $outras = 0.0; $k = 0;
foreach ($valores as $t => $val) { if ($k++ < (count($valores) > 5 ? 4 : 5)) $fatias[] = [$t, $val, $cores[$t] ?? 'f0']; else $outras += $val; }
if (count($valores) > 5) { $livres = array_values(array_diff(['f0', 'f1', 'f2', 'f3', 'f4'], array_column($fatias, 2))); foreach ($fatias as $n => $f) if (count(array_keys(array_column($fatias, 2), $f[2])) > 1 && $livres) $fatias[$n][2] = array_shift($livres); $fatias[] = ['Outras ações', $outras, 'outras']; }
if ($caixa > 0) $fatias[] = ['Saldo em dinheiro', $caixa, 'dinheiro'];
$porAcao = $valores; $porSetor = []; $conc = [];
foreach ($ordens as $o) if ($o['tipo'] === 'C') $porAcao[$o['ticker']] = ($porAcao[$o['ticker']] ?? 0) + $o['qtd'] * $o['preco'];
if ($pat > 0) {
  foreach ($porAcao as $t => $val) { if (pi_setor($t) !== '') $porSetor[pi_setor($t)] = ($porSetor[pi_setor($t)] ?? 0) + $val; if ($val / $pat > 0.2) $conc[] = pi_nome($t) . ' (' . $t . '): ' . round(100 * $val / $pat) . '%, o sugerido é até 20%'; }
  foreach ($porSetor as $setor => $val) if ($val / $pat > 0.35) $conc[] = $setor . ': ' . round(100 * $val / $pat) . '%, o sugerido é até 35%';
}
