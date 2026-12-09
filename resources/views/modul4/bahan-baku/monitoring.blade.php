@extends('modul4.layout')
@section('title', 'Monitoring Stok')
@section('content')
<h1>Monitoring Stok</h1>
<p>Total: {{ $summary['total'] }} | Aman: {{ $summary['aman'] }} | Menipis: {{ $summary['menipis'] }} | Habis: {{ $summary['habis'] }}</p>

@if(auth()->user()->role === 'owner')
<form method="GET" action="{{ route('stok.bahan-baku.monitoring') }}">
    <label for="cabang_id">Cabang</label><br>
    <select id="cabang_id" name="cabang_id">
        <option value="">Semua cabang</option>
        @foreach($cabangs as $cabang)
            <option value="{{ $cabang->id }}" @selected(request('cabang_id') == $cabang->id)>{{ $cabang->nama_cabang }}</option>
        @endforeach
    </select>
    <button type="submit">Filter</button>
</form>
@endif

<h2>Stok Menipis atau Habis</h2>
<table border="1" cellpadding="5" cellspacing="0">
    <thead><tr><th>Cabang</th><th>Bahan</th><th>Kategori</th><th>Satuan</th><th>Stok</th><th>Batas minimum</th><th>Selisih kurang</th></tr></thead>
    <tbody>
    @forelse($stokMenipis as $item)
        <tr><td>{{ $item->nama_cabang }}</td><td>{{ $item->nama_bahan }}</td><td>{{ $item->kategori }}</td><td>{{ $item->satuan }}</td><td>{{ number_format((float) $item->stok, 2, ',', '.') }}</td><td>{{ number_format((float) $item->batas_minimum, 2, ',', '.') }}</td><td>{{ number_format((float) $item->selisih_kurang, 2, ',', '.') }}</td></tr>
    @empty
        <tr><td colspan="7">Tidak ada stok menipis atau habis.</td></tr>
    @endforelse
    </tbody>
</table>
<p><a href="{{ route('stok.mutasi.index') }}">Lihat riwayat mutasi</a></p>
@endsection
