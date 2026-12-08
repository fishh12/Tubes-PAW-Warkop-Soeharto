@extends('layouts.owner')

@section('title', 'Tambah Akun Pengguna')

@section('content')
    <h2>Tambah Akun Pengguna Baru</h2>

    <form action="{{ route('owner.users.store') }}" method="POST">
        @csrf

        <p>
            <label for="nama">Nama Lengkap:</label><br>
            <input type="text" id="nama" name="nama" value="{{ old('nama') }}" required>
        </p>

        <p>
            <label for="username">Username:</label><br>
            <input type="text" id="username" name="username" value="{{ old('username') }}" required>
        </p>

        <p>
            <label for="role">Role:</label><br>
            <select id="role" name="role" required>
                <option value="kasir" {{ old('role') === 'kasir' ? 'selected' : '' }}>Kasir</option>
                <option value="dapur_barista" {{ old('role') === 'dapur_barista' ? 'selected' : '' }}>Dapur & Barista</option>
                <option value="owner" {{ old('role') === 'owner' ? 'selected' : '' }}>Owner</option>
            </select>
        </p>

        <p>
            <label for="cabang_id">Cabang (Wajib untuk Kasir & Dapur/Barista):</label><br>
            <select id="cabang_id" name="cabang_id">
                <option value="">-- Tanpa Cabang (Khusus Owner) --</option>
                @foreach ($daftarCabang as $cabang)
                    <option value="{{ $cabang->id }}" {{ old('cabang_id') == $cabang->id ? 'selected' : '' }}>
                        {{ $cabang->kode_cabang }} - {{ $cabang->nama_cabang }}
                    </option>
                @endforeach
            </select>
        </p>

        <p>
            <label for="password">Password (Minimal 6 karakter):</label><br>
            <input type="password" id="password" name="password" required>
        </p>

        <p>
            <label for="password_confirmation">Konfirmasi Password:</label><br>
            <input type="password" id="password_confirmation" name="password_confirmation" required>
        </p>

        <p>
            <input type="hidden" name="aktif" value="0">
            <label>
                <input type="checkbox" name="aktif" value="1" {{ old('aktif', '1') == '1' ? 'checked' : '' }}>
                Akun Aktif
            </label>
        </p>

        <p>
            <button type="submit">Simpan</button>
            <a href="{{ route('owner.users.index') }}">Batal</a>
        </p>
    </form>
@endsection