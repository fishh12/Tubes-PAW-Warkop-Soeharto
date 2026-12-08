@extends('modul4.layout')
@section('title', 'Bahan Baku')
@section('content')
<h1>Bahan Baku</h1>

<p>Total: {{ $summary['total'] }} | Menipis: {{ $summary['menipis'] }} | Habis: {{ $summary['habis'] }}</p>
<p>
    <a href="{{ route('stok.bahan-baku.create') }}">Tambah Bahan Baku</a> |
    <a href="{{ route('stok.bahan-baku.monitoring') }}">Monitoring Stok</a>
</p>

<form method="GET" action="{{ route('stok.bahan-baku.index') }}">
    @if(auth()->user()->role === 'owner')
        <p>
            <label for="cabang_id">Cabang</label><br>
            <select id="cabang_id" name="cabang_id">
                <option value="">Semua cabang</option>
                @foreach($cabangs as $cabang)
                    <option value="{{ $cabang->id }}" @selected(request('cabang_id') == $cabang->id)>{{ $cabang->nama_cabang }}</option>
                @endforeach
            </select>
        </p>
    @endif
    <p><label for="cari">Nama</label><br><input id="cari" name="cari" value="{{ request('cari') }}" maxlength="100"></p>
    <p>
        <label for="kategori">Kategori</label><br>
        <select id="kategori" name="kategori">
            <option value="">Semua</option>
            <option value="basah" @selected(request('kategori') === 'basah')>Basah</option>
            <option value="kering" @selected(request('kategori') === 'kering')>Kering</option>
        </select>
    </p>
    <p>
        <label for="status">Status stok</label><br>
        <select id="status" name="status">
            <option value="">Semua</option>
            <option value="aman" @selected(request('status') === 'aman')>Aman</option>
            <option value="menipis" @selected(request('status') === 'menipis')>Menipis</option>
            <option value="habis" @selected(request('status') === 'habis')>Habis</option>
        </select>
    </p>
    <button type="submit">Filter</button>
</form>

<table border="1" cellpadding="5" cellspacing="0">
    <thead><tr><th>Nama</th><th>Kategori</th><th>Satuan</th><th>Stok</th><th>Batas minimum</th><th>Status</th><th>Cabang</th><th>Aksi</th></tr></thead>
    <tbody>
        @forelse($bahanBakus as $bahan)
            @php
                $status = (float) $bahan->stok == 0 ? 'Habis' : ((float) $bahan->stok <= (float) $bahan->batas_minimum ? 'Menipis' : 'Aman');
            @endphp
            <tr>
                <td>{{ $bahan->nama }}</td>
                <td>{{ $bahan->kategori }}</td>
                <td>{{ $bahan->satuan }}</td>
                <td>{{ number_format((float) $bahan->stok, 2, ',', '.') }}</td>
                <td>{{ number_format((float) $bahan->batas_minimum, 2, ',', '.') }}</td>
                <td>{{ $status }}</td>
                <td>{{ $bahan->cabang?->nama_cabang ?? '-' }}</td>
                <td><a href="{{ route('stok.bahan-baku.edit', $bahan->id) }}">Edit</a></td>
            </tr>
        @empty
            <tr><td colspan="8">Tidak ada bahan baku.</td></tr>
        @endforelse
    </tbody>
</table>

{{ $bahanBakus->links() }}
@endsection
