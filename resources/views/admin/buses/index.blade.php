@extends('layouts.app')

@section('title', 'Armada · Admin')

@section('content')
<section class="container page">
    <h1>Armada</h1>
    @include('admin._nav')

    <div class="card">
        <div class="card-heading">
            <p class="muted small">Armada nonaktif tidak muncul di pencarian dan tidak bisa dipakai untuk jadwal baru.</p>
            <a class="btn btn-small" href="{{ route('admin.buses.create') }}">Tambah armada</a>
        </div>

        <div class="admin-scroll">
            <table class="table">
                <thead>
                    <tr><th>Nomor polisi</th><th>Kendaraan</th><th>Operator</th><th>Layout</th><th>Jadwal mendatang</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($buses as $bus)
                        <tr>
                            <td>{{ $bus->plate_number ?? '—' }}</td>
                            <td>{{ $bus->vehicleLabel() }}<br><span class="muted small">{{ \App\Models\Bus::MODES[$bus->service_mode] ?? $bus->service_mode }} · {{ \App\Models\Bus::TYPES[$bus->bus_type] ?? $bus->bus_type }}</span></td>
                            <td>{{ $bus->operator?->name }}</td>
                            <td>{{ $bus->layout?->name }}</td>
                            <td>{{ $bus->upcoming_count }}</td>
                            <td>{{ $bus->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td><a class="btn btn-small btn-outline" href="{{ route('admin.buses.edit', $bus) }}">Ubah</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">Belum ada armada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $buses->links('pagination::simple-default') }}
    </div>
</section>
@endsection
