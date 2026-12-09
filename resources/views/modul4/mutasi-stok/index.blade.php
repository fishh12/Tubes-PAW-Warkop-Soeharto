@extends('modul4.layout')
@section('title', 'Riwayat Mutasi Stok')
@section('content')
<h1>Riwayat Mutasi Stok</h1>
<p><a href="{{ route('stok.mutasi.create') }}">Tambah Mutasi Stok</a></p>

<form method="GET" action="{{ route('stok.mutasi.index') }}">
    <p>
        <label for="bahan_baku_id">Bahan baku</label><br>
        <select id="bahan_baku_id" name="bahan_baku_id">
            <option value="">Semua bahan</option>
            @foreach($bahans as $bahan)
                <option value="{{ $bahan->id }}" @selected(request('bahan_baku_id') == $bahan->id)>{{ $bahan->nama }}</option>
            @endforeach
        </select>
    </p>
    <p>
        <label for="jenis">Jenis</label><br>
        <select id="jenis" name="jenis">
            <option value="">Semua</option>
            <option value="masuk" @selected(request('jenis') === 'masuk')>Masuk</option>
            <option value="keluar" @selected(request('jenis') === 'keluar')>Keluar</option>
            <option value="penyesuaian" @selected(request('jenis') === 'penyesuaian')>Penyesuaian</option>
        </select>
    </p>
    <p><label for="dari">Dari</label><br><input id="dari" name="dari" type="date" value="{{ request('dari') }}"></p>
    <p><label for="sampai">Sampai</label><br><input id="sampai" name="sampai" type="date" value="{{ request('sampai') }}"></p>
    <button type="submit">Filter</button>
</form>

<table border="1" cellpadding="5" cellspacing="0">
    <thead><tr><th>Waktu</th><th>Bahan</th><th>Jenis</th><th>Jumlah</th><th>Supplier</th><th>Harga beli</th><th>Pencatat</th><th>Keterangan</th></tr></thead>
    <tbody>
        @forelse($mutasis as $mutasi)
            <tr>
                <td>{{ $mutasi->waktu_mutasi?->format('d-m-Y H:i') }}</td>
                <td>{{ $mutasi->bahanBaku?->nama ?? '-' }}</td>
                <td>{{ $mutasi->jenis }}</td>
                <td>{{ number_format((float) $mutasi->jumlah, 2, ',', '.') }} {{ $mutasi->bahanBaku?->satuan }}</td>
                <td>{{ $mutasi->supplier?->nama ?? '-' }}</td>
                <td>{{ $mutasi->harga_beli !== null ? 'Rp ' . number_format((float) $mutasi->harga_beli, 2, ',', '.') : '-' }}</td>
                <td>{{ $mutasi->pencatat?->nama ?? '-' }}</td>
                <td>{{ $mutasi->keterangan ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="8">Belum ada riwayat mutasi.</td></tr>
        @endforelse
    </tbody>
</table>

{{ $mutasis->links() }}
@endsection
