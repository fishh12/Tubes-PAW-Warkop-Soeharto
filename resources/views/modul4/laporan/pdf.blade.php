<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Laporan Penjualan</title></head>
<body>
<h1>Laporan Penjualan Warkop Soeharto</h1>
<p>Periode: {{ $from }} sampai {{ $to }}</p>
<p>Omzet: Rp {{ number_format((float) $ringkasan->omzet, 2, ',', '.') }} | Tunai: Rp {{ number_format((float) $ringkasan->total_tunai, 2, ',', '.') }} | QRIS: Rp {{ number_format((float) $ringkasan->total_qris, 2, ',', '.') }}</p>
<table border="1" cellpadding="5" cellspacing="0">
<thead><tr><th>No. pesanan</th><th>Waktu bayar</th><th>Metode</th><th>Nominal</th><th>Kasir</th></tr></thead>
<tbody>
@forelse($transaksi as $row)<tr><td>{{ $row->no_pesanan }}</td><td>{{ $row->waktu_bayar }}</td><td>{{ $row->metode }}</td><td>Rp {{ number_format((float) $row->nominal_tagihan, 2, ',', '.') }}</td><td>{{ $row->kasir }}</td></tr>@empty<tr><td colspan="5">Tidak ada transaksi.</td></tr>@endforelse
</tbody>
</table>
</body>
</html>
