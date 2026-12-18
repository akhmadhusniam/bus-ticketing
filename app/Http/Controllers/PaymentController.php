<?php

namespace App\Http\Controllers;

use App\Exceptions\SeatUnavailableException;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\Booking\SeatLockService;
use App\Notifications\BookingConfirmedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use LogicException;
use Throwable;

class PaymentController extends Controller
{
    /** @var array<string, array{label:string, detail:string, icon:string}> */
    private const METHODS = [
        'qris'   => [
            'label'  => 'QRIS',
            'detail' => 'Scan dengan aplikasi pembayaran favorit Anda.',
            'icon'   => 'QR',
        ],
        'va_bca' => [
            'label'  => 'Virtual Account BCA',
            'detail' => 'Transfer ke nomor virtual account yang dibuat otomatis.',
            'icon'   => 'VA',
        ],
        'gopay'  => [
            'label'  => 'GoPay',
            'detail' => 'Bayar lewat saldo GoPay Anda.',
            'icon'   => 'GP',
        ],
    ];

    public function show(Request $request, string $code)
    {
        app(SeatLockService::class)->releaseExpired();

        $booking = $this->findBooking($request, $code);

        if ($booking->status === 'paid') {
            return redirect()->route('ticket.show', $this->ticketParams($booking));
        }

        if ($booking->status !== 'pending' || $booking->expires_at?->isPast()) {
            return redirect()
                ->route('trip.detail', $booking->trip_id)
                ->with('error', 'Waktu pembayaran habis. Silakan pesan kursi kembali.');
        }

        $booking->load([
            'trip.route.origin',
            'trip.route.destination',
            'trip.bus.operator',
            'boardingStop.city',
            'droppingStop.city',
            'passengers.seat',
        ]);

        return view('tickets.payment', [
            'booking'      => $booking,
            'methods'      => self::METHODS,
            'vehicleLabel' => $booking->trip->bus->vehicleLabel(),
            'secondsLeft'  => max(0, (int) now()->diffInSeconds($booking->expires_at)), // Carbon 3: diff bertanda, urutan penting
            'backUrl'     => route('booking.show', ['trip' => $booking->trip_id] + $this->bookingParams($booking)),
        ]);
    }

    public function pay(Request $request, string $code)
    {
        app(SeatLockService::class)->releaseExpired();

        $booking = $this->findBooking($request, $code);

        if ($booking->status === 'paid') {
            return redirect()->route('ticket.show', $this->ticketParams($booking));
        }

        if ($booking->status !== 'pending' || $booking->expires_at?->isPast()) {
            return redirect()
                ->route('trip.detail', $booking->trip_id)
                ->with('error', 'Waktu pembayaran habis. Silakan pesan kursi kembali.');
        }

        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(self::METHODS))],
        ], [
            'method.required' => 'Pilih metode pembayaran.',
            'method.in'       => 'Metode pembayaran tidak dikenal.',
        ]);

        $payment = Payment::create([
            'booking_id'   => $booking->id,
            'provider'     => 'demo',
            'provider_ref' => 'demo-'.strtolower($booking->code).'-'.strtolower($data['method']),
            'method'       => $data['method'],
            'amount'       => $booking->total_amount,
            'currency'     => $booking->currency,
            'status'       => 'paid',
            'paid_at'      => now(),
            'payload'      => ['simulated' => true],
        ]);

        try {
            $confirmed = app(SeatLockService::class)->confirm($booking, $payment);
        } catch (LogicException | SeatUnavailableException $exception) {
            $payment->update(['status' => 'failed', 'paid_at' => null]);

            return back()
                ->withInput()
                ->withErrors(['method' => 'Pembayaran tidak dapat diproses: '.$exception->getMessage()]);
        }

        if ($confirmed) {
            // Payment is already committed: a mail failure must not turn into an error page.
            try {
                Notification::route('mail', $booking->contact_email)->notify(new BookingConfirmedNotification($booking));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return redirect()
            ->route('ticket.show', $this->ticketParams($booking))
            ->with('status', 'Pembayaran simulasi berhasil. E-tiket Anda siap.');
    }

    /** 404 unless this browser made the booking, or the visitor proves it (email, owner, admin). */
    private function findBooking(Request $request, string $code): Booking
    {
        $code = strtoupper(preg_replace('/\s+/', '', $code) ?: '');
        $booking = Booking::where('code', $code)->firstOrFail();

        if (in_array($booking->code, (array) $request->session()->get('booking_codes', []), true)) {
            return $booking;
        }

        abort_unless($booking->isAccessibleBy($request->user(), $request->query('email')), 404);

        // The payment form posts without ?email, so remember the proof for this session.
        $request->session()->push('booking_codes', $booking->code);

        return $booking;
    }

    /** @return array<string, mixed> */
    private function bookingParams(Booking $booking): array
    {
        $trip = $booking->trip;
        $timezone = $trip->route->origin?->timezone ?: env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta');

        return [
            'origin'      => $trip->route->origin_city_id,
            'destination' => $trip->route->destination_city_id,
            'date'        => $trip->departure_at->copy()->setTimezone($timezone)->toDateString(),
            'passengers'  => max(1, $booking->passengers->count()),
            'mode'        => $trip->bus->service_mode,
        ];
    }

    /** @return array{code:string, email:string} */
    private function ticketParams(Booking $booking): array
    {
        return [
            'code'  => $booking->code,
            'email' => $booking->contact_email,
        ];
    }
}
