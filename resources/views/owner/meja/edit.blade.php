@extends('layouts.owner')

@section('title', 'Edit Meja')

@section('content')
    <h2>Edit Meja</h2>

    <form action="{{ route('owner.meja.update', $meja->id) }}" method="POST">
        @csrf
        @method('PUT')

        <p>
            <label for="cabang_id">Cabang:</label><br>
            <select id="cabang_id" name="cabang_id" required>
                @foreach ($daftarCabang as $cabang)
                    <option value="{{ $cabang->id }}" {{ old('cabang_id', $meja->cabang_id) == $cabang->id ? 'selected' : '' }}>
                        {{ $cabang->kode_cabang }} - {{ $cabang->nama_cabang }}
                    </option>
                @endforeach
            </select>
        </p>

        <p>
            <label for="nomor_meja">Nomor Meja:</label><br>
            <input type="text" id="nomor_meja" name="nomor_meja" value="{{ old('nomor_meja', $meja->nomor_meja) }}" maxlength="15" required>
        </p>

        <p>
            <label for="area">Area Meja:</label><br>
            <select id="area" name="area" required>
                <option value="indoor" {{ old('area', $meja->area) === 'indoor' ? 'selected' : '' }}>Indoor</option>
                <option value="outdoor" {{ old('area', $meja->area) === 'outdoor' ? 'selected' : '' }}>Outdoor</option>
            </select>
        </p>

        <p>
            <input type="hidden" name="aktif" value="0">
            <label>
                <input type="checkbox" name="aktif" value="1" {{ old('aktif', $meja->aktif) ? 'checked' : '' }}>
                Meja Aktif
            </label>
        </p>

        <p>
            <button type="submit">Perbarui</button>
            <a href="{{ route('owner.meja.index') }}">Batal</a>
        </p>
    </form>
@endsection