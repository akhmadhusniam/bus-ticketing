@extends('layouts.app')

@section('title', ($operator->exists ? 'Ubah Operator' : 'Tambah Operator').' · Admin')

@section('content')
<section class="container page">
    <h1>{{ $operator->exists ? 'Ubah operator '.$operator->name : 'Tambah operator' }}</h1>
    @include('admin._nav')

    <form method="POST" action="{{ $operator->exists ? route('admin.operators.update', $operator) : route('admin.operators.store') }}" class="card">
        @csrf
        @if ($operator->exists) @method('PUT') @endif

        <div class="form-grid">
            <label class="field">
                Nama operator
                <input type="text" name="name" value="{{ old('name', $operator->name) }}" maxlength="120" required>
            </label>
            <label class="field">
                Negara
                <select name="country_id">
                    <option value="">—</option>
                    @foreach ($countries as $country)
                        <option value="{{ $country->id }}" @selected(old('country_id', $operator->country_id) == $country->id)>{{ $country->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                Email kontak (opsional)
                <input type="email" name="contact_email" value="{{ old('contact_email', $operator->contact_email) }}" maxlength="255">
            </label>
            <label class="field">
                Telepon kontak (opsional)
                <input type="tel" name="contact_phone" value="{{ old('contact_phone', $operator->contact_phone) }}" maxlength="30">
            </label>
        </div>

        <label class="check">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $operator->is_active))> Aktif
        </label>

        <div class="ticket-actions">
            <button class="btn" type="submit">Simpan operator</button>
            <a class="btn btn-outline" href="{{ route('admin.operators.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection
