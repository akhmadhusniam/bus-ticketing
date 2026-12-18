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

        if ($request->query('format') === 'csv') {
            return $this->csv($paid(), $from, $to, $timezone);
        }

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
            'refunds'  => Booking::where('status', 'refunded')->whereBetween('created_at', $range)
                ->selectRaw('COALESCE(SUM(COALESCE(refund_amount, total_amount)), 0) AS refunded, COALESCE(SUM(total_amount - COALESCE(refund_amount, total_amount)), 0) AS kept')
                ->first(),
            'byRoute'  => $byRoute,
            'routes'   => $routes,
            'byDay'    => $byDay,
        ]);
    }

    private function csv($query, Carbon $from, Carbon $to, string $timezone)
    {
        $name = 'penjualan-'.$from->toDateString().'-sd-'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($query, $timezone) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 (the → arrow, accented names)
            fputcsv($out, ['Kode', 'Tanggal (WIB)', 'Rute', 'Operator', 'Kursi', 'Total (Rp)', 'Email pemesan']);

            $query->with(['trip.route.origin', 'trip.route.destination', 'trip.route.operator'])
                ->withCount('passengers')
                ->orderBy('bookings.created_at')
                ->lazy()
                ->each(function ($booking) use ($out, $timezone) {
                    $route = $booking->trip->route;
                    fputcsv($out, array_map([$this, 'cell'], [
                        $booking->code,
                        $booking->created_at->copy()->setTimezone($timezone)->format('Y-m-d H:i'),
                        $route->origin->name.' → '.$route->destination->name,
                        $route->operator?->name,
                        $booking->passengers_count,
                        $booking->total_amount,
                        $booking->contact_email,
                    ]));
                });

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Spreadsheet apps run cells starting with = + - @ as formulas; customer-typed text must not. */
    private function cell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
