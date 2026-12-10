@extends('layouts.owner')

@section('title', 'Tambah Akun Staf')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Akun Staf</p>
        <h1 class="ws-display-title">Tambah Akun Staf Baru</h1>
    </div>
    <a href="{{ route('owner.users.index') }}" class="btn btn--ghost">&larr; Kembali ke Daftar Staf</a>
</div>

<section class="ws-card" style="max-width: 720px;">
    <form action="{{ route('owner.users.store') }}" method="POST">
        @csrf

        <div class="form-grid">
            <div class="form-group">
                <label for="nama" class="form-label">Nama Lengkap <span class="req">*</span></label>
                <input type="text" id="nama" name="nama" class="form-input" value="{{ old('nama') }}" placeholder="Nama lengkap staf" required>
                @error('nama') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="username" class="form-label">ID Staf / Username <span class="req">*</span></label>
                <input type="text" id="username" name="username" class="form-input ws-mono" value="{{ old('username') }}" placeholder="Contoh: kasir_01 atau dapur_01" required>
                @error('username') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="role" class="form-label">Peran <span class="req">*</span></label>
                <select id="role" name="role" class="form-select" required>
                    <option value="kasir" @selected(old('role') === 'kasir')>Kasir</option>
                    <option value="dapur_barista" @selected(old('role') === 'dapur_barista')>Dapur &amp; Barista</option>
                    <option value="owner" @selected(old('role') === 'owner')>Owner / Admin</option>
                </select>
            </div>

            <div class="form-group">
                <label for="cabang_id" class="form-label">Cabang Penugasan</label>
                <select id="cabang_id" name="cabang_id" class="form-select">
                    <option value="">Tanpa Cabang (Khusus Owner)</option>
                    @foreach ($daftarCabang as $cabang)
                        <option value="{{ $cabang->id }}" @selected(old('cabang_id') == $cabang->id)>
                            {{ $cabang->kode_cabang }} - {{ $cabang->nama_cabang }}
                        </option>
                    @endforeach
                </select>
                <span class="form-help">Wajib dipilih untuk peran Kasir dan Dapur &amp; Barista.</span>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi (min. 6 karakter) <span class="req">*</span></label>
                <input type="password" id="password" name="password" class="form-input" required>
                @error('password') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi <span class="req">*</span></label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-input" required>
            </div>
        </div>

        <input type="hidden" name="aktif" value="0">
        <label class="form-check">
            <input type="checkbox" name="aktif" value="1" @checked(old('aktif', '1') == '1')>
            <span>Akun Aktif (langsung bisa digunakan login)</span>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan Akun Staf</button>
            <a href="{{ route('owner.users.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
