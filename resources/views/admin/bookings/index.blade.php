@extends('layouts.app')

@section('title', 'Pemesanan · Admin')

@section('content')
<section class="container page">
    <h1>Pemesanan</h1>
    @include('admin._nav')

    <form method="GET" action="{{ route('admin.bookings.index') }}" class="card admin-filter" data-no-loader>
        <label class="field">
            Cari kode, nama, atau email
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="150">
        </label>
        <label class="field">
            Status
            <select name="status">
                <option value="">Semua status</option>
                @foreach (\App\Models\Booking::STATUS_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn" type="submit">Terapkan</button>
    </form>

    <div class="card">
        @include('admin._bookings-table')
        {{ $bookings->links('pagination::simple-default') }}
    </div>
</section>
@endsection
