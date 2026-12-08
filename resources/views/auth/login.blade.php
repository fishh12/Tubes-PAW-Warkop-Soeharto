<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Staf - Warkop Soeharto</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #18181b; color: #f4f4f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .card { background: #27272a; padding: 2rem; border-radius: 12px; width: 100%; max-width: 380px; box-shadow: 0 10px 25px rgba(0,0,0,0.4); }
        h1 { font-size: 1.4rem; margin: 0 0 0.25rem; }
        p { color: #a1a1aa; font-size: 0.9rem; margin: 0 0 1.5rem; }
        label { display: block; font-size: 0.85rem; margin-bottom: 0.4rem; color: #d4d4d8; }
        input { width: 100%; box-sizing: border-box; padding: 0.65rem 0.8rem; border-radius: 8px; border: 1px solid #3f3f46; background: #18181b; color: #fff; margin-bottom: 1rem; }
        button { width: 100%; padding: 0.75rem; border: none; border-radius: 8px; background: #d97706; color: #fff; font-weight: 600; cursor: pointer; }
        button:hover { background: #b45309; }
        .error { background: #7f1d1d; color: #fecaca; padding: 0.65rem; border-radius: 8px; font-size: 0.85rem; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Warkop Soeharto</h1>
        <p>Masuk ke panel operasional staf</p>

        @if ($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Masuk</button>
        </form>
    </div>
</body>
</html>