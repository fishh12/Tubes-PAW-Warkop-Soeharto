@extends('modul4.layout')

@section('title', 'Monitoring Stok')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Peringatan Restok</p>
        <h1 class="ws-display-title">Monitoring Stok Bahan</h1>
    </div>
    <div class="page-head__actions">
        <a href="{{ route('stok.mutasi.create') }}" class="btn btn--primary">+ Tambah Stok Masuk</a>
        <a href="{{ route('stok.mutasi.index') }}" class="btn btn--outline">Riwayat Mutasi</a>
    </div>
</div>

<section class="metric-grid">
    <article class="metric-card">
        <div class="metric-card__label">Total Bahan</div>
        <div class="metric-card__val">{{ $summary['total'] }}</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Stok Aman</div>
        <div class="metric-card__val" style="color: var(--status-ok-ink);">{{ $summary['aman'] }}</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Stok Menipis</div>
        <div class="metric-card__val" style="color: var(--status-warn-ink);">{{ $summary['menipis'] }}</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Stok Habis</div>
        <div class="metric-card__val" style="color: var(--status-err-ink);">{{ $summary['habis'] }}</div>
    </article>
</section>

@if (auth()->user()->role === 'owner')
    <form method="GET" action="{{ route('stok.bahan-baku.monitoring') }}" class="filter-bar">
        <div class="form-group">
            <label for="cabang_id" class="form-label">Filter Cabang</label>
            <select id="cabang_id" name="cabang_id" class="form-select">
                <option value="">Semua cabang</option>
                @foreach ($cabangs as $cabang)
                    <option value="{{ $cabang->id }}" @selected(request('cabang_id') == $cabang->id)>{{ $cabang->nama_cabang }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn--espresso">Filter</button>
    </form>
@endif

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>Cabang</th>
                <th>Nama Bahan</th>
                <th>Kategori</th>
                <th>Stok Sekarang</th>
                <th>Batas Minimum</th>
                <th>Selisih Kurang</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($stokMenipis as $item)
                <tr>
                    <td>{{ $item->nama_cabang }}</td>
                    <td><strong>{{ $item->nama_bahan }}</strong></td>
                    <td><span class="badge badge--neutral">{{ ucfirst($item->kategori) }}</span></td>
                    <td class="num">
                        <span class="badge {{ (float) $item->stok == 0 ? 'badge--err' : 'badge--warn' }}">
                            {{ number_format((float) $item->stok, 2, ',', '.') }} {{ $item->satuan }}
                        </span>
                    </td>
                    <td class="num">{{ number_format((float) $item->batas_minimum, 2, ',', '.') }} {{ $item->satuan }}</td>
                    <td class="num">{{ number_format((float) $item->selisih_kurang, 2, ',', '.') }} {{ $item->satuan }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">Semua bahan baku berada di atas batas minimum.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
