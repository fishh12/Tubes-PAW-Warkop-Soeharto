@extends('layouts.owner')

@section('title', 'Edit Akun Pengguna')

@section('content')
    <h2>Edit Akun Pengguna</h2>

    <form action="{{ route('owner.users.update', $user->id) }}" method="POST">
        @csrf
        @method('PUT')

        <p>
            <label for="nama">Nama Lengkap:</label><br>
            <input type="text" id="nama" name="nama" value="{{ old('nama', $user->nama) }}" required>
        </p>

        <p>
            <label for="username">Username:</label><br>
            <input type="text" id="username" name="username" value="{{ old('username', $user->username) }}" required>
        </p>

        <p>
            <label for="role">Role:</label><br>
            <select id="role" name="role" required>
                <option value="kasir" {{ old('role', $user->role) === 'kasir' ? 'selected' : '' }}>Kasir</option>
                <option value="dapur_barista" {{ old('role', $user->role) === 'dapur_barista' ? 'selected' : '' }}>Dapur & Barista</option>
                <option value="owner" {{ old('role', $user->role) === 'owner' ? 'selected' : '' }}>Owner</option>
            </select>
        </p>

        <p>
            <label for="cabang_id">Cabang (Wajib untuk Kasir & Dapur/Barista):</label><br>
            <select id="cabang_id" name="cabang_id">
                <option value="">-- Tanpa Cabang (Khusus Owner) --</option>
                @foreach ($daftarCabang as $cabang)
                    <option value="{{ $cabang->id }}" {{ old('cabang_id', $user->cabang_id) == $cabang->id ? 'selected' : '' }}>
                        {{ $cabang->kode_cabang }} - {{ $cabang->nama_cabang }}
                    </option>
                @endforeach
            </select>
        </p>

        <p>
            <label for="password">Password Baru (Kosongkan jika tidak ingin mengganti):</label><br>
            <input type="password" id="password" name="password">
        </p>

        <p>
            <label for="password_confirmation">Konfirmasi Password Baru:</label><br>
            <input type="password" id="password_confirmation" name="password_confirmation">
        </p>

        <p>
            <input type="hidden" name="aktif" value="0">
            <label>
                <input type="checkbox" name="aktif" value="1" {{ old('aktif', $user->aktif) ? 'checked' : '' }}>
                Akun Aktif
            </label>
        </p>

        <p>
            <button type="submit">Perbarui</button>
            <a href="{{ route('owner.users.index') }}">Batal</a>
        </p>
    </form>
@endsection