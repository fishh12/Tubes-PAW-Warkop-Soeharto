@extends('layouts.owner')

@section('title', 'Edit Cabang')

@section('content')
    <h2>Edit Cabang</h2>

    <form action="{{ route('owner.cabang.update', $cabang->id) }}" method="POST">
        @csrf
        @method('PUT')

        <p>
            <label for="kode_cabang">Kode Cabang:</label><br>
            <input type="text" id="kode_cabang" name="kode_cabang" value="{{ old('kode_cabang', $cabang->kode_cabang) }}" required>
        </p>

        <p>
            <label for="nama_cabang">Nama Cabang:</label><br>
            <input type="text" id="nama_cabang" name="nama_cabang" value="{{ old('nama_cabang', $cabang->nama_cabang) }}" required>
        </p>

        <p>
            <label for="alamat">Alamat:</label><br>
            <textarea id="alamat" name="alamat" rows="3" cols="40" required>{{ old('alamat', $cabang->alamat) }}</textarea>
        </p>

        <p>
            <input type="hidden" name="aktif" value="0">
            <label>
                <input type="checkbox" name="aktif" value="1" {{ old('aktif', $cabang->aktif) ? 'checked' : '' }}>
                Cabang Aktif
            </label>
        </p>

        <p>
            <button type="submit">Perbarui</button>
            <a href="{{ route('owner.cabang.index') }}">Batal</a>
        </p>
    </form>
@endsection