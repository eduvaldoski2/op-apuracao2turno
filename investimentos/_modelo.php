<?php
// Modelo de oportunidades: histórico, teste das regras (treino x validação), sinais do dia, notícias e fatores externos.
// Roda no servidor. Nenhum dado pessoal neste arquivo.
declare(strict_types=1);

const PI_GAP_MAX = 0.02;         // se a ação abrir mais que isto acima do fechamento do sinal, não se compra
const PI_MIN_OPS = 40;           // critério de parada: operações simuladas concluídas antes de pensar em dinheiro real
const PI_MIN_DIAS = 63;          // ... e pelo menos três meses de pregões
const PI_CUSTO = 0.001;          // taxas + diferença de preço, por compra e por venda
const PI_IR_ACOES = 0.15;        // operações comuns, quando as vendas do mês passam de R$ 20 mil
const PI_IR_CDB = 0.175;         // referência de renda fixa líquida
const PI_VAGAS = 5;              // posições simultâneas no teste (20% cada)
const PI_LIQUIDEZ = 5e6;         // volume financeiro médio mínimo por dia (R$)
const PI_CORTE = 0.65;
const PI_SORTEIOS = 300;       // quantas carteiras de compras ao acaso comparar
const PI_P_MAX = 0.01;         // a regra precisa bater 99% delas (rigor extra porque cinco famílias são testadas)           // fração do período usada para escolher; o resto só para conferir

// ticker => [nome para busca de notícias, setor]
function pi_universo(): array {
  if (isset($GLOBALS['PI_UNIVERSO_TESTE'])) return $GLOBALS['PI_UNIVERSO_TESTE'];   // só em testes: ações inventadas
  $g = [
    'Petróleo e gás' => 'PETR3:Petrobras PETR4:Petrobras PRIO3:PRIO BRAV3:Brava_Energia RECV3:PetroReconcavo',
    'Combustíveis' => 'UGPA3:Ultrapar VBBR3:Vibra CSAN3:Cosan RAIZ4:Raízen',
    'Mineração e siderurgia' => 'VALE3:Vale CMIN3:CSN_Mineração BRAP4:Bradespar GGBR4:Gerdau GOAU4:Metalúrgica_Gerdau CSNA3:CSN USIM5:Usiminas',
    'Papel e químicos' => 'SUZB3:Suzano KLBN11:Klabin BRKM5:Braskem',
    'Alimentos e agro' => 'ABEV3:Ambev JBSS32:JBS MBRF3:MBRF BEEF3:Minerva SMTO3:São_Martinho SLCE3:SLC_Agrícola MDIA3:M._Dias_Branco',
    'Indústria' => 'WEGE3:WEG EMBJ3:Embraer RAPT4:Randon POMO4:Marcopolo TUPY3:Tupy',
    'Bancos e seguros' => 'ITUB4:Itaú BBDC3:Bradesco BBDC4:Bradesco BBAS3:Banco_do_Brasil SANB11:Santander_Brasil BPAC11:BTG_Pactual ITSA4:Itaúsa B3SA3:B3 BBSE3:BB_Seguridade CXSE3:Caixa_Seguridade PSSA3:Porto_Seguro IRBR3:IRB',
    'Energia elétrica' => 'AXIA3:Axia_Energia CMIG4:Cemig CPLE3:Copel CPFE3:CPFL EGIE3:Engie_Brasil ENGI11:Energisa EQTL3:Equatorial ENEV3:Eneva TAEE11:Taesa ISAE4:ISA_Energia AURE3:Auren',
    'Saneamento' => 'SBSP3:Sabesp SAPR11:Sanepar CSMG3:Copasa',
    'Telecom e tecnologia' => 'VIVT3:Vivo TIMS3:TIM_Brasil TOTS3:Totvs LWSA3:LWSA INTB3:Intelbras',
    'Varejo e consumo' => 'MGLU3:Magazine_Luiza LREN3:Lojas_Renner AZZA3:Azzas ASAI3:Assaí PCAR3:Pão_de_Açúcar GMAT3:Grupo_Mateus VIVA3:Vivara SBFG3:Grupo_SBF CEAB3:C&A NATU3:Natura SMFT3:Smart_Fit CVCB3:CVC',
    'Saúde' => 'RADL3:RD_Saúde PNVL3:Panvel HYPE3:Hypera RDOR3:Rede_D\'Or HAPV3:Hapvida FLRY3:Fleury',
    'Educação' => 'COGN3:Cogna YDUQ3:Yduqs',
    'Construção civil' => 'CYRE3:Cyrela MRVE3:MRV EZTC3:EZTec DIRR3:Direcional CURY3:Cury PLPL3:Plano&Plano TEND3:Construtora_Tenda LAVV3:Lavvi JHSF3:JHSF MDNE3:Moura_Dubeux',
    'Shoppings e imóveis' => 'MULT3:Multiplan ALOS3:Allos IGTI11:Iguatemi LOGG3:LOG_Commercial_Properties',
    'Locação e logística' => 'RENT3:Localiza MOVI3:Movida VAMO3:Vamos SIMH3:Simpar RAIL3:Rumo MOTV3:Motiva ECOR3:EcoRodovias HBSA3:Hidrovias',
  ];
  $u = [];
  foreach ($g as $setor => $s) foreach (explode(' ', $s) as $x) { [$t, $n] = explode(':', $x); $u[$t] = [str_replace('_', ' ', $n), $setor]; }
  return $u;
}
// fatores externos que costumam mexer com cada setor
function pi_fatores_setor(string $setor): array {
  $m = [
    'Petróleo e gás' => ['BZ=F', 'BRL=X'], 'Combustíveis' => ['BZ=F'], 'Mineração e siderurgia' => ['TIO=F', 'BRL=X'],
    'Papel e químicos' => ['BRL=X'], 'Alimentos e agro' => ['BRL=X'], 'Indústria' => ['BRL=X', '^GSPC'],
  ];
  return $m[$setor] ?? ['^BVSP', 'BRL=X'];
}
const PI_NOMES_FATOR = ['^BVSP' => 'Ibovespa', 'BZ=F' => 'Petróleo Brent', 'BRL=X' => 'Dólar', 'TIO=F' => 'Minério de ferro', '^GSPC' => 'S&P 500', '^VIX' => 'Índice do medo (VIX)'];

