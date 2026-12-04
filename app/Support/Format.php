<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Display formatting shared by every Blade view (customer and admin).
 * Only changes how values are shown; stored values and calculations are untouched.
 */
class Format
{
    /** ₱1,200.00 — peso sign, two decimals, comma thousands separator. */
    public static function money(int|float|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);
        $sign = $value < 0 ? '-' : '';

        return $sign.'₱'.number_format(abs($value), 2);
    }

    /** 3 Dec 2026, or "3 Dec 2026, 1:21 PM" when $withTime is true. Null becomes an em dash. */
    public static function date(DateTimeInterface|string|null $value, bool $withTime = false): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $date = $value instanceof DateTimeInterface ? Carbon::instance($value) : Carbon::parse($value);

        return $date->format($withTime ? 'j M Y, g:i A' : 'j M Y');
    }
}
