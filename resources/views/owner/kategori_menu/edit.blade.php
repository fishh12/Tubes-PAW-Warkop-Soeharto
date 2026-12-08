@extends('layouts.owner')

@section('title', 'Edit Kategori Menu')

@section('content')
    <h2>Edit Kategori Menu</h2>

    <form action="{{ route('owner.kategori-menu.update', $kategoriMenu->id) }}" method="POST">
        @csrf
        @method('PUT')

        <p>
            <label for="nama_kategori">Nama Kategori:</label><br>
            <input type="text" id="nama_kategori" name="nama_kategori" value="{{ old('nama_kategori', $kategoriMenu->nama_kategori) }}" required>
        </p>

        <p>
            <label for="urutan">Urutan Tampil:</label><br>
            <input type="number" id="urutan" name="urutan" value="{{ old('urutan', $kategoriMenu->urutan) }}" min="1" required>
        </p>

        <p>
            <button type="submit">Perbarui</button>
            <a href="{{ route('owner.kategori-menu.index') }}">Batal</a>
        </p>
    </form>
@endsection