// ---------- histórico ----------
function pi_hist_arquivo(string $s): string { return PI_DADOS . '/hist/' . preg_replace('/[^A-Z0-9]/', '', strtoupper($s)) . '.json.gz'; }
// converte a resposta do Yahoo em séries ajustadas por proventos e desdobramentos
function pi_hist_converte(array $r): array {
  $q = $r['indicators']['quote'][0] ?? []; $aj = $r['indicators']['adjclose'][0]['adjclose'] ?? null; $off = (int)($r['meta']['gmtoffset'] ?? -10800);
  $h = ['d' => [], 'o' => [], 'h' => [], 'l' => [], 'c' => [], 'v' => [], 'div' => [], 'ult' => 0.0];
  foreach (($r['timestamp'] ?? []) as $i => $ts) {
    $c = $q['close'][$i] ?? null; $o = $q['open'][$i] ?? null; $a = $aj[$i] ?? $c;
    if (!$c || !$o || !$a || $c <= 0 || $a <= 0) continue; $f = $a / $c; $d = gmdate('Y-m-d', $ts + $off);
    if ($h['d'] && end($h['d']) === $d) continue;
    $h['d'][] = $d; $h['o'][] = round($o * $f, 4); $h['h'][] = round(($q['high'][$i] ?: max($o, $c)) * $f, 4);
    $h['l'][] = round(($q['low'][$i] ?: min($o, $c)) * $f, 4); $h['c'][] = round($c * $f, 4); $h['v'][] = (int)round(($q['volume'][$i] ?? 0) * $c); $h['ult'] = (float)$c;
  }
  foreach (($r['events']['dividends'] ?? []) as $e) $h['div'][] = [gmdate('Y-m-d', (int)$e['date']), (float)$e['amount']];
  return $h;
}
// último fechamento que já deveria estar disponível (dias úteis, a partir das 18h30; feriados não são conhecidos)
function pi_ultimo_fechamento(int $agora): string {
  if ((int)date('N', $agora) <= 5 && (int)date('Hi', $agora) >= 1830) return date('Y-m-d', $agora);
  do { $agora -= 86400; } while ((int)date('N', $agora) > 5);
  return date('Y-m-d', $agora);
}
function pi_pregao_em_andamento(int $agora): bool { return (int)date('N', $agora) <= 5 && (int)date('Hi', $agora) >= 1000 && (int)date('Hi', $agora) < 1830; }
// tira o dia que ainda não fechou
function pi_sem_candle_aberto(array $h): array {
  if (!$h['d'] || end($h['d']) <= pi_ultimo_fechamento(pi_agora())) return $h;
  foreach (['d', 'o', 'h', 'l', 'c', 'v'] as $k) array_pop($h[$k]);
  $h['ult'] = (float)end($h['c']); return $h;
}
function pi_hist_baixa(array $simbolos): int {
  if (!is_dir(PI_DADOS . '/hist')) @mkdir(PI_DADOS . '/hist', 0700, true);
  $n = 0;
  foreach (array_chunk($simbolos, 6) as $lote) {
    $res = [];
    if (isset($GLOBALS['PI_HIST_TESTE'])) { foreach ($lote as $s) if ($x = $GLOBALS['PI_HIST_TESTE']($s)) $res[$s] = $x; }
    else {
      $m = curl_multi_init(); $hs = [];
      foreach ($lote as $s) {
        $yf = preg_match('/^[A-Z][A-Z0-9]{3}\d{1,2}$/', $s) ? "$s.SA" : $s;
        $h = curl_init('https://query1.finance.yahoo.com/v8/finance/chart/' . rawurlencode($yf) . '?' . http_build_query(['period1' => strtotime('2012-01-01'), 'period2' => time(), 'interval' => '1d', 'events' => 'div,split']));
        curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 40, CURLOPT_USERAGENT => 'Mozilla/5.0']);
        curl_multi_add_handle($m, $h); $hs[$s] = $h;
      }
      do { $st = curl_multi_exec($m, $rod); if ($rod && curl_multi_select($m, 1) === -1) usleep(10000); } while ($rod && $st === CURLM_OK);
      foreach ($hs as $s => $h) {
        $j = curl_getinfo($h, CURLINFO_HTTP_CODE) === 200 ? json_decode((string)curl_multi_getcontent($h), true) : null;
        if ($r = $j['chart']['result'][0] ?? null) $res[$s] = pi_hist_converte($r);
        curl_multi_remove_handle($m, $h); curl_close($h);
      }
      curl_multi_close($m); usleep(700000);
    }
    foreach ($res as $s => $h) if (count($h['d']) > 30) { $h = pi_sem_candle_aberto($h); file_put_contents(pi_hist_arquivo($s), gzencode(json_encode($h), 5), LOCK_EX); $n++; }
  }
  return $n;
}
function pi_hist(string $s): ?array {
  $a = pi_hist_arquivo($s); if (!is_file($a)) return null; $h = json_decode((string)gzdecode((string)file_get_contents($a)), true); return is_array($h) ? $h : null;
}
// CDI diário (fração), por data
function pi_cdi(): array {
  if (isset($GLOBALS['PI_CDI_TESTE'])) return $GLOBALS['PI_CDI_TESTE']();
  $arq = PI_DADOS . '/cdi.json'; $old = is_file($arq) ? json_decode((string)file_get_contents($arq), true) : [];
  if ($old && time() - filemtime($arq) < 86400) return $old;
  $novo = $old ?: []; $ini = $old ? strtotime('-40 days') : strtotime('2012-01-01');
  while ($ini < time()) {
    $fim = min(time(), strtotime('+8 years', $ini));
    $url = 'https://api.bcb.gov.br/dados/serie/bcdata.sgs.12/dados?formato=json&dataInicial=' . date('d/m/Y', $ini) . '&dataFinal=' . date('d/m/Y', $fim);
    $h = curl_init($url); curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40, CURLOPT_USERAGENT => 'Mozilla/5.0']);
    $j = json_decode((string)curl_exec($h), true); $ok = curl_getinfo($h, CURLINFO_HTTP_CODE) === 200; curl_close($h);
    if (!$ok || !is_array($j)) return $old ?: [];
    foreach ($j as $l) $novo[substr($l['data'], 6, 4) . '-' . substr($l['data'], 3, 2) . '-' . substr($l['data'], 0, 2)] = (float)$l['valor'] / 100;
    $ini = $fim + 86400;
  }
  ksort($novo); file_put_contents($arq, json_encode($novo), LOCK_EX); return $novo;
}

