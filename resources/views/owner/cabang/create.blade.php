@extends('layouts.owner')

@section('title', 'Tambah Cabang')

@section('content')
    <h2>Tambah Cabang Baru</h2>

    <form action="{{ route('owner.cabang.store') }}" method="POST">
        @csrf

        <p>
            <label for="kode_cabang">Kode Cabang:</label><br>
            <input type="text" id="kode_cabang" name="kode_cabang" value="{{ old('kode_cabang') }}" placeholder="Contoh: WS-PWT-02" required>
        </p>

        <p>
            <label for="nama_cabang">Nama Cabang:</label><br>
            <input type="text" id="nama_cabang" name="nama_cabang" value="{{ old('nama_cabang') }}" required>
        </p>

        <p>
            <label for="alamat">Alamat:</label><br>
            <textarea id="alamat" name="alamat" rows="3" cols="40" required>{{ old('alamat') }}</textarea>
        </p>

        <p>
            <input type="hidden" name="aktif" value="0">
            <label>
                <input type="checkbox" name="aktif" value="1" {{ old('aktif', '1') == '1' ? 'checked' : '' }}>
                Cabang Aktif
            </label>
        </p>

        <p>
            <button type="submit">Simpan</button>
            <a href="{{ route('owner.cabang.index') }}">Batal</a>
        </p>
    </form>
@endsection