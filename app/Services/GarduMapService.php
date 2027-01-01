<?php

namespace App\Services;

use App\Models\Gardu;
use App\Models\Logger;
use App\Models\Resor;
use Illuminate\Support\Collection;

/**
 * Data gardu untuk dashboard: SOH terbaru dan alarm yang belum ditangani.
 */
class GarduMapService
{
    private const LATEST_ALARMS = 3;

    public function get(?Resor $resor = null): Collection
    {
        $gardu = Gardu::query()
            ->withLatestSoh()
            ->when($resor, fn ($q) => $q->where('gardu.resor_id', $resor->id))
            ->get();

        $counts = $this->openAlarms($gardu)
            ->selectRaw('gardu_id, COALESCE(alarm_type, status) as type, COUNT(*) as total')
            ->groupByRaw('gardu_id, COALESCE(alarm_type, status)')
            ->toBase()
            ->get()
            ->groupBy('gardu_id');
        $latest = $this->latestAlarms($gardu);

        return $gardu->each(function (Gardu $item) use ($counts, $latest) {
            $byType = ($counts[$item->id] ?? collect())->pluck('total', 'type')->map(fn ($total) => (int) $total);

            $item->setAttribute('alarms', [
                'total' => $byType->sum(),
                'alarm' => $byType['alarm'] ?? 0,
                'warning' => $byType['warning'] ?? 0,
                'sensor_fault' => $byType['sensor_fault'] ?? 0,
                'latest' => $latest[$item->id] ?? [],
            ]);
            $item->setAttribute('logger_url', route('logger.resor', [
                'resor' => $item->resor_id,
                'gardu_id' => $item->id,
                'status' => 'open',
            ]));
        });
    }

    // Kriteria harus sama dengan LoggerController (status=open) agar jumlahnya cocok dengan halaman logger
    private function openAlarms(Collection $gardu)
    {
        return Logger::query()
            ->whereIn('gardu_id', $gardu->pluck('id'))
            ->whereIn('status', ['warning', 'alarm'])
            ->where('lifecycle_status', 'open');
    }

    private function latestAlarms(Collection $gardu): Collection
    {
        $ranked = $this->openAlarms($gardu)
            ->select('gardu_id', 'occurred_at', 'status', 'alarm_type', 'message')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY gardu_id ORDER BY occurred_at DESC, id DESC) as rn');

        return Logger::query()
            ->fromSub($ranked, 'ranked')
            ->where('rn', '<=', self::LATEST_ALARMS)
            ->orderBy('rn')
            ->get()
            ->groupBy('gardu_id')
            ->map(fn (Collection $logs) => $logs->map(fn (Logger $log) => [
                'time' => $log->occurred_at->format('d/m/Y H:i'),
                'type' => $log->alarm_type ?? $log->status,
                'message' => $log->message,
            ])->values()->all());
    }
}
