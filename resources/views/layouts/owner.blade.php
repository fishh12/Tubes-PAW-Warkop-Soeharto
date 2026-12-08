<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Owner - Warkop Soeharto')</title>
</head>
<body>
    <header>
        <strong>Warkop Soeharto - Panel Owner</strong>
        <span>({{ auth()->user()->nama }})</span>
        <form method="POST" action="{{ route('logout') }}" style="display:inline;">
            @csrf
            <button type="submit">Logout</button>
        </form>
    </header>

    <nav>
        <a href="{{ route('owner.dashboard') }}">Dashboard</a> |
        <a href="{{ route('owner.cabang.index') }}">Cabang</a> |
        <a href="/owner/users">Akun Staf</a> |
        <a href="/owner/meja">Meja & QR</a> |
        <a href="/owner/kategori-menu">Kategori Menu</a> |
        <a href="/owner/menu">Menu</a>
    </nav>

    <hr>

    <main>
        @if (session('success'))
            <p><strong>Sukses:</strong> {{ session('success') }}</p>
        @endif

        @if (session('error'))
            <p><strong>Error:</strong> {{ session('error') }}</p>
        @endif

        @if ($errors->any())
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        @yield('content')
    </main>
</body>
</html>