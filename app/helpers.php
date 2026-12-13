<?php

use Carbon\Carbon;
use Carbon\CarbonInterface;

if (! function_exists('rupiah')) {
    /** 160000000 → "Rp160.000.000" */
    function rupiah(int|float|null $amount): string
    {
        return 'Rp'.number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('rupiah_short')) {
    /** 160000000 → "Rp160 juta" */
    function rupiah_short(int|float|null $amount): string
    {
        $amount = (float) $amount;
        if ($amount >= 1_000_000_000) {
            return 'Rp'.rtrim(rtrim(number_format($amount / 1_000_000_000, 2, ',', '.'), '0'), ',').' miliar';
        }
        if ($amount >= 1_000_000) {
            return 'Rp'.rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',').' juta';
        }

        return rupiah($amount);
    }
}

if (! function_exists('tanggal')) {
    function tanggal(?CarbonInterface $date, string $format = 'j M Y'): string
    {
        return $date ? $date->translatedFormat($format) : '—';
    }
}

if (! function_exists('period_label')) {
    /** "2026-12" → "Desember 2026" */
    function period_label(string $period): string
    {
        return Carbon::createFromFormat('Y-m-d', $period.'-01')->translatedFormat('F Y');
    }
}
