<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
    <meta name="description" content="@yield('meta_description', 'Pesan tiket bus online: cari jadwal, bandingkan harga, dan lihat titik naik turun dengan mudah.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    @yield('structured_data')
    <script>document.documentElement.classList.add('js');</script>
    <meta name="theme-color" content="#0e1a2b">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Tiketku">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="@yield('title') — Tiketku">
    <meta property="og:description" content="@yield('meta_description', 'Pesan tiket bus & shuttle antar kota: bandingkan jadwal, pilih kursi, dan terima e-tiket instan.')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:image" content="{{ asset('images/og-tiketku.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body>
    <div class="page-skeleton" data-page-skeleton aria-hidden="true">
        <div class="container skeleton-inner">
            <div class="skeleton skeleton-line skeleton-title"></div>
            <div class="skeleton skeleton-line skeleton-subtitle"></div>
            <div class="skeleton-grid">
                @for ($i = 0; $i < 3; $i++)
                    <div class="skeleton-card">
                        <div class="skeleton skeleton-thumb"></div>
                        <div class="skeleton skeleton-line skeleton-row-wide"></div>
                        <div class="skeleton skeleton-line skeleton-row-mid"></div>
                        <div class="skeleton skeleton-line skeleton-row-short"></div>
                    </div>
                @endfor
            </div>
        </div>
    </div>
    <div class="toast-stack" data-toast-stack aria-live="polite" aria-relevant="additions removals"></div>

    @php($activeMode = request()->query('mode') === 'shuttle' ? 'shuttle' : 'bus')
    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('home') }}" class="brand" aria-label="Tiketku, ke beranda">
                <svg class="brand-mark" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><rect x="1" y="1" width="30" height="30" rx="7" /><path d="M8 11h16M8 16h10M8 21h6" /><circle cx="23" cy="21" r="3" /></svg>
                Tiket<span>ku</span>
            </a>
            <div class="header-actions">
                <div class="mode-switch" role="group" aria-label="Switcher moda transportasi">
                    <a class="mode-option {{ $activeMode === 'bus' ? 'active' : '' }}"
                       href="{{ route('home', ['mode' => 'bus']) }}#cari"
                       @if ($activeMode === 'bus') aria-current="true" @endif>Bus</a>
                    <a class="mode-option {{ $activeMode === 'shuttle' ? 'active' : '' }}"
                       href="{{ route('home', ['mode' => 'shuttle']) }}#cari"
                       @if ($activeMode === 'shuttle') aria-current="true" @endif>Shuttle</a>
                </div>
                <nav>
                    <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
                    <a href="{{ route('home', ['mode' => $activeMode]) }}#cari">Cari Tiket</a>
                    <a href="{{ route('ticket.lookup') }}" @if (request()->routeIs('ticket.*')) aria-current="page" @endif>Cek Tiket</a>
                    @auth
                        <a href="{{ route('account.bookings') }}" @if (request()->routeIs('account.*')) aria-current="page" @endif>Tiket Saya</a>
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.*')) aria-current="page" @endif>Admin</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="nav-form">
                            @csrf
                            <button type="submit" class="nav-link">Keluar</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" @if (request()->routeIs('login', 'register')) aria-current="page" @endif>Masuk</a>
                    @endauth
                </nav>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="site-footer" data-footer>
        <div class="footer-road" aria-hidden="true">
            <svg class="footer-bus" viewBox="0 0 120 48" focusable="false">
                <rect class="bus-body" x="2" y="4" width="112" height="34" rx="8" />
                <rect class="bus-window" x="12" y="10" width="16" height="12" rx="2" /><rect class="bus-window" x="32" y="10" width="16" height="12" rx="2" />
                <rect class="bus-window" x="52" y="10" width="16" height="12" rx="2" /><rect class="bus-window" x="72" y="10" width="16" height="12" rx="2" />
                <rect class="bus-front" x="94" y="10" width="14" height="16" rx="2" />
                <circle class="bus-wheel" cx="26" cy="40" r="6" /><circle class="bus-wheel" cx="92" cy="40" r="6" />
            </svg>
        </div>
        <div class="container footer-inner">
            <div class="footer-brand">
                <strong>Tiket<span>ku</span></strong>
                <span>Bus &amp; shuttle antar kota, satu tempat.</span>
            </div>
            <nav class="footer-links" aria-label="Tautan footer">
                <a href="{{ route('home') }}#cari">Cari tiket</a>
                <a href="{{ route('ticket.lookup') }}">Cek tiket</a>
                <a href="{{ route('sitemap') }}">Peta situs</a>
            </nav>
            <p class="footer-last-stop">Halte terakhir. Terima kasih sudah ikut sampai ujung jalur.</p>
            <span class="footer-copy">&copy; {{ date('Y') }} Tiketku. Semua hak dilindungi.</span>
        </div>
    </footer>

    <script>
        (function () {
            var icons = { success: '✓', error: '×', warning: '!', info: 'i' };
            var loaderDelay = 120;

            function showToast(message, type, duration) {
                if (!message) {
                    return;
                }

                var stack = document.querySelector('[data-toast-stack]');
                if (!stack) {
                    return;
                }

                var kind = icons[type] ? type : 'info';
                var toast = document.createElement('div');
                toast.className = 'toast toast-' + kind;
                toast.setAttribute('role', kind === 'error' || kind === 'warning' ? 'alert' : 'status');

                var icon = document.createElement('span');
                icon.className = 'toast-icon';
                icon.setAttribute('aria-hidden', 'true');
                icon.textContent = icons[kind];

                var copy = document.createElement('span');
                copy.className = 'toast-message';
                copy.textContent = message;

                var close = document.createElement('button');
                close.type = 'button';
                close.className = 'toast-close';
                close.setAttribute('aria-label', 'Tutup notifikasi');
                close.innerHTML = '&times;';

                toast.appendChild(icon);
                toast.appendChild(copy);
                toast.appendChild(close);
                stack.appendChild(toast);

                while (stack.children.length > 4) {
                    stack.removeChild(stack.firstElementChild);
                }

                window.requestAnimationFrame(function () {
                    toast.classList.add('is-visible');
                });

                var timer = null;

                function dismiss() {
                    window.clearTimeout(timer);
                    toast.classList.remove('is-visible');
                    window.setTimeout(function () {
                        if (toast.parentNode) {
                            toast.parentNode.removeChild(toast);
                        }
                    }, 220);
                }

                function schedule(ms) {
                    window.clearTimeout(timer);
                    timer = window.setTimeout(dismiss, ms);
                }

                schedule(duration || 4500);
                close.addEventListener('click', dismiss);
                toast.addEventListener('mouseenter', function () { window.clearTimeout(timer); });
                toast.addEventListener('mouseleave', function () { schedule(1200); });
                toast.addEventListener('focusin', function () { window.clearTimeout(timer); });
                toast.addEventListener('focusout', function () { schedule(1200); });
            }

            window.TiketkuToast = { show: showToast };

            function startLoading() {
                document.body.classList.add('is-loading');
                document.body.setAttribute('aria-busy', 'true');
                window.setTimeout(stopLoading, 8000);
            }

            function stopLoading() {
                document.body.classList.remove('is-loading');
                document.body.removeAttribute('aria-busy');
                document.querySelectorAll('.is-busy').forEach(function (button) {
                    button.classList.remove('is-busy');
                });
            }

            function init() {
                document.querySelectorAll('form:not([data-no-loader])').forEach(function (form) {
                    form.addEventListener('submit', function () {
                        var submit = form.querySelector('[type="submit"]');
                        if (submit) {
                            submit.classList.add('is-busy');
                        }
                        window.setTimeout(startLoading, loaderDelay);
                    });
                });

                document.querySelectorAll('[data-toast-source]').forEach(function (node) {
                    var message = node.textContent.trim();
                    if (!message) {
                        return;
                    }
                    showToast(message, node.getAttribute('data-toast-source') || 'info');
                    node.hidden = true;
                });

                window.addEventListener('pageshow', function (event) {
                    if (event.persisted) {
                        stopLoading();
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', init);
            } else {
                init();
            }
        })();
    </script>
    @stack('scripts')
</body>
</html>
