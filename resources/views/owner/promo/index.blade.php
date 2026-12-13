@extends('layouts.owner')

@section('title', 'Manajemen Promo & Diskon')

@section('content')
@php
    $jenisBadge = [
        'pelajar' => ['Promo Pelajar', 'badge--corten'],
        'musiman' => ['Promo Musiman', 'badge--warn'],
        'umum'    => ['Promo Umum', 'badge--neutral'],
    ];
@endphp

<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; margin-bottom: var(--sp-4);">
    <div>
        <p class="ws-eyebrow">Pengaturan Diskon &amp; Kampanye</p>
        <h1 class="ws-display-title">Manajemen Promo</h1>
    </div>
</div>

@if (session('success'))
    <div class="ws-card" style="padding: 12px 16px; margin-bottom: var(--sp-4); border-left: 4px solid var(--color-sage, #2e7d32);">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="ws-card" style="padding: 12px 16px; margin-bottom: var(--sp-4); border-left: 4px solid var(--color-crimson, #b91c1c);">
        <strong>Periksa kembali isian promo:</strong>
        <ul style="margin: 6px 0 0 18px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Form Tambah Promo Baru --}}
<section class="ws-card" style="margin-bottom: var(--sp-6);">
    <div class="ws-card__head">
        <h2 class="ws-card__title">Tambah Promo Baru</h2>
    </div>

    <form method="POST" action="{{ route('owner.promo.store') }}">
        @csrf
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
            <div class="form-group">
                <label for="nama_promo" class="form-label">Nama Promo <span class="req">*</span></label>
                <input type="text" id="nama_promo" name="nama_promo" class="form-input" value="{{ old('nama_promo') }}" placeholder="Contoh: Promo Pelajar 15%" required>
            </div>

            <div class="form-group">
                <label for="jenis_promo" class="form-label">Jenis Promo <span class="req">*</span></label>
                <select id="jenis_promo" name="jenis_promo" class="form-select" required>
                    <option value="pelajar" @selected(old('jenis_promo') === 'pelajar')>Promo Pelajar (Jam Tertentu)</option>
                    <option value="musiman" @selected(old('jenis_promo') === 'musiman')>Promo Musiman (Tanggal Tertentu)</option>
                    <option value="umum" @selected(old('jenis_promo', 'umum') === 'umum')>Promo Umum</option>
                </select>
            </div>

            <div class="form-group">
                <label for="tipe_diskon" class="form-label">Tipe Potongan <span class="req">*</span></label>
                <select id="tipe_diskon" name="tipe_diskon" class="form-select" required>
                    <option value="persen" @selected(old('tipe_diskon', 'persen') === 'persen')>Persentase (%)</option>
                    <option value="nominal" @selected(old('tipe_diskon') === 'nominal')>Nominal Rupiah (Rp)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="nilai_diskon" class="form-label">Nilai Diskon <span class="req">*</span></label>
                <input type="number" id="nilai_diskon" name="nilai_diskon" class="form-input ws-mono" value="{{ old('nilai_diskon') }}" min="1" step="0.01" placeholder="15 atau 5000" required>
            </div>

            <div class="form-group">
                <label for="minimal_belanja" class="form-label">Minimal Belanja (Rp)</label>
                <input type="number" id="minimal_belanja" name="minimal_belanja" class="form-input ws-mono" value="{{ old('minimal_belanja', 0) }}" min="0" step="500">
            </div>

            <div class="form-group">
                <label for="maksimal_diskon" class="form-label">Maksimal Potongan (Rp, Opsional)</label>
                <input type="number" id="maksimal_diskon" name="maksimal_diskon" class="form-input ws-mono" value="{{ old('maksimal_diskon') }}" min="0" step="500" placeholder="Kosongkan jika tanpa batas">
            </div>

            <div class="form-group">
                <label for="tanggal_mulai" class="form-label">Tanggal Mulai (Opsional)</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-input" value="{{ old('tanggal_mulai') }}">
            </div>

            <div class="form-group">
                <label for="tanggal_selesai" class="form-label">Tanggal Selesai (Opsional)</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-input" value="{{ old('tanggal_selesai') }}">
            </div>

            <div class="form-group">
                <label for="jam_mulai" class="form-label">Jam Mulai Berlaku (Opsional)</label>
                <input type="time" id="jam_mulai" name="jam_mulai" class="form-input ws-mono" value="{{ old('jam_mulai') }}">
            </div>

            <div class="form-group">
                <label for="jam_selesai" class="form-label">Jam Selesai Berlaku (Opsional)</label>
                <input type="time" id="jam_selesai" name="jam_selesai" class="form-input ws-mono" value="{{ old('jam_selesai') }}">
            </div>
        </div>

        <div class="form-group" style="margin-top: 8px;">
            <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" name="aktif" value="1" checked>
                <span>Langsung aktifkan promo setelah disimpan</span>
            </label>
        </div>

        <button type="submit" class="btn btn--primary">Simpan Promo</button>
    </form>
</section>

{{-- Daftar Promo Terdaftar --}}
<section class="ws-card">
    <div class="ws-card__head">
        <h2 class="ws-card__title">Daftar Promo ({{ $promoList->count() }})</h2>
    </div>

    <div class="table-wrap">
        <table class="ws-table">
            <thead>
                <tr>
                    <th>Nama Promo</th>
                    <th>Jenis</th>
                    <th>Potongan</th>
                    <th>Min. Belanja</th>
                    <th>Periode &amp; Jam Berlaku</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($promoList as $promo)
                    @php
                        [$jText, $jClass] = $jenisBadge[$promo->jenis_promo] ?? [$promo->jenis_promo, 'badge--neutral'];
                    @endphp
                    <tr>
                        <td><strong>{{ $promo->nama_promo }}</strong></td>
                        <td><span class="badge {{ $jClass }}">{{ $jText }}</span></td>
                        <td class="num ws-mono">
                            @if ($promo->tipe_diskon === 'persen')
                                {{ rtrim(rtrim(number_format($promo->nilai_diskon, 2, '.', ''), '0'), '.') }}%
                                @if ($promo->maksimal_diskon)
                                    <br><small style="color: var(--color-smoke);">Maks Rp {{ number_format($promo->maksimal_diskon, 0, ',', '.') }}</small>
                                @endif
                            @else
                                Rp {{ number_format($promo->nilai_diskon, 0, ',', '.') }}
                            @endif
                        </td>
                        <td class="num ws-mono">Rp {{ number_format($promo->minimal_belanja ?? 0, 0, ',', '.') }}</td>
                        <td style="font-size: 0.84rem;">
                            @if ($promo->tanggal_mulai || $promo->tanggal_selesai)
                                <div>Tgl: {{ $promo->tanggal_mulai ?? '...' }} s/d {{ $promo->tanggal_selesai ?? '...' }}</div>
                            @else
                                <div>Tgl: Setiap hari</div>
                            @endif

                            @if ($promo->jam_mulai && $promo->jam_selesai)
                                <div class="ws-mono">Jam: {{ substr($promo->jam_mulai, 0, 5) }} – {{ substr($promo->jam_selesai, 0, 5) }}</div>
                            @else
                                <div>Jam: Sepanjang jam buka</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $promo->aktif ? 'badge--ok' : 'badge--err' }}">
                                {{ $promo->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                <form method="POST" action="{{ route('owner.promo.toggle', $promo->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn--outline btn--sm">
                                        {{ $promo->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('owner.promo.destroy', $promo->id) }}" onsubmit="return confirm('Hapus promo {{ $promo->nama_promo }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada data promo. Tambahkan promo baru melalui form di atas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection