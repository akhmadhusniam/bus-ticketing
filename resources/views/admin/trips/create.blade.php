@extends('layouts.app')

@section('title', 'Tambah Jadwal · Admin')

@section('content')
<section class="container page">
    <h1>Tambah jadwal</h1>
    @include('admin._nav')

    <form method="POST" action="{{ route('admin.trips.store') }}" class="card">
        @csrf
        <div class="form-grid">
            <label class="field">
                Rute
                <select name="route_id" required>
                    <option value="">Pilih rute</option>
                    @foreach ($routes as $route)
                        <option value="{{ $route->id }}" @selected(old('route_id') == $route->id)>
                            {{ $route->origin?->name }} → {{ $route->destination?->name }} · {{ $route->operator?->name }} · {{ intdiv($route->duration_minutes, 60) }}j {{ $route->duration_minutes % 60 }}m
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                Armada
                <select name="bus_id" required>
                    <option value="">Pilih armada</option>
                    @foreach ($buses as $bus)
                        <option value="{{ $bus->id }}" @selected(old('bus_id') == $bus->id)>
                            {{ $bus->plate_number }} · {{ $bus->vehicleLabel() }} · {{ $bus->layout?->total_seats }} kursi · {{ $bus->operator?->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                Berangkat (waktu kota asal)
                <input type="datetime-local" name="departure_at" value="{{ old('departure_at') }}" required>
            </label>
            <label class="field">
                Harga per kursi (Rp)
                <input type="number" name="base_price" value="{{ old('base_price') }}" min="1000" step="500" required>
            </label>
        </div>
        <p class="muted small">Jam tiba dihitung dari durasi rute. Kursi dibuat otomatis sesuai denah armada.</p>
        <button class="btn" type="submit">Simpan jadwal</button>
    </form>
</section>
@endsection
