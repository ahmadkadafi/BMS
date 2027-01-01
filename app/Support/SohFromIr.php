<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * SOH berbasis internal resistance: (R_eol - R) / (R_eol - R_bol) x 100%.
 */
class SohFromIr
{
    /**
     * Dibatasi 0-100%: IR di bawah R_bol dianggap 100%, IR di atas R_eol dianggap 0%.
     */
    public static function percent($ir): ?float
    {
        $eol = (float) config('ai.soh.r_eol');
        $bol = (float) config('ai.soh.r_bol');

        if (is_null($ir) || $eol <= $bol) {
            return null;
        }

        return max(0.0, min(100.0, ($eol - (float) $ir) / ($eol - $bol) * 100));
    }

    /**
     * Rata-rata SOH per sel, bukan SOH dari IR rata-rata, agar sel yang rusak tidak tersamarkan.
     */
    public static function average(Collection $irs): ?float
    {
        $values = $irs->map(fn ($ir) => self::percent($ir))->filter(fn ($soh) => ! is_null($soh));

        return $values->isEmpty() ? null : (float) $values->avg();
    }
}
