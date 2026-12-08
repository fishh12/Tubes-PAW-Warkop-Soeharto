<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\Cabang;
use App\Models\LogAktivitas;
use App\Models\MutasiStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BahanBakuController extends Controller
{
    private function allowedCabangId($user): ?int
    {
        return $user->role === 'dapur_barista' ? (int) $user->cabang_id : null;
    }

    private function queryForUser($user)
    {
        $query = BahanBaku::with('cabang');
        $cabangId = $this->allowedCabangId($user);

        return $cabangId ? $query->where('cabang_id', $cabangId) : $query;
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'in:basah,kering'],
            'status' => ['nullable', 'in:aman,menipis,habis'],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);

        $user = Auth::user();
        $query = $this->queryForUser($user);

        if ($user->role === 'owner' && !empty($validated['cabang_id'])) {
            $query->where('cabang_id', $validated['cabang_id']);
        }

        if (!empty($validated['cari'])) {
            $query->where('nama', 'like', '%' . $validated['cari'] . '%');
        }
        if (!empty($validated['kategori'])) {
            $query->where('kategori', $validated['kategori']);
        }
        if (!empty($validated['status'])) {
            match ($validated['status']) {
                'habis' => $query->where('stok', 0),
                'menipis' => $query->where('stok', '>', 0)->whereColumn('stok', '<=', 'batas_minimum'),
                'aman' => $query->whereColumn('stok', '>', 'batas_minimum'),
            };
        }

        $bahanBakus = $query->orderBy('nama')->paginate(20)->withQueryString();

        $summaryQuery = $this->queryForUser($user);
        if ($user->role === 'owner' && !empty($validated['cabang_id'])) {
            $summaryQuery->where('cabang_id', $validated['cabang_id']);
        }

        $summary = [
            'total' => (clone $summaryQuery)->count(),
            'menipis' => (clone $summaryQuery)->where('stok', '>', 0)->whereColumn('stok', '<=', 'batas_minimum')->count(),
            'habis' => (clone $summaryQuery)->where('stok', 0)->count(),
        ];

        $cabangs = $user->role === 'owner' ? Cabang::where('aktif', true)->orderBy('nama_cabang')->get() : collect();

        return view('modul4.bahan-baku.index', compact('bahanBakus', 'summary', 'cabangs'));
    }

    public function create()
    {
        $user = Auth::user();
        $cabangs = $user->role === 'owner'
            ? Cabang::where('aktif', true)->orderBy('nama_cabang')->get()
            : Cabang::whereKey($user->cabang_id)->get();

        return view('modul4.bahan-baku.create', compact('cabangs'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $cabangRule = $user->role === 'owner'
            ? ['required', 'integer', 'exists:cabang,id']
            : ['required', 'integer', 'in:' . $user->cabang_id];

        $validated = $request->validate([
            'cabang_id' => $cabangRule,
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'in:basah,kering'],
            'satuan' => ['required', 'string', 'max:20'],
            'batas_minimum' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stok_awal' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'aktif' => ['required', 'boolean'],
        ]);

        $validated['nama'] = trim($validated['nama']);

        try {
            $bahan = DB::transaction(function () use ($validated, $user) {
                $exists = BahanBaku::where('cabang_id', $validated['cabang_id'])
                    ->where('nama', $validated['nama'])
                    ->exists();
                if ($exists) {
                    throw new \RuntimeException('Nama bahan baku sudah digunakan pada cabang tersebut.');
                }

                $bahan = BahanBaku::create([
                    'cabang_id' => $validated['cabang_id'],
                    'nama' => $validated['nama'],
                    'kategori' => $validated['kategori'],
                    'satuan' => $validated['satuan'],
                    'stok' => 0,
                    'batas_minimum' => $validated['batas_minimum'],
                    'aktif' => $validated['aktif'],
                ]);

                if ((float) $validated['stok_awal'] > 0) {
                    MutasiStok::create([
                        'bahan_baku_id' => $bahan->id,
                        'supplier_id' => null,
                        'dicatat_oleh' => $user->id,
                        'jenis' => 'masuk',
                        'jumlah' => $validated['stok_awal'],
                        'harga_beli' => null,
                        'keterangan' => 'Stok awal bahan baku',
                        'waktu_mutasi' => now(),
                    ]);
                }

                LogAktivitas::create([
                    'user_id' => $user->id,
                    'aksi' => 'TAMBAH_BAHAN_BAKU',
                    'nama_tabel' => 'bahan_baku',
                    'record_id' => $bahan->id,
                    'nilai_lama' => null,
                    'nilai_baru' => $bahan->nama,
                    'waktu_aksi' => now(),
                ]);

                return $bahan;
            });
        } catch (\RuntimeException $exception) {
            return back()->withInput()->withErrors(['nama' => $exception->getMessage()]);
        } catch (\Illuminate\Database\QueryException $exception) {
            return back()->withInput()->withErrors(['nama' => 'Bahan baku gagal disimpan. Periksa data dan cabang.']);
        }

        return redirect()->route('stok.bahan-baku.index')->with('success', 'Bahan baku berhasil ditambahkan.');
    }

    public function edit(int $bahan_baku)
    {
        $bahan = $this->queryForUser(Auth::user())->whereKey($bahan_baku)->firstOrFail();

        return view('modul4.bahan-baku.edit', compact('bahan'));
    }

    public function update(Request $request, int $bahan_baku)
    {
        $bahan = $this->queryForUser(Auth::user())->whereKey($bahan_baku)->firstOrFail();
        $hasHistory = $bahan->mutasiStok()->exists();

        $rules = [
            'nama' => ['required', 'string', 'max:100', Rule::unique('bahan_baku', 'nama')->where(fn ($query) => $query->where('cabang_id', $bahan->cabang_id))->ignore($bahan->id)],
            'kategori' => ['required', 'in:basah,kering'],
            'satuan' => ['required', 'string', 'max:20'],
            'batas_minimum' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'aktif' => ['required', 'boolean'],
        ];

        if ($hasHistory && $request->input('satuan') !== $bahan->satuan) {
            $rules['satuan'][] = Rule::in([$bahan->satuan]);
        }

        $validated = $request->validate($rules);
        $oldValue = $bahan->nama;

        $bahan->update([
            'nama' => trim($validated['nama']),
            'kategori' => $validated['kategori'],
            'satuan' => $validated['satuan'],
            'batas_minimum' => $validated['batas_minimum'],
            'aktif' => $validated['aktif'],
        ]);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'UBAH_BAHAN_BAKU',
            'nama_tabel' => 'bahan_baku',
            'record_id' => $bahan->id,
            'nilai_lama' => $oldValue,
            'nilai_baru' => $bahan->nama,
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('stok.bahan-baku.index')->with('success', 'Bahan baku berhasil diperbarui.');
    }

    public function monitoring(Request $request)
    {
        $validated = $request->validate([
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);

        $user = Auth::user();
        $query = DB::table('v_stok_menipis');

        if ($user->role === 'dapur_barista') {
            $query->where('cabang_id', $user->cabang_id);
        } elseif (!empty($validated['cabang_id'])) {
            $query->where('cabang_id', $validated['cabang_id']);
        }

        $stokMenipis = $query->orderBy('nama_bahan')->get();
        $baseQuery = $this->queryForUser($user);
        if ($user->role === 'owner' && !empty($validated['cabang_id'])) {
            $baseQuery->where('cabang_id', $validated['cabang_id']);
        }

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'aman' => (clone $baseQuery)->whereColumn('stok', '>', 'batas_minimum')->count(),
            'menipis' => (clone $baseQuery)->where('stok', '>', 0)->whereColumn('stok', '<=', 'batas_minimum')->count(),
            'habis' => (clone $baseQuery)->where('stok', 0)->count(),
        ];

        $cabangs = $user->role === 'owner' ? Cabang::where('aktif', true)->orderBy('nama_cabang')->get() : collect();

        return view('modul4.bahan-baku.monitoring', compact('stokMenipis', 'summary', 'cabangs'));
    }
}
