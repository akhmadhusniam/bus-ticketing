@extends('layouts.app')

@php
    $trip = $booking->trip;
    $displayTimezone = env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta');
    $originTimezone = $trip->route->origin?->timezone ?: $displayTimezone;
    $destinationTimezone = $trip->route->destination?->timezone ?: $originTimezone;

    $boardingRouteStop = $trip->route->stops->firstWhere('bus_stop_id', $booking->boarding_stop_id);
    $droppingRouteStop = $trip->route->stops->firstWhere('bus_stop_id', $booking->dropping_stop_id);

    $depart = $trip->departure_at->copy()->setTimezone($originTimezone);
    $arrive = $trip->arrival_at->copy()->setTimezone($destinationTimezone);
    $boardingTime = $boardingRouteStop
        ? \App\Support\Schedule::timeAt($trip, $boardingRouteStop)
        : $depart;
    $droppingTime = $droppingRouteStop
        ? \App\Support\Schedule::timeAt($trip, $droppingRouteStop)
        : $arrive;

    $statusLabel = \App\Models\Booking::STATUS_LABELS[$booking->status] ?? ucfirst($booking->status);
    $tripMinutes = max(0, (int) $boardingTime->diffInMinutes($droppingTime, false));
    $mode = $trip->bus->service_mode === 'shuttle' ? 'shuttle' : 'bus';
    $seatLabels = $booking->passengers->map(fn ($passenger) => $passenger->seat?->seat_label)->filter()->implode(', ');
@endphp

@section('title', 'E-tiket '.$booking->code)
@section('meta_description', 'Detail e-tiket bus dengan kode booking '.$booking->code.'.')

