<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Booking\SeatLockService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use LogicException;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Booking::STATUS_LABELS))],
            'q'      => ['nullable', 'string', 'max:150'],
        ]);

        $bookings = Booking::with(['trip.route.origin', 'trip.route.destination'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where(fn ($inner) => $inner
                ->where('code', $q)
                ->orWhere('contact_email', 'like', "%{$q}%")
                ->orWhere('contact_name', 'like', "%{$q}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.bookings.index', ['bookings' => $bookings, 'filters' => $filters]);
    }

    public function show(Booking $booking)
    {
        $booking->load([
            'trip.route.origin', 'trip.route.destination', 'trip.bus.operator',
            'boardingStop', 'droppingStop', 'passengers.seat', 'payments', 'user',
        ]);

        return view('admin.bookings.show', ['booking' => $booking]);
    }

    public function cancel(Booking $booking, SeatLockService $seats)
    {
        return $this->change(fn () => $seats->cancel($booking), $booking, 'Pemesanan dibatalkan dan kursinya dilepas.');
    }

    public function refund(Booking $booking, SeatLockService $seats)
    {
        if ($booking->status !== 'paid') {
            return back()->withErrors(['booking' => 'Hanya pemesanan lunas yang bisa di-refund.']);
        }

        return $this->change(fn () => $seats->refund($booking), $booking, 'Pemesanan ditandai refund dan kursinya dilepas.');
    }

    private function change(callable $action, Booking $booking, string $message)
    {
        try {
            $action();
        } catch (LogicException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('admin.bookings.show', $booking)->with('status', $message);
    }
}
