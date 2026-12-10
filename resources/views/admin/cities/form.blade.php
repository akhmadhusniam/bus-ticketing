@extends('layouts.app')

@section('title', ($city->exists ? 'Ubah Kota' : 'Tambah Kota').' · Admin')

@section('content')
<section class="container page">
    <h1>{{ $city->exists ? 'Ubah kota '.$city->name : 'Tambah kota' }}</h1>
    @include('admin._nav')

    <form method="POST" action="{{ $city->exists ? route('admin.cities.update', $city) : route('admin.cities.store') }}">
        @csrf
        @if ($city->exists) @method('PUT') @endif

        <div class="card">
            <div class="form-grid">
                <label class="field">
                    Nama kota
                    <input type="text" name="name" value="{{ old('name', $city->name) }}" maxlength="120" required>
                </label>
                <label class="field">
                    Negara
                    <select name="country_id" required>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}" @selected(old('country_id', $city->country_id) == $country->id)>{{ $country->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    Zona waktu
                    <select name="timezone" required>
                        @foreach ($timezones as $timezone)
                            <option value="{{ $timezone }}" @selected(old('timezone', $city->timezone) === $timezone)>{{ $timezone }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="check">
                    <input type="checkbox" name="is_popular" value="1" @checked(old('is_popular', $city->is_popular))> Tampilkan sebagai kota populer
                </label>
            </div>
            <p class="muted small">
                @if ($city->exists)
                    Alamat halaman rute memakai <code>{{ $city->slug }}</code> dan tidak ikut berubah saat nama diganti.
                @else
                    Alamat halaman rute dibuat otomatis dari nama kota.
                @endif
            </p>
        </div>

        <div class="card">
            <h2>Terminal / agen</h2>
            <p class="muted small">Terminal yang sudah ada bisa diganti nama dan alamatnya, tapi tidak bisa dihapus karena dirujuk rute dan tiket. Baris kosong diabaikan.</p>
            <div class="admin-scroll">
                <table class="table">
                    <thead><tr><th>Nama</th><th>Alamat (opsional)</th></tr></thead>
                    <tbody>
                        @for ($i = 0; $i < count($stops) + 3; $i++)
                            @php($stop = $stops[$i] ?? [])
                            <tr>
                                <td>
                                    @if (! empty($stop['id']))
                                        <input type="hidden" name="stops[{{ $i }}][id]" value="{{ $stop['id'] }}">
                                    @endif
                                    <input type="text" name="stops[{{ $i }}][name]" value="{{ $stop['name'] ?? '' }}" maxlength="255" aria-label="Nama terminal {{ $i + 1 }}">
                                </td>
                                <td><input type="text" name="stops[{{ $i }}][address]" value="{{ $stop['address'] ?? '' }}" maxlength="255" aria-label="Alamat terminal {{ $i + 1 }}"></td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ticket-actions">
            <button class="btn" type="submit">Simpan kota</button>
            <a class="btn btn-outline" href="{{ route('admin.cities.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection
