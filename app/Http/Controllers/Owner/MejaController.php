<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\LogAktivitas;
use App\Models\Meja;
use App\Models\Pesanan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MejaController extends Controller
{
    public function index(Request $request)
    {
        $query = Meja::with('cabang')
            ->orderBy('cabang_id', 'asc')
            ->orderBy('area', 'asc')
            ->orderBy('posisi_baris', 'asc')
            ->orderBy('posisi_kolom', 'asc')
            ->orderBy('nomor_meja', 'asc');

        if ($request->filled('area') && in_array($request->area, ['indoor', 'outdoor'], true)) {
            $query->where('area', $request->area);
        }

        if ($request->filled('cari')) {
            $cari = trim($request->string('cari'));
            $query->where(function ($q) use ($cari) {
                $q->where('nomor_meja', 'like', '%'.$cari.'%')
                    ->orWhere('kode_qr', 'like', '%'.$cari.'%');
            });
        }

        $daftarMeja = $query->get();

        $pesananAktifPerMeja = Pesanan::whereNotNull('meja_id')
            ->whereIn('status', ['menunggu_pembayaran', 'dibayar', 'diproses', 'siap'])
            ->orderByDesc('waktu_pesan')
            ->get()
            ->unique('meja_id')
            ->keyBy('meja_id');

        $mejaTerisiIds = $pesananAktifPerMeja->keys()->all();

        return view('owner.meja.index', compact('daftarMeja', 'mejaTerisiIds', 'pesananAktifPerMeja'));
    }

    public function create()
    {
        $daftarCabang = Cabang::where('aktif', true)->orderBy('nama_cabang', 'asc')->get();

        return view('owner.meja.create', compact('daftarCabang'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'cabang_id' => ['required', 'exists:cabang,id'],
            'nomor_meja' => [
                'required',
                'string',
                'max:15',
                Rule::unique('meja', 'nomor_meja')->where(fn ($q) => $q->where('cabang_id', $request->cabang_id)),
            ],
            'area' => ['required', Rule::in(['indoor', 'outdoor'])],
            'aktif' => ['required', 'boolean'],
            'posisi_baris' => ['nullable', 'integer', 'min:1', 'max:20'],
            'posisi_kolom' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $cabang = Cabang::findOrFail($validated['cabang_id']);
        $kodeQr = $this->generateKodeQr($cabang->kode_cabang, $validated['nomor_meja']);

        if (Meja::where('kode_qr', $kodeQr)->exists()) {
            return back()->withInput()->withErrors([
                'nomor_meja' => 'Kombinasi kode QR ('.$kodeQr.') sudah digunakan oleh meja lain.',
            ]);
        }

        [$defaultBaris, $defaultKolom] = $this->findNextAvailableSlot((int) $validated['cabang_id'], $validated['area']);

        $meja = Meja::create([
            'cabang_id' => $validated['cabang_id'],
            'nomor_meja' => strtoupper(trim($validated['nomor_meja'])),
            'area' => $validated['area'],
            'kode_qr' => $kodeQr,
            'aktif' => $validated['aktif'],
            'posisi_baris' => $validated['posisi_baris'] ?? $defaultBaris,
            'posisi_kolom' => $validated['posisi_kolom'] ?? $defaultKolom,
        ]);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'TAMBAH_MEJA',
            'nama_tabel' => 'meja',
            'record_id' => $meja->id,
            'nilai_lama' => null,
            'nilai_baru' => json_encode($meja->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('owner.meja.index')->with('success', 'Meja baru dan kode QR berhasil dibuat.');
    }

    public function edit(Meja $meja)
    {
        $daftarCabang = Cabang::orderBy('nama_cabang', 'asc')->get();

        return view('owner.meja.edit', compact('meja', 'daftarCabang'));
    }

    public function update(Request $request, Meja $meja)
    {
        $validated = $request->validate([
            'cabang_id' => ['required', 'exists:cabang,id'],
            'nomor_meja' => [
                'required',
                'string',
                'max:15',
                Rule::unique('meja', 'nomor_meja')
                    ->where(fn ($q) => $q->where('cabang_id', $request->cabang_id))
                    ->ignore($meja->id),
            ],
            'area' => ['required', Rule::in(['indoor', 'outdoor'])],
            'aktif' => ['required', 'boolean'],
            'posisi_baris' => ['nullable', 'integer', 'min:1', 'max:20'],
            'posisi_kolom' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $cabang = Cabang::findOrFail($validated['cabang_id']);
        $kodeQr = $this->generateKodeQr($cabang->kode_cabang, $validated['nomor_meja']);

        if (Meja::where('kode_qr', $kodeQr)->where('id', '!=', $meja->id)->exists()) {
            return back()->withInput()->withErrors([
                'nomor_meja' => 'Kombinasi kode QR ('.$kodeQr.') sudah digunakan oleh meja lain.',
            ]);
        }

        $nilaiLama = json_encode($meja->toArray());

        $meja->update([
            'cabang_id' => $validated['cabang_id'],
            'nomor_meja' => strtoupper(trim($validated['nomor_meja'])),
            'area' => $validated['area'],
            'kode_qr' => $kodeQr,
            'aktif' => $validated['aktif'],
            'posisi_baris' => $validated['posisi_baris'] ?? $meja->posisi_baris ?? 1,
            'posisi_kolom' => $validated['posisi_kolom'] ?? $meja->posisi_kolom ?? 1,
        ]);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'UBAH_MEJA',
            'nama_tabel' => 'meja',
            'record_id' => $meja->id,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => json_encode($meja->fresh()->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('owner.meja.index')->with('success', 'Data meja dan kode QR berhasil diperbarui.');
    }

    public function updateLayout(Request $request)
    {
        $validated = $request->validate([
            'posisi' => ['required', 'array'],
            'posisi.*.baris' => ['required', 'integer', 'min:1', 'max:20'],
            'posisi.*.kolom' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['posisi'] as $mejaId => $coord) {
                Meja::where('id', (int) $mejaId)->update([
                    'posisi_baris' => (int) $coord['baris'],
                    'posisi_kolom' => (int) $coord['kolom'],
                ]);
            }

            LogAktivitas::create([
                'user_id' => Auth::id(),
                'aksi' => 'ATUR_DENAH_MEJA',
                'nama_tabel' => 'meja',
                'record_id' => 0,
                'nilai_lama' => null,
                'nilai_baru' => json_encode($validated['posisi']),
                'waktu_aksi' => now(),
            ]);
        });

        return redirect()
            ->route('owner.meja.index')
            ->with('success', 'Tata letak denah meja berhasil disimpan.');
    }

    public function destroy(Meja $meja)
    {
        try {
            $nilaiLama = json_encode($meja->toArray());
            $mejaId = $meja->id;
            $meja->delete();

            LogAktivitas::create([
                'user_id' => Auth::id(),
                'aksi' => 'HAPUS_MEJA',
                'nama_tabel' => 'meja',
                'record_id' => $mejaId,
                'nilai_lama' => $nilaiLama,
                'nilai_baru' => null,
                'waktu_aksi' => now(),
            ]);

            return redirect()->route('owner.meja.index')->with('success', 'Meja berhasil dihapus.');
        } catch (QueryException $e) {
            return redirect()->route('owner.meja.index')->with('error', 'Meja tidak dapat dihapus karena sudah memiliki riwayat pesanan pelanggan.');
        }
    }

    public function qr(Meja $meja)
    {
        $meja->load('cabang');
        $urlOrder = route('pelanggan.order', $meja->kode_qr);

        return view('owner.meja.qr', compact('meja', 'urlOrder'));
    }

    public function downloadQr(Meja $meja)
    {
        $urlOrder = route('pelanggan.order', $meja->kode_qr);
        $svg = QrCode::format('svg')->size(300)->margin(1)->generate($urlOrder);
        $filename = strtolower($meja->kode_qr).'.svg';

        return response($svg)
            ->header('Content-Type', 'image/svg+xml')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    private function findNextAvailableSlot(int $cabangId, string $area): array
    {
        $occupied = Meja::where('cabang_id', $cabangId)
            ->where('area', $area)
            ->get()
            ->map(fn (Meja $m) => ($m->posisi_baris ?? 1).':'.($m->posisi_kolom ?? 1))
            ->all();

        for ($r = 1; $r <= 10; $r++) {
            for ($c = 1; $c <= 5; $c++) {
                if (! in_array($r.':'.$c, $occupied, true)) {
                    return [$r, $c];
                }
            }
        }

        return [1, 1];
    }

    private function generateKodeQr(string $kodeCabang, string $nomorMeja): string
    {
        $cleanCabang = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $kodeCabang));
        $cleanNomor = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $nomorMeja));

        return 'QR-'.$cleanCabang.'-'.$cleanNomor;
    }
}