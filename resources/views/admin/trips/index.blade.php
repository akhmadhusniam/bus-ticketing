@extends('layouts.app')

@section('title', 'Jadwal · Admin')

@section('content')
<section class="container page">
    <h1>Jadwal</h1>
    @include('admin._nav')

    <div class="card">
        <div class="card-heading">
            <div class="chips">
                <a class="chip" href="{{ route('admin.trips.index') }}" @unless ($past) aria-current="page" @endunless>Mendatang</a>
                <a class="chip" href="{{ route('admin.trips.index', ['lalu' => 1]) }}" @if ($past) aria-current="page" @endif>Sudah lewat</a>
            </div>
            <a class="btn btn-small" href="{{ route('admin.trips.create') }}">Tambah jadwal</a>
        </div>

        <div class="admin-scroll">
            <table class="table">
                <thead>
                    <tr><th>#</th><th>Rute</th><th>Berangkat</th><th>Armada</th><th>Harga</th><th>Terisi</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($trips as $trip)
                        <tr>
                            <td>{{ $trip->id }}</td>
                            <td>{{ $trip->route->origin?->name }} → {{ $trip->route->destination?->name }}<br><span class="muted small">{{ $trip->route->operator?->name }}</span></td>
                            <td>{{ $trip->localDeparture()->translatedFormat('D, d M Y H:i') }}</td>
                            <td>{{ $trip->bus->vehicleLabel() }}<br><span class="muted small">{{ $trip->bus->plate_number }}</span></td>
                            <td>Rp{{ number_format($trip->base_price, 0, ',', '.') }}</td>
                            <td>{{ $trip->taken_count }}/{{ $trip->seats_count }}</td>
                            <td>{{ ['scheduled' => 'Terjadwal', 'departed' => 'Berangkat', 'cancelled' => 'Dibatalkan', 'completed' => 'Selesai'][$trip->status] ?? $trip->status }}</td>
                            <td>
                                @if ($trip->status === 'scheduled' && ! $past)
                                    <form method="POST" action="{{ route('admin.trips.cancel', $trip) }}" onsubmit="return confirm('Batalkan jadwal #{{ $trip->id }}?')">
                                        @csrf
                                        <button class="btn btn-small btn-outline" type="submit">Batalkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="muted">Belum ada jadwal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $trips->links('pagination::simple-default') }}
    </div>
</section>
@endsection
