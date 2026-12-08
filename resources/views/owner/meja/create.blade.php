@extends('layouts.owner')

@section('title', 'Tambah Meja')

@section('content')
    <h2>Tambah Meja Baru</h2>

    <form action="{{ route('owner.meja.store') }}" method="POST">
        @csrf

        <p>
            <label for="cabang_id">Cabang:</label><br>
            <select id="cabang_id" name="cabang_id" required>
                @foreach ($daftarCabang as $cabang)
                    <option value="{{ $cabang->id }}" {{ old('cabang_id') == $cabang->id ? 'selected' : '' }}>
                        {{ $cabang->kode_cabang }} - {{ $cabang->nama_cabang }}
                    </option>
                @endforeach
            </select>
        </p>

        <p>
            <label for="nomor_meja">Nomor Meja (Contoh: IN-03 atau OUT-03):</label><br>
            <input type="text" id="nomor_meja" name="nomor_meja" value="{{ old('nomor_meja') }}" maxlength="15" required>
        </p>

        <p>
            <label for="area">Area Meja:</label><br>
            <select id="area" name="area" required>
                <option value="indoor" {{ old('area') === 'indoor' ? 'selected' : '' }}>Indoor</option>
                <option value="outdoor" {{ old('area') === 'outdoor' ? 'selected' : '' }}>Outdoor</option>
            </select>
        </p>

        <p>
            <input type="hidden" name="aktif" value="0">
            <label>
                <input type="checkbox" name="aktif" value="1" {{ old('aktif', '1') == '1' ? 'checked' : '' }}>
                Meja Aktif
            </label>
        </p>

        <p>
            <button type="submit">Simpan & Generate QR</button>
            <a href="{{ route('owner.meja.index') }}">Batal</a>
        </p>
    </form>
@endsection