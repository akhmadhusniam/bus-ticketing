<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\Booking\SeatLockService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use LogicException;

class AccountController extends Controller
{
    public function bookings(Request $request)
    {
        // shortcut: only bookings made while logged in; guest bookings with the same email are not linked (needs email verification first).
        $bookings = $request->user()->bookings()
            ->with(['trip.route.origin', 'trip.route.destination', 'trip.bus.operator', 'passengers'])
            ->latest()
            ->paginate(10);

        return view('account.bookings', ['bookings' => $bookings]);
    }

    public function profile()
    {
        return view('account.profile');
    }

    public function updateProfile(Request $request)
    {
        // Email stays fixed: it is the login and bookings are matched to it.
        $request->user()->update($request->validate([
            'name'  => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
        ], [
            'name.required' => 'Nama wajib diisi.',
        ]));

        return back()->with('status', 'Profil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required'         => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.required'                 => 'Kata sandi baru wajib diisi.',
            'password.confirmed'                => 'Konfirmasi kata sandi tidak cocok.',
            'password.min'                      => 'Kata sandi minimal 8 karakter.',
        ]);

        // New remember_token signs out "Ingat saya" on other devices.
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();

        return back()->with('status', 'Kata sandi diganti.');
    }

    /** Pembatalan mandiri: hanya pemilik akun, lunas, minimal 24 jam sebelum berangkat, refund 75%. */
    public function cancel(Request $request, string $code, SeatLockService $seats)
    {
        $booking = $request->user()->bookings()->with('trip')->where('code', $code)->firstOrFail();

        if (! $booking->isCancellableByCustomer()) {
            return back()->withErrors(['booking' => 'Pemesanan '.$booking->code.' tidak bisa dibatalkan: hanya tiket lunas, paling lambat '
                .Booking::CANCEL_CUTOFF_HOURS.' jam sebelum keberangkatan.']);
        }

        $amount = $booking->customerRefundAmount();

        try {
            $seats->refund($booking, $amount);
        } catch (LogicException $exception) {
            return back()->withErrors(['booking' => $exception->getMessage()]);
        }

        return back()->with('status', 'Pemesanan '.$booking->code.' dibatalkan. Dana Rp'.number_format($amount, 0, ',', '.')
            .' ('.Booking::CUSTOMER_REFUND_PERCENT.'%) akan dikembalikan.');
    }
}
