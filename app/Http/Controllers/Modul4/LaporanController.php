<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanController extends Controller
{
    private function resolvePeriode(array $validated): array
    {
        $periode = $validated['periode'] ?? 'hari_ini';
        $today = now()->toDateString();
        $from = $today;
        $to = $today;

        if ($periode === 'tujuh_hari') {
            $from = now()->subDays(6)->toDateString();
        } elseif ($periode === 'bulan_ini') {
            $from = now()->startOfMonth()->toDateString();
        } elseif ($periode === 'rentang') {
            $from = $validated['dari'] ?? $today;
            $to = $validated['sampai'] ?? $today;
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
        }

        return [$periode, $from, $to];
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'in:hari_ini,tujuh_hari,bulan_ini,rentang'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);

        [$periode, $from, $to] = $this->resolvePeriode($validated);
        $cabangId = ! empty($validated['cabang_id']) ? (int) $validated['cabang_id'] : null;

        // Ringkasan pembayaran terverifikasi periode aktif
        $payments = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($q) => $q->where('p.cabang_id', $cabangId))
            ->selectRaw('COUNT(DISTINCT pb.id) as jumlah_pembayaran')
            ->selectRaw('COUNT(DISTINCT p.id) as jumlah_pesanan')
            ->selectRaw('COALESCE(SUM(pb.nominal_tagihan), 0) as omzet')
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'tunai' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_tunai")
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'qris_statis' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_qris")
            ->selectRaw('COALESCE(SUM(COALESCE(p.diskon_nominal, 0)), 0) as total_diskon')
            ->selectRaw('COUNT(DISTINCT CASE WHEN p.promo_id IS NOT NULL THEN p.id END) as pesanan_promo')
            ->first();

        // Hitung perbandingan dengan periode sebelumnya (durasi hari yang sama)
        $fromDate = Carbon::parse($from);
        $toDate = Carbon::parse($to);
        $jumlahHari = max(1, $fromDate->diffInDays($toDate) + 1);
        $prevTo = $fromDate->copy()->subDay()->toDateString();
        $prevFrom = $fromDate->copy()->subDays($jumlahHari)->toDateString();

        $prevPayments = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$prevFrom.' 00:00:00', $prevTo.' 23:59:59'])
            ->when($cabangId, fn ($q) => $q->where('p.cabang_id', $cabangId))
            ->selectRaw('COUNT(DISTINCT p.id) as jumlah_pesanan')
            ->selectRaw('COALESCE(SUM(pb.nominal_tagihan), 0) as omzet')
            ->first();

        $omzetSekarang = (float) ($payments->omzet ?? 0);
        $omzetSebelumnya = (float) ($prevPayments->omzet ?? 0);
        $pesananSekarang = (int) ($payments->jumlah_pesanan ?? 0);
        $pesananSebelumnya = (int) ($prevPayments->jumlah_pesanan ?? 0);

        $aov = $pesananSekarang > 0 ? ($omzetSekarang / $pesananSekarang) : 0.0;
        $pertumbuhanOmzetPct = $omzetSebelumnya > 0
            ? round((($omzetSekarang - $omzetSebelumnya) / $omzetSebelumnya) * 100, 1)
            : null;
        $pertumbuhanPesananPct = $pesananSebelumnya > 0
            ? round((($pesananSekarang - $pesananSebelumnya) / $pesananSebelumnya) * 100, 1)
            : null;

        $laporanHarian = DB::table('v_laporan_harian')
            ->whereBetween('tanggal', [$from, $to])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->orderBy('tanggal')
            ->get();

        $laporanBulanan = DB::table('v_laporan_bulanan')
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->get();

        $jamRamai = DB::table('pesanan as p')
            ->leftJoin('detail_pesanan as dp', 'dp.pesanan_id', '=', 'p.id')
            ->where('p.status', '!=', 'dibatalkan')
            ->whereBetween('p.waktu_pesan', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($q) => $q->where('p.cabang_id', $cabangId))
            ->selectRaw('HOUR(p.waktu_pesan) as jam')
            ->selectRaw('COUNT(DISTINCT p.id) as jumlah_pesanan')
            ->selectRaw('COALESCE(SUM(dp.jumlah * dp.harga_satuan), 0) as total_nilai_pesanan')
            ->groupByRaw('HOUR(p.waktu_pesan)')
            ->orderBy('jam')
            ->get();

        $menuTerlaris = DB::table('detail_pesanan as dp')
            ->join('pesanan as p', 'p.id', '=', 'dp.pesanan_id')
            ->join('menu as mn', 'mn.id', '=', 'dp.menu_id')
            ->whereBetween('p.waktu_pesan', [$from.' 00:00:00', $to.' 23:59:59'])
            ->whereNotIn('p.status', ['menunggu_pembayaran', 'dibatalkan'])
            ->when($cabangId, fn ($q) => $q->where('p.cabang_id', $cabangId))
            ->selectRaw('mn.id as menu_id, mn.nama_menu')
            ->selectRaw('SUM(dp.jumlah) as total_terjual')
            ->selectRaw('SUM(dp.jumlah * dp.harga_satuan) as total_pendapatan')
            ->groupBy('mn.id', 'mn.nama_menu')
            ->orderByDesc('total_terjual')
            ->limit(10)
            ->get();

        // Menu aktif dengan penjualan terendah (Slow-moving)
        $menuKurangLaris = DB::table('menu as mn')
            ->join('kategori_menu as km', 'km.id', '=', 'mn.kategori_id')
            ->leftJoin('detail_pesanan as dp', 'dp.menu_id', '=', 'mn.id')
            ->leftJoin('pesanan as p', function ($join) use ($from, $to, $cabangId) {
                $join->on('p.id', '=', 'dp.pesanan_id')
                    ->whereNotIn('p.status', ['menunggu_pembayaran', 'dibatalkan'])
                    ->whereBetween('p.waktu_pesan', [$from.' 00:00:00', $to.' 23:59:59']);
                if ($cabangId) {
                    $join->where('p.cabang_id', $cabangId);
                }
            })
            ->where('mn.aktif', true)
            ->select(
                'mn.id',
                'mn.nama_menu',
                'km.nama_kategori',
                'mn.harga',
                DB::raw('COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN dp.jumlah ELSE 0 END), 0) as total_terjual')
            )
            ->groupBy('mn.id', 'mn.nama_menu', 'km.nama_kategori', 'mn.harga')
            ->orderBy('total_terjual')
            ->orderBy('mn.nama_menu')
            ->limit(5)
            ->get();

        // Kontribusi pendapatan per kategori menu
        $performaKategori = DB::table('detail_pesanan as dp')
            ->join('pesanan as p', 'p.id', '=', 'dp.pesanan_id')
            ->join('pembayaran as pb', function ($join) {
                $join->on('pb.pesanan_id', '=', 'p.id')
                    ->where('pb.status', '=', 'terverifikasi');
            })
            ->join('menu as mn', 'mn.id', '=', 'dp.menu_id')
            ->join('kategori_menu as km', 'km.id', '=', 'mn.kategori_id')
            ->whereBetween('pb.waktu_bayar', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($q) => $q->where('p.cabang_id', $cabangId))
            ->select(
                'km.id',
                'km.nama_kategori',
                DB::raw('COALESCE(SUM(dp.jumlah), 0) as total_porsi'),
                DB::raw('COALESCE(SUM(dp.jumlah * dp.harga_satuan), 0) as total_pendapatan')
            )
            ->groupBy('km.id', 'km.nama_kategori')
            ->orderByDesc('total_pendapatan')
            ->get();

        // Performa promo yang digunakan pelanggan
        $performaPromo = DB::table('pesanan as p')
            ->join('promo as pr', 'pr.id', '=', 'p.promo_id')
            ->join('pembayaran as pb', function ($join) {
                $join->on('pb.pesanan_id', '=', 'p.id')
                    ->where('pb.status', '=', 'terverifikasi');
            })
            ->whereBetween('pb.waktu_bayar', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($q) => $q->where('p.cabang_id', $cabangId))
            ->select(
                'pr.id',
                'pr.nama_promo',
                'pr.kode_promo',
                'pr.jenis_promo',
                DB::raw('COUNT(DISTINCT p.id) as jumlah_transaksi'),
                DB::raw('COALESCE(SUM(p.diskon_nominal), 0) as total_diskon'),
                DB::raw('COALESCE(SUM(pb.nominal_tagihan), 0) as omzet_bersih')
            )
            ->groupBy('pr.id', 'pr.nama_promo', 'pr.kode_promo', 'pr.jenis_promo')
            ->orderByDesc('jumlah_transaksi')
            ->get();

        // Perbandingan kanal order (QR Meja vs Walk-in Kasir)
        $kanalPesanan = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($q) => $q->where('p.cabang_id', $cabangId))
            ->select(
                'p.asal_pesanan',
                DB::raw('COUNT(DISTINCT p.id) as jumlah_pesanan'),
                DB::raw('COALESCE(SUM(pb.nominal_tagihan), 0) as total_omzet')
            )
            ->groupBy('p.asal_pesanan')
            ->orderByDesc('total_omzet')
            ->get();

        // Rekap performa per cabang
        $performaCabang = DB::table('cabang as c')
            ->leftJoin('pesanan as p', 'p.cabang_id', '=', 'c.id')
            ->leftJoin('pembayaran as pb', function ($join) use ($from, $to) {
                $join->on('pb.pesanan_id', '=', 'p.id')
                    ->where('pb.status', '=', 'terverifikasi')
                    ->whereBetween('pb.waktu_bayar', [$from.' 00:00:00', $to.' 23:59:59']);
            })
            ->where('c.aktif', true)
            ->when($cabangId, fn ($q) => $q->where('c.id', $cabangId))
            ->select(
                'c.id',
                'c.nama_cabang',
                DB::raw('COUNT(DISTINCT pb.id) as jumlah_transaksi'),
                DB::raw('COALESCE(SUM(pb.nominal_tagihan), 0) as total_omzet')
            )
            ->groupBy('c.id', 'c.nama_cabang')
            ->orderByDesc('total_omzet')
            ->get();

        $stokMenipis = DB::table('v_stok_menipis')
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->orderBy('nama_bahan')
            ->get();

        $transaksi = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->join('users as u', 'u.id', '=', 'pb.kasir_id')
            ->leftJoin('promo as pr', 'pr.id', '=', 'p.promo_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($q) => $q->where('p.cabang_id', $cabangId))
            ->select(
                'p.no_pesanan',
                'p.diskon_nominal',
                'pr.kode_promo',
                'pb.waktu_bayar',
                'pb.metode',
                'pb.nominal_tagihan',
                'u.nama as kasir'
            )
            ->orderByDesc('pb.waktu_bayar')
            ->limit(50)
            ->get();

        // Susun rekomendasi bisnis otomatis (Actionable Insights)
        $insights = [];
        $jamPuncak = $jamRamai->sortByDesc('jumlah_pesanan')->first();
        if ($jamPuncak) {
            $jamFmt = str_pad((string) $jamPuncak->jam, 2, '0', STR_PAD_LEFT).':00';
            $insights[] = [
                'judul' => 'Jam Puncak Operasional ('.$jamFmt.')',
                'tipe' => 'info',
                'pesan' => 'Tercatat '.$jamPuncak->jumlah_pesanan.' pesanan pada pukul '.$jamFmt.'. Pastikan stok bahan siap saji dan jadwal barista/kasir optimal sebelum jam tersebut.',
            ];
        }

        $topMenu = $menuTerlaris->first();
        if ($topMenu) {
            $insights[] = [
                'judul' => 'Menu Bintang: '.$topMenu->nama_menu,
                'tipe' => 'ok',
                'pesan' => 'Terjual '.$topMenu->total_terjual.' porsi dengan pendapatan Rp '.number_format((float) $topMenu->total_pendapatan, 0, ',', '.').'. Jaga ketersediaan bahan baku resep menu ini.',
            ];
        }

        if ((int) ($payments->pesanan_promo ?? 0) > 0) {
            $insights[] = [
                'judul' => 'Dampak Promo & Diskon',
                'tipe' => 'info',
                'pesan' => $payments->pesanan_promo.' transaksi memakai promo dengan total potongan Rp '.number_format((float) $payments->total_diskon, 0, ',', '.').'.',
            ];
        }

        if ($stokMenipis->isNotEmpty()) {
            $namaKritis = $stokMenipis->take(3)->pluck('nama_bahan')->implode(', ');
            $insights[] = [
                'judul' => 'Peringatan Restok Bahan ('.$stokMenipis->count().' item)',
                'tipe' => 'warn',
                'pesan' => 'Bahan menipis/habis: '.$namaKritis.'. Segera lakukan pembelian ke supplier agar menu otomatis tidak terhenti.',
            ];
        }

        $cabangs = Cabang::where('aktif', true)->orderBy('nama_cabang')->get();

        return view('modul4.laporan.index', compact(
            'payments',
            'aov',
            'pertumbuhanOmzetPct',
            'pertumbuhanPesananPct',
            'prevFrom',
            'prevTo',
            'laporanHarian',
            'laporanBulanan',
            'jamRamai',
            'menuTerlaris',
            'menuKurangLaris',
            'performaKategori',
            'performaPromo',
            'kanalPesanan',
            'performaCabang',
            'stokMenipis',
            'transaksi',
            'insights',
            'cabangs',
            'periode',
            'from',
            'to'
        ));
    }

    public function exportPdf(Request $request)
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'in:hari_ini,tujuh_hari,bulan_ini,rentang'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);

        [$periode, $from, $to] = $this->resolvePeriode($validated);
        $cabangId = ! empty($validated['cabang_id']) ? (int) $validated['cabang_id'] : null;

        $transaksi = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->join('users as u', 'u.id', '=', 'pb.kasir_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($q) => $q->where('p.cabang_id', $cabangId))
            ->select('p.no_pesanan', 'pb.waktu_bayar', 'pb.metode', 'pb.nominal_tagihan', 'u.nama as kasir')
            ->orderByDesc('pb.waktu_bayar')
            ->get();

        $ringkasan = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($q) => $q->where('p.cabang_id', $cabangId))
            ->selectRaw('COALESCE(SUM(pb.nominal_tagihan), 0) as omzet')
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'tunai' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_tunai")
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'qris_statis' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_qris")
            ->first();

        $pdf = app('dompdf.wrapper')->loadView('modul4.laporan.pdf', compact('transaksi', 'ringkasan', 'from', 'to'));

        return $pdf->download('laporan-warkop-'.$from.'-sd-'.$to.'.pdf');
    }

    public function exportXlsx(Request $request)
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'in:hari_ini,tujuh_hari,bulan_ini,rentang'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);

        [$periode, $from, $to] = $this->resolvePeriode($validated);
        $cabangId = ! empty($validated['cabang_id']) ? (int) $validated['cabang_id'] : null;

        $transaksi = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->join('users as u', 'u.id', '=', 'pb.kasir_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($q) => $q->where('p.cabang_id', $cabangId))
            ->select('p.no_pesanan', 'pb.waktu_bayar', 'pb.metode', 'pb.nominal_tagihan', 'u.nama as kasir')
            ->orderByDesc('pb.waktu_bayar')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Penjualan');
        $sheet->fromArray([
            ['Laporan Penjualan Warkop Soeharto'],
            ['Periode', $from.' sampai '.$to],
            [],
            ['No. pesanan', 'Waktu bayar', 'Metode', 'Nominal', 'Kasir'],
        ], null, 'A1');

        $rowNumber = 5;
        foreach ($transaksi as $row) {
            $values = [
                $this->safeSpreadsheetText($row->no_pesanan),
                $row->waktu_bayar,
                $this->safeSpreadsheetText($row->metode),
                (float) $row->nominal_tagihan,
                $this->safeSpreadsheetText($row->kasir),
            ];
            $sheet->fromArray($values, null, 'A'.$rowNumber);
            $rowNumber++;
        }

        foreach (range('A', 'E') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $temporaryFile = tempnam(sys_get_temp_dir(), 'warkop-xlsx-');
        $writer = new Xlsx($spreadsheet);
        $writer->save($temporaryFile);
        $spreadsheet->disconnectWorksheets();

        return response()->download(
            $temporaryFile,
            'laporan-warkop-'.$from.'-sd-'.$to.'.xlsx',
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="laporan-warkop-'.$from.'-sd-'.$to.'.xlsx"',
            ]
        )->deleteFileAfterSend(true);
    }

    private function safeSpreadsheetText(?string $value): string
    {
        $value = (string) $value;

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }
}