// ---------- fatos relevantes (CVM, dados abertos; atualização semanal) ----------
function pi_baixa_arquivo(string $url, string $dest): bool {
  if (isset($GLOBALS['PI_CVM_TESTE'])) { $b = $GLOBALS['PI_CVM_TESTE']($url); return $b !== null && file_put_contents($dest, $b) !== false; }
  $f = fopen("$dest.tmp", 'w'); $h = curl_init($url);
  curl_setopt_array($h, [CURLOPT_FILE => $f, CURLOPT_FOLLOWLOCATION => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 90, CURLOPT_USERAGENT => 'Mozilla/5.0']);
  curl_exec($h); $ok = curl_getinfo($h, CURLINFO_HTTP_CODE) === 200; curl_close($h); fclose($f);
  if ($ok) return rename("$dest.tmp", $dest); @unlink("$dest.tmp"); return false;
}
// percorre os CSVs de um zip da CVM cujos nomes contêm $filtro, entregando cada linha como [coluna => valor]
function pi_zip_csv(string $zip, string $filtro, callable $cada): void {
  $z = new ZipArchive(); if ($z->open($zip) !== true) return;
  for ($i = 0; $i < $z->numFiles; $i++) {
    $nome = $z->getNameIndex($i); if (!str_contains($nome, $filtro) || !($s = $z->getStream($nome))) continue;
    $cab = fgetcsv($s, 0, ';', '"', '');
    while ($cab && ($l = fgetcsv($s, 0, ';', '"', '')) !== false) if (count($l) === count($cab)) $cada(array_combine($cab, $l));
    fclose($s);
  }
  $z->close();
}
// monta dados/fatos.json: ['ate' => última entrega, 't' => [ticker => [data => assunto]]]
function pi_cvm_atualiza(): bool {
  if (!class_exists('ZipArchive')) return false;
  $dir = PI_DADOS . '/cvm'; if (!is_dir($dir)) @mkdir($dir, 0700, true);
  $ano = (int)date('Y');
  $pega = function (string $tipo, string $prefixo, int $a) use ($dir, $ano): ?string {
    $arq = "$dir/{$prefixo}_$a.zip";
    if (!is_file($arq) || ($a >= $ano - 1 && time() - filemtime($arq) > 5 * 86400)) pi_baixa_arquivo("https://dados.cvm.gov.br/dados/CIA_ABERTA/DOC/$tipo/DADOS/{$prefixo}_$a.zip", $arq);
    return is_file($arq) ? $arq : null;
  };
  // código de negociação -> CNPJ (formulário cadastral)
  $cnpj = [];
  for ($a = 2018; $a <= $ano; $a++) if ($z = $pega('FCA', 'fca_cia_aberta', $a)) pi_zip_csv($z, 'valor_mobiliario', function ($l) use (&$cnpj) {
    $t = strtoupper(trim((string)($l['Codigo_Negociacao'] ?? ''))); if ($t !== '' && !empty($l['CNPJ_Companhia'])) $cnpj[$t] = $l['CNPJ_Companhia'];
  });
  $porCnpj = [];
  foreach (array_keys(pi_universo()) as $t) {
    $c = $cnpj[$t] ?? null;
    if (!$c) foreach ($cnpj as $k => $v) if (substr((string)$k, 0, 4) === substr($t, 0, 4)) { $c = $v; break; }
    if ($c) $porCnpj[$c][] = $t;
  }
  if (count($porCnpj) < 20) return false;
  $res = []; $ate = '';
  for ($a = 2013; $a <= $ano; $a++) if ($z = $pega('IPE', 'ipe_cia_aberta', $a)) pi_zip_csv($z, 'ipe_cia_aberta', function ($l) use (&$res, &$ate, $porCnpj) {
    if (($l['Categoria'] ?? '') !== 'Fato Relevante') return; $d = substr((string)($l['Data_Entrega'] ?? ''), 0, 10); if (strlen($d) !== 10) return;
    if ($d > $ate) $ate = $d;
    foreach ($porCnpj[$l['CNPJ_Companhia'] ?? ''] ?? [] as $t) {
      $x = (string)($l['Assunto'] ?? ''); if (!mb_check_encoding($x, 'UTF-8')) $x = mb_convert_encoding($x, 'UTF-8', 'ISO-8859-1');
      $res[$t][$d] = mb_substr(trim($x), 0, 140);
    }
  });
  if (!$res) return false;
  foreach ($porCnpj as $ts) foreach ($ts as $t) $res[$t] ??= [];
  file_put_contents(PI_DADOS . '/fatos.json', json_encode(['ate' => $ate, 't' => $res], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX);
  return true;
}
// houve fato relevante nos 5 dias corridos até a data do sinal?
function pi_teve_fato(array $fatos, string $data): ?string {
  $d = strtotime($data . ' 12:00'); for ($i = 0; $i <= 5; $i++) { $k = date('Y-m-d', $d - $i * 86400); if (isset($fatos[$k])) return $k; } return null;
}

// ---------- motores de setor ----------
const PI_MOTOR = ['Petróleo e gás' => 'BZ=F', 'Mineração e siderurgia' => 'TIO=F', 'Papel e químicos' => 'BRL=X', 'Alimentos e agro' => 'BRL=X', 'Indústria' => 'BRL=X'];
// variação do motor em 5 observações, na data mais recente até cada pregão da bolsa brasileira
function pi_motor_ret(string $s, array $datas): array {
  $h = pi_hist($s); if (!$h) return []; $r = []; $j = 0; $n = count($h['d']);
  foreach ($datas as $d) { while ($j + 1 < $n && $h['d'][$j + 1] <= $d) $j++; if ($j >= 5 && $h['d'][$j] <= $d) $r[$d] = $h['c'][$j] / $h['c'][$j - 5] - 1; }
  return $r;
}
// tudo o que um sinal pode consultar além do preço da própria ação
function pi_contexto(array $ibov): array {
  $motores = []; foreach (array_unique(array_values(PI_MOTOR)) as $s) $motores[$s] = pi_motor_ret($s, $ibov['d']);
  return ['ib' => pi_ibov_ret($ibov), 'motores' => $motores, 'fatos' => pi_json('fatos')];
}
function pi_contexto_acao(array $ctx, string $t): array {
  $setor = pi_universo()[$t][1] ?? '';
  return ['ib' => $ctx['ib'], 'motor' => $ctx['motores'][PI_MOTOR[$setor] ?? ''] ?? null, 'fatos' => $ctx['fatos']['t'][$t] ?? null];
}

// ---------- indicadores e entradas ----------
function pi_indicadores(array $h): array {
  $c = $h['c']; $n = count($c); $x = ['mm200' => [], 'vol' => [], 'rsi2' => [], 'liq' => [], 'max20' => []];
  $s200 = 0.0; $sr = 0.0; $sr2 = 0.0; $sl = 0.0; $g = 0.0; $p = 0.0;
  for ($i = 0; $i < $n; $i++) {
    $r = $i ? $c[$i] / $c[$i - 1] - 1 : 0.0;
    $s200 += $c[$i]; if ($i >= 200) $s200 -= $c[$i - 200]; $x['mm200'][$i] = $i >= 199 ? $s200 / 200 : null;
    // volatilidade de 20 pregões ANTERIORES à queda (não inclui os 3 últimos dias)
    $x['vol'][$i] = $i >= 23 ? sqrt(max(0.0, $sr2 / 20 - ($sr / 20) ** 2)) : null;
    if ($i >= 3) { $q = $c[$i - 2] / $c[$i - 3] - 1; $sr += $q; $sr2 += $q * $q; }
    if ($i >= 23) { $q = $c[$i - 22] / $c[$i - 23] - 1; $sr -= $q; $sr2 -= $q * $q; }
    $g = ($g + max($r, 0)) / 2; $p = ($p + max(-$r, 0)) / 2; $x['rsi2'][$i] = ($g + $p) > 0 ? 100 * $g / ($g + $p) : 50.0;
    $sl += $h['v'][$i]; if ($i >= 20) $sl -= $h['v'][$i - 20]; $x['liq'][$i] = $i >= 19 ? $sl / 20 : 0.0;
    $x['max20'][$i] = $i >= 20 ? max(array_slice($c, $i - 20, 20)) : null;
  }
  return $x;
}
function pi_entradas(): array {
  return [
    'queda15' => ['Queda forte em tendência de alta', 'queda', 1.5], 'queda20' => ['Queda forte em tendência de alta', 'queda', 2.0],
    'rsi5' => ['Venda exagerada em tendência de alta', 'rsi', 5], 'rsi10' => ['Venda exagerada em tendência de alta', 'rsi', 10],
    'mercado4' => ['Queda junto com o mercado todo', 'mercado', -0.04], 'mercado6' => ['Queda junto com o mercado todo', 'mercado', -0.06],
    'isolada6' => ['Queda isolada da ação', 'isolada', -0.06], 'isolada10' => ['Queda isolada da ação', 'isolada', -0.10],
    'rompe15' => ['Rompimento com volume', 'rompe', 1.5], 'rompe25' => ['Rompimento com volume', 'rompe', 2.5],
    'motor4' => ['Setor favorecido, ação atrasada', 'motor', 0.04], 'motor7' => ['Setor favorecido, ação atrasada', 'motor', 0.07],
    'limpa15' => ['Queda sem fato relevante na empresa', 'limpa', 1.5], 'limpa20' => ['Queda sem fato relevante na empresa', 'limpa', 2.0],
  ];
}
// força do sinal no dia $i (null = sem sinal). Quanto maior, mais prioritário. Usa só informação até o fechamento de $i.
function pi_sinal(array $e, array $h, array $x, int $i, array $ctx): ?float {
  if ($i < 200 || $x['liq'][$i] < PI_LIQUIDEZ) return null;
  $c = $h['c']; [, $tipo, $k] = $e; $alta = $c[$i] > $x['mm200'][$i]; $ib = $ctx['ib'];
  switch ($tipo) {
    case 'queda': $v = $x['vol'][$i]; if (!$alta || !$v) return null; $z = ($c[$i] / $c[$i - 3] - 1) / ($v * sqrt(3)); return $z <= -$k ? -$z : null;
    case 'rsi': return $alta && $x['rsi2'][$i] < $k ? 100 - $x['rsi2'][$i] : null;
    case 'mercado': $m = $ib[$h['d'][$i]] ?? null; if ($m === null || $m[1] > $k) return null; $r = $c[$i] / $c[$i - 5] - 1; return $r <= $m[1] ? -$r : null;
    case 'isolada': $m = $ib[$h['d'][$i]] ?? null; if ($m === null) return null; $r = ($c[$i] / $c[$i - 3] - 1) - $m[0]; return $r <= $k ? -$r : null;
    case 'motor': $v = $ctx['motor'][$h['d'][$i]] ?? null; if ($v === null || $v < $k) return null; $r = $c[$i] / $c[$i - 5] - 1; return $r <= 0 ? $v - $r : null;
    case 'limpa':   // queda forte em tendência de alta, e a empresa não publicou nada que a explique
      if ($ctx['fatos'] === null) return null; $v = $x['vol'][$i]; if (!$alta || !$v) return null; $z = ($c[$i] / $c[$i - 3] - 1) / ($v * sqrt(3));
      return $z <= -$k && !pi_teve_fato($ctx['fatos'], $h['d'][$i]) ? -$z : null;
    case 'rompe': return $alta && $c[$i] > $x['max20'][$i] && $h['v'][$i] > $k * $x['liq'][$i] ? $h['v'][$i] / $x['liq'][$i] : null;
  }
  return null;
}
// retornos do Ibovespa em 3 e 5 pregões, por data
function pi_ibov_ret(array $h): array {
  $r = []; for ($i = 5; $i < count($h['c']); $i++) $r[$h['d'][$i]] = [$h['c'][$i] / $h['c'][$i - 3] - 1, $h['c'][$i] / $h['c'][$i - 5] - 1]; return $r;
}

// Uma operação: compra na ABERTURA do pregão seguinte ao sinal; sai no alvo, no limite de perda ou no prazo.
// A venda só vale a partir do dia seguinte à compra (vender no mesmo dia é day trade, com imposto maior).
// Se alvo e limite são tocados no mesmo dia, vale o limite (hipótese desfavorável). Devolve null se faltam dias.
function pi_operacao_teste(array $h, int $i, float $alvo, float $perda, int $prazo): ?array {
  $n = count($h['c']); $e = $i + 1; if ($e >= $n) return null; $pc = $h['o'][$e]; if ($pc <= 0 || $pc > $h['c'][$i] * (1 + PI_GAP_MAX)) return null;
  $pa = $pc * (1 + $alvo); $pp = $pc * (1 - $perda); $cam = [];
  for ($j = $e; $j < $n && $j < $e + $prazo; $j++) {
    if ($j > $e) {
      if ($h['o'][$j] <= $pp || $h['o'][$j] >= $pa) return [$e, $j, $h['o'][$j] / $pc - 1, $cam];   // abriu já além do preço programado
      if ($h['l'][$j] <= $pp) return [$e, $j, -$perda, $cam];
      if ($h['h'][$j] >= $pa) return [$e, $j, $alvo, $cam];
    }
    if ($j === $e + $prazo - 1) return [$e, $j, $h['c'][$j] / $pc - 1, $cam];
    $cam[$h['d'][$j]] = $h['c'][$j] / $pc - 1;
  }
  return null;
}
// Carteira simulada: até PI_VAGAS posições, dinheiro parado rende CDI líquido, custos e IR mensal.
// $ops[dataEntrada] = [[força, ticker, dataSaida, retorno, caminho], ...]
function pi_simula(array $ops, array $datas, array $cdi, float $capital, float $custo = PI_CUSTO): array {
  $caixa = $capital; $abertas = []; $pico = $capital; $queda = 0.0; $rets = []; $mesDe = []; $vendas = 0.0; $ganho = 0.0; $prej = 0.0; $mes = ''; $meses = 0; $vendasTot = 0.0;
  $pat = $capital;
  foreach ($datas as $d) {
    $m = substr($d, 0, 7);
    if ($m !== $mes) {
      if ($mes !== '') { // fecha o mês: IR só se as vendas passaram de R$ 20 mil; prejuízos compensam
        if ($ganho < 0) $prej += -$ganho;
        elseif ($vendas > 20000) { $usa = min($prej, $ganho); $prej -= $usa; $caixa -= ($ganho - $usa) * PI_IR_ACOES; }
        $meses++; $vendasTot += $vendas;
      }
      $mes = $m; $vendas = 0.0; $ganho = 0.0;
    }
    $caixa *= 1 + ($cdi[$d] ?? 0) * (1 - PI_IR_CDB);
    if (!empty($ops[$d]) && count($abertas) < PI_VAGAS) {
      $cands = $ops[$d]; usort($cands, fn($a, $b) => $b[0] <=> $a[0]);
      foreach ($cands as [$f, $t, $saida, $ret, $cam]) {
        if (count($abertas) >= PI_VAGAS) break; if (isset($abertas[$t])) continue;
        $v = min($caixa, $pat / PI_VAGAS); if ($v < $pat * 0.05) break;
        $caixa -= $v; $abertas[$t] = [$v, $saida, $ret, $cam, $d, 0.0];
      }
    }
    $marcado = 0.0;
    foreach ($abertas as $t => &$p) {
      [$v, $saida, $ret, $cam] = $p;
      if ($saida <= $d) {
        $liq = $v * (1 + $ret) * (1 - $custo) - $v * $custo; $caixa += $liq; $vendas += $v * (1 + $ret); $ganho += $liq - $v; $rets[] = ($liq - $v) / $v; $mesDe[] = $m; unset($abertas[$t]); continue;
      }
      $p[5] = $cam[$d] ?? $p[5]; $marcado += $v * (1 + $p[5]);
    }
    unset($p);
    $pat = $caixa + $marcado; $pico = max($pico, $pat); $queda = max($queda, 1 - $pat / $pico);
  }
  if ($ganho > 0 && $vendas > 20000) $pat -= max(0, $ganho - $prej) * PI_IR_ACOES;
  $fator = 1.0; foreach ($datas as $d) $fator *= 1 + ($cdi[$d] ?? 0) * (1 - PI_IR_CDB);
  $anos = max(1 / 252, count($datas) / 252); $n = count($rets); $g = count(array_filter($rets, fn($r) => $r > 0));
  // erro-padrão da média por operação, somando antes as operações do mesmo mês (elas não são independentes)
  $erro = null;
  if ($n > 1) { $mu = array_sum($rets) / $n; $soma = []; foreach ($rets as $i => $r) $soma[$mesDe[$i]] = ($soma[$mesDe[$i]] ?? 0) + $r - $mu; $k = count($soma); if ($k > 1) $erro = 100 * sqrt($k / ($k - 1) * array_sum(array_map(fn($x) => $x * $x, $soma))) / $n; }
  return ['erro' => $erro, 'total' => ($pat / $capital - 1) * 100, 'cdb_total' => ($fator - 1) * 100, 'anual' => (pow(max(0.01, $pat / $capital), 1 / $anos) - 1) * 100, 'cdb' => (pow($fator, 1 / $anos) - 1) * 100,
    'queda' => $queda * 100, 'n' => $n, 'acerto' => $n ? 100 * $g / $n : 0, 'media' => $n ? 100 * array_sum($rets) / $n : 0,
    'vendas_mes' => $meses ? $vendasTot / $meses : 0];
}

// Teste contra o acaso: a média por operação da regra é comparada com a de compras sorteadas, mantendo os mesmos
// alvos e prazos e o mesmo agrupamento (quando a regra compra k ações num dia, o sorteio compra k ações num dia qualquer).
// Devolve a fração dos sorteios que fez igual ou melhor: quanto menor, menos provável que seja sorte ou só a alta da bolsa.
function pi_contra_acaso(array $sinais, array $dados, array $eleg, float $a, float $p, int $pz, string $ini, string $fim): float {
  $grupos = []; $soma = 0.0; $n = 0;
  foreach ($sinais as [$t, $i, $f]) {
    $d = $dados[$t]['d'][$i]; if ($d < $ini || $d >= $fim) continue;
    $o = pi_operacao_teste($dados[$t], $i, $a, $p, $pz); if (!$o) continue; $soma += $o[2]; $n++; $grupos[$d] = ($grupos[$d] ?? 0) + 1;
  }
  if (!$n) return 1.0; $obs = $soma / $n;
  $dias = []; foreach ($eleg as $d => $l) if ($d >= $ini && $d < $fim) $dias[] = $d; if (!$dias) return 1.0;
  mt_srand(20260101); $cache = []; $melhores = 0; $ultimo = count($dias) - 1;
  for ($r = 0; $r < PI_SORTEIOS; $r++) {
    $s = 0.0; $m = 0;
    foreach ($grupos as $k) {
      $lista = $eleg[$dias[mt_rand(0, $ultimo)]]; $max = count($lista) - 1;
      for ($j = 0; $j < $k; $j++) {
        $cod = $lista[mt_rand(0, $max)];
        if (!array_key_exists($cod, $cache)) { [$t, $i] = explode('|', $cod); $o = pi_operacao_teste($dados[$t], (int)$i, $a, $p, $pz); $cache[$cod] = $o ? $o[2] : null; }
        if ($cache[$cod] !== null) { $s += $cache[$cod]; $m++; }
      }
    }
    if ($m && $s / $m >= $obs) $melhores++;
  }
  mt_srand();
  return ($melhores + 1) / (PI_SORTEIOS + 1);
}

// Para a ficha: na validação, com que frequência os sinais da regra estavam no lucro após 2, 5, 10 e 20 pregões,
// e quantas vezes a saída foi pelo limite de perda.
function pi_ficha(array $sinais, array $dados, array $c, string $ini): array {
  $h = [2 => [], 5 => [], 10 => [], 20 => []]; $stop = 0; $n = 0;
  foreach ($sinais as [$t, $i, $f]) {
    if ($dados[$t]['d'][$i] < $ini) continue;
    foreach ($h as $pz => $x) if ($o = pi_operacao_teste($dados[$t], $i, 9.0, 0.99, $pz)) $h[$pz][] = $o[2] - 2 * PI_CUSTO;
    if ($o = pi_operacao_teste($dados[$t], $i, $c['alvo'], $c['perda'], $c['prazo'])) { $n++; if ($o[2] <= -$c['perda'] + 1e-9) $stop++; }
  }
  foreach ($h as $pz => $r) $h[$pz] = $r ? ['prob' => 100 * count(array_filter($r, fn($v) => $v > 0)) / count($r), 'media' => 100 * array_sum($r) / count($r)] : null;
  return ['horizontes' => $h, 'risco' => $n ? 100 * $stop / $n : null];
}

// identifica os dados usados num teste: mudou qualquer série, muda o manifesto
function pi_manifesto_historico(array $simbolos, array $cdi): string {
  sort($simbolos); $p = [];
  foreach ($simbolos as $s) { $a = pi_hist_arquivo($s); $p[] = "$s:" . (is_file($a) ? hash_file('sha256', $a) : 'ausente'); }
  return hash('sha256', implode('|', $p) . '|' . hash('sha256', json_encode($cdi)));
}

// Testa todas as combinações, escolhe a melhor de cada família no período de TREINO e confere no período de VALIDAÇÃO.
function pi_testar(float $capital = 8000.0): ?array {
  @ini_set('memory_limit', '768M'); @set_time_limit(0);
  $ibov = pi_hist('^BVSP'); $cdi = pi_cdi(); if (!$ibov || !$cdi) return null;
  $ctx = pi_contexto($ibov); $datas = array_values(array_filter($ibov['d'], fn($d) => $d >= '2013-01-01')); if (count($datas) < 500) return null;
  $corte = $datas[(int)(count($datas) * PI_CORTE)];
  $treino = array_values(array_filter($datas, fn($d) => $d < $corte)); $valida = array_values(array_filter($datas, fn($d) => $d >= $corte));
  $dados = []; $sinais = []; $eleg = []; $estudo = ['com' => [], 'sem' => []];
  foreach (array_keys(pi_universo()) as $t) {
    $h = pi_hist($t); if (!$h || count($h['d']) < 260) continue; $x = pi_indicadores($h); $dados[$t] = ['d' => $h['d'], 'o' => $h['o'], 'h' => $h['h'], 'l' => $h['l'], 'c' => $h['c']];
    for ($i = 200; $i < count($h['d']) - 1; $i++) if ($x['liq'][$i] >= PI_LIQUIDEZ) $eleg[$h['d'][$i]][] = "$t|$i";
    $ca = pi_contexto_acao($ctx, $t);
    for ($i = 200; $i < count($h['d']) - 1; $i++) foreach (pi_entradas() as $k => $e) {
      $f = pi_sinal($e, $h, $x, $i, $ca); if ($f === null) continue; $sinais[$k][] = [$t, $i, $f];
      // estudo: depois de uma queda forte, a presença de fato relevante muda o que acontece em 5 pregões?
      if ($k === 'queda15' && $ca['fatos'] !== null && ($o = pi_operacao_teste($dados[$t], $i, 9.0, 0.99, 5))) $estudo[pi_teve_fato($ca['fatos'], $h['d'][$i]) ? 'com' : 'sem'][] = $o[2];
    }
  }
  if (count($dados) < 20) return null;
  $roda = function (string $k, float $a, float $p, int $pz, string $ini, string $fim, ?string $semAcao = null, ?string $semAno = null) use (&$sinais, &$dados): array {
    $ops = [];
    foreach ($sinais[$k] ?? [] as [$t, $i, $f]) {
      $d = $dados[$t]['d'][$i]; if ($d < $ini || $d >= $fim || $t === $semAcao || ($semAno !== null && str_starts_with($d, $semAno))) continue;
      $o = pi_operacao_teste($dados[$t], $i, $a, $p, $pz); if (!$o) continue;
      $ops[$dados[$t]['d'][$o[0]]][] = [$f, $t, $dados[$t]['d'][$o[1]], $o[2], $o[3]];
    }
    return $ops;
  };
  $melhor = []; $curta = []; $tentativas = [];
  foreach (pi_entradas() as $k => $e) foreach ([0.03, 0.05, 0.10] as $a) foreach ([0.04, 0.08, 0.15] as $p) foreach ([2, 5, 10, 20] as $pz) {
    $m = pi_simula($roda($k, $a, $p, $pz, '2013-01-01', $corte), $treino, $cdi, $capital);
    $tentativas[] = [$k, $a, $p, $pz, $m['n'], round($m['anual'], 2)];   // todas as tentativas ficam registradas, inclusive as ruins
    if ($m['n'] < 40) continue; $fam = $e[1];
    $cfg = ['entrada' => $k, 'nome' => $e[0], 'alvo' => $a, 'perda' => $p, 'prazo' => $pz, 'treino' => $m];
    if (!isset($melhor[$fam]) || $m['anual'] > $melhor[$fam]['treino']['anual']) $melhor[$fam] = $cfg;
    if ($a === 0.05 && $pz === 2 && (!isset($curta[$fam]) || $m['anual'] > $curta[$fam]['treino']['anual'])) $curta[$fam] = $cfg;
  }
  foreach ([&$melhor, &$curta] as &$grupo) {
    foreach ($grupo as &$c) {
      $c['validacao'] = pi_simula($roda($c['entrada'], $c['alvo'], $c['perda'], $c['prazo'], $corte, '9999'), $valida, $cdi, $capital);
      $v = $c['validacao']; $t = $c['treino'];
      // passar no teste só torna a regra candidata; aprovação é um ato separado, feito por uma pessoa (tabela aprovacoes)
      $c['candidata'] = $v['n'] >= 30 && $v['media'] > 0 && $v['anual'] > $v['cdb'] + 2 && $t['anual'] > $t['cdb'] && $v['queda'] < 35;
      $c['acaso'] = $c['candidata'] ? pi_contra_acaso($sinais[$c['entrada']] ?? [], $dados, $eleg, $c['alvo'], $c['perda'], $c['prazo'], $corte, '9999') : null;
      if ($c['candidata'] && $c['acaso'] > PI_P_MAX) $c['candidata'] = false;
      $c['aprovada'] = pi_regra_aprovada($c);
      // os sete portões da pesquisa; quem não passa em todos não pode ser admitido na simulação automática
      $c['portoes'] = [];
      if ($c['candidata']) {
        $porAcao = []; $porAno = [];
        foreach ($sinais[$c['entrada']] ?? [] as [$t, $i, $f]) {
          $d = $dados[$t]['d'][$i]; if ($d < $corte || !($o = pi_operacao_teste($dados[$t], $i, $c['alvo'], $c['perda'], $c['prazo']))) continue;
          $liq = $o[2] - 2 * PI_CUSTO; $porAcao[$t] = ($porAcao[$t] ?? 0) + $liq; $porAno[substr($d, 0, 4)] = ($porAno[substr($d, 0, 4)] ?? 0) + $liq;
        }
        arsort($porAcao); arsort($porAno);
        $sem = fn(?string $acao, ?string $ano, float $custo = PI_CUSTO) => pi_simula($roda($c['entrada'], $c['alvo'], $c['perda'], $c['prazo'], $corte, '9999', $acao, $ano), $valida, $cdi, $capital, $custo)['media'];
        $c['portoes'] = ['excesso_2pp' => $v['anual'] - $v['cdb'] >= 2, 'operacoes_100' => $v['n'] >= 100, 'queda_25' => $v['queda'] <= 25, 'acaso_005' => $c['acaso'] <= 0.05,
          'sem_melhor_acao' => $sem((string)array_key_first($porAcao), null) > 0, 'sem_melhor_ano' => $sem(null, (string)array_key_first($porAno)) > 0, 'custo_dobrado' => $sem(null, null, 2 * PI_CUSTO) > 0];
      }
      $c += pi_ficha($sinais[$c['entrada']] ?? [], $dados, $c, $corte);
    }
    unset($c);
  }
  unset($grupo);
  // referência: quanto rendeu simplesmente ficar no Ibovespa na validação
  $fx = []; foreach ($ibov['d'] as $i => $d) if ($d >= $corte) $fx[] = $ibov['c'][$i];
  $bolsa = count($fx) > 1 ? (pow(end($fx) / $fx[0], 252 / count($fx)) - 1) * 100 : null;
  foreach ($estudo as $k => $r) $estudo[$k] = ['n' => count($r), 'media' => $r ? 100 * array_sum($r) / count($r) : 0, 'acerto' => $r ? 100 * count(array_filter($r, fn($v) => $v > 0)) / count($r) : 0];
  $res = ['estudo_fatos' => $estudo, 'fatos_ate' => $ctx['fatos']['ate'] ?? null, 'ibov' => $bolsa, 'quando' => date('c'), 'acoes' => count($dados), 'de' => $datas[0], 'corte' => $corte, 'ate' => end($datas), 'capital' => $capital,
    'regras' => array_values($melhor), 'curtas' => array_values($curta), 'tentativas' => $tentativas, 'manifesto' => pi_manifesto_historico(array_merge(['^BVSP'], array_keys($dados)), $cdi)];
  file_put_contents(PI_DADOS . '/modelo.json', json_encode($res, JSON_UNESCAPED_UNICODE), LOCK_EX);
  return $res;
}
// identifica a regra exatamente: mudou qualquer parâmetro, a aprovação não vale mais
// (no sinal, "alvo" e "perda" são preços e as porcentagens vêm em alvo_pct e perda_pct)
function pi_regra_chave(array $r): string { return hash('sha256', json_encode([(string)($r['entrada'] ?? ''), round((float)($r['alvo_pct'] ?? $r['alvo'] ?? 0), 4), round((float)($r['perda_pct'] ?? $r['perda'] ?? 0), 4), (int)($r['prazo'] ?? 0)])); }
function pi_aprovacoes_ativas(): array {
  static $mem = null, $quando = null; $q = [pi_hoje(), (int)pi_sql('SELECT COUNT(*) + COALESCE(SUM(revogada IS NOT NULL),0) FROM aprovacoes')->fetchColumn()];
  if ($mem === null || $quando !== $q) { $quando = $q; $mem = array_flip(pi_sql('SELECT chave FROM aprovacoes WHERE revogada IS NULL AND (validade IS NULL OR validade >= ?)', [pi_hoje()])->fetchAll(PDO::FETCH_COLUMN)); }
  return $mem;
}
function pi_regra_aprovada(array $r): bool { return isset(pi_aprovacoes_ativas()[pi_regra_chave($r)]); }
// o que está gravado em arquivo nunca decide sozinho: "aprovada" é recalculado a cada leitura
function pi_modelo(): ?array {
  $a = PI_DADOS . '/modelo.json'; $m = is_file($a) ? json_decode((string)file_get_contents($a), true) : null; if (!is_array($m)) return null;
  foreach (['regras', 'curtas'] as $g) foreach ($m[$g] ?? [] as $i => $r) {
    $m[$g][$i]['candidata'] = (bool)($r['candidata'] ?? $r['aprovada'] ?? false);
    $m[$g][$i]['aprovada'] = pi_regra_aprovada($r);
  }
  return $m;
}

// ---------- contexto: fatores externos, dividendos e notícias ----------
function pi_variacao(string $s, int $n): ?float { $h = pi_hist($s); if (!$h || count($h['c']) <= $n) return null; $c = $h['c']; $u = count($c) - 1; return ($c[$u] / $c[$u - $n] - 1) * 100; }
function pi_dy(array $h): ?float {
  if (!$h['ult']) return null; $lim = date('Y-m-d', strtotime('-365 days')); $s = 0.0; foreach ($h['div'] as [$d, $v]) if ($d >= $lim) $s += $v; return 100 * $s / $h['ult'];
}
function pi_noticias(string $consulta, int $max = 4): array {
  if (isset($GLOBALS['PI_RSS_TESTE'])) $xml = $GLOBALS['PI_RSS_TESTE']($consulta);
  else {
    $h = curl_init('https://news.google.com/rss/search?' . http_build_query(['q' => $consulta . ' when:5d', 'hl' => 'pt-BR', 'gl' => 'BR', 'ceid' => 'BR:pt-419']));
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 12, CURLOPT_USERAGENT => 'Mozilla/5.0']);
    $xml = (string)curl_exec($h); if (curl_getinfo($h, CURLINFO_HTTP_CODE) !== 200) $xml = ''; curl_close($h);
  }
  if ($xml === '' || stripos($xml, '<!DOCTYPE') !== false) return [];
  $x = @simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET); if (!$x || !isset($x->channel->item)) return [];
  $itens = [];
  foreach ($x->channel->item as $i) {
    $t = trim((string)$i->title); $url = trim((string)$i->link); if ($t === '' || !str_starts_with($url, 'https://')) continue;
    $itens[] = ['titulo' => mb_substr($t, 0, 200), 'url' => $url, 'quando' => strtotime((string)$i->pubDate) ?: 0, 'tom' => pi_tom($t)];
  }
  usort($itens, fn($a, $b) => [$b['tom'] === 'atenção', $b['quando']] <=> [$a['tom'] === 'atenção', $a['quando']]);
  return array_slice($itens, 0, $max);
}
// triagem por palavras do título: serve só para chamar atenção, não substitui a leitura
function pi_tom(string $t): string {
  $t = mb_strtolower($t);
  if (preg_match('/fraude|investiga|polícia federal|\bpf\b|operação policial|recuperação judicial|falência|calote|rombo|prejuízo|rebaix|multa|condena|suspende|interven|follow-?on|aumento de capital|oferta de ações|renúncia|denúncia|despenca|desaba|tomba|corta (a )?(projeção|dividendo)/u', $t)) return 'atenção';
  if (preg_match('/dividendo|\bjcp\b|recompra|lucro recorde|eleva(m)? (a )?(recomendação|preço-alvo)|supera (as )?(expectativa|projeç)|aquisição|acordo/u', $t)) return 'favorável';
  return 'neutro';
}

