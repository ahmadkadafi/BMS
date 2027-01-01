<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DataRetentionService
{
    public const TABLES = ['battery_monitoring', 'charger_monitoring'];

    public function __construct(
        private ReportStatsService $reportStats,
        private IrForecastService $forecast,
    ) {
    }

    /**
     * Awal hari tertua yang masih disimpan. Data sebelum waktu ini dihapus.
     */
    public function cutoff(int $days): Carbon
    {
        return now(config('app.timezone'))->startOfDay()->subDays($days - 1);
    }

    /**
     * @return array<string, int> jumlah baris lama per tabel
     */
    public function countExpired(Carbon $cutoff): array
    {
        return collect(self::TABLES)
            ->mapWithKeys(fn ($table) => [$table => $this->expired($table, $cutoff)->count()])
            ->all();
    }

    /**
     * Simpan ringkasan harian yang belum ada, lalu hapus data mentah per batch agar tabel
     * tidak terkunci lama. Jika ringkasan gagal, exception menghentikan proses sebelum ada
     * data yang dihapus.
     *
     * @return array<string, int> jumlah baris terhapus per tabel
     */
    public function purge(Carbon $cutoff, int $batch = 5000): array
    {
        $this->preserveSummaries($cutoff);

        $deleted = [];
        foreach (self::TABLES as $table) {
            $deleted[$table] = 0;

            do {
                $count = $this->expired($table, $cutoff)
                    ->orderBy('measured_at')
                    ->limit($batch)
                    ->delete();
                $deleted[$table] += $count;
            } while ($count === $batch);
        }

        return $deleted;
    }

    private function preserveSummaries(Carbon $cutoff): void
    {
        $this->forecast->aggregateDaily();

        // Hari yang sudah punya ringkasan tidak dihitung ulang, karena data mentahnya
        // mungkin sudah terhapus sebagian
        $stored = DB::table('monitoring_daily_stats')
            ->where('date', '<', $cutoff->toDateString())
            ->distinct()
            ->pluck('date')
            ->map(fn ($date) => substr($date, 0, 10));

        collect(self::TABLES)
            ->flatMap(fn ($table) => $this->expired($table, $cutoff)
                ->selectRaw('DATE(measured_at) as day')
                ->distinct()
                ->pluck('day'))
            ->unique()
            ->diff($stored)
            ->each(fn ($day) => $this->reportStats->rollup(Carbon::parse($day, config('app.timezone'))));
    }

    private function expired(string $table, Carbon $cutoff)
    {
        return DB::table($table)->where('measured_at', '<', $cutoff->toDateTimeString());
    }
}
