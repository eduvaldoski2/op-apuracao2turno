<?php // Resultado do teste sem dinheiro, calculado pelo programa de pesquisa. O arquivo é público e não tem nada da carteira.
const PI_PAPEL_URL = 'https://raw.githubusercontent.com/eduvaldoski2/op-apuracao2turno/modelo-papel/papel.json';

function pi_papel_baixa(): ?string {
  if (isset($GLOBALS['PI_PAPEL_TESTE'])) return $GLOBALS['PI_PAPEL_TESTE']();
  $h = curl_init(PI_PAPEL_URL);
  curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6, CURLOPT_USERAGENT => 'Mozilla/5.0']);
  $b = curl_exec($h); $ok = curl_getinfo($h, CURLINFO_HTTP_CODE) === 200; curl_close($h);
  return $ok && is_string($b) && strlen($b) < 500000 ? $b : null;
}

// Cópia local renovada de hora em hora. Se a busca falhar, fica a última que deu certo.
function pi_papel(): ?array {
  $arq = PI_DADOS . '/papel.json';
  if (!is_file($arq) || time() - filemtime($arq) > 3600) {
    $txt = pi_papel_baixa(); $j = $txt === null ? null : json_decode($txt, true);
    if (is_array($j) && isset($j['estrategias']) && is_array($j['estrategias'])) file_put_contents($arq, $txt, LOCK_EX);
    elseif (is_file($arq)) @touch($arq);
  }
  $j = is_file($arq) ? json_decode((string)file_get_contents($arq), true) : null;
  return is_array($j) && !empty($j['estrategias']) && is_array($j['estrategias']) ? $j : null;
}
