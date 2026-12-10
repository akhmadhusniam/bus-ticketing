@extends('layouts.app')

@section('title', 'Admin')

@section('content')
<section class="container page">
    <h1>Panel Admin</h1>
    @include('admin._nav')

    <div class="admin-stats">
        @foreach ($stats as $label => $value)
            <div class="card">
                <p class="muted small">{{ $label }}</p>
                <p class="admin-stat">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-heading">
            <h2>Pemesanan terbaru</h2>
            <a class="btn btn-small btn-outline" href="{{ route('admin.bookings.index') }}">Semua pemesanan</a>
        </div>
        @include('admin._bookings-table')
    </div>
</section>
@endsection
