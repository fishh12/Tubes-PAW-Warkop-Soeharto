<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'in:hari_ini,tujuh_hari,bulan_ini,rentang'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);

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

        $payments = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->when(!empty($validated['cabang_id']), fn ($q) => $q->where('p.cabang_id', $validated['cabang_id']))
            ->selectRaw('COUNT(DISTINCT pb.id) as jumlah_pembayaran')
            ->selectRaw('COUNT(DISTINCT p.id) as jumlah_pesanan')
            ->selectRaw('COALESCE(SUM(pb.nominal_tagihan), 0) as omzet')
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'tunai' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_tunai")
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'qris_statis' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_qris")
            ->first();

        $laporanHarian = DB::table('v_laporan_harian')
            ->whereBetween('tanggal', [$from, $to])
            ->when(!empty($validated['cabang_id']), fn ($q) => $q->where('cabang_id', $validated['cabang_id']))
            ->orderBy('tanggal')
            ->get();

        $laporanBulanan = DB::table('v_laporan_bulanan')
            ->when(!empty($validated['cabang_id']), fn ($q) => $q->where('cabang_id', $validated['cabang_id']))
            ->orderBy('tahun')->orderBy('bulan')
            ->get();

        $jamRamai = DB::table('pesanan as p')
            ->leftJoin('detail_pesanan as dp', 'dp.pesanan_id', '=', 'p.id')
            ->where('p.status', '!=', 'dibatalkan')
            ->whereBetween('p.waktu_pesan', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->when(!empty($validated['cabang_id']), fn ($q) => $q->where('p.cabang_id', $validated['cabang_id']))
            ->selectRaw('HOUR(p.waktu_pesan) as jam')
            ->selectRaw('COUNT(DISTINCT p.id) as jumlah_pesanan')
            ->selectRaw('COALESCE(SUM(dp.jumlah * dp.harga_satuan), 0) as total_nilai_pesanan')
            ->groupByRaw('HOUR(p.waktu_pesan)')
            ->orderBy('jam')
            ->get();

        $menuTerlaris = DB::table('detail_pesanan as dp')
            ->join('pesanan as p', 'p.id', '=', 'dp.pesanan_id')
            ->join('menu as mn', 'mn.id', '=', 'dp.menu_id')
            ->whereBetween('p.waktu_pesan', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->whereNotIn('p.status', ['menunggu_pembayaran', 'dibatalkan'])
            ->when(!empty($validated['cabang_id']), fn ($q) => $q->where('p.cabang_id', $validated['cabang_id']))
            ->selectRaw('mn.id as menu_id, mn.nama_menu')
            ->selectRaw('SUM(dp.jumlah) as total_terjual')
            ->selectRaw('SUM(dp.jumlah * dp.harga_satuan) as total_pendapatan')
            ->groupBy('mn.id', 'mn.nama_menu')
            ->orderByDesc('total_terjual')
            ->limit(10)
            ->get();

        $stokMenipis = DB::table('v_stok_menipis')
            ->when(!empty($validated['cabang_id']), fn ($q) => $q->where('cabang_id', $validated['cabang_id']))
            ->orderBy('nama_bahan')
            ->get();

        $transaksi = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->join('users as u', 'u.id', '=', 'pb.kasir_id')
            ->leftJoin('shift_kasir as s', 's.id', '=', 'pb.shift_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->when(!empty($validated['cabang_id']), fn ($q) => $q->where('p.cabang_id', $validated['cabang_id']))
            ->select('p.no_pesanan', 'pb.waktu_bayar', 'pb.metode', 'pb.nominal_tagihan', 'u.nama as kasir')
            ->orderByDesc('pb.waktu_bayar')
            ->limit(50)
            ->get();

        $cabangs = Cabang::where('aktif', true)->orderBy('nama_cabang')->get();

        return view('modul4.laporan.index', compact(
            'payments', 'laporanHarian', 'laporanBulanan', 'jamRamai',
            'menuTerlaris', 'stokMenipis', 'transaksi', 'cabangs', 'periode', 'from', 'to'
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

        $transaksi = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->join('users as u', 'u.id', '=', 'pb.kasir_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->when(!empty($validated['cabang_id']), fn ($q) => $q->where('p.cabang_id', $validated['cabang_id']))
            ->select('p.no_pesanan', 'pb.waktu_bayar', 'pb.metode', 'pb.nominal_tagihan', 'u.nama as kasir')
            ->orderByDesc('pb.waktu_bayar')
            ->get();

        $ringkasan = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->when(!empty($validated['cabang_id']), fn ($q) => $q->where('p.cabang_id', $validated['cabang_id']))
            ->selectRaw('COALESCE(SUM(pb.nominal_tagihan), 0) as omzet')
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'tunai' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_tunai")
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'qris_statis' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_qris")
            ->first();

        $pdf = app('dompdf.wrapper')->loadView('modul4.laporan.pdf', compact('transaksi', 'ringkasan', 'from', 'to'));

        return $pdf->download('laporan-warkop-' . $from . '-sd-' . $to . '.pdf');
    }

    public function exportXlsx(Request $request)
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'in:hari_ini,tujuh_hari,bulan_ini,rentang'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);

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

        $transaksi = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->join('users as u', 'u.id', '=', 'pb.kasir_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->when(!empty($validated['cabang_id']), fn ($q) => $q->where('p.cabang_id', $validated['cabang_id']))
            ->select('p.no_pesanan', 'pb.waktu_bayar', 'pb.metode', 'pb.nominal_tagihan', 'u.nama as kasir')
            ->orderByDesc('pb.waktu_bayar')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Penjualan');
        $sheet->fromArray([
            ['Laporan Penjualan Warkop Soeharto'],
            ['Periode', $from . ' sampai ' . $to],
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
            $sheet->fromArray($values, null, 'A' . $rowNumber);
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
            'laporan-warkop-' . $from . '-sd-' . $to . '.xlsx',
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="laporan-warkop-' . $from . '-sd-' . $to . '.xlsx"',
            ]
        )->deleteFileAfterSend(true);
    }

    private function safeSpreadsheetText(?string $value): string
    {
        $value = (string) $value;

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
