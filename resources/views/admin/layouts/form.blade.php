@extends('layouts.app')

@section('title', ($layout->exists ? 'Ubah Denah' : 'Tambah Denah').' · Admin')

@section('content')
<section class="container page">
    <h1>{{ $layout->exists ? 'Ubah denah '.$layout->name : 'Tambah denah kursi' }}</h1>
    @include('admin._nav')

    <form method="POST" action="{{ $layout->exists ? route('admin.layouts.update', $layout) : route('admin.layouts.store') }}" class="card">
        @csrf
        @if ($layout->exists) @method('PUT') @endif

        <label class="field">
            Nama denah
            <input type="text" name="name" value="{{ old('name', $layout->name) }}" maxlength="255" required placeholder="contoh: 2-2 Executive 40 kursi">
        </label>

        <fieldset class="admin-fieldset">
            <legend>Susunan kursi</legend>
            @if ($layout->exists)
                <label class="check">
                    <input type="checkbox" name="rebuild" value="1" @checked(old('rebuild')) @disabled($inUse)>
                    Susun ulang denah dari grid di bawah (kursi lama diganti)
                </label>
                @if ($inUse)
                    <p class="muted small">Armada yang memakai denah ini masih punya jadwal mendatang, jadi susunan kursi dikunci. Nama tetap bisa diubah.</p>
                @endif
            @endif

            <div class="form-grid">
                <label class="field">
                    Jumlah baris
                    <input type="number" name="rows" value="{{ old('rows', $grid['rows']) }}" min="1" max="20" required>
                </label>
                <label class="field">
                    Kursi per baris
                    <input type="number" name="cols" value="{{ old('cols', $grid['cols']) }}" min="2" max="5" required>
                </label>
                <label class="field">
                    Lorong setelah kolom ke- (0 = tanpa lorong)
                    <input type="number" name="aisle_after" value="{{ old('aisle_after', $grid['aisle_after']) }}" min="0" max="4" required>
                </label>
                <label class="field">
                    Jumlah dek
                    <select name="decks">
                        <option value="1" @selected(old('decks', $layout->decks) == 1)>1 dek</option>
                        <option value="2" @selected(old('decks', $layout->decks) == 2)>2 dek (label L… dan U…)</option>
                    </select>
                </label>
                <label class="field">
                    Tipe kursi
                    <select name="seat_type">
                        @foreach ($seatTypes as $value => $label)
                            <option value="{{ $value }}" @selected(old('seat_type', $grid['seat_type']) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    Kursi dikosongkan (opsional)
                    <input type="text" name="skip" value="{{ old('skip') }}" maxlength="500" placeholder="contoh: 10C, 10D">
                </label>
            </div>
            <p class="muted small">Label kursi: nomor baris + huruf kolom (1A, 1B, …). Pintu dan sopir ditaruh di depan; toilet otomatis muncul bila armada punya fasilitas toilet.</p>
        </fieldset>

        <div class="ticket-actions">
            <button class="btn" type="submit">Simpan denah</button>
            <a class="btn btn-outline" href="{{ route('admin.layouts.index') }}">Kembali</a>
        </div>
    </form>

    @if ($preview)
        <div class="card">
            <h2>Pratinjau · {{ $layout->total_seats }} kursi</h2>
            <div class="bus-map" style="--seat-tracks: {{ $preview->gridTracks() }}; --seat-rows: {{ $preview->gridRows() }}">
                @foreach ($preview->decks() as $deck)
                    <section class="seat-deck">
                        @if ($loop->count > 1)<h3 class="seat-deck-label">{{ $deck['label'] }}</h3>@endif
                        <div class="coach">
                            <div class="coach-nose" aria-hidden="true">Depan bus</div>
                            <div class="coach-grid">
                                @if ($preview->aisleAfter() > 0)
                                    <span class="coach-aisle" style="grid-column: {{ $preview->aisleAfter() + 1 }}" aria-hidden="true"></span>
                                @endif
                                @foreach ($deck['rows'] as $row)
                                    @foreach ($row['items'] as $item)
                                        @php $place = 'grid-row: '.$item['grid_row'].'; grid-column: '.$item['grid_col']; @endphp
                                        @if ($item['kind'] === 'seat')
                                            <span class="seat seat-available seat-{{ $item['type'] }}" style="{{ $place }}">
                                                <span class="seat-label">{{ $item['label'] }}</span>
                                            </span>
                                        @else
                                            <span class="fixture fixture-{{ $item['kind'] }}" style="{{ $place }}">
                                                <i aria-hidden="true"></i>{{ ['driver' => 'Sopir', 'door' => 'Pintu', 'stairs' => 'Tangga'][$item['kind']] ?? ucfirst($item['kind']) }}
                                            </span>
                                        @endif
                                    @endforeach
                                @endforeach
                            </div>
                            <div class="coach-tail" aria-hidden="true">Belakang</div>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    @endif
</section>
@endsection
