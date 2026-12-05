@extends('layouts.warga', ['title' => 'Peta - Tuntas'])

@section('content')
    <div class="app-content map-page">
        @include('partials.map-explorer', ['mode' => 'warga'])
    </div>
@endsection
