<?php

use App\Http\Controllers\Owner\CabangController;
use App\Http\Controllers\Owner\KategoriMenuController;
use App\Http\Controllers\Owner\MejaController;
use App\Http\Controllers\Owner\MenuController;
use App\Http\Controllers\Owner\PromoController;
use App\Http\Controllers\Owner\UserController;
use App\Models\Cabang;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', function () {
        $today = now()->toDateString();

        $ringkasanHariIni = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->where('pb.status', 'terverifikasi')
            ->whereDate('pb.waktu_bayar', $today)
            ->selectRaw('COALESCE(SUM(pb.nominal_tagihan), 0) as omzet')
            ->selectRaw('COUNT(DISTINCT p.id) as jumlah_pesanan')
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'tunai' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_tunai")
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'qris_statis' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_qris")
            ->first();

        $menuTerlaris = DB::table('detail_pesanan as dp')
            ->join('pesanan as p', 'p.id', '=', 'dp.pesanan_id')
            ->join('menu as mn', 'mn.id', '=', 'dp.menu_id')
            ->whereNotIn('p.status', ['menunggu_pembayaran', 'dibatalkan'])
            ->selectRaw('mn.nama_menu, SUM(dp.jumlah) as total_terjual, SUM(dp.jumlah * dp.harga_satuan) as total_pendapatan')
            ->groupBy('mn.id', 'mn.nama_menu')
            ->orderByDesc('total_terjual')
            ->limit(6)
            ->get();

        $penjualanPerJam = DB::table('pesanan as p')
            ->leftJoin('detail_pesanan as dp', 'dp.pesanan_id', '=', 'p.id')
            ->where('p.status', '!=', 'dibatalkan')
            ->whereDate('p.waktu_pesan', $today)
            ->selectRaw('HOUR(p.waktu_pesan) as jam, COUNT(DISTINCT p.id) as jumlah_pesanan, COALESCE(SUM(dp.jumlah * dp.harga_satuan), 0) as total_nilai')
            ->groupByRaw('HOUR(p.waktu_pesan)')
            ->orderBy('jam')
            ->get();

        $pesananTerbaru = DB::table('v_pesanan_tagihan as v')
            ->leftJoin('pembayaran as pb', function ($join) {
                $join->on('pb.pesanan_id', '=', 'v.pesanan_id')
                    ->where('pb.status', '=', 'terverifikasi');
            })
            ->select('v.*', 'pb.metode as metode_bayar')
            ->orderByDesc('v.waktu_pesan')
            ->limit(10)
            ->get();

        $stokMenipis = DB::table('v_stok_menipis')
            ->orderBy('stok')
            ->limit(6)
            ->get();

        return view('owner.dashboard', [
            'totalCabang' => Cabang::count(),
            'totalStaf' => User::where('role', '!=', 'owner')->count(),
            'totalMeja' => Meja::count(),
            'totalMenu' => Menu::count(),
            'ringkasanHariIni' => $ringkasanHariIni,
            'menuTerlaris' => $menuTerlaris,
            'penjualanPerJam' => $penjualanPerJam,
            'pesananTerbaru' => $pesananTerbaru,
            'stokMenipis' => $stokMenipis,
        ]);
    })->name('dashboard');

    Route::resource('cabang', CabangController::class)->except(['show']);
    Route::resource('kategori-menu', KategoriMenuController::class)->except(['show']);
    Route::resource('menu', MenuController::class)->except(['show']);
    Route::patch('menu/{menu}/toggle-tersedia', [MenuController::class, 'toggleTersedia'])->name('menu.toggle-tersedia');
    Route::resource('users', UserController::class)->except(['show']);
    Route::patch('users/{user}/toggle-aktif', [UserController::class, 'toggleAktif'])->name('users.toggle-aktif');
    Route::patch('meja/layout', [MejaController::class, 'updateLayout'])->name('meja.layout.update');
    Route::resource('meja', MejaController::class)->except(['show']);
    Route::get('meja/{meja}/qr', [MejaController::class, 'qr'])->name('meja.qr');
    Route::get('meja/{meja}/qr/download', [MejaController::class, 'downloadQr'])->name('meja.qr.download');

    Route::get('promo', [PromoController::class, 'index'])->name('promo.index');
    Route::post('promo', [PromoController::class, 'store'])->name('promo.store');
    Route::put('promo/{promo}', [PromoController::class, 'update'])->name('promo.update');
    Route::patch('promo/{promo}/toggle', [PromoController::class, 'toggle'])->name('promo.toggle');
    Route::delete('promo/{promo}', [PromoController::class, 'destroy'])->name('promo.destroy');
});