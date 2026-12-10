@extends('layouts.kasir')

@section('title', 'Kelola Akun QRIS')

@section('content')
<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; margin-bottom: var(--sp-5);">
    <div>
        <p class="ws-eyebrow">Metode Pembayaran Non-Tunai</p>
        <h1 class="ws-display-title">Akun QRIS Statis Cabang</h1>
    </div>
    <a href="{{ route('kasir.akun-pembayaran.create') }}" class="btn btn--primary">+ Tambah Akun QRIS</a>
</div>

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Gambar QRIS</th>
                <th>Nama Merchant</th>
                <th>Metode</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($akunList as $index => $item)
                <tr>
                    <td class="num">{{ $index + 1 }}</td>
                    <td>
                        @if ($item->gambar_qris && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->gambar_qris))
                            <img src="{{ asset('storage/' . $item->gambar_qris) }}" alt="QRIS {{ $item->nama_merchant }}" width="72" height="72" style="object-fit: contain; border: 1px solid var(--color-driftwood);">
                        @else
                            <span style="color: var(--color-smoke); font-size: 0.8rem;">Belum ada gambar</span>
                        @endif
                    </td>
                    <td><strong>{{ $item->nama_merchant }}</strong></td>
                    <td>QRIS Statis</td>
                    <td>
                        <span class="badge {{ $item->aktif ? 'badge--ok' : 'badge--err' }}">
                            {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a href="{{ route('kasir.akun-pembayaran.edit', $item->id) }}" class="btn btn--outline btn--sm">Edit</a>
                            <form method="POST" action="{{ route('kasir.akun-pembayaran.destroy', $item->id) }}" onsubmit="return confirm('Hapus akun QRIS ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">Belum ada akun QRIS statis terdaftar untuk cabang ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
