<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\LogAktivitas;
use App\Models\MutasiStok;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MutasiStokController extends Controller
{
    private function queryBahanForUser($user)
    {
        $query = BahanBaku::where('aktif', true);

        if ($user->role === 'dapur_barista') {
            $query->where('cabang_id', $user->cabang_id);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'bahan_baku_id' => ['nullable', 'integer'],
            'jenis' => ['nullable', 'in:masuk,keluar,penyesuaian'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $user = Auth::user();
        $query = MutasiStok::with(['bahanBaku.cabang', 'supplier', 'pencatat']);

        if ($user->role === 'dapur_barista') {
            $query->whereHas('bahanBaku', fn ($q) => $q->where('cabang_id', $user->cabang_id));
        }

        if (!empty($validated['bahan_baku_id'])) {
            $query->where('bahan_baku_id', $validated['bahan_baku_id']);
        }
        if (!empty($validated['jenis'])) {
            $query->where('jenis', $validated['jenis']);
        }
        if (!empty($validated['dari'])) {
            $query->whereDate('waktu_mutasi', '>=', $validated['dari']);
        }
        if (!empty($validated['sampai'])) {
            $query->whereDate('waktu_mutasi', '<=', $validated['sampai']);
        }

        $mutasis = $query->latest('waktu_mutasi')->latest('id')->paginate(20)->withQueryString();
        $bahans = $this->queryBahanForUser($user)->orderBy('nama')->get();

        return view('modul4.mutasi-stok.index', compact('mutasis', 'bahans'));
    }

    public function create()
    {
        $user = Auth::user();
        $bahans = $this->queryBahanForUser($user)->orderBy('nama')->get();
        $suppliers = Supplier::where('aktif', true)->orderBy('nama')->get();

        return view('modul4.mutasi-stok.create', compact('bahans', 'suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bahan_baku_id' => ['required', 'integer'],
            'jenis' => ['required', 'in:masuk,keluar,penyesuaian'],
            'jumlah' => ['required', 'numeric', 'not_in:0'],
            'supplier_id' => ['nullable', 'integer', 'exists:supplier,id'],
            'harga_beli' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $user = Auth::user();
        $bahan = $this->queryBahanForUser($user)->whereKey($validated['bahan_baku_id'])->first();

        if (!$bahan) {
            return back()->withInput()->withErrors(['bahan_baku_id' => 'Bahan baku tidak tersedia pada cabang Anda.']);
        }

        if ($validated['jenis'] === 'keluar' || $validated['jenis'] === 'penyesuaian') {
            if (!empty($validated['supplier_id'])) {
                return back()->withInput()->withErrors(['supplier_id' => 'Supplier hanya boleh digunakan untuk mutasi masuk.']);
            }
            if (!empty($validated['harga_beli'])) {
                return back()->withInput()->withErrors(['harga_beli' => 'Harga beli hanya boleh digunakan untuk mutasi masuk.']);
            }
        }

        if ($validated['jenis'] !== 'masuk' && $validated['jenis'] !== 'keluar' && $validated['jenis'] !== 'penyesuaian') {
            return back()->withInput()->withErrors(['jenis' => 'Jenis mutasi tidak valid.']);
        }

        if ($validated['jenis'] === 'masuk' && (float) $validated['jumlah'] <= 0) {
            return back()->withInput()->withErrors(['jumlah' => 'Mutasi masuk harus menggunakan jumlah positif.']);
        }

        if ($validated['jenis'] === 'keluar' && (float) $validated['jumlah'] <= 0) {
            return back()->withInput()->withErrors(['jumlah' => 'Mutasi keluar harus menggunakan jumlah positif.']);
        }

        if ($validated['jenis'] === 'penyesuaian' && (float) $validated['jumlah'] == 0) {
            return back()->withInput()->withErrors(['jumlah' => 'Penyesuaian tidak boleh bernilai nol.']);
        }

        try {
            $mutasi = DB::transaction(function () use ($validated, $user) {
                $mutasi = MutasiStok::create([
                    'bahan_baku_id' => $validated['bahan_baku_id'],
                    'supplier_id' => $validated['jenis'] === 'masuk' ? ($validated['supplier_id'] ?? null) : null,
                    'dicatat_oleh' => $user->id,
                    'jenis' => $validated['jenis'],
                    'jumlah' => $validated['jenis'] === 'penyesuaian'
                        ? $validated['jumlah']
                        : abs((float) $validated['jumlah']),
                    'harga_beli' => $validated['jenis'] === 'masuk' ? ($validated['harga_beli'] ?? null) : null,
                    'keterangan' => $validated['keterangan'] ?? null,
                    'waktu_mutasi' => now(),
                ]);

                LogAktivitas::create([
                    'user_id' => $user->id,
                    'aksi' => 'MUTASI_STOK_' . strtoupper($validated['jenis']),
                    'nama_tabel' => 'mutasi_stok',
                    'record_id' => $mutasi->id,
                    'nilai_lama' => null,
                    'nilai_baru' => $validated['jenis'] . ' | jumlah=' . $validated['jumlah'],
                    'waktu_aksi' => now(),
                ]);

                return $mutasi;
            });
        } catch (\Illuminate\Database\QueryException $exception) {
            $message = $exception->errorInfo[2] ?? 'Mutasi stok gagal disimpan.';
            if (str_contains($message, 'negatif') || str_contains($message, 'tidak mencukupi')) {
                $message = 'Mutasi ditolak: stok bahan baku tidak mencukupi.';
            }

            return back()->withInput()->withErrors(['jumlah' => $message]);
        }

        return redirect()->route('stok.mutasi.index')->with('success', 'Mutasi stok berhasil dicatat.');
    }
}
