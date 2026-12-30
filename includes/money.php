<?php
declare(strict_types=1);

function to_cents($amount): int {
    if (is_int($amount)) {
        return $amount * 100;
    }
    $str = trim((string)$amount);
    if ($str === '' || !is_numeric($str)) {
        return 0;
    }
    if (function_exists('bcmath_check') || extension_loaded('bcmath')) {
        return (int)bcmul(number_format((float)$str, 2, '.', ''), '100', 0);
    }
    return (int)round((float)$str * 100);
}

function from_cents(int $cents): string {
    if (extension_loaded('bcmath')) {
        return bcdiv((string)$cents, '100', 2);
    }
    return number_format($cents / 100, 2, '.', '');
}