@section('content')
<section class="container page ticket-page">
    @if (session('status'))
        <div class="alert alert-success" role="status" data-toast-source="success">{{ session('status') }}</div>
    @endif

    @php
        $stepCurrent = $booking->status === 'paid' ? 5 : 4;
    @endphp

    <p><a href="{{ route('ticket.lookup') }}">&larr; Cek tiket lain</a></p>
    @if ($searchUrl ?? null)
        <p class="muted small"><a href="{{ $searchUrl }}">Lihat jadwal serupa</a></p>
    @endif

    <x-flow-stepper :current="$stepCurrent" :payment-done="$booking->status === 'paid'" />

    <div class="ticket-top">
        <div>
            <h1>E-tiket</h1>
            <p class="muted">Simpan atau cetak halaman ini. Petugas cukup memindai QR pada tiket di bawah.</p>
        </div>
        <div class="ticket-actions">
            <span class="status status-{{ $booking->status }}">{{ $statusLabel }}</span>
            <button class="btn btn-small" type="button" onclick="window.print()">
                <svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 9V3h10v6M7 17H4v-7h16v7h-3M7 14h10v7H7z" /></svg>
                Cetak
            </button>
        </div>
    </div>

    @if ($booking->status === 'pending')
        <div class="alert" role="status">
            Pembayaran belum diterima. Selesaikan sebelum
            {{ $booking->expires_at?->copy()->setTimezone($displayTimezone)->translatedFormat('d M Y H:i') }}.
            <a class="btn btn-primary btn-small" href="{{ route('payment.show', ['code' => $booking->code, 'email' => $booking->contact_email]) }}">Lanjutkan pembayaran</a>
        </div>
    @endif

    <article class="pass mode-{{ $mode }}" aria-label="Boarding pass {{ $booking->code }}">
        <div class="pass-main">
            <header class="pass-head">
                <span class="pass-brand">
                    <svg class="brand-mark" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><rect x="1" y="1" width="30" height="30" rx="7" /><path d="M8 11h16M8 16h10M8 21h6" /><circle cx="23" cy="21" r="3" /></svg>
                    Tiket<span>ku</span>
                </span>
                <span class="pass-kind">Boarding pass &middot; {{ $mode === 'shuttle' ? 'Shuttle' : 'Bus' }}</span>
            </header>

            <div class="pass-route">
                <div class="pass-end">
                    <span class="pass-label">Naik</span>
                    <strong class="pass-city">{{ $trip->route->origin->name }}</strong>
                    <span class="pass-time">{{ $boardingTime->format('H:i') }}</span>
                    <span class="pass-stop">{{ $booking->boardingStop->name }}</span>
                </div>
                <div class="pass-line" aria-hidden="true">
                    <span class="pass-duration">{{ intdiv($tripMinutes, 60) }}j {{ $tripMinutes % 60 }}m</span>
                </div>
                <div class="pass-end pass-end-to">
                    <span class="pass-label">Turun</span>
                    <strong class="pass-city">{{ $trip->route->destination->name }}</strong>
                    <span class="pass-time">{{ $droppingTime->format('H:i') }}</span>
                    <span class="pass-stop">{{ $booking->droppingStop->name }}</span>
                </div>
            </div>

            <dl class="pass-meta">
                <div><dt>Tanggal</dt><dd>{{ $depart->translatedFormat('D, d M Y') }}</dd></div>
                <div><dt>Operator</dt><dd>{{ $trip->bus->operator->name }}</dd></div>
                <div><dt>Armada</dt><dd>{{ $vehicleLabel }}</dd></div>
                <div><dt>Kursi</dt><dd class="pass-seats">{{ $seatLabels ?: '-' }}</dd></div>
            </dl>

            <div class="pass-passengers">
                <h2>Data penumpang</h2>
                <table class="table">
                    <thead>
                        <tr><th>Kursi</th><th>Nama</th><th>Umur</th><th>Jenis kelamin</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($booking->passengers as $passenger)
                            <tr>
                                <td><strong>{{ $passenger->seat->seat_label }}</strong></td>
                                <td>{{ $passenger->name }}</td>
                                <td>{{ $passenger->age ?? '-' }}</td>
                                <td>{{ ['male' => 'Laki-laki', 'female' => 'Perempuan'][$passenger->gender] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="muted small">{{ $trip->bus->layout->name }} &middot; {{ $trip->route->origin->name }} ke {{ $trip->route->destination->name }}</p>
            </div>
        </div>

        <aside class="pass-stub">
            <span class="pass-label">Kode booking</span>
            <button type="button" class="code-stamp" data-copy-code="{{ $booking->code }}" aria-label="Salin kode booking {{ $booking->code }}">
                <strong>{{ $booking->code }}</strong>
                <span class="stamp" aria-hidden="true">Disalin</span>
            </button>

            @if ($booking->status === 'paid')
                <div class="ticket-qr">
                    {!! \App\Support\QrCode::svg($booking->code, 4, 2) !!}
                </div>
                <small class="muted">Tunjukkan QR ini atau kode booking kepada petugas di titik naik.</small>
            @else
                <div class="pass-void">
                    <strong>{{ $statusLabel }}</strong>
                    <span>QR muncul setelah pembayaran lunas.</span>
                </div>
            @endif
        </aside>
    </article>

    <div class="card ticket-card">
        <div class="ticket-section">
            <h2>Pembayaran</h2>
            <dl class="info-list">
                <dt>Total</dt>
                <dd><strong>Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong> {{ $booking->currency }}</dd>
                <dt>Status</dt><dd>{{ $statusLabel }}</dd>
                @if ($payment)
                    <dt>Metode</dt><dd>{{ strtoupper($payment->method ?? $payment->provider) }}</dd>
                    <dt>Referensi</dt><dd>{{ $payment->provider_ref ?? '-' }}</dd>
                    <dt>Dibayar</dt><dd>{{ $payment->paid_at?->copy()->setTimezone($displayTimezone)->translatedFormat('d M Y H:i') ?? '-' }}</dd>
                @endif
            </dl>
        </div>
    </div>

    <p class="muted small">Tunjukkan kode booking ini kepada petugas di titik naik.</p>
</section>
@endsection
