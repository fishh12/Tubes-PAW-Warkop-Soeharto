@if(auth()->check() && auth()->user()->role === 'owner')
    @extends('layouts.owner')
@elseif(auth()->check() && auth()->user()->role === 'kasir')
    @extends('layouts.kasir')
@else
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Stok Dapur') | Warkop Soeharto</title>
    @include('partials.design-head')
    <link rel="stylesheet" href="{{ asset('css/admin-web.css') }}">
</head>
<body>
    <a href="#dapur-stok-main" class="skip-link">Langsung ke konten stok</a>

    <header class="ws-topbar">
        <div class="ws-topbar__inner">
            <a href="{{ route('dapur.antrean.index') }}" class="ws-topbar__brand">
                <span class="ws-topbar__wordmark">warkop soeharto</span>
                <span class="ws-topbar__role">Dapur &amp; Inventori</span>
            </a>

            <nav class="ws-topbar__nav" aria-label="Navigasi Dapur dan Stok">
                <a href="{{ route('dapur.antrean.index') }}" class="ws-topbar__link">Layar Dapur</a>
                <a href="{{ route('stok.bahan-baku.index') }}" @class(['ws-topbar__link', 'ws-topbar__link--active' => request()->routeIs('stok.bahan-baku.index', 'stok.bahan-baku.create', 'stok.bahan-baku.edit')])>Bahan Baku</a>
                <a href="{{ route('stok.bahan-baku.monitoring') }}" @class(['ws-topbar__link', 'ws-topbar__link--active' => request()->routeIs('stok.bahan-baku.monitoring')])>Monitoring</a>
                <a href="{{ route('stok.mutasi.index') }}" @class(['ws-topbar__link', 'ws-topbar__link--active' => request()->routeIs('stok.mutasi.*')])>Riwayat Stok</a>
                <a href="{{ route('stok.supplier.index') }}" @class(['ws-topbar__link', 'ws-topbar__link--active' => request()->routeIs('stok.supplier.*')])>Supplier</a>
                @auth
                    <span class="ws-topbar__user">{{ auth()->user()->nama }}</span>
                    <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                        @csrf
                        <button type="submit" class="ws-topbar__logout">Keluar</button>
                    </form>
                @endauth
            </nav>
        </div>
    </header>

    <main id="dapur-stok-main" class="admin-main" style="max-width: 1280px; margin: 0 auto;">
        @if(session('success'))
            <div class="alert alert--ok" role="status">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert--err" role="alert">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert--err" role="alert">
                <strong>Periksa kembali input Anda:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
@endif
