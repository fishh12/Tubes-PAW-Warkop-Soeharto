@extends('layouts.kasir')

@section('title', 'Struk Pembayaran ' . $pesanan->no_pesanan)

@section('content')
<section>
    <div>
        <a href="{{ route('kasir.dashboard') }}">&larr; Kembali ke Dashboard POS</a> |
        <button type="button" onclick="window.print()">Cetak Struk</button>
    </div>

    <hr>

    <article>
        <h2>{{ $pesanan->cabang->nama_cabang }}</h2>
        <p>{{ $pesanan->cabang->alamat }}</p>
        <p><strong>STRUK PEMBAYARAN LUNAS</strong></p>

        <dl>
            <dt>No. Antrean</dt>
            <dd><strong>{{ $pesanan->no_antrean }}</strong></dd>

            <dt>No. Pesanan</dt>
            <dd>{{ $pesanan->no_pesanan }}</dd>

            <dt>Waktu Bayar</dt>
            <dd>{{ $pesanan->pembayaran->waktu_bayar }}</dd>

            <dt>Kasir</dt>
            <dd>{{ $pesanan->pembayaran->kasir->nama ?? '-' }}</dd>

            <dt>Pelanggan</dt>
            <dd>{{ $pesanan->nama_pelanggan }}</dd>

            <dt>Meja</dt>
            <dd>{{ $pesanan->meja ? 'Meja ' . $pesanan->meja->nomor_meja . ' (' . strtoupper($pesanan->meja->area) . ')' : 'Takeaway' }}</dd>

            <dt>Status Pesanan</dt>
            <dd>{{ strtoupper(str_replace('_', ' ', $pesanan->status)) }}</dd>
        </dl>

        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Menu</th>
                    <th>Qty</th>
                    <th>Harga</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pesanan->detailPesanan as $detail)
                    <tr>
                        <td>
                            {{ $detail->menu->nama_menu }}
                            @if ($detail->catatan_item)
                                <br><small>({{ $detail->catatan_item }})</small>
                            @endif
                        </td>
                        <td>{{ $detail->jumlah }}</td>
                        <td>Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($detail->jumlah * $detail->harga_satuan, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3">Total Tagihan</th>
                    <th>Rp {{ number_format($pesanan->pembayaran->jumlah_tagihan, 0, ',', '.') }}</th>
                </tr>
                <tr>
                    <th colspan="3">
                        Metode: {{ $pesanan->pembayaran->metode === 'tunai' ? 'TUNAI' : 'QRIS STATIS' }}
                        @if ($pesanan->pembayaran->akunPembayaran)
                            ({{ $pesanan->pembayaran->akunPembayaran->nama_merchant }})
                        @endif
                    </th>
                    <th>Rp {{ number_format($pesanan->pembayaran->jumlah_bayar, 0, ',', '.') }}</th>
                </tr>
                <tr>
                    <th colspan="3">Kembalian</th>
                    <th>Rp {{ number_format($pesanan->pembayaran->kembalian, 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        </table>

        @if ($pesanan->pembayaran->referensi_pembayaran)
            <p>Ref. Pembayaran: {{ $pesanan->pembayaran->referensi_pembayaran }}</p>
        @endif

        <p>Terima kasih telah berkunjung ke Warkop Soeharto!</p>
    </article>
</section>
@endsection