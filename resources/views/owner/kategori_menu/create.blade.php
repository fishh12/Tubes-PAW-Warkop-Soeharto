@extends('layouts.owner')

@section('title', 'Tambah Kategori Menu')

@section('content')
    <h2>Tambah Kategori Menu</h2>

    <form action="{{ route('owner.kategori-menu.store') }}" method="POST">
        @csrf

        <p>
            <label for="nama_kategori">Nama Kategori:</label><br>
            <input type="text" id="nama_kategori" name="nama_kategori" value="{{ old('nama_kategori') }}" required>
        </p>

        <p>
            <label for="urutan">Urutan Tampil:</label><br>
            <input type="number" id="urutan" name="urutan" value="{{ old('urutan', 1) }}" min="1" required>
        </p>

        <p>
            <button type="submit">Simpan</button>
            <a href="{{ route('owner.kategori-menu.index') }}">Batal</a>
        </p>
    </form>
@endsection