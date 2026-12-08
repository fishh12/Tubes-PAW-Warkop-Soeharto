@extends('modul4.layout')
@section('title', 'Dashboard dan Laporan')
@section('content')
<h1>Dashboard dan Laporan Penjualan</h1>
<p>
    <a href="{{ route('laporan.export.pdf', request()->query()) }}">Ekspor PDF</a> |
    <a href="{{ route('laporan.export.xlsx', request()->query()) }}">Ekspor XLSX</a>
</p>

<form method="GET" action="{{ route('laporan.index') }}">
    <p>
        <label for="periode">Periode</label><br>
        <select id="periode" name="periode">
            <option value="hari_ini" @selected($periode === 'hari_ini')>Hari ini</option>
            <option value="tujuh_hari" @selected($periode === 'tujuh_hari')>7 hari terakhir</option>
            <option value="bulan_ini" @selected($periode === 'bulan_ini')>Bulan ini</option>
            <option value="rentang" @selected($periode === 'rentang')>Rentang tanggal</option>
        </select>
    </p>
    <p><label for="dari">Dari</label><br><input id="dari" name="dari" type="date" value="{{ request('dari', $from) }}"></p>
    <p><label for="sampai">Sampai</label><br><input id="sampai" name="sampai" type="date" value="{{ request('sampai', $to) }}"></p>
    <p>
        <label for="cabang_id">Cabang</label><br>
        <select id="cabang_id" name="cabang_id">
            <option value="">Semua cabang</option>
            @foreach($cabangs as $cabang)
                <option value="{{ $cabang->id }}" @selected(request('cabang_id') == $cabang->id)>{{ $cabang->nama_cabang }}</option>
            @endforeach
        </select>
    </p>
    <button type="submit">Tampilkan</button>
</form>

<h2>Ringkasan</h2>
<ul>
    <li>Omzet terverifikasi: Rp {{ number_format((float) $payments->omzet, 2, ',', '.') }}</li>
    <li>Jumlah pembayaran: {{ $payments->jumlah_pembayaran }}</li>
    <li>Jumlah pesanan: {{ $payments->jumlah_pesanan }}</li>
    <li>Total tunai: Rp {{ number_format((float) $payments->total_tunai, 2, ',', '.') }}</li>
    <li>Total QRIS: Rp {{ number_format((float) $payments->total_qris, 2, ',', '.') }}</li>
</ul>

<h2>Laporan Harian</h2>
<table border="1" cellpadding="5" cellspacing="0"><thead><tr><th>Tanggal</th><th>Cabang</th><th>Transaksi</th><th>Tunai</th><th>QRIS</th><th>Omzet</th></tr></thead><tbody>
@forelse($laporanHarian as $row)<tr><td>{{ $row->tanggal }}</td><td>{{ $row->nama_cabang }}</td><td>{{ $row->total_transaksi }}</td><td>Rp {{ number_format((float) $row->total_tunai, 2, ',', '.') }}</td><td>Rp {{ number_format((float) $row->total_qris, 2, ',', '.') }}</td><td>Rp {{ number_format((float) $row->total_omzet, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="6">Tidak ada data.</td></tr>@endforelse
</tbody></table>

<h2>Laporan Bulanan</h2>
<table border="1" cellpadding="5" cellspacing="0"><thead><tr><th>Periode</th><th>Cabang</th><th>Transaksi</th><th>Tunai</th><th>QRIS</th><th>Omzet</th></tr></thead><tbody>
@forelse($laporanBulanan as $row)<tr><td>{{ $row->tahun }}-{{ str_pad($row->bulan, 2, '0', STR_PAD_LEFT) }}</td><td>{{ $row->nama_cabang }}</td><td>{{ $row->total_transaksi }}</td><td>Rp {{ number_format((float) $row->total_tunai, 2, ',', '.') }}</td><td>Rp {{ number_format((float) $row->total_qris, 2, ',', '.') }}</td><td>Rp {{ number_format((float) $row->total_omzet, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="6">Tidak ada data.</td></tr>@endforelse
</tbody></table>

<h2>Jam Ramai</h2>
<table border="1" cellpadding="5" cellspacing="0"><thead><tr><th>Jam</th><th>Jumlah pesanan</th><th>Nilai pesanan</th></tr></thead><tbody>
@forelse($jamRamai as $row)<tr><td>{{ str_pad($row->jam, 2, '0', STR_PAD_LEFT) }}:00</td><td>{{ $row->jumlah_pesanan }}</td><td>Rp {{ number_format((float) $row->total_nilai_pesanan, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="3">Tidak ada data.</td></tr>@endforelse
</tbody></table>

<h2>Menu Terlaris</h2>
<table border="1" cellpadding="5" cellspacing="0"><thead><tr><th>Menu</th><th>Terjual</th><th>Pendapatan</th></tr></thead><tbody>
@forelse($menuTerlaris as $row)<tr><td>{{ $row->nama_menu }}</td><td>{{ $row->total_terjual }}</td><td>Rp {{ number_format((float) $row->total_pendapatan, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="3">Tidak ada data.</td></tr>@endforelse
</tbody></table>

<h2>Stok Menipis</h2>
<table border="1" cellpadding="5" cellspacing="0"><thead><tr><th>Cabang</th><th>Bahan</th><th>Stok</th><th>Batas minimum</th></tr></thead><tbody>
@forelse($stokMenipis as $row)<tr><td>{{ $row->nama_cabang }}</td><td>{{ $row->nama_bahan }}</td><td>{{ $row->stok }}</td><td>{{ $row->batas_minimum }}</td></tr>@empty<tr><td colspan="4">Tidak ada stok menipis.</td></tr>@endforelse
</tbody></table>

<h2>Daftar Transaksi</h2>
<table border="1" cellpadding="5" cellspacing="0"><thead><tr><th>No. pesanan</th><th>Waktu bayar</th><th>Metode</th><th>Nominal</th><th>Kasir</th></tr></thead><tbody>
@forelse($transaksi as $row)<tr><td>{{ $row->no_pesanan }}</td><td>{{ $row->waktu_bayar }}</td><td>{{ $row->metode }}</td><td>Rp {{ number_format((float) $row->nominal_tagihan, 2, ',', '.') }}</td><td>{{ $row->kasir }}</td></tr>@empty<tr><td colspan="5">Tidak ada transaksi.</td></tr>@endforelse
</tbody></table>
@endsection
