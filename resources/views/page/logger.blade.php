@extends('layouts.master')

@section('title', 'Logger - '.($resor?->nama ?? 'Semua Data'))

@section('content')
<style>
    .table-filter-card {
        border: 0;
        border-radius: 16px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
    }
    .table-data-card {
        border: 0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 26px rgba(0, 0, 0, 0.08);
    }
    .table thead th {
        white-space: nowrap;
        font-size: 12px;
    }
    .table tbody td {
        font-size: 12px;
        white-space: nowrap;
    }
    .logger-table .btn-sm {
        font-size: 11px;
        padding: 3px 7px;
    }
    .logger-table .logger-message {
        min-width: 220px;
        max-width: 360px;
        white-space: normal;
    }
</style>

<div class="page-inner">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card table-filter-card mb-4">
        <div class="card-body">
            <form method="GET">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Lokasi Gardu</label>
                        <select name="gardu_id" class="form-select">
                            <option value="">-- Semua Gardu --</option>
                            @foreach ($garduOptions as $gardu)
                                <option value="{{ $gardu->id }}" {{ (string) request('gardu_id') === (string) $gardu->id ? 'selected' : '' }}>
                                    {{ $gardu->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-2">
                        <label class="form-label fw-bold">Status</label>
                        <select name="status" class="form-select">
                            <option value="">-- Semua Status --</option>
                            <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                            <option value="confirm" {{ request('status') === 'confirm' ? 'selected' : '' }}>Confirm</option>
                            <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-2">
                        <label class="form-label fw-bold">Alarm Type</label>
                        <select name="alarm_type" class="form-select">
                            <option value="">-- Semua Type --</option>
                            <option value="warning" {{ request('alarm_type') === 'warning' ? 'selected' : '' }}>Warning</option>
                            <option value="alarm" {{ request('alarm_type') === 'alarm' ? 'selected' : '' }}>Alarm</option>
                            <option value="sensor_fault" {{ request('alarm_type') === 'sensor_fault' ? 'selected' : '' }}>Sensor Fault</option>
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-2">
                        <label class="form-label fw-bold">Dari Tanggal</label>
                        <input type="date" name="from" value="{{ request('from') }}" class="form-control">
                    </div>

                    <div class="col-md-6 col-lg-2">
                        <label class="form-label fw-bold">Sampai Tanggal</label>
                        <input type="date" name="to" value="{{ request('to') }}" class="form-control">
                    </div>

                    <div class="col-md-6 col-lg-1">
                        <button class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card table-data-card mb-4">
        <div class="card-header fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-bell text-danger mr-1"></i> Logger Warning & Alarm</span>
            <div class="d-flex align-items-center gap-3">
                <small class="text-muted">{{ $logs->total() }} data</small>
                <form method="POST" action="{{ $resor ? route('logger.close-recovered.resor', ['resor' => $resor->id]) : route('logger.close-recovered.all') }}"
                    onsubmit="return confirm('Tutup {{ $recoveredCount }} alarm yang sudah pulih sesuai filter saat ini?')">
                    @csrf
                    @method('PATCH')
                    @foreach (['gardu_id', 'status', 'alarm_type', 'from', 'to'] as $filter)
                        @if (request()->filled($filter))
                            <input type="hidden" name="{{ $filter }}" value="{{ request($filter) }}">
                        @endif
                    @endforeach
                    <button type="submit" class="btn btn-sm btn-success" @disabled($recoveredCount === 0)>
                        <i class="fas fa-check-double"></i> Tutup Semua yang Pulih ({{ $recoveredCount }})
                    </button>
                </form>
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm text-center align-middle logger-table">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Status</th>
                            <th>Device Type</th>
                            <th>Gardu</th>
                            <th>Device Name</th>
                            <th>Duration</th>
                            <th>Alarm Type</th>
                            <th>Message</th>
                            <th>Estimasi</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            @php
                                $lifecycleStatus = $log->lifecycle_status ?? match ($log->action) {
                                    'handled' => 'confirm',
                                    'released' => 'closed',
                                    default => 'open',
                                };
                                $alarmType = $log->alarm_type ?? $log->status;
                                $statusBadge = match ($lifecycleStatus) {
                                    'closed' => 'bg-success',
                                    'confirm' => 'bg-info text-dark',
                                    default => 'bg-secondary',
                                };
                                $alarmBadge = match ($alarmType) {
                                    'alarm' => 'bg-danger',
                                    'sensor_fault' => 'bg-dark',
                                    default => 'bg-warning text-dark',
                                };
                            @endphp
                            <tr>
                                <td class="text-center">{{ $logs->firstItem() + $loop->index }}</td>
                                <td class="text-nowrap">{{ $log->occurred_at?->format('d/m/Y') }}</td>
                                <td class="text-nowrap">{{ $log->occurred_at?->format('H:i:s') }}</td>
                                <td class="text-nowrap">
                                    <span class="badge {{ $statusBadge }}">{{ strtoupper($lifecycleStatus) }}</span>
                                    @if ($log->alarm_code)
                                        <br>
                                        @if ($log->isOngoing())
                                            <span class="badge bg-danger mt-1">AKTIF</span>
                                        @else
                                            <span class="badge bg-success mt-1" title="Pulih {{ $log->cleared_at->format('d/m/Y H:i:s') }}">PULIH</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-center">{{ ucfirst($log->device_type) }}</td>
                                <td class="text-center">
                                    {{ $log->gardu?->nama ?? '-' }}
                                </td>
                                <td class="text-center">
                                    @if ($log->device_type === 'battery')
                                        {{ $log->battery?->serial_no ?? $log->batt_id ?? '-' }}
                                    @elseif ($log->device_type === 'charger')
                                        {{ $log->charger?->merk ?? $log->charger?->serial_no ?? $log->charger_id ?? '-' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    {{ $log->duration_text ?? '-' }}
                                    @if ($log->isOngoing())
                                        <br><small class="text-muted">berlangsung</small>
                                    @endif
                                    @if ($log->response_text)
                                        <br><small class="text-muted" title="Waktu sampai dikonfirmasi">respons {{ $log->response_text }}</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $alarmBadge }}">
                                        {{ $alarmType === 'sensor_fault' ? 'SENSOR FAULT' : strtoupper($alarmType) }}
                                    </span>
                                </td>
                                <td class="logger-message">
                                    {{ $log->message }}
                                    @if (! is_null($log->peak_value))
                                        <br><small class="text-muted">Puncak {{ rtrim(rtrim(number_format($log->peak_value, 3, '.', ''), '0'), '.') }}@if ($log->escalated_at && $log->escalated_at->ne($log->occurred_at)), naik ke alarm {{ $log->escalated_at->format('d/m/Y H:i') }}@endif</small>
                                    @endif
                                </td>
                                <td class="text-center small">
                                    @if ($etas[$log->id] ?? null)
                                        @include('partials.eta', ['eta' => $etas[$log->id], 'target' => 'Alarm'])
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($lifecycleStatus === 'open')
                                        <div class="d-flex justify-content-center gap-1">
                                            <form action="{{ route('logger.submit', ['resor' => $resor?->id ?? $log->resor_id, 'logger' => $log->id]) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="action" value="confirm">
                                                <button type="submit" class="btn btn-sm btn-info text-dark" title="Confirm">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('logger.submit', ['resor' => $resor?->id ?? $log->resor_id, 'logger' => $log->id]) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="action" value="close">
                                                <button type="submit" class="btn btn-sm btn-success" title="Close">
                                                    <i class="fas fa-lock"></i>
                                                </button>
                                            </form>
                                        </div>
                                    @elseif ($lifecycleStatus === 'confirm')
                                        <form action="{{ route('logger.submit', ['resor' => $resor?->id ?? $log->resor_id, 'logger' => $log->id]) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="close">
                                            <button type="submit" class="btn btn-sm btn-success" title="Close">
                                                <i class="fas fa-lock"></i>
                                            </button>
                                        </form>
                                    @else
                                        <span class="badge bg-success" title="Closed">
                                            <i class="fas fa-check-circle"></i>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center text-muted py-4">
                                    Tidak ada data warning/alarm berdasarkan battery setting.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
