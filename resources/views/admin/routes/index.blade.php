@extends('layouts.app')

@section('title', 'Rute · Admin')

@section('content')
<section class="container page">
    <h1>Rute</h1>
    @include('admin._nav')

    <div class="card">
        <div class="card-heading">
            <p class="muted small">Rute nonaktif tidak muncul di pencarian dan tidak bisa dipakai untuk jadwal baru.</p>
            <a class="btn btn-small" href="{{ route('admin.routes.create') }}">Tambah rute</a>
        </div>

        <div class="admin-scroll">
            <table class="table">
                <thead>
                    <tr><th>Rute</th><th>Operator</th><th>Durasi</th><th>Titik</th><th>Jadwal mendatang</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($routes as $route)
                        <tr>
                            <td>{{ $route->origin?->name }} → {{ $route->destination?->name }}@if ($route->distance_km)<br><span class="muted small">{{ $route->distance_km }} km</span>@endif</td>
                            <td>{{ $route->operator?->name }}</td>
                            <td>{{ intdiv($route->duration_minutes, 60) }}j {{ $route->duration_minutes % 60 }}m</td>
                            <td>{{ $route->stops_count }}</td>
                            <td>{{ $route->upcoming_count }}</td>
                            <td>{{ $route->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td><a class="btn btn-small btn-outline" href="{{ route('admin.routes.edit', $route) }}">Ubah</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">Belum ada rute.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $routes->links('pagination::simple-default') }}
    </div>
</section>
@endsection
