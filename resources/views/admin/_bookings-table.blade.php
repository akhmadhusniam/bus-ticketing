<div class="admin-scroll">
    <table class="table">
        <thead>
            <tr><th>Kode</th><th>Rute</th><th>Berangkat</th><th>Pemesan</th><th>Total</th><th>Status</th></tr>
        </thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr>
                    <td><a href="{{ route('admin.bookings.show', $booking) }}"><strong>{{ $booking->code }}</strong></a></td>
                    <td>{{ $booking->trip->route->origin?->name }} → {{ $booking->trip->route->destination?->name }}</td>
                    <td>{{ $booking->trip->localDeparture()->translatedFormat('d M Y H:i') }}</td>
                    <td>{{ $booking->contact_name }}<br><span class="muted small">{{ $booking->contact_email }}</span></td>
                    <td>Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                    <td><span class="status status-{{ $booking->status }}">{{ \App\Models\Booking::STATUS_LABELS[$booking->status] ?? $booking->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Tidak ada pemesanan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
