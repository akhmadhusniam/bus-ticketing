@extends('layouts.app')

@section('title', ($route->exists ? 'Ubah Rute' : 'Tambah Rute').' · Admin')

@section('content')
<section class="container page">
    <h1>{{ $route->exists ? 'Ubah rute' : 'Tambah rute' }}</h1>
    @include('admin._nav')

    <form method="POST" action="{{ $route->exists ? route('admin.routes.update', $route) : route('admin.routes.store') }}">
        @csrf
        @if ($route->exists) @method('PUT') @endif

        <div class="card">
            <div class="form-grid">
                <label class="field">
                    Operator
                    <select name="operator_id" required>
                        <option value="">Pilih operator</option>
                        @foreach ($operators as $operator)
                            <option value="{{ $operator->id }}" @selected(old('operator_id', $route->operator_id) == $operator->id)>{{ $operator->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    Durasi (menit)
                    <input type="number" name="duration_minutes" value="{{ old('duration_minutes', $route->duration_minutes) }}" min="10" max="4320" required>
                </label>
                <label class="field">
                    Kota asal
                    <select name="origin_city_id" required>
                        <option value="">Pilih kota</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" @selected(old('origin_city_id', $route->origin_city_id) == $city->id)>{{ $city->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    Kota tujuan
                    <select name="destination_city_id" required>
                        <option value="">Pilih kota</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" @selected(old('destination_city_id', $route->destination_city_id) == $city->id)>{{ $city->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    Jarak (km, opsional)
                    <input type="number" name="distance_km" value="{{ old('distance_km', $route->distance_km) }}" min="1" max="10000">
                </label>
                <label class="check">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $route->is_active))> Aktif
                </label>
            </div>
            @if ($hasTrips)
                <p class="muted small">Rute ini sudah punya jadwal, jadi operator dan kotanya tidak bisa diubah lagi.</p>
            @endif
        </div>

        <div class="card">
            <h2>Titik naik &amp; turun</h2>
            <p class="muted small">Isi berurutan dari awal perjalanan. Titik pertama di kota asal pada menit 0, titik terakhir di kota tujuan. Baris kosong diabaikan.</p>
            <div class="admin-scroll">
                <table class="table">
                    <thead><tr><th>#</th><th>Terminal / agen</th><th>Menit sejak berangkat</th><th>Naik</th><th>Turun</th></tr></thead>
                    <tbody>
                        @for ($i = 0; $i < count($stops) + 3; $i++)
                            @php($stop = $stops[$i] ?? [])
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <select name="stops[{{ $i }}][bus_stop_id]" aria-label="Terminal titik {{ $i + 1 }}">
                                        <option value="">—</option>
                                        @foreach ($busStops as $cityName => $cityStops)
                                            <optgroup label="{{ $cityName }}">
                                                @foreach ($cityStops as $busStop)
                                                    <option value="{{ $busStop->id }}" @selected(($stop['bus_stop_id'] ?? null) == $busStop->id)>{{ $busStop->name }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" name="stops[{{ $i }}][offset_minutes]" value="{{ $stop['offset_minutes'] ?? '' }}" min="0" max="4320" aria-label="Menit sejak berangkat titik {{ $i + 1 }}"></td>
                                <td><input type="checkbox" name="stops[{{ $i }}][is_boarding]" value="1" @checked($stop === [] || ! empty($stop['is_boarding'])) aria-label="Bisa naik di titik {{ $i + 1 }}"></td>
                                <td><input type="checkbox" name="stops[{{ $i }}][is_dropping]" value="1" @checked($stop === [] || ! empty($stop['is_dropping'])) aria-label="Bisa turun di titik {{ $i + 1 }}"></td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
            <p class="muted small">Butuh lebih banyak baris? Simpan dulu, tiga baris kosong baru akan muncul.</p>
        </div>

        <div class="ticket-actions">
            <button class="btn" type="submit">Simpan rute</button>
            <a class="btn btn-outline" href="{{ route('admin.routes.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection
