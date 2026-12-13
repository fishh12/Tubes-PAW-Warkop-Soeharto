<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Kasir') | Warkop Soeharto</title>
    @include('partials.design-head')
    <link rel="stylesheet" href="{{ asset('css/kasir-pos.css') }}">
</head>
<body>
    <a href="#kasir-main" class="skip-link">Langsung ke konten kasir</a>

    <header class="kasir-mobile-bar">
        <a href="{{ route('kasir.dashboard') }}" class="kasir-brand">
            <span class="kasir-brand__badge">W</span>
            <span class="kasir-brand__name">Warkop Soeharto</span>
        </a>
        <button type="button" id="kasir-drawer-open" class="kasir-mobile-btn" aria-expanded="false" aria-controls="kasir-sidebar">
            Menu
        </button>
    </header>

    <div id="kasir-backdrop" class="kasir-backdrop" aria-hidden="true"></div>

    <div class="kasir-shell">
        <aside id="kasir-sidebar" class="kasir-sidebar" aria-label="Navigasi Kasir">
            <div>
                <div class="kasir-sidebar__top">
                    <a href="{{ route('kasir.dashboard') }}" class="kasir-brand">
                        <span class="kasir-brand__badge">W</span>
                        <span>
                            <span class="kasir-brand__name">Warkop Soeharto</span>
                            <span class="kasir-brand__role">Panel Kasir</span>
                        </span>
                    </a>
                    <button type="button" id="kasir-drawer-close" class="kasir-close-mobile">Tutup</button>
                </div>

                <nav class="kasir-nav" aria-label="Menu utama kasir">
                    <a href="{{ route('kasir.dashboard') }}" @class(['kasir-nav__link', 'kasir-nav__link--active' => request()->routeIs('kasir.dashboard', 'kasir.pesanan.*')])>
                        Dashboard POS
                    </a>
                    <a href="{{ route('kasir.akun-pembayaran.index') }}" @class(['kasir-nav__link', 'kasir-nav__link--active' => request()->routeIs('kasir.akun-pembayaran.*')])>
                        Akun QRIS
                    </a>
                    <a href="{{ route('shift.index') }}" @class(['kasir-nav__link', 'kasir-nav__link--active' => request()->routeIs('shift.*')])>
                        Shift Kasir
                    </a>
                </nav>
            </div>

            <div class="kasir-sidebar__foot">
                <div class="kasir-profile">
                    <span class="kasir-profile__avatar">
                        {{ strtoupper(substr(Auth::user()->nama ?? 'K', 0, 1)) }}
                    </span>
                    <div style="min-width: 0;">
                        <div class="kasir-profile__name">{{ Auth::user()->nama }}</div>
                        <div class="kasir-profile__sub">Kasir</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" class="kasir-logout-btn">Keluar</button>
                </form>
            </div>
        </aside>

        <main id="kasir-main" class="pos-wrap">
            @if (session('success'))
                <div class="alert alert--ok" role="status">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="alert alert--err" role="alert">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert--err" role="alert">
                    <strong>Terjadi kesalahan:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        (function () {
            const sidebar = document.getElementById('kasir-sidebar');
            const backdrop = document.getElementById('kasir-backdrop');
            const openBtn = document.getElementById('kasir-drawer-open');
            const closeBtn = document.getElementById('kasir-drawer-close');

            function toggleDrawer(open) {
                sidebar.classList.toggle('is-open', open);
                backdrop.classList.toggle('is-open', open);
                if (openBtn) openBtn.setAttribute('aria-expanded', String(open));
            }

            openBtn?.addEventListener('click', () => toggleDrawer(true));
            closeBtn?.addEventListener('click', () => toggleDrawer(false));
            backdrop?.addEventListener('click', () => toggleDrawer(false));
        })();
    </script>
    @stack('scripts')
</body>
</html>