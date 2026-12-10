@extends('layouts.owner')

@section('title', 'Kelola Meja & QR')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Titik Pemesanan Mandiri</p>
        <h1 class="ws-display-title">Meja &amp; Kode QR</h1>
        <p class="page-head__sub">Pantau keterisian meja secara langsung, cari nomor meja, dan cetak kartu QR tiap meja.</p>
    </div>
    <div class="page-head__actions">
        <a href="{{ route('owner.meja.create') }}" class="btn btn--primary">+ Tambah Meja Baru</a>
    </div>
</div>

<form method="GET" action="{{ route('owner.meja.index') }}" class="filter-bar" aria-label="Cari dan filter meja">
    <div class="form-group">
        <label for="cari" class="form-label">Cari Nomor Meja atau Kode QR</label>
        <input type="search" id="cari" name="cari" class="form-input" value="{{ request('cari') }}" placeholder="Contoh: IN-01, OUT-02, 13">
    </div>
    <div class="form-group">
        <label for="area" class="form-label">Area Meja</label>
        <select id="area" name="area" class="form-select">
            <option value="">Semua area</option>
            <option value="indoor" @selected(request('area') === 'indoor')>Indoor</option>
            <option value="outdoor" @selected(request('area') === 'outdoor')>Outdoor</option>
        </select>
    </div>
    <button type="submit" class="btn btn--espresso">Cari</button>
    @if (request()->filled('cari') || request()->filled('area'))
        <a href="{{ route('owner.meja.index') }}" class="btn btn--ghost">Reset</a>
    @endif
</form>

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Nomor Meja</th>
                <th>Area &amp; Cabang</th>
                <th>Keterisian</th>
                <th>Kode QR</th>
                <th>Pratinjau</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarMeja as $index => $meja)
                @php $terisi = in_array($meja->id, $mejaTerisiIds ?? [], true); @endphp
                <tr>
                    <td class="num">{{ $index + 1 }}</td>
                    <td><strong class="ws-mono" style="font-size: 1rem;">Meja {{ $meja->nomor_meja }}</strong></td>
                    <td>
                        <span class="badge badge--neutral">{{ strtoupper($meja->area) }}</span>
                        <div style="font-size: 0.78rem; color: var(--color-smoke); margin-top: 3px;">{{ $meja->cabang->nama_cabang ?? '-' }}</div>
                    </td>
                    <td>
                        <span class="badge {{ $terisi ? 'badge--warn' : 'badge--ok' }}">
                            {{ $terisi ? 'Terisi' : 'Kosong' }}
                        </span>
                    </td>
                    <td class="ws-mono" style="font-size: 0.8rem;">{{ $meja->kode_qr }}</td>
                    <td>
                        <div style="display: inline-block; padding: 4px; background: var(--color-bone); border: 1px solid var(--color-driftwood);">
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(58)->margin(0)->generate(route('pelanggan.order', $meja->kode_qr)) !!}
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $meja->aktif ? 'badge--ok' : 'badge--err' }}">
                            {{ $meja->aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a href="{{ route('owner.meja.qr', $meja->id) }}" class="btn btn--outline btn--sm">Cetak QR</a>
                            <a href="{{ route('owner.meja.edit', $meja->id) }}" class="btn btn--ghost btn--sm">Edit</a>
                            <form action="{{ route('owner.meja.destroy', $meja->id) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Yakin ingin menghapus meja ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-state">Belum ada data meja yang cocok. Tambahkan meja baru untuk membuat kode QR.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
