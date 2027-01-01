@extends('layouts.master')

@section('title', 'Dashboard Resor - '.$resor->nama)

@section('content')
<div class="row">

    <div class="col-md-12">
        <div id="map"></div>
    </div>

    <div class="col-md-12 mt-4">
        <h4 class="card-title">Battery Performance - {{ $resor->nama }}</h4>

        @include('partials.gardu_soh_cards')
    </div>

</div>
@endsection

@section('adding')
@include('partials.gardu_map')
@endsection
