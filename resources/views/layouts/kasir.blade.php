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

    <header class="ws-topbar">
        <div class="ws-topbar__inner">
            <a href="{{ route('kasir.dashboard') }}" class="ws-topbar__brand">
                <span class="ws-topbar__wordmark">warkop soeharto</span>
                <span class="ws-topbar__role">Kasir POS</span>
            </a>

            <nav class="ws-topbar__nav" aria-label="Navigasi Kasir">
                <a href="{{ route('kasir.dashboard') }}" @class(['ws-topbar__link', 'ws-topbar__link--active' => request()->routeIs('kasir.dashboard', 'kasir.pesanan.*')])>
                    Dashboard POS
                </a>
                <a href="{{ route('kasir.akun-pembayaran.index') }}" @class(['ws-topbar__link', 'ws-topbar__link--active' => request()->routeIs('kasir.akun-pembayaran.*')])>
                    Akun QRIS
                </a>
                <a href="{{ route('shift.index') }}" @class(['ws-topbar__link', 'ws-topbar__link--active' => request()->routeIs('shift.*')])>
                    Shift Kasir
                </a>
                <a href="{{ route('dapur.antrean.index') }}" class="ws-topbar__link">
                    Pantau Dapur
                </a>
                <span class="ws-topbar__user">{{ Auth::user()->nama }}</span>
                <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" class="ws-topbar__logout">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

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

    @stack('scripts')
</body>
</html>
