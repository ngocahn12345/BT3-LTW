<?php
/** Quy tắc nghiệp vụ độc lập database, thuận tiện giải thích và kiểm thử. */
function validDate(string $value): bool {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}
function workDays(string $start, string $end): int {
    if (!validDate($start) || !validDate($end) || $end < $start) return 0;
    $count = 0;
    for ($d = new DateTimeImmutable($start); $d <= new DateTimeImmutable($end); $d = $d->modify('+1 day')) {
        if ((int)$d->format('N') <= 5) $count++;
    }
    return $count;
}
function attendanceCredit(?string $in, ?string $out): float {
    if (!$in || !$out) return 0.0;
    $hours = (strtotime($out) - strtotime($in)) / 3600;
    return $hours >= 8 ? 1.0 : ($hours >= 4 ? 0.5 : 0.0);
}
function payrollAmount(float $base, float $allowance, float $days, int $standard, float $deduction): int {
    if ($standard < 1 || min($base, $allowance, $days, $deduction) < 0) throw new InvalidArgumentException('Dữ liệu lương không hợp lệ.');
    return (int)round(max(0, ($base + $allowance) * min($days / $standard, 1) - $deduction));
}
