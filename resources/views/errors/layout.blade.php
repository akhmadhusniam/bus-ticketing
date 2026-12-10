{{-- Halaman error mandiri: tanpa sesi/auth/DB agar tetap tampil saat aplikasi bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') · @yield('title') — Tiketku</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="error-body">
    <main class="error-page">
        <a href="{{ url('/') }}" class="brand error-brand" aria-label="Tiketku, ke beranda">
            <svg class="brand-mark" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><rect x="1" y="1" width="30" height="30" rx="7" /><path d="M8 11h16M8 16h10M8 21h6" /><circle cx="23" cy="21" r="3" /></svg>
            Tiket<span>ku</span>
        </a>

        <section class="board error-board" aria-labelledby="error-title">
            <header class="board-head">
                <span class="board-title">Informasi peron</span>
                <span class="board-clock">@yield('code')</span>
            </header>
            <div class="error-flaps" aria-hidden="true">
                @foreach (str_split((string) trim($__env->yieldContent('code'))) as $digit)
                    <span class="flap">{{ $digit }}</span>
                @endforeach
            </div>
            <div class="error-copy">
                <h1 id="error-title">@yield('title')</h1>
                <p>@yield('message')</p>
            </div>
        </section>

        <nav class="error-actions" aria-label="Pilihan lanjutan">
            <a class="btn" href="{{ url('/') }}#cari">Cari jadwal</a>
            <a class="btn btn-outline" href="{{ url('/cek-tiket') }}">Cek tiket saya</a>
        </nav>
    </main>
</body>
</html>
