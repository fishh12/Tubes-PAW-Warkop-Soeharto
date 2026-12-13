<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\Cabang;
use App\Models\LogAktivitas;
use App\Models\MutasiStok;
use App\Models\ShiftKasir;
use App\Models\Supplier;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class Modul4Controller extends Controller
{
    use ApiResponse;

    public function shifts(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['buka', 'tutup'])],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);
        $user = $request->user();
        $query = ShiftKasir::with(['kasir:id,nama', 'cabang:id,nama_cabang']);

        if ($user->role === 'kasir') {
            $query->where('cabang_id', $user->cabang_id)->where('kasir_id', $user->id);
        } elseif (! empty($filters['cabang_id'])) {
            $query->where('cabang_id', $filters['cabang_id']);
        }

        return $this->ok($query
            ->when(! empty($filters['status']), fn ($builder) => $builder->where('status', $filters['status']))
            ->when(! empty($filters['tanggal']), fn ($builder) => $builder->whereDate('waktu_buka', $filters['tanggal']))
            ->latest('waktu_buka')
            ->paginate(20));
    }

    public function openShift(Request $request)
    {
        $user = $request->user();
        abort_unless($user->cabang_id, 403, 'Akun kasir belum terhubung ke cabang.');

        $values = $request->validate([
            'modal_awal' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $shift = DB::transaction(function () use ($user, $values) {
                Cabang::whereKey($user->cabang_id)->lockForUpdate()->firstOrFail();
                $activeShift = ShiftKasir::where('cabang_id', $user->cabang_id)
                    ->where('kasir_id', $user->id)
                    ->where('status', 'buka')
                    ->lockForUpdate()
                    ->first();

                if ($activeShift) {
                    throw new \DomainException('Masih ada shift aktif yang harus ditutup terlebih dahulu.');
                }

                $shift = ShiftKasir::create([
                    'cabang_id' => $user->cabang_id,
                    'kasir_id' => $user->id,
                    'waktu_buka' => now(),
                    'modal_awal' => $values['modal_awal'],
                    'total_tunai_sistem' => 0,
                    'total_qris_sistem' => 0,
                    'status' => 'buka',
                    'catatan' => $values['catatan'] ?? null,
                ]);

                $this->logActivity($user, 'BUKA_SHIFT', 'shift_kasir', $shift->id, null, 'buka | modal_awal='.$values['modal_awal']);

                return $shift->load(['kasir:id,nama', 'cabang:id,nama_cabang']);
            });
        } catch (\DomainException $exception) {
            return $this->fail($exception->getMessage(), 409);
        }

        return $this->ok($shift, 'Shift kasir berhasil dibuka.', 201);
    }

    public function showShift(Request $request, int $shift)
    {
        $query = ShiftKasir::with(['kasir:id,nama', 'cabang:id,nama_cabang'])->whereKey($shift);
        if ($request->user()->role === 'kasir') {
            $query->where('cabang_id', $request->user()->cabang_id)->where('kasir_id', $request->user()->id);
        }

        return $this->ok($query->firstOrFail());
    }

    public function closeShift(Request $request, int $shift)
    {
        $user = $request->user();
        $values = $request->validate([
            'kas_tunai_fisik' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);
        $shiftData = ShiftKasir::whereKey($shift)
            ->where('cabang_id', $user->cabang_id)
            ->where('kasir_id', $user->id)
            ->firstOrFail();

        if ($shiftData->status !== 'buka') {
            return $this->fail('Shift sudah ditutup dan tidak dapat ditutup ulang.', 409);
        }

        try {
            DB::statement('CALL sp_tutup_shift(?, ?, ?)', [$shiftData->id, $values['kas_tunai_fisik'], $values['catatan'] ?? null]);
        } catch (QueryException $exception) {
            $message = $exception->errorInfo[2] ?? 'Penutupan shift gagal.';

            return $this->fail($message, 422);
        }

        return $this->ok(ShiftKasir::with(['kasir:id,nama', 'cabang:id,nama_cabang'])->findOrFail($shiftData->id), 'Shift berhasil ditutup.');
    }

    public function suppliers(Request $request)
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'aktif' => ['nullable', 'in:1,0'],
        ]);
        $query = Supplier::query()
            ->when(! empty($filters['cari']), fn ($builder) => $builder->where(function ($search) use ($filters) {
                $search->where('nama', 'like', '%'.$filters['cari'].'%')
                    ->orWhere('kontak', 'like', '%'.$filters['cari'].'%');
            }))
            ->when(isset($filters['aktif']), fn ($builder) => $builder->where('aktif', $filters['aktif'] === '1'))
            ->orderBy('nama')
            ->paginate(20);

        return $this->ok($query);
    }

    public function storeSupplier(Request $request)
    {
        $values = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:supplier,nama'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['required', 'boolean'],
        ]);
        $supplier = DB::transaction(function () use ($request, $values) {
            $supplier = Supplier::create($values);
            $this->logActivity($request->user(), 'TAMBAH_SUPPLIER', 'supplier', $supplier->id, null, $supplier->nama);

            return $supplier;
        });

        return $this->ok($supplier, 'Supplier berhasil ditambahkan.', 201);
    }

    public function updateSupplier(Request $request, int $supplier)
    {
        $supplierData = Supplier::findOrFail($supplier);
        $required = $request->isMethod('patch') ? 'sometimes' : 'required';
        $values = $request->validate([
            'nama' => [$required, 'string', 'max:100', Rule::unique('supplier', 'nama')->ignore($supplierData->id)],
            'kontak' => [$required, 'nullable', 'string', 'max:50'],
            'alamat' => [$required, 'nullable', 'string', 'max:1000'],
            'aktif' => [$required, 'boolean'],
        ]);
        $oldName = $supplierData->nama;

        DB::transaction(function () use ($request, $supplierData, $values, $oldName) {
            $supplierData->update($values);
            $this->logActivity($request->user(), 'UBAH_SUPPLIER', 'supplier', $supplierData->id, $oldName, $supplierData->nama);
        });

        return $this->ok($supplierData->refresh(), 'Supplier berhasil diperbarui.');
    }

    public function bahanBakus(Request $request)
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', Rule::in(['basah', 'kering'])],
            'status' => ['nullable', Rule::in(['aman', 'menipis', 'habis'])],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);
        $user = $request->user();
        $query = BahanBaku::with('cabang:id,nama_cabang');

        if ($user->role === 'dapur_barista') {
            $query->where('cabang_id', $user->cabang_id);
        } elseif (! empty($filters['cabang_id'])) {
            $query->where('cabang_id', $filters['cabang_id']);
        }

        $query->when(! empty($filters['cari']), fn ($builder) => $builder->where('nama', 'like', '%'.$filters['cari'].'%'))
            ->when(! empty($filters['kategori']), fn ($builder) => $builder->where('kategori', $filters['kategori']));

        match ($filters['status'] ?? null) {
            'habis' => $query->where('stok', 0),
            'menipis' => $query->where('stok', '>', 0)->whereColumn('stok', '<=', 'batas_minimum'),
            'aman' => $query->whereColumn('stok', '>', 'batas_minimum'),
            default => null,
        };

        return $this->ok($query->orderBy('nama')->paginate(20));
    }

    public function storeBahanBaku(Request $request)
    {
        $user = $request->user();
        $branchId = $user->role === 'owner' ? (int) $request->input('cabang_id') : (int) $user->cabang_id;
        $values = $request->validate([
            'cabang_id' => [$user->role === 'owner' ? 'required' : 'prohibited', 'integer', 'exists:cabang,id'],
            'nama' => ['required', 'string', 'max:100', Rule::unique('bahan_baku', 'nama')->where(fn ($query) => $query->where('cabang_id', $branchId))],
            'kategori' => ['required', Rule::in(['basah', 'kering'])],
            'satuan' => ['required', 'string', 'max:20'],
            'batas_minimum' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stok_awal' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'aktif' => ['required', 'boolean'],
        ]);
        $values['nama'] = trim($values['nama']);

        try {
            $bahan = DB::transaction(function () use ($values, $branchId, $user) {
                $bahan = BahanBaku::create([
                    'cabang_id' => $branchId,
                    'nama' => $values['nama'],
                    'kategori' => $values['kategori'],
                    'satuan' => $values['satuan'],
                    'stok' => 0,
                    'batas_minimum' => $values['batas_minimum'],
                    'aktif' => $values['aktif'],
                ]);

                if ((float) $values['stok_awal'] > 0) {
                    MutasiStok::create([
                        'bahan_baku_id' => $bahan->id,
                        'dicatat_oleh' => $user->id,
                        'jenis' => 'masuk',
                        'jumlah' => $values['stok_awal'],
                        'keterangan' => 'Stok awal bahan baku',
                        'waktu_mutasi' => now(),
                    ]);
                }

                $this->logActivity($user, 'TAMBAH_BAHAN_BAKU', 'bahan_baku', $bahan->id, null, $bahan->nama);

                return $bahan->load('cabang:id,nama_cabang');
            });
        } catch (QueryException $exception) {
            return $this->fail('Bahan baku gagal disimpan. Periksa nama dan cabang.', 422);
        }

        return $this->ok($bahan, 'Bahan baku berhasil ditambahkan.', 201);
    }

    public function updateBahanBaku(Request $request, int $bahanBaku)
    {
        $user = $request->user();
        $query = BahanBaku::query();
        if ($user->role === 'dapur_barista') {
            $query->where('cabang_id', $user->cabang_id);
        }
        $bahan = $query->findOrFail($bahanBaku);
        $satuanRules = ['required', 'string', 'max:20'];
        if ($bahan->mutasiStok()->exists()) {
            $satuanRules[] = Rule::in([$bahan->satuan]);
        }
        $required = $request->isMethod('patch') ? 'sometimes' : 'required';

        $values = $request->validate([
            'nama' => [$required, 'string', 'max:100', Rule::unique('bahan_baku', 'nama')->where(fn ($builder) => $builder->where('cabang_id', $bahan->cabang_id))->ignore($bahan->id)],
            'kategori' => [$required, Rule::in(['basah', 'kering'])],
            'satuan' => [$required, ...array_slice($satuanRules, 1)],
            'batas_minimum' => [$required, 'numeric', 'min:0', 'max:99999999.99'],
            'aktif' => [$required, 'boolean'],
        ]);
        if (isset($values['nama'])) {
            $values['nama'] = trim($values['nama']);
        }
        $oldName = $bahan->nama;

        DB::transaction(function () use ($request, $bahan, $values, $oldName) {
            $bahan->update($values);
            $this->logActivity($request->user(), 'UBAH_BAHAN_BAKU', 'bahan_baku', $bahan->id, $oldName, $bahan->nama);
        });

        return $this->ok($bahan->refresh()->load('cabang:id,nama_cabang'), 'Bahan baku berhasil diperbarui.');
    }

    public function mutasiStok(Request $request)
    {
        $filters = $request->validate([
            'bahan_baku_id' => ['nullable', 'integer'],
            'jenis' => ['nullable', Rule::in(['masuk', 'keluar', 'penyesuaian'])],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $user = $request->user();
        $query = MutasiStok::with(['bahanBaku.cabang', 'supplier', 'pencatat:id,nama']);
        if ($user->role === 'dapur_barista') {
            $query->whereHas('bahanBaku', fn ($builder) => $builder->where('cabang_id', $user->cabang_id));
        }

        return $this->ok($query
            ->when(! empty($filters['bahan_baku_id']), fn ($builder) => $builder->where('bahan_baku_id', $filters['bahan_baku_id']))
            ->when(! empty($filters['jenis']), fn ($builder) => $builder->where('jenis', $filters['jenis']))
            ->when(! empty($filters['dari']), fn ($builder) => $builder->whereDate('waktu_mutasi', '>=', $filters['dari']))
            ->when(! empty($filters['sampai']), fn ($builder) => $builder->whereDate('waktu_mutasi', '<=', $filters['sampai']))
            ->latest('waktu_mutasi')->latest('id')->paginate(20));
    }

    public function storeMutasiStok(Request $request)
    {
        $values = $request->validate([
            'bahan_baku_id' => ['required', 'integer', 'exists:bahan_baku,id'],
            'jenis' => ['required', Rule::in(['masuk', 'keluar', 'penyesuaian'])],
            'jumlah' => ['required', 'numeric', 'not_in:0'],
            'supplier_id' => ['nullable', 'integer', 'exists:supplier,id'],
            'harga_beli' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);
        $user = $request->user();
        $bahanQuery = BahanBaku::where('aktif', true);
        if ($user->role === 'dapur_barista') {
            $bahanQuery->where('cabang_id', $user->cabang_id);
        }
        $bahan = $bahanQuery->find($values['bahan_baku_id']);
        if (! $bahan) {
            return $this->fail('Bahan baku tidak tersedia pada cabang Anda.', 404, ['bahan_baku_id' => ['Bahan baku tidak tersedia.']]);
        }
        if ($values['jenis'] !== 'penyesuaian' && (float) $values['jumlah'] < 0) {
            return $this->fail('Jumlah mutasi masuk dan keluar harus positif.', 422, ['jumlah' => ['Jumlah harus lebih besar dari nol.']]);
        }
        if ($values['jenis'] !== 'masuk' && (! empty($values['supplier_id']) || ! empty($values['harga_beli']))) {
            return $this->fail('Supplier dan harga beli hanya berlaku untuk mutasi masuk.', 422);
        }

        try {
            $mutasi = DB::transaction(function () use ($values, $user, $bahan) {
                BahanBaku::whereKey($bahan->id)->lockForUpdate()->firstOrFail();
                $mutasi = MutasiStok::create([
                    'bahan_baku_id' => $bahan->id,
                    'supplier_id' => $values['jenis'] === 'masuk' ? ($values['supplier_id'] ?? null) : null,
                    'dicatat_oleh' => $user->id,
                    'jenis' => $values['jenis'],
                    'jumlah' => $values['jenis'] === 'penyesuaian' ? $values['jumlah'] : abs((float) $values['jumlah']),
                    'harga_beli' => $values['jenis'] === 'masuk' ? ($values['harga_beli'] ?? null) : null,
                    'keterangan' => $values['keterangan'] ?? null,
                    'waktu_mutasi' => now(),
                ]);
                $this->logActivity($user, 'MUTASI_STOK_'.strtoupper($values['jenis']), 'mutasi_stok', $mutasi->id, null, $values['jenis'].' | jumlah='.$values['jumlah']);

                return $mutasi->load(['bahanBaku', 'supplier', 'pencatat:id,nama']);
            });
        } catch (QueryException $exception) {
            return $this->fail('Mutasi ditolak. Pastikan stok mencukupi dan data terkait valid.', 422);
        }

        return $this->ok($mutasi, 'Mutasi stok berhasil dicatat.', 201);
    }

    public function laporan(Request $request)
    {
        $filters = $request->validate([
            'periode' => ['nullable', Rule::in(['hari_ini', 'tujuh_hari', 'bulan_ini', 'rentang'])],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);
        $today = now()->toDateString();
        $from = match ($filters['periode'] ?? 'hari_ini') {
            'tujuh_hari' => now()->subDays(6)->toDateString(),
            'bulan_ini' => now()->startOfMonth()->toDateString(),
            'rentang' => $filters['dari'] ?? $today,
            default => $today,
        };
        $to = ($filters['periode'] ?? 'hari_ini') === 'rentang' ? ($filters['sampai'] ?? $today) : $today;
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $cabangId = $filters['cabang_id'] ?? null;
        $payments = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($query) => $query->where('p.cabang_id', $cabangId))
            ->selectRaw('COUNT(DISTINCT pb.id) as jumlah_pembayaran')
            ->selectRaw('COUNT(DISTINCT p.id) as jumlah_pesanan')
            ->selectRaw('COALESCE(SUM(pb.nominal_tagihan), 0) as omzet')
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'tunai' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_tunai")
            ->selectRaw("COALESCE(SUM(CASE WHEN pb.metode = 'qris_statis' THEN pb.nominal_tagihan ELSE 0 END), 0) as total_qris")
            ->first();
        $transactions = DB::table('pembayaran as pb')
            ->join('pesanan as p', 'p.id', '=', 'pb.pesanan_id')
            ->join('users as u', 'u.id', '=', 'pb.kasir_id')
            ->where('pb.status', 'terverifikasi')
            ->whereBetween('pb.waktu_bayar', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($query) => $query->where('p.cabang_id', $cabangId))
            ->select('p.no_pesanan', 'pb.waktu_bayar', 'pb.metode', 'pb.nominal_tagihan', 'u.nama as kasir')
            ->orderByDesc('pb.waktu_bayar')->limit(50)->get();
        $daily = DB::table('v_laporan_harian')
            ->whereBetween('tanggal', [$from, $to])
            ->when($cabangId, fn ($query) => $query->where('cabang_id', $cabangId))
            ->orderBy('tanggal')->get();
        $monthly = DB::table('v_laporan_bulanan')
            ->whereRaw('(tahun * 100 + bulan) BETWEEN ? AND ?', [(int) date('Ym', strtotime($from)), (int) date('Ym', strtotime($to))])
            ->when($cabangId, fn ($query) => $query->where('cabang_id', $cabangId))
            ->orderBy('tahun')->orderBy('bulan')->get();
        $peakHours = DB::table('pesanan as p')
            ->leftJoin('detail_pesanan as dp', 'dp.pesanan_id', '=', 'p.id')
            ->where('p.status', '!=', 'dibatalkan')
            ->whereBetween('p.waktu_pesan', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($cabangId, fn ($query) => $query->where('p.cabang_id', $cabangId))
            ->selectRaw('HOUR(p.waktu_pesan) as jam')
            ->selectRaw('COUNT(DISTINCT p.id) as jumlah_pesanan')
            ->selectRaw('COALESCE(SUM(dp.jumlah * dp.harga_satuan), 0) as total_nilai_pesanan')
            ->groupByRaw('HOUR(p.waktu_pesan)')->orderBy('jam')->get();
        $topMenus = DB::table('detail_pesanan as dp')
            ->join('pesanan as p', 'p.id', '=', 'dp.pesanan_id')
            ->join('menu as mn', 'mn.id', '=', 'dp.menu_id')
            ->whereBetween('p.waktu_pesan', [$from.' 00:00:00', $to.' 23:59:59'])
            ->whereNotIn('p.status', ['menunggu_pembayaran', 'dibatalkan'])
            ->when($cabangId, fn ($query) => $query->where('p.cabang_id', $cabangId))
            ->selectRaw('mn.id as menu_id, mn.nama_menu, SUM(dp.jumlah) as total_terjual, SUM(dp.jumlah * dp.harga_satuan) as total_pendapatan')
            ->groupBy('mn.id', 'mn.nama_menu')->orderByDesc('total_terjual')->limit(10)->get();
        $lowStock = DB::table('v_stok_menipis')
            ->when($cabangId, fn ($query) => $query->where('cabang_id', $cabangId))
            ->orderBy('nama_bahan')->get();

        return $this->ok([
            'periode' => ['dari' => $from, 'sampai' => $to],
            'ringkasan' => $payments,
            'harian' => $daily,
            'bulanan' => $monthly,
            'jam_ramai' => $peakHours,
            'transaksi' => $transactions,
            'menu_terlaris' => $topMenus,
            'stok_menipis' => $lowStock,
        ]);
    }

    public function audit(Request $request)
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'aksi' => ['nullable', 'string', 'max:80'],
            'nama_tabel' => ['nullable', 'string', 'max:60'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $logs = LogAktivitas::with('user:id,nama')
            ->when(! empty($filters['user_id']), fn ($query) => $query->where('user_id', $filters['user_id']))
            ->when(! empty($filters['aksi']), fn ($query) => $query->where('aksi', 'like', '%'.$filters['aksi'].'%'))
            ->when(! empty($filters['nama_tabel']), fn ($query) => $query->where('nama_tabel', 'like', '%'.$filters['nama_tabel'].'%'))
            ->when(! empty($filters['dari']), fn ($query) => $query->whereDate('waktu_aksi', '>=', $filters['dari']))
            ->when(! empty($filters['sampai']), fn ($query) => $query->whereDate('waktu_aksi', '<=', $filters['sampai']))
            ->latest('waktu_aksi')->latest('id')->paginate(30);

        return $this->ok($logs);
    }

    private function logActivity(User $user, string $action, string $table, int $recordId, ?string $oldValue, ?string $newValue): void
    {
        LogAktivitas::create([
            'user_id' => $user->id,
            'aksi' => $action,
            'nama_tabel' => $table,
            'record_id' => $recordId,
            'nilai_lama' => $oldValue,
            'nilai_baru' => $newValue,
            'waktu_aksi' => now(),
        ]);
    }
}
