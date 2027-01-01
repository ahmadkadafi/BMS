@extends('layouts.master')

@section('title', 'Dashboard Total')

@section('content')
<div class="row">

    {{-- MAP --}}
    <div class="col-md-12">
        <div id="map"></div>
    </div>

    {{-- BATTERY PERFORMANCE --}}
    <div class="col-md-12 mt-4">
        <h4 class="card-title">Battery Performance</h4>

        @include('partials.gardu_soh_cards')
    </div>

</div>
@endsection

{{-- ================== EXTRA CSS & JS ================== --}}
@section('adding')
@include('partials.gardu_map')
@endsection