// sinais dos três últimos pregões que ainda fazem sentido para o próximo, só das regras testadas
const PI_PREGOES_SINAL = 3;
function pi_sinais_hoje(): array {
  $mod = pi_modelo(); $ibov = pi_hist('^BVSP'); if (!$mod || !$ibov) return ['data' => null, 'itens' => [], 'quedas' => []];
  $ctx = pi_contexto($ibov); $dia = end($ibov['d']); $ent = pi_entradas(); $itens = []; $quedas = [];
  $ni = count($ibov['c']); $ibov5 = $ni > 5 ? $ibov['c'][$ni - 1] / $ibov['c'][$ni - 6] - 1 : 0.0;
  // regras de cada família, mais as de meta curta (5% em 2 pregões) que tenham sido aprovadas
  $emSimulacao = [];
  if (is_file(PI_DADOS . '/paper.sqlite')) { require_once __DIR__ . '/_piloto.php'; $emSimulacao = pi_modelos_aprovados('B') + pi_modelos_aprovados('C'); }
  $regras = array_merge($mod['regras'], array_values(array_filter($mod['curtas'], fn($r) => $r['aprovada'] || isset($emSimulacao[pi_regra_chave($r)]))));
  foreach (pi_universo() as $t => [$nome, $setor]) {
    $h = pi_hist($t); if (!$h || count($h['d']) < 260 || end($h['d']) !== $dia) continue; $x = pi_indicadores($h); $u = count($h['d']) - 1; $c = $h['c'];
    $ca = pi_contexto_acao($ctx, $t);
    // o que mais caiu (só fato, não é sinal)
    if ($x['liq'][$u] >= PI_LIQUIDEZ && ($r5 = $c[$u] / $c[$u - 5] - 1) < 0) $quedas[] = ['ticker' => $t, 'preco' => $h['ult'], 'cinco' => $r5 * 100, 'topo' => ($c[$u] / max(array_slice($c, -252)) - 1) * 100];
    for ($k = 0; $k < PI_PREGOES_SINAL; $k++) {
      $i = $u - $k;
      foreach ($regras as $r) {
        $f = pi_sinal($ent[$r['entrada']], $h, $x, $i, $ca); if ($f === null) continue;
        $ref = $k ? $c[$i] : $h['ult'];
        // sinal de pregão anterior só continua valendo se o prazo não acabou, o preço não fugiu e nem alvo nem perda foram tocados
        if ($k && ($k >= $r['prazo'] || $c[$u] > $c[$i] * (1 + PI_GAP_MAX) || min(array_slice($h['l'], $i + 1)) <= $c[$i] * (1 - $r['perda']) || max(array_slice($h['h'], $i + 1)) >= $c[$i] * (1 + $r['alvo']))) continue;
        $itens[] = ['ticker' => $t, 'nome' => $nome, 'setor' => $setor, 'regra' => $r['nome'], 'entrada' => $r['entrada'], 'aprovada' => $r['aprovada'], 'forca' => $f,
          'data' => $h['d'][$i], 'idade' => $k, 'preco' => $ref, 'fechou' => $h['ult'], 'alvo' => round($ref * (1 + $r['alvo']), 2), 'perda' => round($ref * (1 - $r['perda']), 2), 'prazo' => $r['prazo'],
          'ficha' => ['horizontes' => $r['horizontes'], 'risco' => $r['risco']], 'alvo_pct' => $r['alvo'], 'perda_pct' => $r['perda'],
          'acerto' => $r['validacao']['acerto'], 'media' => $r['validacao']['media'], 'erro' => $r['validacao']['erro'] ?? null, 'n' => $r['validacao']['n'] ?? null, 'dy' => pi_dy($h), 'dia' => ($c[$u] / $c[$u - 1] - 1) * 100];
      }
    }
  }
  // aprovadas primeiro, depois o sinal mais novo, depois quem rendeu mais por pregão (prazo curto vale mais) e, no empate, quem paga mais dividendos
  usort($itens, fn($a, $b) => [$b['aprovada'], -$b['idade'], $b['media'] / $b['prazo'], $b['dy'] ?? 0] <=> [$a['aprovada'], -$a['idade'], $a['media'] / $a['prazo'], $a['dy'] ?? 0]);
  $vistos = []; $itens = array_values(array_filter($itens, function ($s) use (&$vistos) { if (isset($vistos[$s['ticker']])) return false; return $vistos[$s['ticker']] = true; }));
  $itens = array_slice($itens, 0, 10);
  foreach ($itens as &$s) {
    $s['noticias'] = pi_noticias('"' . $s['nome'] . '" ações');
    $fx = $ctx['fatos']['t'][$s['ticker']] ?? []; $d = pi_teve_fato($fx, $dia); $s['fato'] = $d ? [$d, $fx[$d]] : null; $s['fatos_ate'] = $ctx['fatos']['ate'] ?? null;
    $s['fatores'] = []; foreach (pi_fatores_setor($s['setor']) as $fx) if (($v = pi_variacao($fx, 5)) !== null) $s['fatores'][PI_NOMES_FATOR[$fx]] = $v;
  }
  unset($s);
  usort($quedas, fn($a, $b) => $a['cinco'] <=> $b['cinco']);
  $res = ['data' => $dia, 'quando' => date('c'), 'itens' => $itens, 'quedas' => array_slice($quedas, 0, 8), 'ibov5' => $ibov5 * 100];
  file_put_contents(PI_DADOS . '/sinais.json', json_encode($res, JSON_UNESCAPED_UNICODE), LOCK_EX);
  return $res;
}

