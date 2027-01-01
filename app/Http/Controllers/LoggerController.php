<?php

namespace App\Http\Controllers;

use App\Models\Logger;
use App\Models\Resor;
use App\Models\Gardu;
use App\Services\AlarmEtaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoggerController extends Controller
{
    public function index(Request $request, AlarmEtaService $eta, ?Resor $resor = null)
    {
        $garduOptions = Gardu::query()
            ->when($resor, fn ($q) => $q->where('resor_id', $resor->id))
            ->orderBy('nama')
            ->get(['id', 'nama']);

        $filtered = $this->filteredLogs($request, $resor);
        $logs = (clone $filtered)
            ->with([
                'resor:id,nama',
                'gardu:id,nama',
                'gardu.batterySetting',
                'battery:id,serial_no',
                'charger:id,merk,serial_no',
                'charger.chargerSetting',
            ])
            ->orderByDesc('occurred_at')
            ->paginate(15)
            ->withQueryString();

        return view('page.logger', [
            'resor' => $resor,
            'garduOptions' => $garduOptions,
            'logs' => $logs,
            'recoveredCount' => (clone $filtered)->recoveredNotClosed()->count(),
            'etas' => $logs->getCollection()->mapWithKeys(fn (Logger $log) => [$log->id => $eta->forLog($log)]),
        ]);
    }

    /**
     * Tutup semua alarm yang sudah pulih pada filter yang sedang dipakai.
     */
    public function closeRecovered(Request $request, ?Resor $resor = null): RedirectResponse
    {
        $request->validate([
            'gardu_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:open,confirm,closed'],
            'alarm_type' => ['nullable', 'in:warning,alarm,sensor_fault'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $now = now()->toDateTimeString();
        $closed = $this->filteredLogs($request, $resor)->recoveredNotClosed()->update([
            'lifecycle_status' => 'closed',
            'confirmed_at' => DB::raw("COALESCE(confirmed_at, '{$now}')"),
            'closed_at' => $now,
            'action' => 'released',
            // Cegah ON UPDATE CURRENT_TIMESTAMP menimpa waktu kejadian jika migrasinya belum jalan
            'occurred_at' => DB::raw('occurred_at'),
        ]);

        return back()->with('success', $closed > 0
            ? "{$closed} alarm yang sudah pulih berhasil ditutup."
            : 'Tidak ada alarm pulih yang perlu ditutup.');
    }

    public function submit(Request $request, Resor $resor, Logger $logger): RedirectResponse
    {
        if ((int) $logger->resor_id !== (int) $resor->id) {
            abort(404);
        }

        $data = $request->validate([
            'action' => ['required', 'in:confirm,close'],
        ]);

        if ($data['action'] === 'confirm' && $logger->lifecycle_status === 'open') {
            $logger->update([
                'lifecycle_status' => 'confirm',
                'confirmed_at' => $logger->confirmed_at ?? now(),
                'action' => 'handled',
            ]);

            return back()->with('success', 'Alarm berhasil dikonfirmasi.');
        }

        if ($data['action'] === 'close' && in_array($logger->lifecycle_status, ['open', 'confirm'], true)) {
            $logger->update([
                'lifecycle_status' => 'closed',
                'confirmed_at' => $logger->confirmed_at ?? now(),
                'closed_at' => now(),
                'action' => 'released',
            ]);

            return back()->with('success', 'Alarm berhasil ditutup.');
        }

        return back()->with('success', 'Status alarm tidak berubah.');
    }

    private function filteredLogs(Request $request, ?Resor $resor): Builder
    {
        return Logger::query()
            ->when($resor, fn ($q) => $q->where('resor_id', $resor->id))
            ->whereIn('status', ['warning', 'alarm'])
            ->when($request->filled('gardu_id'), fn ($q) => $q->where('gardu_id', $request->gardu_id))
            ->when($request->filled('status'), fn ($q) => $q->where('lifecycle_status', $request->status))
            ->when($request->filled('alarm_type'), fn ($q) => $q->where('alarm_type', $request->alarm_type))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('occurred_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('occurred_at', '<=', $request->to));
    }
}
