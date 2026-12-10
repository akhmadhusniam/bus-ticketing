<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CityController extends Controller
{
    public function index()
    {
        $cities = City::with('country')->withCount('busStops')->orderBy('name')->paginate(30);

        return view('admin.cities.index', ['cities' => $cities]);
    }

    public function create()
    {
        return $this->form(new City(['country_id' => Country::where('code', 'ID')->value('id'), 'timezone' => 'Asia/Jakarta']));
    }

    public function store(Request $request)
    {
        [$data, $stops] = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        DB::transaction(function () use ($data, $stops) {
            City::create($data)->busStops()->createMany($stops);
        });

        return redirect()->route('admin.cities.index')->with('status', 'Kota '.$data['name'].' ditambahkan.');
    }

    public function edit(City $city)
    {
        return $this->form($city);
    }

    public function update(Request $request, City $city)
    {
        [$data, $stops] = $this->validated($request, $city);

        DB::transaction(function () use ($city, $data, $stops) {
            $city->update($data);

            foreach ($stops as $stop) {
                // Terminal lama diubah di tempat (dirujuk rute & booking), yang baru ditambahkan.
                $city->busStops()->updateOrCreate(['id' => $stop['id'] ?? null], $stop);
            }
        });

        return redirect()->route('admin.cities.index')->with('status', 'Kota '.$city->name.' diperbarui.');
    }

    private function form(City $city)
    {
        $stops = $city->exists ? $city->busStops()->orderBy('name')->get(['id', 'name', 'address'])->toArray() : [];

        return view('admin.cities.form', [
            'city'      => $city,
            'stops'     => old('stops', $stops),
            'countries' => Country::orderBy('name')->get(),
            'timezones' => DateTimeZone::listIdentifiers(DateTimeZone::ASIA),
        ]);
    }

    private function validated(Request $request, ?City $city = null): array
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:120'],
            'country_id'      => ['required', 'integer', 'exists:countries,id'],
            'timezone'        => ['required', Rule::in(DateTimeZone::listIdentifiers(DateTimeZone::ASIA))],
            'stops'           => ['array', 'max:40'],
            'stops.*.id'      => ['nullable', 'integer', Rule::exists('bus_stops', 'id')->where('city_id', $city?->id ?? 0)],
            'stops.*.name'    => ['nullable', 'required_with:stops.*.id', 'string', 'max:255'],
            'stops.*.address' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required'               => 'Nama kota wajib diisi.',
            'country_id.*'                => 'Pilih negara.',
            'timezone.*'                  => 'Pilih zona waktu.',
            'stops.*.id.*'                => 'Terminal tidak valid untuk kota ini.',
            'stops.*.name.required_with'  => 'Nama terminal yang sudah ada tidak boleh dikosongkan.',
            'stops.*.name.max'            => 'Nama terminal terlalu panjang.',
        ]);

        // Baris tanpa nama adalah baris kosong di form.
        $stops = collect($data['stops'] ?? [])
            ->filter(fn ($stop) => filled($stop['name'] ?? null))
            ->map(fn ($stop) => [
                'id'      => isset($stop['id']) ? (int) $stop['id'] : null, // tidak fillable, hanya untuk mencari baris lama
                'name'    => trim($stop['name']),
                'address' => $stop['address'] ?? null,
            ])
            ->values()
            ->all();

        unset($data['stops']);
        $data['is_popular'] = $request->boolean('is_popular');

        return [$data, $stops];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kota';
        $slug = $base;

        for ($i = 2; City::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
