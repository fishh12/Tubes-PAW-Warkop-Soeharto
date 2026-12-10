@extends('modul4.layout')

@section('title', 'Riwayat Perubahan Stok')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Log Masuk, Keluar &amp; Penyesuaian</p>
        <h1 class="ws-display-title">Riwayat Perubahan Stok</h1>
    </div>
    <a href="{{ route('stok.mutasi.create') }}" class="btn btn--primary">+ Catat Mutasi Stok</a>
</div>

<form method="GET" action="{{ route('stok.mutasi.index') }}" class="filter-bar">
    <div class="form-group">
        <label for="bahan_baku_id" class="form-label">Bahan Baku</label>
        <select id="bahan_baku_id" name="bahan_baku_id" class="form-select">
            <option value="">Semua bahan</option>
            @foreach ($bahans as $bahan)
                <option value="{{ $bahan->id }}" @selected(request('bahan_baku_id') == $bahan->id)>{{ $bahan->nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label for="jenis" class="form-label">Jenis Mutasi</label>
        <select id="jenis" name="jenis" class="form-select">
            <option value="">Semua</option>
            <option value="masuk" @selected(request('jenis') === 'masuk')>Masuk</option>
            <option value="keluar" @selected(request('jenis') === 'keluar')>Keluar</option>
            <option value="penyesuaian" @selected(request('jenis') === 'penyesuaian')>Penyesuaian</option>
        </select>
    </div>
    <div class="form-group">
        <label for="dari" class="form-label">Dari</label>
        <input id="dari" name="dari" type="date" class="form-input ws-mono" value="{{ request('dari') }}">
    </div>
    <div class="form-group">
        <label for="sampai" class="form-label">Sampai</label>
        <input id="sampai" name="sampai" type="date" class="form-input ws-mono" value="{{ request('sampai') }}">
    </div>
    <button type="submit" class="btn btn--espresso">Filter</button>
</form>

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Bahan Baku</th>
                <th>Jenis</th>
                <th>Jumlah</th>
                <th>Supplier</th>
                <th>Harga Beli</th>
                <th>Pencatat</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($mutasis as $mutasi)
                @php
                    $jenisBadge = match ($mutasi->jenis) {
                        'masuk' => 'badge--ok',
                        'keluar' => 'badge--err',
                        default => 'badge--warn',
                    };
                @endphp
                <tr>
                    <td class="num">{{ $mutasi->waktu_mutasi?->format('d-m-Y H:i') }}</td>
                    <td><strong>{{ $mutasi->bahanBaku?->nama ?? '-' }}</strong></td>
                    <td><span class="badge {{ $jenisBadge }}">{{ ucfirst($mutasi->jenis) }}</span></td>
                    <td class="num"><strong>{{ number_format((float) $mutasi->jumlah, 2, ',', '.') }}</strong> {{ $mutasi->bahanBaku?->satuan }}</td>
                    <td>{{ $mutasi->supplier?->nama ?? '-' }}</td>
                    <td class="num">{{ $mutasi->harga_beli !== null ? 'Rp ' . number_format((float) $mutasi->harga_beli, 0, ',', '.') : '-' }}</td>
                    <td>{{ $mutasi->pencatat?->nama ?? '-' }}</td>
                    <td>{{ $mutasi->keterangan ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty-state">Belum ada riwayat perubahan stok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $mutasis->links() }}
@endsection
