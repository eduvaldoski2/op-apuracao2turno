<?php
// Dias sem pregão na B3. Fontes: Ofício Circular 041/2026-VNC (errata do calendário de 2026) e Ofício Circular 057/2026-VNC (2027).
// Ano fora desta lista não é adivinhado: quem precisa de certeza (o controle de risco) recusa. Atualizar a cada novembro.
declare(strict_types=1);

const PI_FERIADOS_B3 = [
  2026 => ['01-01', '02-16', '02-17', '04-03', '04-21', '05-01', '06-04', '09-07', '10-12', '11-02', '11-20', '12-24', '12-25', '12-31'],
  2027 => ['01-01', '02-08', '02-09', '03-26', '04-21', '05-27', '09-07', '10-12', '11-02', '11-15', '12-24', '12-31'],
];
// true: há pregão; false: não há; null: o ano não está no calendário conferido
function pi_pregao(string $data): ?bool {
  $t = strtotime("$data 12:00"); if ((int)date('N', $t) > 5) return false;
  $ano = (int)substr($data, 0, 4); if (!isset(PI_FERIADOS_B3[$ano])) return null;
  return !in_array(substr($data, 5), PI_FERIADOS_B3[$ano], true);
}
