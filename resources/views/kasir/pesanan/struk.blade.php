@extends('layouts.kasir')

@section('title', 'Struk Pembayaran ' . $pesanan->no_pesanan)

@section('content')
@php
    $pembayaran = $pesanan->pembayaran->firstWhere('status', 'terverifikasi') ?? $pesanan->pembayaran->first();
    $tagihanVal = $pembayaran?->nominal_tagihan ?? $pembayaran?->jumlah_tagihan ?? 0;
    $bayarVal = $pembayaran?->nominal_bayar ?? $pembayaran?->jumlah_bayar ?? 0;
    $kembalianVal = $pembayaran?->kembalian ?? 0;
    $refVal = $pembayaran?->no_referensi ?? $pembayaran?->referensi_pembayaran;
@endphp

<div class="no-print" style="max-width: 460px; margin: 0 auto var(--sp-4); display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px;">
    <a href="{{ route('kasir.dashboard') }}" class="btn btn--ghost btn--sm">&larr; Kembali ke POS</a>
    <button type="button" onclick="window.print()" class="btn btn--primary btn--sm">Cetak Struk</button>
</div>

<article class="receipt-paper" aria-label="Struk pembayaran lunas">
    <div class="receipt-paper__head">
        <p class="ws-eyebrow">Struk Pembayaran Lunas</p>
        <h1 style="margin: 0 0 4px; font-family: var(--font-display); font-size: 1.7rem; color: var(--color-corten);">warkop soeharto</h1>
        <div style="font-weight: 700; font-size: 0.9rem;">{{ $pesanan->cabang->nama_cabang }}</div>
        <div style="font-size: 0.78rem; color: var(--color-smoke);">{{ $pesanan->cabang->alamat }}</div>
    </div>

    <dl class="receipt-dl">
        <dt>No. Antrean</dt>
        <dd class="ws-mono" style="font-size: 1.05rem; color: var(--color-corten-deep);">{{ $pesanan->no_antrean }}</dd>

        <dt>No. Pesanan</dt>
        <dd class="ws-mono">{{ $pesanan->no_pesanan }}</dd>

        <dt>Waktu Bayar</dt>
        <dd class="ws-mono">{{ $pembayaran?->waktu_bayar }}</dd>

        <dt>Kasir</dt>
        <dd>{{ $pembayaran?->kasir->nama ?? '-' }}</dd>

        <dt>Pelanggan</dt>
        <dd>{{ $pesanan->nama_pelanggan }}</dd>

        <dt>Meja</dt>
        <dd>{{ $pesanan->meja ? 'Meja ' . $pesanan->meja->nomor_meja . ' (' . ucfirst($pesanan->meja->area) . ')' : 'Takeaway' }}</dd>

        <dt>Status Pesanan</dt>
        <dd>{{ strtoupper(str_replace('_', ' ', $pesanan->status)) }}</dd>
    </dl>

    <div class="table-wrap" style="margin-bottom: var(--sp-4);">
        <table class="ws-table">
            <thead>
                <tr>
                    <th>Menu</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pesanan->detailPesanan as $detail)
                    <tr>
                        <td>
                            <strong>{{ $detail->menu->nama_menu }}</strong>
                            @if ($detail->catatan_item)
                                <div style="font-size: 0.76rem; color: var(--color-smoke);">{{ $detail->catatan_item }}</div>
                            @endif
                        </td>
                        <td class="num">{{ $detail->jumlah }}</td>
                        <td class="num">Rp {{ number_format($detail->jumlah * $detail->harga_satuan, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2">Total Tagihan</th>
                    <th class="num">Rp {{ number_format((float) $tagihanVal, 0, ',', '.') }}</th>
                </tr>
                <tr>
                    <th colspan="2">
                        {{ $pembayaran?->metode === 'tunai' ? 'Tunai' : 'QRIS Statis' }}
                        @if ($pembayaran?->akunPembayaran)
                            ({{ $pembayaran->akunPembayaran->nama_merchant }})
                        @endif
                    </th>
                    <th class="num">Rp {{ number_format((float) $bayarVal, 0, ',', '.') }}</th>
                </tr>
                <tr>
                    <th colspan="2">Kembalian</th>
                    <th class="num">Rp {{ number_format((float) $kembalianVal, 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($refVal)
        <p class="ws-mono" style="font-size: 0.78rem; color: var(--color-smoke); text-align: center; margin: 0 0 8px;">
            Ref. Pembayaran: {{ $refVal }}
        </p>
    @endif

    <p style="text-align: center; font-size: 0.84rem; color: var(--color-smoke); margin: 0;">
        Terima kasih telah berkunjung ke Warkop Soeharto.
    </p>
</article>
@endsection
