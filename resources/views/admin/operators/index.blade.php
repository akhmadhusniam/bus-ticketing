@extends('layouts.app')

@section('title', 'Operator · Admin')

@section('content')
<section class="container page">
    <h1>Operator</h1>
    @include('admin._nav')

    <div class="card">
        <div class="card-heading">
            <p class="muted small">Operator nonaktif beserta semua jadwalnya tidak muncul di pencarian.</p>
            <a class="btn btn-small" href="{{ route('admin.operators.create') }}">Tambah operator</a>
        </div>

        <div class="admin-scroll">
            <table class="table">
                <thead>
                    <tr><th>Operator</th><th>Kontak</th><th>Rating</th><th>Rute</th><th>Armada</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($operators as $operator)
                        <tr>
                            <td>{{ $operator->name }}<br><span class="muted small">{{ $operator->country?->name }}</span></td>
                            <td>{{ $operator->contact_email ?? '—' }}<br><span class="muted small">{{ $operator->contact_phone }}</span></td>
                            <td>{{ number_format((float) $operator->rating, 1) }}</td>
                            <td>{{ $operator->routes_count }}</td>
                            <td>{{ $operator->buses_count }}</td>
                            <td>{{ $operator->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td><a class="btn btn-small btn-outline" href="{{ route('admin.operators.edit', $operator) }}">Ubah</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">Belum ada operator.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $operators->links('pagination::simple-default') }}
    </div>
</section>
@endsection
