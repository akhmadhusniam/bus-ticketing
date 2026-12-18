<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $timezone = env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta');
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to'   => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [
            'from.*' => 'Tanggal awal tidak valid.',
            'to.*'   => 'Tanggal akhir harus sama atau setelah tanggal awal.',
        ]);

        $from = Carbon::parse($filters['from'] ?? now($timezone)->startOfMonth()->toDateString(), $timezone)->startOfDay();
        $to = Carbon::parse($filters['to'] ?? now($timezone)->toDateString(), $timezone)->endOfDay();

        // shortcut: sales are dated by booking created_at (payment is due within 15 minutes of it); switch to payments.paid_at if late payments are ever allowed.
        $range = [$from->copy()->utc(), $to->copy()->utc()];
        $seats = '(SELECT COUNT(*) FROM booking_passengers bp WHERE bp.booking_id = bookings.id)';
        $paid = fn () => Booking::where('bookings.status', 'paid')->whereBetween('bookings.created_at', $range);

        $totals = $paid()->selectRaw("COUNT(*) AS bookings, COALESCE(SUM(total_amount), 0) AS revenue, COALESCE(SUM($seats), 0) AS seats")->first();

        $byRoute = $paid()
            ->join('trips', 'trips.id', '=', 'bookings.trip_id')
            ->selectRaw("trips.route_id, COUNT(*) AS bookings, SUM(bookings.total_amount) AS revenue, SUM($seats) AS seats")
            ->groupBy('trips.route_id')
            ->orderByDesc('revenue')
            ->get();
        $routes = Route::with(['origin', 'destination', 'operator'])->findMany($byRoute->pluck('route_id'))->keyBy('id');

        // Numeric offset: CONVERT_TZ with zone names needs MySQL's timezone tables. Indonesia has no DST.
        $offset = $from->format('P');
        $byDay = $paid()
            ->selectRaw("DATE(CONVERT_TZ(bookings.created_at, '+00:00', ?)) AS day, COUNT(*) AS bookings, SUM(total_amount) AS revenue, SUM($seats) AS seats", [$offset])
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        return view('admin.reports.index', [
            'from'     => $from,
            'to'       => $to,
            'totals'   => $totals,
            'refunded' => (int) Booking::where('status', 'refunded')->whereBetween('created_at', $range)->sum('total_amount'),
            'byRoute'  => $byRoute,
            'routes'   => $routes,
            'byDay'    => $byDay,
        ]);
    }
}
