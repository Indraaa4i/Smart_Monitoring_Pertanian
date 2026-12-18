@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
<x-welcome :name="\Illuminate\Support\Str::headline(auth()->user()->username)" :date="now()->locale('id')->translatedFormat('l, j F Y')" :status="$status" />

@if (session('success'))
    <div class="notice notice--success" role="status"><p>{{ session('success') }}</p></div>
@endif
@if (session('error'))
    <div class="notice notice--error" role="alert"><p>{{ session('error') }}</p></div>
@endif

@if ($phase)
    <x-phase :phase="$phase" />
@endif

<section class="metrics">
    @foreach ($cards as $card)
        <x-metric-card :card="$card" />
    @endforeach

    <x-weather-card :weather="$weather" />
</section>

<section class="bottom">
    <x-actions :items="$actions" />
    <x-history :columns="$history['columns']" :rows="$history['rows']" :last="$history['last']" />
</section>
@endsection