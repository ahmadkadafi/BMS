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
     * IR dari sensor rusak (di luar alarm.valid_ranges, mis. 0) menghasilkan null, bukan 100%.
     */
    public static function percent($ir): ?float
    {
        $eol = (float) config('ai.soh.r_eol');
        $bol = (float) config('ai.soh.r_bol');

        if ($eol <= $bol || SensorRange::isFault('battery', 'thd', $ir) || is_null($ir)) {
            return null;
        }

        return max(0.0, min(100.0, ($eol - (float) $ir) / ($eol - $bol) * 100));
    }

    /**
     * Ekspresi SQL yang setara dengan percent(), untuk agregasi di database.
     */
    public static function sql(string $column): string
    {
        $eol = (float) config('ai.soh.r_eol');
        $bol = (float) config('ai.soh.r_bol');

        if ($eol <= $bol) {
            return 'NULL';
        }

        $range = SensorRange::get('battery', 'thd');
        $fault = $range ? sprintf('WHEN %1$s < %2$F OR %1$s > %3$F THEN NULL ', $column, $range['min'], $range['max']) : '';

        return sprintf(
            'CASE WHEN %1$s IS NULL THEN NULL '.$fault.'WHEN %1$s <= %3$F THEN 100.0 WHEN %1$s >= %2$F THEN 0.0 ELSE (%2$F - %1$s) * 100.0 / %4$F END',
            $column, $eol, $bol, $eol - $bol
        );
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
