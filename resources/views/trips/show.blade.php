@extends('layouts.app')

@php
    $originTimezone = $trip->route->origin?->timezone ?: env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta');
    $destinationTimezone = $trip->route->destination?->timezone ?: $originTimezone;
    $depart = $trip->departure_at->copy()->setTimezone($originTimezone);
    $arrive = $trip->arrival_at->copy()->setTimezone($destinationTimezone);
    $mode = $trip->bus->service_mode === 'shuttle' ? 'shuttle' : 'bus';
    $seatPercent = $capacity > 0 ? (int) round($availableSeats / $capacity * 100) : 0;
@endphp

@section('title', 'Detail '.$trip->route->origin->name.' - '.$trip->route->destination->name)
@section('meta_description', 'Detail perjalanan '.$trip->bus->operator->name.' dari '.$trip->route->origin->name.' ke '.$trip->route->destination->name.': jadwal, harga, fasilitas, dan titik naik turun.')
@section('canonical', route('trip.detail', ['trip' => $trip->id]))

@section('content')
<section class="container page">
    @if (session('error'))
        <div class="alert" role="alert">{{ session('error') }}</div>
    @endif

    <p><a href="{{ $backUrl }}">&larr; Kembali ke hasil pencarian</a></p>

    <div class="detail-header">
        <div>
            <h1>
                {{ $trip->bus->operator->name }}
                <span class="badge badge-{{ $mode }}">{{ $mode === 'shuttle' ? 'Shuttle' : 'Bus' }}</span>
            </h1>
            <p class="muted">{{ $trip->route->origin->name }} &rarr; {{ $trip->route->destination->name }}</p>
        </div>
        <div class="detail-price">
            <div class="price">Rp {{ number_format($trip->base_price, 0, ',', '.') }}</div>
            <div class="muted small">per kursi</div>
        </div>
    </div>

    <section class="journey mode-{{ $mode }}" aria-label="Ringkasan perjalanan">
        <div class="journey-route">
            <div class="journey-end">
                <span class="journey-label">Berangkat</span>
                <strong class="journey-time">{{ $depart->format('H:i') }}</strong>
                <span class="journey-city">{{ $trip->route->origin->name }}</span>
                <span class="journey-date">{{ $depart->translatedFormat('D, d M Y') }} &middot; {{ $originTimezone }}</span>
            </div>
            <div class="journey-line" aria-hidden="true">
                <span>{{ intdiv($duration, 60) }} jam {{ $duration % 60 }} menit{{ $distance ? ' · '.$distance.' km' : '' }}</span>
            </div>
            <div class="journey-end journey-end-to">
                <span class="journey-label">Tiba</span>
                <strong class="journey-time">{{ $arrive->format('H:i') }}</strong>
                <span class="journey-city">{{ $trip->route->destination->name }}</span>
                <span class="journey-date">{{ $arrive->translatedFormat('D, d M Y') }} &middot; {{ $destinationTimezone }}</span>
            </div>
        </div>
        <dl class="journey-facts">
            <div><dt>Durasi</dt><dd>{{ intdiv($duration, 60) }} jam {{ $duration % 60 }} menit</dd></div>
            <div><dt>Armada</dt><dd>{{ $vehicleLabel }}</dd></div>
            <div>
                <dt>Kapasitas kursi</dt>
                <dd>{{ $capacity }} kursi &middot; tersedia {{ $availableSeats }}</dd>
                <span class="seat-progress" role="img" aria-label="Sisa {{ $availableSeats }} dari {{ $capacity }} kursi"><span style="width: {{ $seatPercent }}%"></span></span>
            </div>
        </dl>
    </section>

    <div class="results-layout detail-layout">
        <div>
            <div class="card">
                <h2>Titik naik dan turun</h2>
                <p class="muted small">Waktu di bawah sudah disesuaikan dengan timezone kota masing-masing.</p>

                <ol class="timeline">
                    @foreach ($stops as $stop)
                        @php($time = \App\Support\Schedule::timeAt($trip, $stop))
                        <li>
                            <div class="timeline-time">{{ $time->format('H:i') }}</div>
                            <div class="timeline-body">
                                <strong>{{ \App\Support\Schedule::stopName($stop) }}</strong>
                                <div class="muted small">
                                    {{ \App\Support\Schedule::cityName($stop) }}
                                    @if ($stop->address), {{ $stop->address }}@endif
                                </div>
                                <div class="badges">
                                    @if ($stop->is_boarding)<span class="badge">Bisa naik</span>@endif
                                    @if ($stop->is_dropping)<span class="badge">Bisa turun</span>@endif
                                    @if (! $stop->is_boarding && ! $stop->is_dropping)<span class="badge">Persinggahan</span>@endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        <aside>
            <div class="card">
                <h2>Informasi bus</h2>
                <dl class="info-list">
                    <dt>Operator</dt><dd>{{ $trip->bus->operator->name }}</dd>
                    <dt>Tipe bus</dt><dd>{{ ucfirst(str_replace('_', ' ', $trip->bus->bus_type)) }}</dd>
                    <dt>Layout</dt><dd>{{ $trip->bus->layout->name }}</dd>
                    <dt>Jarak</dt><dd>{{ $distance ? $distance.' km' : '-' }}</dd>
                </dl>

                <h3>Fasilitas</h3>
                <div class="badges">
                    @forelse ($amenities as $amenity)
                        <span class="badge">{{ ucfirst(str_replace('_', ' ', $amenity)) }}</span>
                    @empty
                        <span class="muted small">Belum ada data fasilitas.</span>
                    @endforelse
                </div>

                @if ($availableSeats > 0 && $trip->status === 'scheduled' && $trip->departure_at->isFuture())
                    <a class="btn btn-primary btn-block" href="{{ $bookingUrl }}">Lanjut pesan</a>
                    <p class="muted small">Pilih kursi, isi data penumpang, lalu bayar dalam 15 menit.</p>
                @else
                    <button class="btn btn-block" type="button" disabled>Kursi tidak tersedia</button>
                    <p class="muted small">Perjalanan ini sudah penuh atau tidak dapat dipesan.</p>
                @endif
            </div>

            <p><a href="{{ route('route.landing', ['origin' => $trip->route->origin->slug, 'destination' => $trip->route->destination->slug]) }}">Lihat semua perjalanan rute ini &rarr;</a></p>
        </aside>
    </div>
</section>
@endsection
