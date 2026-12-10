<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\Route;
use App\Models\Trip;
use App\Models\TripSeat;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TripController extends Controller
{
    public function index(Request $request)
    {
        $past = $request->boolean('lalu');

        $trips = Trip::with(['route.origin', 'route.destination', 'route.operator', 'bus'])
            ->withCount([
                'seats',
                'seats as taken_count' => fn ($query) => $query->whereIn('status', ['locked', 'booked']),
            ])
            ->where('departure_at', $past ? '<=' : '>', now())
            ->orderBy('departure_at', $past ? 'desc' : 'asc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.trips.index', ['trips' => $trips, 'past' => $past]);
    }

    public function create()
    {
        return view('admin.trips.create', [
            'routes' => Route::with(['origin', 'destination', 'operator'])->where('is_active', true)->get(),
            'buses'  => Bus::with(['operator', 'layout'])->where('is_active', true)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'route_id'     => ['required', 'integer', 'exists:routes,id,is_active,1'],
            'bus_id'       => ['required', 'integer', 'exists:buses,id,is_active,1'],
            'departure_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'base_price'   => ['required', 'integer', 'min:1000', 'max:100000000'],
        ], [
            'route_id.*'               => 'Pilih rute yang aktif.',
            'bus_id.*'                 => 'Pilih armada yang aktif.',
            'departure_at.required'    => 'Waktu berangkat wajib diisi.',
            'departure_at.date_format' => 'Format waktu berangkat tidak valid.',
            'base_price.*'             => 'Harga minimal Rp1.000.',
        ]);

        $route = Route::with('origin')->findOrFail($data['route_id']);
        $bus = Bus::with('layout')->findOrFail($data['bus_id']);

        // Waktu diisi dalam zona kota asal, disimpan UTC seperti trip lain.
        $tz = $route->origin?->timezone ?: env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta');
        $departure = Carbon::createFromFormat('Y-m-d\TH:i', $data['departure_at'], $tz)->utc();
        $arrival = $departure->copy()->addMinutes($route->duration_minutes);
        $seatMap = (array) data_get($bus->layout, 'seat_map.seats', []);

        $error = match (true) {
            (int) $bus->operator_id !== (int) $route->operator_id => ['bus_id' => 'Armada harus milik operator yang sama dengan rute.'],
            $departure->isPast()                      => ['departure_at' => 'Waktu berangkat harus di masa depan.'],
            $seatMap === []                           => ['bus_id' => 'Layout armada ini belum punya denah kursi.'],
            Trip::where('bus_id', $bus->id)
                ->where('status', '!=', 'cancelled')
                ->where('departure_at', '<', $arrival)
                ->where('arrival_at', '>', $departure)
                ->exists()                            => ['bus_id' => 'Armada ini sudah dijadwalkan di jam yang bertabrakan.'],
            default                                   => null,
        };

        if ($error) {
            return back()->withInput()->withErrors($error);
        }

        $trip = DB::transaction(function () use ($route, $bus, $departure, $arrival, $data, $seatMap) {
            $trip = Trip::create([
                'route_id'     => $route->id,
                'bus_id'       => $bus->id,
                'departure_at' => $departure,
                'arrival_at'   => $arrival,
                'base_price'   => $data['base_price'],
                'currency'     => 'IDR',
                'status'       => 'scheduled',
            ]);

            // Satu baris trip_seats per kursi di denah, sama seperti seed.sql.
            TripSeat::insert(array_map(fn ($seat) => [
                'trip_id'    => $trip->id,
                'seat_label' => (string) $seat['label'],
                'deck'       => (int) ($seat['deck'] ?? 1),
                'price'      => $data['base_price'],
                'status'     => 'available',
                'created_at' => now(),
                'updated_at' => now(),
            ], $seatMap));

            return $trip;
        });

        return redirect()->route('admin.trips.index')
            ->with('status', 'Jadwal #'.$trip->id.' dibuat dengan '.count($seatMap).' kursi.');
    }

    public function cancel(Trip $trip)
    {
        $active = $trip->bookings()->whereIn('status', ['pending', 'paid'])->count();

        if ($trip->status !== 'scheduled') {
            return back()->withErrors(['trip' => 'Hanya jadwal berstatus terjadwal yang bisa dibatalkan.']);
        }

        if ($active > 0) {
            return back()->withErrors(['trip' => "Masih ada {$active} pemesanan aktif. Batalkan atau refund dulu dari menu Pemesanan."]);
        }

        $trip->update(['status' => 'cancelled']);

        return back()->with('status', 'Jadwal #'.$trip->id.' dibatalkan.');
    }
}
