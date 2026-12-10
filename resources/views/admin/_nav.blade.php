<nav class="chips admin-nav" aria-label="Menu admin">
    <a class="chip" href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Ringkasan</a>
    <a class="chip" href="{{ route('admin.bookings.index') }}" @if (request()->routeIs('admin.bookings.*')) aria-current="page" @endif>Pemesanan</a>
    <a class="chip" href="{{ route('admin.trips.index') }}" @if (request()->routeIs('admin.trips.*')) aria-current="page" @endif>Jadwal</a>
</nav>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert" role="alert">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
