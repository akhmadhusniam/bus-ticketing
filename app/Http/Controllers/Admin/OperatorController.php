<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Operator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OperatorController extends Controller
{
    public function index()
    {
        $operators = Operator::with('country')->withCount(['routes', 'buses'])
            ->orderByDesc('is_active')->orderBy('name')->paginate(30);

        return view('admin.operators.index', ['operators' => $operators]);
    }

    public function create()
    {
        return $this->form(new Operator(['is_active' => true, 'country_id' => Country::where('code', 'ID')->value('id')]));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        Operator::create($data);

        return redirect()->route('admin.operators.index')->with('status', 'Operator '.$data['name'].' ditambahkan.');
    }

    public function edit(Operator $operator)
    {
        return $this->form($operator);
    }

    public function update(Request $request, Operator $operator)
    {
        $operator->update($this->validated($request));

        return redirect()->route('admin.operators.index')->with('status', 'Operator '.$operator->name.' diperbarui.');
    }

    private function form(Operator $operator)
    {
        return view('admin.operators.form', [
            'operator'  => $operator,
            'countries' => Country::orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:120'],
            'country_id'    => ['nullable', 'integer', 'exists:countries,id'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
        ], [
            'name.required'       => 'Nama operator wajib diisi.',
            'country_id.*'        => 'Negara tidak valid.',
            'contact_email.email' => 'Email kontak tidak valid.',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'operator';
        $slug = $base;

        for ($i = 2; Operator::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
