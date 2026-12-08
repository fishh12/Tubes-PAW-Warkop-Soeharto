<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\ShiftKasir;
use App\Models\Cabang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ShiftKasirController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:buka,tutup'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);

        $user = Auth::user();
        $query = ShiftKasir::with(['kasir', 'cabang']);

        if ($user->role === 'kasir') {
            $query->where('cabang_id', $user->cabang_id)
                ->where('kasir_id', $user->id);
        } elseif (!empty($validated['cabang_id'])) {
            $query->where('cabang_id', $validated['cabang_id']);
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (!empty($validated['tanggal'])) {
            $query->whereDate('waktu_buka', $validated['tanggal']);
        }

        $shifts = $query->latest('waktu_buka')->paginate(20)->withQueryString();
        $activeShift = null;

        if ($user->role === 'kasir') {
            $activeShift = ShiftKasir::where('cabang_id', $user->cabang_id)
                ->where('kasir_id', $user->id)
                ->where('status', 'buka')
                ->latest('waktu_buka')
                ->first();
        }

        $cabangs = $user->role === 'owner' ? Cabang::where('aktif', true)->orderBy('nama_cabang')->get() : collect();

        return view('modul4.shift.index', compact('shifts', 'activeShift', 'cabangs'));
    }

    public function create()
    {
        $user = Auth::user();

        if ($user->role !== 'kasir' || !$user->cabang_id) {
            abort(403, 'Hanya kasir yang dapat membuka shift kasir.');
        }

        $activeShift = ShiftKasir::where('cabang_id', $user->cabang_id)
            ->where('kasir_id', $user->id)
            ->where('status', 'buka')
            ->first();

        if ($activeShift) {
            return redirect()
                ->route('shift.index')
                ->withErrors(['shift' => 'Anda masih memiliki shift aktif dan harus menutupnya terlebih dahulu.']);
        }

        return view('modul4.shift.create');
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'kasir' || !$user->cabang_id) {
            abort(403, 'Hanya kasir yang dapat membuka shift kasir.');
        }

        $validated = $request->validate([
            'modal_awal' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $shift = DB::transaction(function () use ($user, $validated) {
                DB::table('cabang')
                    ->where('id', $user->cabang_id)
                    ->lockForUpdate()
                    ->first();

                $activeShift = ShiftKasir::where('cabang_id', $user->cabang_id)
                    ->where('kasir_id', $user->id)
                    ->where('status', 'buka')
                    ->lockForUpdate()
                    ->first();

                if ($activeShift) {
                    throw new \RuntimeException('Anda masih memiliki shift aktif dan harus menutupnya terlebih dahulu.');
                }

                $shift = ShiftKasir::create([
                    'cabang_id' => $user->cabang_id,
                    'kasir_id' => $user->id,
                    'waktu_buka' => now(),
                    'waktu_tutup' => null,
                    'modal_awal' => $validated['modal_awal'],
                    'total_tunai_sistem' => 0,
                    'total_qris_sistem' => 0,
                    'kas_tunai_fisik' => null,
                    'selisih_kas' => null,
                    'status' => 'buka',
                    'catatan' => $validated['catatan'] ?? null,
                ]);

                LogAktivitas::create([
                    'user_id' => $user->id,
                    'aksi' => 'BUKA_SHIFT',
                    'nama_tabel' => 'shift_kasir',
                    'record_id' => $shift->id,
                    'nilai_lama' => null,
                    'nilai_baru' => 'buka | modal_awal=' . $validated['modal_awal'],
                    'waktu_aksi' => now(),
                ]);

                return $shift;
            });
        } catch (\RuntimeException $exception) {
            return back()->withInput()->withErrors(['shift' => $exception->getMessage()]);
        } catch (\Illuminate\Database\QueryException $exception) {
            return back()->withInput()->withErrors([
                'shift' => 'Shift gagal dibuka. Pastikan data cabang dan nominal valid.',
            ]);
        }

        return redirect()
            ->route('shift.show', $shift->id)
            ->with('success', 'Shift kasir berhasil dibuka.');
    }

    public function show(int $shift)
    {
        $user = Auth::user();
        $query = ShiftKasir::query()->whereKey($shift);

        if ($user->role === 'kasir') {
            $query->where('cabang_id', $user->cabang_id)
                ->where('kasir_id', $user->id);
        }

        $shiftData = $query->firstOrFail();

        return view('modul4.shift.show', ['shiftData' => $shiftData]);
    }

    public function close(Request $request, int $shift)
    {
        $user = Auth::user();

        if ($user->role !== 'kasir' || !$user->cabang_id) {
            abort(403, 'Hanya kasir yang dapat menutup shift.');
        }

        $validated = $request->validate([
            'kas_tunai_fisik' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $shiftData = ShiftKasir::whereKey($shift)
            ->where('cabang_id', $user->cabang_id)
            ->where('kasir_id', $user->id)
            ->first();

        if (!$shiftData) {
            abort(404, 'Shift tidak ditemukan pada cabang atau pengguna Anda.');
        }

        if ($shiftData->status !== 'buka') {
            return back()->withErrors(['shift' => 'Shift sudah ditutup dan tidak dapat ditutup ulang.']);
        }

        try {
            DB::statement(
                'CALL sp_tutup_shift(?, ?, ?) ',
                [(int) $shiftData->id, $validated['kas_tunai_fisik'], $validated['catatan'] ?? null]
            );
        } catch (\Illuminate\Database\QueryException $exception) {
            $message = $exception->errorInfo[2] ?? 'Penutupan shift gagal.';

            if (str_contains($message, 'sudah ditutup')) {
                $message = 'Shift sudah ditutup dan tidak dapat ditutup ulang.';
            }

            return back()->withInput()->withErrors(['shift' => $message]);
        }

        $shiftData = ShiftKasir::findOrFail($shiftData->id);

        return redirect()
            ->route('shift.show', $shiftData->id)
            ->with('success', 'Shift berhasil ditutup. Selisih kas: Rp ' . number_format((float) $shiftData->selisih_kas, 2, ',', '.'));
    }
}
