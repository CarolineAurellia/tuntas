@extends('layouts.guest', ['title' => 'Peta laporan - Tuntas'])

@section('content')
    <div class="container py-4 py-lg-5 map-page">
        @include('partials.map-explorer', ['mode' => 'public'])
    </div>
@endsection
