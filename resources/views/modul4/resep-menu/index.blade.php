@extends('modul4.layout')

@section('title', 'Resep & Komposisi Bahan Menu')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Otomatisasi Inventori Dapur</p>
        <h1 class="ws-display-title">Resep &amp; Komposisi Bahan Menu</h1>
        <p class="page-head__sub">Atur takaran bahan baku per 1 porsi menu. Stok bahan akan otomatis berkurang saat kasir mengonfirmasi pembayaran.</p>
    </div>
    <div class="page-head__actions">
        <a href="{{ route('stok.bahan-baku.index') }}" class="btn btn--outline">&larr; Daftar Bahan Baku</a>
        <a href="{{ route('stok.mutasi.index') }}" class="btn btn--ghost">Riwayat Mutasi Stok</a>
    </div>
</div>

<section class="metric-grid" aria-label="Ringkasan resep menu">
    <article class="metric-card">
        <div class="metric-card__label">Total Menu Aktif</div>
        <div class="metric-card__val">{{ $totalMenuAktif }}</div>
        <div class="metric-card__hint">Menu yang dijual di POS &amp; QR</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Sudah Memiliki Resep</div>
        <div class="metric-card__val" style="color: var(--status-ok-ink);">{{ $totalMenuBeresep }}</div>
        <div class="metric-card__hint">Pemotongan stok otomatis aktif</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Belum Diatur Resep</div>
        <div class="metric-card__val" style="color: var(--status-warn-ink);">{{ max(0, $totalMenuAktif - $totalMenuBeresep) }}</div>
        <div class="metric-card__hint">Stok tidak berkurang otomatis</div>
    </article>
</section>

