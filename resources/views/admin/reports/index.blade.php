@extends('layouts.app')

@section('title', 'Laporan penjualan · Admin')

@php($rupiah = fn ($amount) => 'Rp'.number_format((int) $amount, 0, ',', '.'))

@section('content')
<section class="container page">
    <h1>Laporan penjualan</h1>
    @include('admin._nav')

    <form method="GET" action="{{ route('admin.reports.index') }}" class="card admin-filter" data-no-loader>
        <label class="field">
            Dari tanggal
            <input type="date" name="from" value="{{ $from->toDateString() }}" required>
        </label>
        <label class="field">
            Sampai tanggal
            <input type="date" name="to" value="{{ $to->toDateString() }}" required>
        </label>
        <button class="btn" type="submit">Tampilkan</button>
        <a class="btn btn-outline" href="{{ route('admin.reports.index', ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'format' => 'csv']) }}" data-no-loader>Unduh CSV</a>
    </form>

    <div class="admin-stats">
        <div class="card"><p class="muted small">Pendapatan</p><p class="admin-stat">{{ $rupiah($totals->revenue) }}</p></div>
        <div class="card"><p class="muted small">Pemesanan lunas</p><p class="admin-stat">{{ (int) $totals->bookings }}</p></div>
        <div class="card"><p class="muted small">Kursi terjual</p><p class="admin-stat">{{ (int) $totals->seats }}</p></div>
        <div class="card"><p class="muted small">Direfund</p><p class="admin-stat">{{ $rupiah($refunds->refunded) }}</p></div>
        <div class="card"><p class="muted small">Potongan pembatalan</p><p class="admin-stat">{{ $rupiah($refunds->kept) }}</p></div>
    </div>
    <p class="muted small">Pemesanan lunas yang dibuat {{ $from->translatedFormat('d M Y') }}–{{ $to->translatedFormat('d M Y') }} ({{ $from->format('T') }}). Refund tidak dihitung sebagai pendapatan; potongan pembatalan (bagian yang tidak dikembalikan) ditampilkan terpisah.</p>

    <div class="card">
        <h2>Per rute</h2>
        <div class="admin-scroll">
            <table class="table">
                <thead><tr><th>Rute</th><th>Operator</th><th>Pemesanan</th><th>Kursi</th><th>Pendapatan</th></tr></thead>
                <tbody>
                    @forelse ($byRoute as $row)
                        @php($route = $routes[$row->route_id] ?? null)
                        <tr>
                            <td>{{ $route ? $route->origin->name.' → '.$route->destination->name : '#'.$row->route_id }}</td>
                            <td>{{ $route?->operator?->name ?? '—' }}</td>
                            <td>{{ (int) $row->bookings }}</td>
                            <td>{{ (int) $row->seats }}</td>
                            <td>{{ $rupiah($row->revenue) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Belum ada penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Per hari</h2>
        <div class="admin-scroll">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>Pemesanan</th><th>Kursi</th><th>Pendapatan</th></tr></thead>
                <tbody>
                    @forelse ($byDay as $row)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($row->day)->translatedFormat('D, d M Y') }}</td>
                            <td>{{ (int) $row->bookings }}</td>
                            <td>{{ (int) $row->seats }}</td>
                            <td>{{ $rupiah($row->revenue) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">Belum ada penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
