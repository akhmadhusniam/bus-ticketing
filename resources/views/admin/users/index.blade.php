@extends('layouts.app')

@section('title', 'Pengguna · Admin')

@section('content')
<section class="container page">
    <h1>Pengguna</h1>
    @include('admin._nav')

    <form method="GET" action="{{ route('admin.users.index') }}" class="card admin-filter" data-no-loader>
        <label class="field">
            Cari nama atau email
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="150">
        </label>
        <label class="field">
            Peran
            <select name="role">
                <option value="">Semua peran</option>
                @foreach ($roles as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn" type="submit">Terapkan</button>
    </form>

    <div class="card">
        <div class="admin-scroll">
            <table class="table">
                <thead>
                    <tr><th>Pengguna</th><th>Telepon</th><th>Pemesanan</th><th>Terdaftar</th><th>Peran</th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }}<br><span class="muted small">{{ $user->email }}</span></td>
                            <td>{{ $user->phone ?? '—' }}</td>
                            <td>{{ $user->bookings_count }}</td>
                            <td>{{ $user->created_at?->copy()->setTimezone(env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta'))->translatedFormat('d M Y') }}</td>
                            <td>
                                @if ($user->is(auth()->user()))
                                    {{ $roles[$user->role] ?? $user->role }} <span class="muted small">(Anda)</span>
                                @else
                                    <form method="POST" action="{{ route('admin.users.role', $user) }}" class="admin-inline-form">
                                        @csrf
                                        <label class="visually-hidden" for="role-{{ $user->id }}">Peran {{ $user->name }}</label>
                                        <select id="role-{{ $user->id }}" name="role">
                                            @foreach ($roles as $value => $label)
                                                <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-small btn-outline" type="submit">Simpan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Tidak ada pengguna yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links('pagination::simple-default') }}
    </div>
</section>
@endsection