// baixa o que falta, testa as regras (uma vez por semana) e calcula as oportunidades do último fechamento.
// Usada pela tarefa automática e, quando ela não rodou, pelo próprio painel ao ser aberto.
function pi_atualiza_modelo(callable $fase): array {
  $feito = []; $alvo = pi_ultimo_fechamento(pi_agora());
  if (pi_get('hist_para') !== $alvo) {
    $fase('Baixando os preços até o último fechamento'); $n = pi_hist_baixa(pi_simbolos()); $feito[] = "histórico de $n séries";
    if ($n < 20) return [null, array_merge($feito, ['histórico incompleto: a fonte de preços não respondeu'])];
    pi_set('hist_para', $alvo);
  }
  $fatos = PI_DADOS . '/fatos.json';
  if (!is_file($fatos) || time() - filemtime($fatos) > 5 * 86400) { $fase('Lendo os fatos relevantes na CVM'); if (!pi_cvm_atualiza()) $feito[] = 'fatos relevantes da CVM indisponíveis'; }
  $mod = pi_modelo(); $tk = pi_tickers(); $cot = $tk ? pi_cotacoes($tk) : [];
  $pat = pi_caixa(); foreach (pi_carteira()['posicoes'] as $t => $p) $pat += $p['qtd'] * ($cot[$t]['preco'] ?? $p['custo'] / $p['qtd']);
  if (!$mod || pi_agora() - strtotime($mod['quando']) > 6 * 86400) {
    $fase('Testando as regras no histórico'); $mod = pi_testar($pat > 1000 ? $pat : 8000); $feito[] = $mod ? 'teste das regras refeito' : 'teste das regras falhou (CDI ou histórico)';
    if (!$mod) return [null, $feito];
    try { require_once __DIR__ . '/_laboratorio.php'; pi_lab_registra_teste($mod); }
    catch (Throwable $e) { error_log('painel: pesquisa: ' . $e->getMessage()); $feito[] = 'o registro da pesquisa falhou'; }
  }
  $fase('Procurando oportunidades'); pi_confere_recs(); $sin = pi_sinais_hoje(); pi_atualiza_noticias(pi_tickers());
  // a carteira simulada só registra o que foi calculado com o pregão seguinte ainda por abrir
  if (!pi_pregao_em_andamento(pi_agora())) {
    $novas = pi_registra_recs($sin);
    if ($novas) { $feito[] = "$novas recomendações registradas"; if (pi_get('sim_capital') === '') pi_set('sim_capital', (string)round($pat > 1000 ? $pat : 8000, 2)); pi_confere_recs(); }
  }
  $n = pi_radar_guarda(); if ($n) $feito[] = "$n manchetes do Radar guardadas";
  pi_set('calculado_para', $alvo);
  return [$sin, $feito];
}
// notícias das ações que o usuário tem ou acompanha + panorama
function pi_atualiza_noticias(array $tickers): void {
  $u = pi_universo(); $res = ['quando' => date('c'), 'geral' => pi_noticias('Ibovespa OR Copom OR Selic', 6), 'acoes' => [], 'fatores' => []];
  foreach (array_slice($tickers, 0, 20) as $t) $res['acoes'][$t] = pi_noticias('"' . ($u[$t][0] ?? $t) . '" ações');
  foreach (PI_NOMES_FATOR as $s => $n) if (($v = pi_variacao($s, 5)) !== null) $res['fatores'][$n] = [$v, pi_variacao($s, 1)];
  file_put_contents(PI_DADOS . '/noticias.json', json_encode($res, JSON_UNESCAPED_UNICODE), LOCK_EX);
}
function pi_json(string $nome): ?array {
  $a = PI_DADOS . "/$nome.json"; $j = is_file($a) ? json_decode((string)file_get_contents($a), true) : null;
  if ($nome === 'sinais' && is_array($j)) foreach ($j['itens'] ?? [] as $i => $s) $j['itens'][$i]['aprovada'] = pi_regra_aprovada($s);
  return $j;
}
function pi_simbolos(): array { return array_merge(array_keys(pi_universo()), array_keys(PI_NOMES_FATOR)); }

