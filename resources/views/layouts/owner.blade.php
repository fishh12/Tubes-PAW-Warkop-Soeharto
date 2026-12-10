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
        <a href="{{ route('owner.dashboard') }}" class="ws-wordmark" style="font-size: 1.45rem; color: var(--color-sandstone); text-decoration: none;">
            warkop soeharto
        </a>
        <button type="button" id="mobile-drawer-open" class="mobile-menu-btn" aria-expanded="false" aria-controls="owner-sidebar">
            Menu
        </button>
    </header>

    <div id="sidebar-backdrop" class="sidebar-backdrop" aria-hidden="true"></div>

    <div id="admin-shell" class="admin-shell">
        <aside id="owner-sidebar" class="admin-sidebar" aria-label="Navigasi Panel Owner">
            <div>
                <div class="sidebar-top">
                    <a href="{{ route('owner.dashboard') }}" class="sidebar-brand">
                        <span class="sidebar-brand__wordmark">warkop soeharto</span>
                        <span class="sidebar-brand__sub">Panel Admin / Owner</span>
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

                <nav class="sidebar-nav" aria-label="Menu utama admin">
                    <div class="sidebar-group">
                        <div class="sidebar-group__label">Ringkasan</div>
                        <ul class="sidebar-list">
                            <li>
                                <a href="{{ route('owner.dashboard') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('owner.dashboard')]) @if(request()->routeIs('owner.dashboard')) aria-current="page" @endif title="Dashboard">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><rect x="2" y="2" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/><rect x="10" y="2" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/><rect x="2" y="10" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/><rect x="10" y="10" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Dashboard</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('laporan.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('laporan.index')]) @if(request()->routeIs('laporan.index')) aria-current="page" @endif title="Laporan Penjualan">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M3 15V9m4 6V5m4 10V8m4 7V3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Laporan Penjualan</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('laporan.audit.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('laporan.audit.*')]) @if(request()->routeIs('laporan.audit.*')) aria-current="page" @endif title="Audit Aktivitas">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M4 3h10v12H4z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M7 7h4M7 10h4M7 13h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Audit Aktivitas</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div class="sidebar-group">
                        <div class="sidebar-group__label">Operasional</div>
                        <ul class="sidebar-list">
                            <li>
                                <a href="{{ route('owner.menu.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('owner.menu.*')]) @if(request()->routeIs('owner.menu.*')) aria-current="page" @endif title="Kelola Menu">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M3 6h9v5a4.5 4.5 0 0 1-9 0V6Z" stroke="currentColor" stroke-width="1.6"/><path d="M12 7h2a2 2 0 0 1 0 4h-2M3 15h10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Kelola Menu</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('owner.kategori-menu.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('owner.kategori-menu.*')]) @if(request()->routeIs('owner.kategori-menu.*')) aria-current="page" @endif title="Kategori Menu">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M3 5h12M3 9h12M3 13h8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Kategori Menu</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('owner.meja.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('owner.meja.*')]) @if(request()->routeIs('owner.meja.*')) aria-current="page" @endif title="Meja dan QR">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><rect x="2.5" y="2.5" width="5" height="5" stroke="currentColor" stroke-width="1.6"/><rect x="10.5" y="2.5" width="5" height="5" stroke="currentColor" stroke-width="1.6"/><rect x="2.5" y="10.5" width="5" height="5" stroke="currentColor" stroke-width="1.6"/><path d="M11 11h2v2h-2zm3 3h1.5v1.5H14z" fill="currentColor"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Meja &amp; QR</span>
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
                            <li>
                                <a href="{{ route('dapur.antrean.index') }}" class="sidebar-link" title="Pantau Layar Dapur">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><rect x="2" y="3" width="14" height="10" rx="1.5" stroke="currentColor" stroke-width="1.6"/><path d="M6 16h6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Layar Dapur</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div class="sidebar-group">
                        <div class="sidebar-group__label">Inventori Bahan</div>
                        <ul class="sidebar-list">
                            <li>
                                <a href="{{ route('stok.bahan-baku.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('stok.bahan-baku.index', 'stok.bahan-baku.create', 'stok.bahan-baku.edit')]) @if(request()->routeIs('stok.bahan-baku.index')) aria-current="page" @endif title="Bahan Baku">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M3 6.5L9 3l6 3.5v5L9 15l-6-3.5v-5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Bahan Baku</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('stok.bahan-baku.monitoring') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('stok.bahan-baku.monitoring')]) @if(request()->routeIs('stok.bahan-baku.monitoring')) aria-current="page" @endif title="Monitoring Stok">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M9 3L2.5 14.5h13L9 3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 7.5v3M9 12.5h.01" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Monitoring Stok</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('stok.mutasi.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('stok.mutasi.*')]) @if(request()->routeIs('stok.mutasi.*')) aria-current="page" @endif title="Riwayat Mutasi Stok">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M4 6h10m0 0-2.5-2.5M14 6l-2.5 2.5M14 12H4m0 0 2.5-2.5M4 12l2.5 2.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Riwayat Stok</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('stok.supplier.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('stok.supplier.*')]) @if(request()->routeIs('stok.supplier.*')) aria-current="page" @endif title="Supplier">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><rect x="2" y="5" width="9" height="8" rx="1" stroke="currentColor" stroke-width="1.6"/><path d="M11 8h3l2 2.5V13h-5" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Supplier</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div class="sidebar-group">
                        <div class="sidebar-group__label">Tim &amp; Kas</div>
                        <ul class="sidebar-list">
                            <li>
                                <a href="{{ route('owner.users.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('owner.users.*')]) @if(request()->routeIs('owner.users.*')) aria-current="page" @endif title="Akun Staf">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><circle cx="9" cy="6" r="3" stroke="currentColor" stroke-width="1.6"/><path d="M3.5 15a5.5 5.5 0 0 1 11 0" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Akun Staf</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('shift.index') }}" @class(['sidebar-link', 'sidebar-link--active' => request()->routeIs('shift.*')]) @if(request()->routeIs('shift.*')) aria-current="page" @endif title="Shift Kasir">
                                    <span class="sidebar-link__icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><circle cx="9" cy="9" r="6.5" stroke="currentColor" stroke-width="1.6"/><path d="M9 5.5V9l2.5 1.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                    </span>
                                    <span class="sidebar-link__label">Shift Kasir</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>

            <div class="sidebar-foot">
                <div class="sidebar-user">{{ auth()->user()->nama }}</div>
                <div class="sidebar-role">Owner &middot; {{ auth()->user()->username }}</div>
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

            // Restore desktop collapse preference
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
