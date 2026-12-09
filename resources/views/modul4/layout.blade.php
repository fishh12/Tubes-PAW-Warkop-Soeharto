<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Modul 4') - Warkop Soeharto</title>
</head>
<body>
    @if(auth()->check() && auth()->user()->role === 'kasir')
        <header>
            <a href="{{ Route::has('kasir.dashboard') ? route('kasir.dashboard') : url('/kasir') }}">Warkop Soeharto — Kasir</a>
        </header>

        <nav>
            <ul>
                <li><a href="{{ Route::has('kasir.dashboard') ? route('kasir.dashboard') : url('/kasir') }}">Dashboard POS</a></li>
                <li><a href="{{ Route::has('kasir.akun-qris.index') ? route('kasir.akun-qris.index') : url('/kasir/akun-qris') }}">Akun QRIS</a></li>
                <li><a href="{{ route('shift.index') }}">Shift Kasir</a></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Logout ({{ auth()->user()->nama }})</button>
                    </form>
                </li>
            </ul>
        </nav>
    @else
        <header>
            <strong>Modul 4 - Shift, Stok &amp; Laporan</strong>
            @auth
                <span>({{ auth()->user()->nama }})</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Keluar</button>
                </form>
            @endauth
        </header>

        <nav>
            @auth
                @if(auth()->user()->role === 'owner')
                    <a href="{{ route('shift.index') }}">Shift</a>
                @endif
                @if(auth()->user()->role === 'owner' || auth()->user()->role === 'dapur_barista')
                    | <a href="{{ route('stok.supplier.index') }}">Supplier</a>
                    | <a href="{{ route('stok.bahan-baku.index') }}">Bahan Baku</a>
                    | <a href="{{ route('stok.mutasi.index') }}">Mutasi Stok</a>
                @endif
                @if(auth()->user()->role === 'owner')
                    | <a href="{{ route('laporan.index') }}">Laporan</a>
                    | <a href="{{ route('laporan.audit.index') }}">Audit Aktivitas</a>
                @endif
            @endauth
        </nav>
    @endif

    <hr>

    <main>
        @if(session('success'))
            <p><strong>Sukses:</strong> {{ session('success') }}</p>
        @endif
        @if(session('error'))
            <p><strong>Error:</strong> {{ session('error') }}</p>
        @endif
        @if($errors->any())
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        @yield('content')
    </main>
</body>
</html>