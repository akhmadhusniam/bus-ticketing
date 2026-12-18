<nav class="chips admin-nav" aria-label="Menu admin">
    <a class="chip" href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Ringkasan</a>
    <a class="chip" href="{{ route('admin.reports.index') }}" @if (request()->routeIs('admin.reports.*')) aria-current="page" @endif>Laporan</a>
    <a class="chip" href="{{ route('admin.bookings.index') }}" @if (request()->routeIs('admin.bookings.*')) aria-current="page" @endif>Pemesanan</a>
    <a class="chip" href="{{ route('admin.trips.index') }}" @if (request()->routeIs('admin.trips.*')) aria-current="page" @endif>Jadwal</a>
    <a class="chip" href="{{ route('admin.routes.index') }}" @if (request()->routeIs('admin.routes.*')) aria-current="page" @endif>Rute</a>
    <a class="chip" href="{{ route('admin.buses.index') }}" @if (request()->routeIs('admin.buses.*')) aria-current="page" @endif>Armada</a>
    <a class="chip" href="{{ route('admin.layouts.index') }}" @if (request()->routeIs('admin.layouts.*')) aria-current="page" @endif>Denah kursi</a>
    <a class="chip" href="{{ route('admin.cities.index') }}" @if (request()->routeIs('admin.cities.*')) aria-current="page" @endif>Kota &amp; terminal</a>
    <a class="chip" href="{{ route('admin.operators.index') }}" @if (request()->routeIs('admin.operators.*')) aria-current="page" @endif>Operator</a>
    <a class="chip" href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>Pengguna</a>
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
