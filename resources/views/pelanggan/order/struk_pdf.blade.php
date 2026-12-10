<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk {{ $ringkasan->no_pesanan }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1F2421; font-size: 12px; margin: 20px; }
        .head { text-align: center; border-bottom: 1px dashed #999; padding-bottom: 10px; margin-bottom: 12px; }
        .head h1 { margin: 0 0 4px; font-size: 18px; color: #8C1D18; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta td { padding: 3px 0; }
        .meta td:last-child { text-align: right; font-weight: bold; }
        .items { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .items th { text-align: left; border-bottom: 1px solid #1F2421; padding: 6px 4px; background: #F7F4EC; color: #8C1D18; }
        .items td { border-bottom: 1px solid #DCD6C8; padding: 6px 4px; }
        .num { text-align: right; }
        .foot { text-align: center; margin-top: 16px; padding-top: 10px; border-top: 1px dashed #999; color: #6C726E; }
    </style>
</head>
<body>
    <div class="head">
        <h1>Warkop Soeharto</h1>
        <div>{{ $ringkasan->nama_cabang }}</div>
        <div>Struk Pembayaran Lunas</div>
    </div>

    <table class="meta">
        <tr><td>No. Antrean</td><td>{{ $ringkasan->no_antrean }}</td></tr>
        <tr><td>No. Pesanan</td><td>{{ $ringkasan->no_pesanan }}</td></tr>
        <tr><td>Pelanggan</td><td>{{ $ringkasan->nama_pelanggan }}</td></tr>
        <tr><td>Meja</td><td>Meja {{ $ringkasan->nomor_meja }} ({{ ucfirst($ringkasan->area_meja) }})</td></tr>
        <tr><td>Waktu Bayar</td><td>{{ $pembayaran->waktu_bayar }}</td></tr>
        <tr><td>Kasir</td><td>{{ $pembayaran->nama_kasir ?? '-' }}</td></tr>
        <tr>
            <td>Metode</td>
            <td>{{ $pembayaran->metode === 'tunai' ? 'Tunai' : 'QRIS Statis (' . ($pembayaran->nama_merchant ?? '-') . ')' }}</td>
        </tr>
        @if ($pembayaran->no_referensi)
            <tr><td>No. Referensi</td><td>{{ $pembayaran->no_referensi }}</td></tr>
        @endif
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Menu</th>
                <th class="num">Qty</th>
                <th class="num">Harga</th>
                <th class="num">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($detailItems as $detail)
                <tr>
                    <td>
                        {{ $detail->menu->nama_menu }}
                        @if ($detail->catatan_item)
                            <br><small>Catatan: {{ $detail->catatan_item }}</small>
                        @endif
                    </td>
                    <td class="num">{{ $detail->jumlah }}</td>
                    <td class="num">Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($detail->jumlah * $detail->harga_satuan, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="meta">
        <tr><td>Total Tagihan</td><td>Rp {{ number_format($pembayaran->nominal_tagihan, 0, ',', '.') }}</td></tr>
        <tr><td>Dibayar</td><td>Rp {{ number_format($pembayaran->nominal_bayar, 0, ',', '.') }}</td></tr>
        <tr><td>Kembalian</td><td>Rp {{ number_format($pembayaran->kembalian, 0, ',', '.') }}</td></tr>
    </table>

    <div class="foot">
        Terima kasih telah berkunjung ke Warkop Soeharto.
    </div>
</body>
</html>
