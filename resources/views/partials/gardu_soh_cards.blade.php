{{-- Kartu SOH per gardu: hasil eksperimen (berbasis IR) dan nilai sensor --}}
@php
    $sohColor = fn ($soh) => is_null($soh) ? 'secondary' : ($soh >= 80 ? 'success' : ($soh >= 70 ? 'warning' : 'danger'));
    $sohText = fn ($soh) => is_null($soh) ? '-' : number_format($soh, 1).'%';
@endphp
<div class="row mt-2">
    @foreach ($gardu as $g)
        <div class="col-12 col-sm-6 col-lg-4 col-xl-3 mb-3">
            <div class="card h-100 mb-0">
                <div class="card-body p-3">
                    <h6 class="fw-bold mb-2">GT {{ $g->nama }}</h6>

                    <div class="d-flex justify-content-between align-items-center">
                        <span>SOH Eksperimen (IR)</span>
                        <h4 class="text-{{ $sohColor($g->avg_soh_ir) }} fw-bold mb-0">{{ $sohText($g->avg_soh_ir) }}</h4>
                    </div>
                    <div class="progress progress-sm mb-3">
                        <div class="progress-bar bg-{{ $sohColor($g->avg_soh_ir) }}" style="width: {{ $g->avg_soh_ir ?? 0 }}%" role="progressbar"></div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center text-muted">
                        <small>SOH Sensor <span class="badge bg-secondary">belum tervalidasi</span></small>
                        <span class="fw-bold">{{ $sohText($g->avg_soh) }}</span>
                    </div>
                    <div class="progress" style="height: 3px;">
                        <div class="progress-bar bg-secondary" style="width: {{ $g->avg_soh ?? 0 }}%" role="progressbar"></div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@include('partials.soh_ir_note')
<small class="text-muted d-block">Kedua nilai adalah rata-rata dari pembacaan terbaru tiap sel.</small>