// ---------- registro das recomendações e carteira simulada ----------
function pi_registra_recs(array $sin): int {
  $n = 0; if (empty($sin['data'])) return 0;
  foreach ($sin['itens'] as $s) if (empty($s['idade'])) $n += pi_sql('INSERT OR IGNORE INTO recs (data,ticker,entrada,nome,aprovada,preco,alvo,perda,prazo,prob,esperado) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
    [$sin['data'], $s['ticker'], $s['entrada'], $s['regra'], (int)$s['aprovada'], $s['preco'], $s['alvo_pct'], $s['perda_pct'], $s['prazo'], $s['acerto'], $s['media']])->rowCount();
  return $n;
}
// o que aconteceu com uma recomendação, pelas mesmas regras do teste: [situação, data da compra, data da venda, retorno bruto, caminho]
function pi_desfecho(array $r, array $h): array {
  $i = array_search($r['data'], $h['d'], true); $n = count($h['d']);
  if ($i === false || $i + 1 >= $n) return ['aguardando', null, null, null, []];
  $pc = $h['o'][$i + 1]; if ($pc > $h['c'][$i] * (1 + PI_GAP_MAX)) return ['não executada', null, null, null, []];
  $o = pi_operacao_teste($h, $i, (float)$r['alvo'], (float)$r['perda'], (int)$r['prazo']);
  if ($o) return ['encerrada', $h['d'][$o[0]], $h['d'][$o[1]], $o[2], $o[3]];
  $cam = []; for ($j = $i + 1; $j < $n; $j++) $cam[$h['d'][$j]] = $h['c'][$j] / $pc - 1;
  return ['aberta', $h['d'][$i + 1], null, end($cam), $cam];
}
function pi_confere_recs(): void {
  $cache = [];
  foreach (pi_sql("SELECT * FROM recs WHERE status IN ('aguardando','aberta')")->fetchAll() as $r) {
    $h = $cache[$r['ticker']] ??= pi_hist($r['ticker']); if (!$h) continue;
    [$st, $c, $vd, $ret] = pi_desfecho($r, $h);
    pi_sql('UPDATE recs SET status=?, compra_em=?, venda_em=?, resultado=? WHERE id=?', [$st, $c, $vd, $ret === null ? null : $ret * 100, $r['id']]);
  }
}
// carteira simulada (segue só as recomendações de regras aprovadas), números de desempenho e critério para liberar dinheiro real
function pi_desempenho(float $capital): array {
  $recs = pi_sql('SELECT * FROM recs ORDER BY data, id')->fetchAll();
  $grupo = function (array $l): array {
    $f = array_values(array_filter($l, fn($r) => $r['status'] === 'encerrada')); $liq = array_map(fn($r) => $r['resultado'] - 200 * PI_CUSTO, $f); $g = array_filter($liq, fn($v) => $v > 0); $p = array_filter($liq, fn($v) => $v <= 0); $n = count($f);
    return ['total' => count($l), 'encerradas' => $n, 'acerto' => $n ? 100 * count($g) / $n : null, 'media' => $n ? array_sum($liq) / $n : null,
      'ganho_medio' => $g ? array_sum($g) / count($g) : null, 'perda_media' => $p ? array_sum($p) / count($p) : null];
  };
  $apr = array_values(array_filter($recs, fn($r) => $r['aprovada'])); $rep = array_values(array_filter($recs, fn($r) => !$r['aprovada']));
  // calibração: o que foi prometido x o que aconteceu, por faixa de frequência histórica
  $faixas = [];
  foreach ($recs as $r) { if ($r['status'] !== 'encerrada') continue; $k = $r['prob'] < 50 ? 'abaixo de 50%' : ($r['prob'] < 60 ? '50 a 60%' : ($r['prob'] < 70 ? '60 a 70%' : '70% ou mais'));
    $faixas[$k] ??= ['n' => 0, 'prometido' => 0.0, 'acertos' => 0]; $faixas[$k]['n']++; $faixas[$k]['prometido'] += $r['prob']; if ($r['resultado'] - 200 * PI_CUSTO > 0) $faixas[$k]['acertos']++; }
  foreach ($faixas as &$x) { $x['prometido'] /= $x['n']; $x['real'] = 100 * $x['acertos'] / $x['n']; } unset($x);
  $sim = null; $dias = 0; $ibovTotal = null; $ibov = pi_hist('^BVSP'); $cdi = pi_cdi();
  if ($recs && $ibov && $cdi) {
    $ini = $recs[0]['data']; $datas = []; $fx = [];
    foreach ($ibov['d'] as $i => $d) if ($d >= $ini) { $fx[] = $ibov['c'][$i]; if ($d > $ini) $datas[] = $d; }
    $dias = count($datas);
    if ($datas) {
      $ops = []; $cache = [];
      foreach ($apr as $r) {
        $h = $cache[$r['ticker']] ??= pi_hist($r['ticker']); if (!$h) continue; [$st, $c, $vd, $ret, $cam] = pi_desfecho($r, $h);
        if ($c === null) continue; $ops[$c][] = [(float)$r['esperado'], $r['ticker'], $vd ?? '9999-12-31', (float)$ret, $cam];
      }
      $sim = pi_simula($ops, $datas, $cdi, $capital); $ibovTotal = (end($fx) / $fx[0] - 1) * 100;
    }
  }
  $a = $grupo($apr);
  $liberado = pi_aprovacoes_ativas() && $sim && $a['encerradas'] >= PI_MIN_OPS && $dias >= PI_MIN_DIAS && $a['media'] > 0 && $sim['total'] > $sim['cdb_total'];
  return ['aprovadas' => $a, 'reprovadas' => $grupo($rep), 'faixas' => $faixas, 'sim' => $sim, 'dias' => $dias, 'ibov' => $ibovTotal, 'inicio' => $recs[0]['data'] ?? null, 'liberado' => $liberado, 'recs' => array_reverse(array_slice($recs, -40))];
}

