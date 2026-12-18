@extends('layouts.app')

@section('title', 'Denah kursi · Admin')

@section('content')
<section class="container page">
    <h1>Denah kursi</h1>
    @include('admin._nav')

    <div class="card">
        <div class="card-heading">
            <p class="muted small">Denah dipakai ulang oleh armada. Kursi jadwal baru disalin dari denah saat jadwal dibuat.</p>
            <a class="btn btn-small" href="{{ route('admin.layouts.create') }}">Tambah denah</a>
        </div>

        <div class="admin-scroll">
            <table class="table">
                <thead>
                    <tr><th>Denah</th><th>Dek</th><th>Kursi</th><th>Armada</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($layouts as $layout)
                        <tr>
                            <td>{{ $layout->name }}</td>
                            <td>{{ $layout->decks }}</td>
                            <td>{{ $layout->total_seats }}</td>
                            <td>{{ $layout->buses_count }}</td>
                            <td><a class="btn btn-small btn-outline" href="{{ route('admin.layouts.edit', $layout) }}">Ubah</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Belum ada denah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $layouts->links('pagination::simple-default') }}
    </div>
</section>
@endsection
