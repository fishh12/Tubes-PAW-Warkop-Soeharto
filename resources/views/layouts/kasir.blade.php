<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Kasir') - Warkop Soeharto</title>
</head>
<body>
    <header>
        <nav>
            <a href="{{ route('kasir.dashboard') }}">Warkop Soeharto — Kasir</a>
            <ul>
                <li>
                    <a href="{{ route('kasir.dashboard') }}">Dashboard POS</a>
                </li>
                <li>
                    <a href="{{ route('kasir.akun-pembayaran.index') }}">Akun QRIS</a>
                </li>
                <li>
                    <a href="{{ route('shift.index') }}">Shift Kasir</a>
                </li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Logout ({{ Auth::user()->nama }})</button>
                    </form>
                </li>
            </ul>
        </nav>
    </header>

    <main>
        @if (session('success'))
            <div role="alert">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>