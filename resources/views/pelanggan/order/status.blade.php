<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pesanan {{ $ringkasan->no_pesanan }} - Warkop Soeharto</title>
</head>
<body>
    <header>
        <h1>{{ $ringkasan->nama_cabang }}</h1>
        <p>Ringkasan & Status Pesanan</p>
    </header>

    <main>
        <section>
            <h2>Nomor Antrean: {{ $ringkasan->no_antrean }}</h2>
            <p><strong>No. Pesanan:</strong> {{ $ringkasan->no_pesanan }}</p>
            <p><strong>Nama Pelanggan:</strong> {{ $ringkasan->nama_pelanggan }}</p>
            <p><strong>Meja:</strong> {{ $ringkasan->nomor_meja }} ({{ strtoupper($ringkasan->area_meja) }})</p>
            <p><strong>Status Saat Ini:</strong> {{ strtoupper(str_replace('_', ' ', $ringkasan->status)) }}</p>

            @if ($ringkasan->status === 'menunggu_pembayaran')
                <div role="alert">
                    <strong>Silakan menuju ke Kasir untuk melakukan pembayaran (Tunai / QRIS) dengan menyebutkan Nomor Pesanan atau Nomor Antrean di atas.</strong>
                </div>
            @endif
        </section>

        <section>
            <h3>Rincian Item Pesanan</h3>
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Catatan Item</th>
                        <th>Jumlah</th>
                        <th>Harga Satuan</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($detailItems as $detail)
                        <tr>
                            <td>{{ $detail->menu->nama_menu }}</td>
                            <td>{{ $detail->catatan_item ?? '-' }}</td>
                            <td>{{ $detail->jumlah }}</td>
                            <td>Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($detail->jumlah * $detail->harga_satuan, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4">Total Tagihan</th>
                        <th>Rp {{ number_format($ringkasan->total_tagihan, 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </section>

        <div>
            <a href="{{ route('pelanggan.order.status', [$meja->kode_qr, $ringkasan->no_pesanan]) }}">Refresh Status Pesanan</a> |
            <a href="{{ route('pelanggan.order', $meja->kode_qr) }}">Pesan Lagi</a>
        </div>
    </main>
</body>
</html>