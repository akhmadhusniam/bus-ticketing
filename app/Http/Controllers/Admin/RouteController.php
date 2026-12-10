<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusStop;
use App\Models\City;
use App\Models\Operator;
use App\Models\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RouteController extends Controller
{
    public function index()
    {
        $routes = Route::with(['origin', 'destination', 'operator'])
            ->withCount(['stops', 'trips as upcoming_count' => fn ($query) => $query->upcoming()])
            ->orderByDesc('is_active')
            ->orderBy('operator_id')
            ->paginate(20);

        return view('admin.routes.index', ['routes' => $routes]);
    }

    public function create()
    {
        return $this->form(new Route(['is_active' => true]));
    }

    public function store(Request $request)
    {
        [$data, $stops] = $this->validated($request);

        if ($error = $this->stopError($data, $stops)) {
            return back()->withInput()->withErrors(['stops' => $error]);
        }

        DB::transaction(function () use ($data, $stops) {
            Route::create($data)->stops()->createMany($stops);
        });

        return redirect()->route('admin.routes.index')->with('status', 'Rute ditambahkan.');
    }

    public function edit(Route $route)
    {
        return $this->form($route);
    }

    public function update(Request $request, Route $route)
    {
        [$data, $stops] = $this->validated($request);

        $identityChanged = collect(['operator_id', 'origin_city_id', 'destination_city_id'])
            ->contains(fn ($key) => (int) $data[$key] !== (int) $route->{$key});
        $stopsChanged = $this->stopsChanged($route, $stops);

        if ($identityChanged && $route->trips()->exists()) {
            return back()->withInput()->withErrors(['operator_id' => 'Operator dan kota rute tidak bisa diubah karena rute ini sudah punya jadwal.']);
        }

        if ($stopsChanged && $this->hasActiveBookings($route)) {
            return back()->withInput()->withErrors(['stops' => 'Titik naik/turun tidak bisa diubah selama ada pemesanan aktif di jadwal mendatang.']);
        }

        if ($error = $this->stopError($data, $stops)) {
            return back()->withInput()->withErrors(['stops' => $error]);
        }

        DB::transaction(function () use ($route, $data, $stops, $stopsChanged) {
            $route->update($data);

            if ($stopsChanged) {
                // Booking merujuk bus_stops, bukan route_stops, jadi aman diganti seluruhnya.
                $route->stops()->delete();
                $route->stops()->createMany($stops);
            }
        });

        return redirect()->route('admin.routes.index')->with('status', 'Rute diperbarui.');
    }

    private function form(Route $route)
    {
        $stops = $route->exists
            ? $route->stops->map->only(['bus_stop_id', 'offset_minutes', 'is_boarding', 'is_dropping'])->all()
            : [];

        return view('admin.routes.form', [
            'route'     => $route,
            'stops'     => old('stops', $stops),
            'operators' => Operator::orderBy('name')->get(),
            'cities'    => City::orderBy('name')->get(),
            'busStops'  => BusStop::with('city')->get()->sortBy(['city.name', 'name'])->groupBy('city.name'),
            'hasTrips'  => $route->exists && $route->trips()->exists(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'operator_id'                => ['required', 'integer', 'exists:operators,id'],
            'origin_city_id'             => ['required', 'integer', 'exists:cities,id'],
            'destination_city_id'        => ['required', 'integer', 'exists:cities,id', 'different:origin_city_id'],
            'distance_km'                => ['nullable', 'integer', 'min:1', 'max:10000'],
            'duration_minutes'           => ['required', 'integer', 'min:10', 'max:4320'],
            'stops'                      => ['array', 'max:20'],
            'stops.*.bus_stop_id'        => ['nullable', 'integer', 'exists:bus_stops,id'],
            'stops.*.offset_minutes'     => ['nullable', 'integer', 'min:0', 'max:4320'],
        ], [
            'operator_id.*'                  => 'Pilih operator.',
            'origin_city_id.*'               => 'Pilih kota asal.',
            'destination_city_id.different'  => 'Kota tujuan harus berbeda dari kota asal.',
            'destination_city_id.*'          => 'Pilih kota tujuan.',
            'duration_minutes.*'             => 'Durasi harus antara 10 dan 4320 menit.',
            'distance_km.*'                  => 'Jarak tidak valid.',
            'stops.*.bus_stop_id.*'          => 'Titik naik/turun tidak valid.',
            'stops.*.offset_minutes.*'       => 'Menit sejak berangkat tidak valid.',
        ]);

        // Baris kosong di form diabaikan; urutan baris = urutan singgah.
        $stops = collect($request->input('stops', []))
            ->filter(fn ($stop) => ! empty($stop['bus_stop_id']))
            ->values()
            ->map(fn ($stop, $i) => [
                'bus_stop_id'    => (int) $stop['bus_stop_id'],
                'stop_order'     => $i + 1,
                'offset_minutes' => (int) ($stop['offset_minutes'] ?? 0),
                'is_boarding'    => ! empty($stop['is_boarding']),
                'is_dropping'    => ! empty($stop['is_dropping']),
            ])
            ->all();

        unset($data['stops']);
        $data['is_active'] = $request->boolean('is_active');

        return [$data, $stops];
    }

    private function stopError(array $data, array $stops): ?string
    {
        if (count($stops) < 2) {
            return 'Rute butuh minimal 2 titik: titik naik pertama dan titik turun terakhir.';
        }

        $first = $stops[0];
        $last = end($stops);
        $cities = BusStop::whereIn('id', [$first['bus_stop_id'], $last['bus_stop_id']])->pluck('city_id', 'id');
        $offsets = array_column($stops, 'offset_minutes');

        return match (true) {
            $first['offset_minutes'] !== 0             => 'Titik pertama harus di menit 0.',
            ! $first['is_boarding']                    => 'Titik pertama harus bisa untuk naik.',
            ! $last['is_dropping']                     => 'Titik terakhir harus bisa untuk turun.',
            (int) $cities[$first['bus_stop_id']] !== (int) $data['origin_city_id']
                                                       => 'Titik pertama harus berada di kota asal.',
            (int) $cities[$last['bus_stop_id']] !== (int) $data['destination_city_id']
                                                       => 'Titik terakhir harus berada di kota tujuan.',
            collect($offsets)->sliding(2)->contains(fn ($pair) => $pair->last() <= $pair->first())
                                                       => 'Menit sejak berangkat harus makin besar di tiap titik.',
            end($offsets) > $data['duration_minutes']  => 'Menit titik terakhir tidak boleh melebihi durasi rute.',
            default                                    => null,
        };
    }

    private function stopsChanged(Route $route, array $stops): bool
    {
        $current = $route->stops()->get()
            ->map(fn ($stop) => [
                'bus_stop_id'    => (int) $stop->bus_stop_id,
                'stop_order'     => (int) $stop->stop_order,
                'offset_minutes' => (int) $stop->offset_minutes,
                'is_boarding'    => (bool) $stop->is_boarding,
                'is_dropping'    => (bool) $stop->is_dropping,
            ])
            ->all();

        return $current !== $stops;
    }

    private function hasActiveBookings(Route $route): bool
    {
        return $route->trips()->upcoming()
            ->whereHas('bookings', fn ($query) => $query->whereIn('status', ['pending', 'paid']))
            ->exists();
    }
}
