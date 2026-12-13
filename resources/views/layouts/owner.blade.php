<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Owner') | Warkop Soeharto</title>
    @include('partials.design-head')
    <link rel="stylesheet" href="{{ asset('css/admin-web.css') }}">
</head>
<body>
    <a href="#admin-main" class="skip-link">Langsung ke konten utama</a>

    {{-- Mobile Header Trigger --}}
    <header class="admin-mobile-bar">
        <a href="{{ route('owner.dashboard') }}" class="ws-wordmark" style="text-decoration: none;">
            Warkop Soeharto
        </a>
        <button type="button" id="mobile-drawer-open" class="mobile-menu-btn" aria-expanded="false" aria-controls="owner-sidebar">
            Menu
        </button>
    </header>

    <div id="sidebar-backdrop" class="sidebar-backdrop" aria-hidden="true"></div>

    <div id="admin-shell" class="admin-shell">
        <aside id="owner-sidebar" class="admin-sidebar" aria-label="Navigasi Panel Admin">
            <div>
                <div class="sidebar-top" style="align-items: center;">
                    <a href="{{ route('owner.dashboard') }}" class="sidebar-brand" style="flex-direction: row; align-items: center; gap: 10px;">
                        <span style="width: 30px; height: 30px; border-radius: 50%; background: var(--ws-maroon); color: #FFFFFF; font-size: 13px; font-weight: 900; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">W</span>
                        <span>
                            <span class="sidebar-brand__wordmark" style="display: block; line-height: 1.15;">Warkop Soeharto</span>
                            <span class="sidebar-brand__sub" style="display: block;">Panel Admin</span>
                        </span>
                    </a>
                    <button
                        type="button"
                        id="sidebar-collapse"
                        class="sidebar-collapse-btn sidebar-collapse-btn--desktop"
                        aria-expanded="true"
                        aria-label="Ringkas sidebar navigasi"
                        title="Ringkas / perluas sidebar"
                    >
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <path d="M10 3L5 8l5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <button type="button" id="mobile-drawer-close" class="sidebar-close-mobile" aria-label="Tutup menu navigasi">
                        Tutup
                    </button>
                </div>

                <nav class="sidebar-nav" aria-label="Menu utama admin" style="gap: 4px;">
                    <ul class="sidebar-list" style="gap: 4px;">
                        <li>
                            <a href="{{ route('owner.dashboard') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('owner.dashboard', 'laporan.*')]) @if(request()->routeIs('owner.dashboard', 'laporan.*')) aria-current="page" @endif title="Dashboard &amp; Laporan">
                                <span class="sidebar-link__icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><rect x="2" y="2" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/><rect x="10" y="2" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/><rect x="2" y="10" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/><rect x="10" y="10" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/></svg>
                                </span>
                                <span class="sidebar-link__label">Dashboard &amp; laporan</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('owner.menu.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('owner.menu.*', 'owner.kategori-menu.*')]) @if(request()->routeIs('owner.menu.*', 'owner.kategori-menu.*')) aria-current="page" @endif title="Kelola Menu">
                                <span class="sidebar-link__icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M3 6h9v5a4.5 4.5 0 0 1-9 0V6Z" stroke="currentColor" stroke-width="1.6"/><path d="M12 7h2a2 2 0 0 1 0 4h-2M3 15h10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                </span>
                                <span class="sidebar-link__label">Kelola menu</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('owner.promo.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('owner.promo.*')]) @if(request()->routeIs('owner.promo.*')) aria-current="page" @endif title="Promo &amp; Diskon">
                                <span class="sidebar-link__icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M9.5 2.5H4a1.5 1.5 0 0 0-1.5 1.5v5.5l6.5 6.5 6.5-6.5-6-7Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="6" cy="6" r="1" fill="currentColor"/></svg>
                                </span>
                                <span class="sidebar-link__label">Promo &amp; diskon</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('stok.bahan-baku.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('stok.*')]) @if(request()->routeIs('stok.*')) aria-current="page" @endif title="Inventori Bahan">
                                <span class="sidebar-link__icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M3 6.5L9 3l6 3.5v5L9 15l-6-3.5v-5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                                </span>
                                <span class="sidebar-link__label">Inventori bahan</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('owner.meja.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('owner.meja.*')]) @if(request()->routeIs('owner.meja.*')) aria-current="page" @endif title="Meja &amp; QR">
                                <span class="sidebar-link__icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><rect x="2.5" y="2.5" width="5" height="5" stroke="currentColor" stroke-width="1.6"/><rect x="10.5" y="2.5" width="5" height="5" stroke="currentColor" stroke-width="1.6"/><rect x="2.5" y="10.5" width="5" height="5" stroke="currentColor" stroke-width="1.6"/><path d="M11 11h2v2h-2zm3 3h1.5v1.5H14z" fill="currentColor"/></svg>
                                </span>
                                <span class="sidebar-link__label">Meja &amp; QR</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('owner.users.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('owner.users.*')]) @if(request()->routeIs('owner.users.*')) aria-current="page" @endif title="Akun Staf">
                                <span class="sidebar-link__icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><circle cx="9" cy="6" r="3" stroke="currentColor" stroke-width="1.6"/><path d="M3.5 15a5.5 5.5 0 0 1 11 0" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                </span>
                                <span class="sidebar-link__label">Akun staf</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('owner.cabang.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('owner.cabang.*')]) @if(request()->routeIs('owner.cabang.*')) aria-current="page" @endif title="Cabang">
                                <span class="sidebar-link__icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M3 15V7l6-4 6 4v8H3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M7.5 15v-4h3v4" stroke="currentColor" stroke-width="1.5"/></svg>
                                </span>
                                <span class="sidebar-link__label">Cabang</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <div class="sidebar-foot">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                    <span style="width: 34px; height: 34px; border-radius: 50%; background: var(--ws-green); color: #FFFFFF; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        {{ strtoupper(substr(auth()->user()->nama ?? 'A', 0, 1)) }}
                    </span>
                    <div style="min-width: 0;">
                        <div class="sidebar-user" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ auth()->user()->nama }}</div>
                        <div class="sidebar-role" style="margin: 2px 0 0;">Admin &middot; {{ auth()->user()->username }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn btn--outline btn--sm btn--full" title="Keluar">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <main id="admin-main" class="admin-main">
            @if (session('success'))
                <div class="alert alert--ok" role="status">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="alert alert--err" role="alert">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert--err" role="alert">
                    <strong>Periksa kembali input Anda:</strong>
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
            const shell = document.getElementById('admin-shell');
            const collapseBtn = document.getElementById('sidebar-collapse');
            const sidebar = document.getElementById('owner-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const mobileOpen = document.getElementById('mobile-drawer-open');
            const mobileClose = document.getElementById('mobile-drawer-close');

            if (localStorage.getItem('ws_sidebar_collapsed') === '1' && window.innerWidth > 980) {
                shell.classList.add('is-collapsed');
                if (collapseBtn) collapseBtn.setAttribute('aria-expanded', 'false');
            }

            if (collapseBtn) {
                collapseBtn.addEventListener('click', () => {
                    const collapsed = shell.classList.toggle('is-collapsed');
                    collapseBtn.setAttribute('aria-expanded', String(!collapsed));
                    localStorage.setItem('ws_sidebar_collapsed', collapsed ? '1' : '0');
                });
            }

            function openDrawer() {
                sidebar.classList.add('is-open');
                backdrop.classList.add('is-open');
                mobileOpen.setAttribute('aria-expanded', 'true');
                if (mobileClose) mobileClose.focus();
            }

            function closeDrawer() {
                sidebar.classList.remove('is-open');
                backdrop.classList.remove('is-open');
                mobileOpen.setAttribute('aria-expanded', 'false');
                mobileOpen.focus();
            }

            if (mobileOpen) mobileOpen.addEventListener('click', openDrawer);
            if (mobileClose) mobileClose.addEventListener('click', closeDrawer);
            if (backdrop) backdrop.addEventListener('click', closeDrawer);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && sidebar.classList.contains('is-open')) {
                    closeDrawer();
                }
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>