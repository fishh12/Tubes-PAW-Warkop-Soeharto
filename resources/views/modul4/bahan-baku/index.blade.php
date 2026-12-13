@extends('modul4.layout')

@section('title', 'Inventori Bahan Baku')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Manajemen Gudang &amp; Dapur</p>
        <h1 class="ws-display-title">Inventori Bahan Baku</h1>
    </div>
    <div class="page-head__actions">
        <a href="{{ route('stok.resep.index') }}" class="btn btn--outline">Resep &amp; Komposisi Menu</a>
        <a href="{{ route('stok.mutasi.create') }}" class="btn btn--outline">+ Catat Mutasi Stok</a>
        <a href="{{ route('stok.bahan-baku.create') }}" class="btn btn--primary">+ Tambah Bahan Baku</a>
    </div>
</div>

<section class="metric-grid" aria-label="Ringkasan inventori bahan">
    <article class="metric-card">
        <div class="metric-card__label">Total Jenis Bahan</div>
        <div class="metric-card__val">{{ $summary['total'] }}</div>
        <div class="metric-card__hint">Terdaftar aktif di cabang</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Stok Menipis</div>
        <div class="metric-card__val" style="color: var(--status-warn-ink);">{{ $summary['menipis'] }}</div>
        <div class="metric-card__hint">Di bawah atau sama dengan batas minimum</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Stok Habis</div>
        <div class="metric-card__val" style="color: var(--status-err-ink);">{{ $summary['habis'] }}</div>
        <div class="metric-card__hint">Segera lakukan restok</div>
    </article>
</section>

<form method="GET" action="{{ route('stok.bahan-baku.index') }}" class="filter-bar" aria-label="Filter bahan baku">
    @if (auth()->user()->role === 'owner')
        <div class="form-group">
            <label for="cabang_id" class="form-label">Cabang</label>
            <select id="cabang_id" name="cabang_id" class="form-select">
                <option value="">Semua cabang</option>
                @foreach ($cabangs as $cabang)
                    <option value="{{ $cabang->id }}" @selected(request('cabang_id') == $cabang->id)>{{ $cabang->nama_cabang }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <div class="form-group">
        <label for="cari" class="form-label">Cari Nama Bahan</label>
        <input id="cari" name="cari" type="search" class="form-input" value="{{ request('cari') }}" placeholder="Contoh: Susu, Biji Kopi" maxlength="100">
    </div>
    <div class="form-group">
        <label for="kategori" class="form-label">Kategori</label>
        <select id="kategori" name="kategori" class="form-select">
            <option value="">Semua</option>
            <option value="basah" @selected(request('kategori') === 'basah')>Basah</option>
            <option value="kering" @selected(request('kategori') === 'kering')>Kering</option>
        </select>
    </div>
    <div class="form-group">
        <label for="status" class="form-label">Status Stok</label>
        <select id="status" name="status" class="form-select">
            <option value="">Semua</option>
            <option value="aman" @selected(request('status') === 'aman')>Aman</option>
            <option value="menipis" @selected(request('status') === 'menipis')>Menipis</option>
            <option value="habis" @selected(request('status') === 'habis')>Habis</option>
        </select>
    </div>
    <button type="submit" class="btn btn--espresso">Filter</button>
</form>

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>ID Bahan</th>
                <th>Nama Bahan</th>
                <th>Kategori</th>
                <th>Stok Saat Ini</th>
                <th>Batas Minimum</th>
                <th>Status</th>
                <th>Cabang</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bahanBakus as $bahan)
                @php
                    $isHabis = (float) $bahan->stok == 0;
                    $isMenipis = ! $isHabis && (float) $bahan->stok <= (float) $bahan->batas_minimum;
                    $statusText = $isHabis ? 'Habis' : ($isMenipis ? 'Menipis' : 'Aman');
                    $statusClass = $isHabis ? 'badge--err' : ($isMenipis ? 'badge--warn' : 'badge--ok');
                @endphp
                <tr>
                    <td class="ws-mono">BHN-{{ str_pad((string) $bahan->id, 3, '0', STR_PAD_LEFT) }}</td>
                    <td><strong>{{ $bahan->nama }}</strong></td>
                    <td><span class="badge badge--neutral">{{ ucfirst($bahan->kategori) }}</span></td>
                    <td class="num"><strong>{{ number_format((float) $bahan->stok, 2, ',', '.') }}</strong> {{ $bahan->satuan }}</td>
                    <td class="num">{{ number_format((float) $bahan->batas_minimum, 2, ',', '.') }} {{ $bahan->satuan }}</td>
                    <td><span class="badge {{ $statusClass }}">{{ $statusText }}</span></td>
                    <td>{{ $bahan->cabang?->nama_cabang ?? '-' }}</td>
                    <td>
                        <div class="table-actions">
                            <a href="{{ route('stok.bahan-baku.edit', $bahan->id) }}" class="btn btn--outline btn--sm">Edit</a>
                            <a href="{{ route('stok.mutasi.index', ['bahan_baku_id' => $bahan->id]) }}" class="btn btn--ghost btn--sm">Riwayat</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-state">Tidak ada bahan baku yang cocok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $bahanBakus->links() }}
@endsection