// manchetes coletadas pelo Radar da OP (ramo público "manchetes"): guarda as que citam ações, para estudo futuro
function pi_radar_guarda(): int {
  if (isset($GLOBALS['PI_RADAR_TESTE'])) $body = $GLOBALS['PI_RADAR_TESTE']();
  else {
    $h = curl_init('https://raw.githubusercontent.com/eduvaldoski2/op-apuracao2turno/manchetes/manchetes.json');
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]); $body = (string)curl_exec($h); if (curl_getinfo($h, CURLINFO_HTTP_CODE) !== 200) $body = ''; curl_close($h);
  }
  $j = json_decode($body, true); if (!is_array($j)) return 0;
  // nomes que também são palavras comuns só contam precedidos de artigo ou preposição ("ações da Vale")
  $ambiguos = ['Vale', 'Rumo', 'Vivo', 'Natura', 'Motiva', 'Vamos', 'Cury', 'Auren', 'Vibra', 'Simpar'];
  $padroes = [];
  foreach (pi_universo() as $t => [$nome]) $padroes[$t] = '/\b' . $t . '\b|' . (in_array($nome, $ambiguos, true) ? '\b(?:da|na|a) ' : '\b') . preg_quote($nome, '/') . '\b/u';
  $n = 0; $hoje = date('Y-m-d');
  foreach ($j['fontes'] ?? [] as $f) foreach ($f['itens'] ?? [] as $it) {
    $titulo = (string)($it['t'] ?? ''); $url = (string)($it['url'] ?? ''); if ($titulo === '' || !str_starts_with($url, 'https://')) continue;
    foreach ($padroes as $t => $re) if (preg_match($re, $titulo)) $n += pi_sql('INSERT OR IGNORE INTO noticias (data,ticker,titulo,url,tom) VALUES (?,?,?,?,?)', [$hoje, $t, mb_substr($titulo, 0, 200), $url, pi_tom($titulo)])->rowCount();
  }
  return $n;
}
