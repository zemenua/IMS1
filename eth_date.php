<?php
function gregToJdn($y, $m, $d) {
    $a = intdiv(14 - $m, 12);
    $y2 = $y + 4800 - $a;
    $m2 = $m + 12 * $a - 3;
    return $d + intdiv(153 * $m2 + 2, 5) + 365 * $y2 + intdiv($y2, 4) - intdiv($y2, 100) + intdiv($y2, 400) - 32045;
}

function jdnToGreg($jdn) {
    $a = $jdn + 32044;
    $b = intdiv(4 * $a + 3, 146097);
    $c = $a - intdiv(146097 * $b, 4);
    $d = intdiv(4 * $c + 3, 1461);
    $e = $c - intdiv(1461 * $d, 4);
    $m = intdiv(5 * $e + 2, 153);
    $day = $e - intdiv(153 * $m + 2, 5) + 1;
    $month = $m + 3 - 12 * intdiv($m, 10);
    $year = 100 * $b + $d - 4800 + intdiv($m, 10);
    return sprintf('%04d-%02d-%02d', $year, $month, $day);
}

function ethToJdn($ey, $em, $ed) {
    return 1723856 + 365 * ($ey - 1) + intdiv($ey, 4) + 30 * ($em - 1) + $ed;
}

function jdnToEth($jdn) {
    $r = ($jdn - 1723856) % 1461;
    if ($r < 0) $r += 1461;
    $n = ($r % 365) + 365 * intdiv($r, 1460);
    $ey = 4 * intdiv($jdn - 1723856, 1461) + intdiv($r, 365) - intdiv($r, 1460);
    $em = intdiv($n, 30) + 1;
    $ed = ($n % 30) + 1;
    return [$ey, $em, $ed];
}

// Convert MySQL YYYY-MM-DD (or timestamp) -> Ethiopian DD/MM/YYYY
function toEthDate($gregDate) {
    if (empty($gregDate) || $gregDate === '0000-00-00') return '-';
    $ts = strtotime($gregDate);
    if (!$ts) return htmlspecialchars($gregDate);
    $y = (int)date('Y', $ts);
    $m = (int)date('m', $ts);
    $d = (int)date('d', $ts);
    list($ey, $em, $ed) = jdnToEth(gregToJdn($y, $m, $d));
    $ethStr = sprintf('%02d/%02d/%04d', $ed, $em, $ey);
    if (strlen(trim($gregDate)) > 10) {
        $ethStr .= ' ' . date('H:i', $ts);
    }
    return $ethStr;
}

// Convert Ethiopian DD/MM/YYYY (or DD/MM/YY) -> MySQL YYYY-MM-DD
function ethToGregDate($input) {
    $input = trim($input);
    if ($input === '') return date('Y-m-d');
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $input, $m)) {
        return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
    }
    if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})$/', $input, $m)) {
        $ed = (int)$m[1];
        $em = (int)$m[2];
        $ey = (int)$m[3];
        if ($ey < 100) $ey += 2000;
        if ($em >= 1 && $em <= 13 && $ed >= 1 && $ed <= 30) {
            return jdnToGreg(ethToJdn($ey, $em, $ed));
        }
    }
    return date('Y-m-d');
}

function todayEthDate() {
    return toEthDate(date('Y-m-d'));
}
?>