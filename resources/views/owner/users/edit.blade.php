@extends('layouts.owner')

@section('title', 'Edit Akun Staf')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Akun Staf</p>
        <h1 class="ws-display-title">Edit Akun: {{ $user->nama }}</h1>
    </div>
    <a href="{{ route('owner.users.index') }}" class="btn btn--ghost">&larr; Kembali ke Daftar Staf</a>
</div>

<section class="ws-card" style="max-width: 720px;">
    <form action="{{ route('owner.users.update', $user->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="form-group">
                <label for="nama" class="form-label">Nama Lengkap <span class="req">*</span></label>
                <input type="text" id="nama" name="nama" class="form-input" value="{{ old('nama', $user->nama) }}" required>
                @error('nama') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="username" class="form-label">ID Staf / Username <span class="req">*</span></label>
                <input type="text" id="username" name="username" class="form-input ws-mono" value="{{ old('username', $user->username) }}" required>
                @error('username') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="role" class="form-label">Peran <span class="req">*</span></label>
                <select id="role" name="role" class="form-select" required>
                    <option value="kasir" @selected(old('role', $user->role) === 'kasir')>Kasir</option>
                    <option value="dapur_barista" @selected(old('role', $user->role) === 'dapur_barista')>Dapur &amp; Barista</option>
                    <option value="owner" @selected(old('role', $user->role) === 'owner')>Owner / Admin</option>
                </select>
            </div>

            <div class="form-group">
                <label for="cabang_id" class="form-label">Cabang Penugasan</label>
                <select id="cabang_id" name="cabang_id" class="form-select">
                    <option value="">Tanpa Cabang (Khusus Owner)</option>
                    @foreach ($daftarCabang as $cabang)
                        <option value="{{ $cabang->id }}" @selected(old('cabang_id', $user->cabang_id) == $cabang->id)>
                            {{ $cabang->kode_cabang }} - {{ $cabang->nama_cabang }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi Baru (Kosongkan jika tetap)</label>
                <input type="password" id="password" name="password" class="form-input">
                @error('password') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi Baru</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-input">
            </div>
        </div>

        <input type="hidden" name="aktif" value="0">
        <label class="form-check">
            <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $user->aktif))>
            <span>Status Akun Aktif</span>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan Perubahan</button>
            <a href="{{ route('owner.users.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
