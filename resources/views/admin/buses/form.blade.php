@extends('layouts.app')

@section('title', ($bus->exists ? 'Ubah Armada' : 'Tambah Armada').' · Admin')

@section('content')
<section class="container page">
    <h1>{{ $bus->exists ? 'Ubah armada '.$bus->plate_number : 'Tambah armada' }}</h1>
    @include('admin._nav')

    <form method="POST" action="{{ $bus->exists ? route('admin.buses.update', $bus) : route('admin.buses.store') }}" class="card">
        @csrf
        @if ($bus->exists) @method('PUT') @endif

        <div class="form-grid">
            <label class="field">
                Operator
                <select name="operator_id" required>
                    <option value="">Pilih operator</option>
                    @foreach ($operators as $operator)
                        <option value="{{ $operator->id }}" @selected(old('operator_id', $bus->operator_id) == $operator->id)>{{ $operator->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                Layout kursi
                <select name="bus_layout_id" required>
                    <option value="">Pilih layout</option>
                    @foreach ($layouts as $layout)
                        <option value="{{ $layout->id }}" @selected(old('bus_layout_id', $bus->bus_layout_id) == $layout->id)>{{ $layout->name }} ({{ $layout->total_seats }} kursi)</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                Nomor polisi
                <input type="text" name="plate_number" value="{{ old('plate_number', $bus->plate_number) }}" maxlength="20" required>
            </label>
            <label class="field">
                Merek (opsional)
                <input type="text" name="manufacturer" value="{{ old('manufacturer', $bus->manufacturer) }}" maxlength="80">
            </label>
            <label class="field">
                Model (opsional)
                <input type="text" name="vehicle_model" value="{{ old('vehicle_model', $bus->vehicle_model) }}" maxlength="120">
            </label>
            <label class="field">
                Tahun (opsional)
                <input type="number" name="model_year" value="{{ old('model_year', $bus->model_year) }}" min="1980" max="{{ now()->year + 1 }}">
            </label>
            <label class="field">
                Tipe kursi
                <select name="bus_type" required>
                    @foreach (\App\Models\Bus::TYPES as $value => $label)
                        <option value="{{ $value }}" @selected(old('bus_type', $bus->bus_type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                Moda
                <select name="service_mode" required>
                    @foreach (\App\Models\Bus::MODES as $value => $label)
                        <option value="{{ $value }}" @selected(old('service_mode', $bus->service_mode) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <fieldset class="admin-fieldset">
            <legend>Fasilitas</legend>
            @foreach (\App\Models\Bus::AMENITIES as $value => $label)
                <label class="check">
                    <input type="checkbox" name="amenities[]" value="{{ $value }}" @checked(in_array($value, old('amenities', $bus->amenities ?? []), true))> {{ $label }}
                </label>
            @endforeach
        </fieldset>

        <label class="check">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $bus->is_active))> Aktif
        </label>

        @if ($hasTrips)
            <p class="muted small">Armada ini masih punya jadwal mendatang, jadi operator dan layout kursinya tidak bisa diubah dulu.</p>
        @endif

        <div class="ticket-actions">
            <button class="btn" type="submit">Simpan armada</button>
            <a class="btn btn-outline" href="{{ route('admin.buses.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection
