@extends('layouts.app')

@section('title', 'Pemesanan '.$booking->code.' · Admin')

@section('content')
@php($trip = $booking->trip)
<section class="container page">
    <h1>Pemesanan {{ $booking->code }}</h1>
    @include('admin._nav')

    <div class="card">
        <div class="card-heading">
            <h2>{{ $trip->route->origin?->name }} → {{ $trip->route->destination?->name }}</h2>
            <span class="status status-{{ $booking->status }}">{{ \App\Models\Booking::STATUS_LABELS[$booking->status] ?? $booking->status }}</span>
        </div>
        <dl class="info-list">
            <dt>Berangkat</dt><dd>{{ $trip->localDeparture()->translatedFormat('l, d M Y · H:i') }} (jadwal #{{ $trip->id }})</dd>
            <dt>Operator</dt><dd>{{ $trip->bus->operator?->name }} · {{ $trip->bus->plate_number }}</dd>
            <dt>Naik / turun</dt><dd>{{ $booking->boardingStop?->name }} → {{ $booking->droppingStop?->name }}</dd>
            <dt>Pemesan</dt><dd>{{ $booking->contact_name }} · {{ $booking->contact_email }} · {{ $booking->contact_phone }}</dd>
            <dt>Akun</dt><dd>{{ $booking->user?->email ?? 'Tamu' }}</dd>
            <dt>Total</dt><dd>Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</dd>
            @if ($booking->refund_amount !== null)
                <dt>Refund</dt><dd>Rp{{ number_format($booking->refund_amount, 0, ',', '.') }}</dd>
            @endif
            <dt>Dibuat</dt><dd>{{ $booking->created_at?->copy()->setTimezone(env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta'))->translatedFormat('d M Y H:i') }}</dd>
        </dl>
    </div>

    <div class="card">
        <h2>Penumpang</h2>
        <table class="table">
            <thead><tr><th>Kursi</th><th>Nama</th><th>Umur</th></tr></thead>
            <tbody>
                @foreach ($booking->passengers as $passenger)
                    <tr><td>{{ $passenger->seat?->seat_label }}</td><td>{{ $passenger->name }}</td><td>{{ $passenger->age ?? '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Pembayaran</h2>
        <table class="table">
            <thead><tr><th>Penyedia</th><th>Metode</th><th>Jumlah</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($booking->payments as $payment)
                    <tr><td>{{ $payment->provider }}</td><td>{{ $payment->method ?? '—' }}</td><td>Rp{{ number_format($payment->amount, 0, ',', '.') }}</td><td>{{ $payment->status }}</td></tr>
                @empty
                    <tr><td colspan="4" class="muted">Belum ada pembayaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="ticket-actions">
        @if (in_array($booking->status, ['pending', 'expired'], true))
            <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" onsubmit="return confirm('Batalkan pemesanan {{ $booking->code }}?')">
                @csrf
                <button class="btn btn-outline" type="submit">Batalkan pemesanan</button>
            </form>
        @endif
        @if ($booking->status === 'paid')
            <form method="POST" action="{{ route('admin.bookings.refund', $booking) }}" onsubmit="return confirm('Refund pemesanan {{ $booking->code }}? Kursi akan dilepas.')">
                @csrf
                <button class="btn btn-outline" type="submit">Refund &amp; lepas kursi</button>
            </form>
        @endif
        <a class="btn btn-outline" href="{{ route('ticket.show', $booking->code) }}">Lihat e-tiket</a>
    </div>
</section>
@endsection
