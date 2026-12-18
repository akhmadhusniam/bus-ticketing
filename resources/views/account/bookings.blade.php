@extends('layouts.app')

@section('title', 'Tiket Saya')
@section('meta_description', 'Riwayat pemesanan tiket bus di akun Anda.')

@section('content')
<section class="container page">
    <h1>Tiket Saya</h1>
    <p class="muted">Halo, {{ auth()->user()->name }}. Berikut pesanan yang dibuat dari akun ini. <a href="{{ route('account.profile') }}">Ubah profil &amp; kata sandi</a></p>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($bookings->isEmpty())
        <div class="card">
            <p>Belum ada pesanan. Tiket yang dipesan saat Anda masuk akan muncul di sini.</p>
            <a class="btn btn-small" href="{{ route('home') }}#cari">Cari tiket</a>
        </div>
    @else
        <ul class="account-list">
            @foreach ($bookings as $booking)
                @php
                    $trip = $booking->trip;
                    $tz = $trip->route->origin?->timezone ?: env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta');
                @endphp
                <li class="card account-item">
                    <div>
                        <h2>{{ $trip->route->origin?->name }} → {{ $trip->route->destination?->name }}</h2>
                        <p class="muted small">
                            {{ $trip->departure_at->copy()->setTimezone($tz)->translatedFormat('D, d M Y · H:i') }}
                            · {{ $trip->bus->operator?->name }}
                            · {{ $booking->passengers->count() }} penumpang
                        </p>
                        <p class="small">Kode <strong>{{ $booking->code }}</strong> · Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <span class="status status-{{ $booking->status }}">{{ \App\Models\Booking::STATUS_LABELS[$booking->status] ?? ucfirst($booking->status) }}</span>
                        @if ($booking->status === 'pending')
                            <a class="btn btn-small" href="{{ route('payment.show', $booking->code) }}">Bayar</a>
                        @else
                            <a class="btn btn-small" href="{{ route('ticket.show', $booking->code) }}">Lihat e-tiket</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        {{ $bookings->links('pagination::simple-default') }}
    @endif
</section>
@endsection
