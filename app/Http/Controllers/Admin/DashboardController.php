<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Trip;

class DashboardController extends Controller
{
    public function index()
    {
        $timezone = env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta');

        return view('admin.dashboard', [
            'stats' => [
                'Pemesanan hari ini'   => Booking::where('created_at', '>=', now($timezone)->startOfDay()->utc())->count(),
                'Menunggu pembayaran'  => Booking::where('status', 'pending')->where('expires_at', '>', now())->count(),
                'Pendapatan bulan ini' => 'Rp'.number_format(
                    Booking::where('status', 'paid')->where('created_at', '>=', now($timezone)->startOfMonth()->utc())->sum('total_amount'),
                    0, ',', '.'
                ),
                'Jadwal mendatang'     => Trip::where('status', 'scheduled')->where('departure_at', '>', now())->count(),
            ],
            'bookings' => Booking::with(['trip.route.origin', 'trip.route.destination'])->latest()->limit(8)->get(),
        ]);
    }
}