<form method="GET" action="{{ route('stok.resep.index') }}" class="filter-bar" aria-label="Filter resep menu">
    <div class="form-group">
        <label for="cari" class="form-label">Cari Nama Menu</label>
        <input id="cari" name="cari" type="search" class="form-input" value="{{ request('cari') }}" placeholder="Contoh: Kopi Susu, Indomie" maxlength="100">
    </div>
    <div class="form-group">
        <label for="kategori_id" class="form-label">Kategori Menu</label>
        <select id="kategori_id" name="kategori_id" class="form-select">
            <option value="">Semua kategori</option>
            @foreach ($kategoris as $kat)
                <option value="{{ $kat->id }}" @selected(request('kategori_id') == $kat->id)>{{ $kat->nama_kategori }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label for="status_resep" class="form-label">Status Komposisi</label>
        <select id="status_resep" name="status_resep" class="form-select">
            <option value="">Semua</option>
            <option value="sudah" @selected(request('status_resep') === 'sudah')>Sudah Ada Resep</option>
            <option value="belum" @selected(request('status_resep') === 'belum')>Belum Ada Resep</option>
        </select>
    </div>
    <button type="submit" class="btn btn--espresso">Filter</button>
    @if (request()->filled('cari') || request()->filled('kategori_id') || request()->filled('status_resep'))
        <a href="{{ route('stok.resep.index') }}" class="btn btn--ghost">Reset</a>
    @endif
</form>

<div style="display: flex; flex-direction: column; gap: 16px;">
    @forelse ($menus as $menu)
        @php
            $estimasiPorsi = null;
            if ($menu->resepBahan->isNotEmpty()) {
                $estimasiPorsi = $menu->resepBahan->map(function ($item) {
                    $stok = (float) ($item->bahanBaku->stok ?? 0);
                    $pakai = (float) $item->jumlah_pakai;
                    return $pakai > 0 ? (int) floor($stok / $pakai) : 0;
                })->min();
            }
        @endphp

        <article class="ws-card">
            <div class="ws-card__head" style="flex-wrap: wrap; gap: 10px;">
                <div>
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
                        <h2 class="ws-card__title" style="margin: 0;">{{ $menu->nama_menu }}</h2>
                        <span class="badge badge--neutral">{{ $menu->kategori->nama_kategori ?? 'Umum' }}</span>
                        @if ($menu->resepBahan->isEmpty())
                            <span class="badge badge--warn">Belum Ada Resep</span>
                        @elseif ($estimasiPorsi <= 0)
                            <span class="badge badge--err">Bahan Tidak Cukup (0 Porsi)</span>
                        @elseif ($estimasiPorsi <= 5)
                            <span class="badge badge--warn">Estimasi Sisa {{ $estimasiPorsi }} Porsi</span>
                        @else
                            <span class="badge badge--ok">Estimasi {{ $estimasiPorsi }} Porsi</span>
                        @endif
                    </div>
                    <p style="margin: 4px 0 0; font-size: 0.82rem; color: var(--color-smoke);">
                        Harga Jual: <strong class="ws-mono">Rp {{ number_format((float) $menu->harga, 0, ',', '.') }}</strong>
                        &middot; Status Menu POS: <strong>{{ $menu->tersedia ? 'Tersedia' : 'Habis' }}</strong>
                    </p>
                </div>
            </div>

            @if ($menu->resepBahan->isNotEmpty())
                <div class="table-wrap" style="margin-bottom: 14px;">
                    <table class="ws-table">
                        <thead>
                            <tr>
                                <th>Bahan Baku</th>
                                <th>Cabang</th>
                                <th>Takaran / Porsi</th>
                                <th>Stok Saat Ini</th>
                                <th>Kapasitas</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($menu->resepBahan as $item)
                                @php
                                    $bahan = $item->bahanBaku;
                                    $stokNow = (float) ($bahan->stok ?? 0);
                                    $pakai = (float) $item->jumlah_pakai;
                                    $kapasitas = $pakai > 0 ? (int) floor($stokNow / $pakai) : 0;
                                @endphp
                                <tr>
                                    <td><strong>{{ $bahan->nama ?? '-' }}</strong></td>
                                    <td>{{ $bahan?->cabang?->nama_cabang ?? '-' }}</td>
                                    <td class="num ws-mono">
                                        <strong>{{ rtrim(rtrim(number_format($pakai, 3, ',', '.'), '0'), ',') }}</strong> {{ $bahan->satuan ?? '' }}
                                    </td>
                                    <td class="num ws-mono">
                                        {{ number_format($stokNow, 2, ',', '.') }} {{ $bahan->satuan ?? '' }}
                                    </td>
                                    <td>
                                        <span class="badge {{ $kapasitas <= 0 ? 'badge--err' : ($kapasitas <= 5 ? 'badge--warn' : 'badge--ok') }}">
                                            {{ $kapasitas }} porsi
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('stok.resep.destroy', [$menu->id, $item->id]) }}" style="margin: 0;" onsubmit="return confirm('Hapus bahan ini dari resep {{ $menu->nama_menu }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <form method="POST" action="{{ route('stok.resep.store', $menu->id) }}" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; background: var(--color-sandstone-tint); padding: 12px; border-radius: var(--radius-input);">
                @csrf
                <div class="form-group" style="margin: 0; flex: 2; min-width: 220px;">
                    <label for="bahan-{{ $menu->id }}" class="form-label">Pilih Bahan Baku</label>
                    <select id="bahan-{{ $menu->id }}" name="bahan_baku_id" class="form-select resep-bahan-select" data-unit-target="unit-hint-{{ $menu->id }}" required>
                        <option value="">-- Pilih bahan baku --</option>
                        @foreach ($bahans as $b)
                            <option value="{{ $b->id }}" data-satuan="{{ $b->satuan }}">
                                {{ $b->nama }} ({{ $b->cabang?->nama_cabang ?? 'Cabang' }} &middot; Stok: {{ number_format((float) $b->stok, 2, ',', '.') }} {{ $b->satuan }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="margin: 0; flex: 1; min-width: 150px;">
                    <label for="takaran-{{ $menu->id }}" class="form-label">
                        Takaran / Porsi <span id="unit-hint-{{ $menu->id }}" class="ws-mono" style="color: var(--color-corten-deep);"></span>
                    </label>
                    <input type="number" id="takaran-{{ $menu->id }}" name="jumlah_pakai" class="form-input ws-mono" step="0.001" min="0.001" placeholder="Contoh: 18" required>
                </div>

                <button type="submit" class="btn btn--primary btn--sm">+ Simpan Bahan</button>
            </form>
        </article>
    @empty
        <div class="ws-card empty-state">
            <h2 class="empty-state__title">Menu Tidak Ditemukan</h2>
            <p class="empty-state__text">Tidak ada menu aktif yang sesuai dengan filter pencarian Anda.</p>
        </div>
    @endforelse
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.resep-bahan-select').forEach((select) => {
        select.addEventListener('change', () => {
            const opt = select.options[select.selectedIndex];
            const satuan = opt ? opt.dataset.satuan : '';
            const target = document.getElementById(select.dataset.unitTarget);
            if (target) {
                target.textContent = satuan ? '(' + satuan + ')' : '';
            }
        });
    });
</script>
@endpush