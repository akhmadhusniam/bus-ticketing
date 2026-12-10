@extends('layouts.app')

@section('title', 'Kota & Terminal · Admin')

@section('content')
<section class="container page">
    <h1>Kota &amp; terminal</h1>
    @include('admin._nav')

    <div class="card">
        <div class="card-heading">
            <p class="muted small">Kota populer tampil di beranda. Terminal dipakai sebagai titik naik/turun di rute.</p>
            <a class="btn btn-small" href="{{ route('admin.cities.create') }}">Tambah kota</a>
        </div>

        <div class="admin-scroll">
            <table class="table">
                <thead>
                    <tr><th>Kota</th><th>Negara</th><th>Zona waktu</th><th>Terminal</th><th>Populer</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($cities as $city)
                        <tr>
                            <td>{{ $city->name }}<br><span class="muted small">{{ $city->slug }}</span></td>
                            <td>{{ $city->country?->name }}</td>
                            <td>{{ $city->timezone }}</td>
                            <td>{{ $city->bus_stops_count }}</td>
                            <td>{{ $city->is_popular ? 'Ya' : '—' }}</td>
                            <td><a class="btn btn-small btn-outline" href="{{ route('admin.cities.edit', $city) }}">Ubah</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada kota.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $cities->links('pagination::simple-default') }}
    </div>
</section>
@endsection
