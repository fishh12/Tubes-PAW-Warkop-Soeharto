@extends('layouts.owner')

@section('title', 'Edit Menu')

@section('content')
    <h2>Edit Menu</h2>

    <form action="{{ route('owner.menu.update', $menu->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <p>
            <label for="kategori_id">Kategori Menu:</label><br>
            <select id="kategori_id" name="kategori_id" required>
                @foreach ($daftarKategori as $kategori)
                    <option value="{{ $kategori->id }}" {{ old('kategori_id', $menu->kategori_id) == $kategori->id ? 'selected' : '' }}>
                        {{ $kategori->nama_kategori }}
                    </option>
                @endforeach
            </select>
        </p>

        <p>
            <label for="nama_menu">Nama Menu:</label><br>
            <input type="text" id="nama_menu" name="nama_menu" value="{{ old('nama_menu', $menu->nama_menu) }}" required>
        </p>

        <p>
            <label for="deskripsi">Deskripsi (Opsional):</label><br>
            <textarea id="deskripsi" name="deskripsi" rows="3" cols="40">{{ old('deskripsi', $menu->deskripsi) }}</textarea>
        </p>

        <p>
            <label for="harga">Harga (Rp):</label><br>
            <input type="number" id="harga" name="harga" value="{{ old('harga', (int) $menu->harga) }}" min="0" step="500" required>
        </p>

        <p>
            <label for="foto">Ganti Foto Menu (Kosongkan jika tidak diubah):</label><br>
            @if ($menu->foto_path)
                <img src="{{ asset('storage/' . $menu->foto_path) }}" alt="{{ $menu->nama_menu }}" width="80"><br>
            @endif
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
        </p>

        <p>
            <input type="hidden" name="tersedia" value="0">
            <label>
                <input type="checkbox" name="tersedia" value="1" {{ old('tersedia', $menu->tersedia) ? 'checked' : '' }}>
                Tersedia Hari Ini
            </label>
        </p>

        <p>
            <input type="hidden" name="aktif" value="0">
            <label>
                <input type="checkbox" name="aktif" value="1" {{ old('aktif', $menu->aktif) ? 'checked' : '' }}>
                Menu Aktif Ditampilkan
            </label>
        </p>

        <p>
            <button type="submit">Perbarui</button>
            <a href="{{ route('owner.menu.index') }}">Batal</a>
        </p>
    </form>
@endsection