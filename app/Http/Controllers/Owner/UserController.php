<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('cabang')
            ->orderBy('role', 'asc')
            ->orderBy('nama', 'asc');

        if ($request->filled('cari')) {
            $cari = trim($request->string('cari'));
            $query->where(function ($q) use ($cari) {
                $q->where('nama', 'like', '%'.$cari.'%')
                    ->orWhere('username', 'like', '%'.$cari.'%');
            });
        }

        if ($request->filled('role') && in_array($request->role, ['owner', 'kasir', 'dapur_barista'], true)) {
            $query->where('role', $request->role);
        }

        $daftarUser = $query->get();

        return view('owner.users.index', compact('daftarUser'));
    }

    public function create()
    {
        $daftarCabang = Cabang::where('aktif', true)->orderBy('nama_cabang', 'asc')->get();

        return view('owner.users.create', compact('daftarCabang'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'cabang_id' => ['nullable', 'required_unless:role,owner', 'exists:cabang,id'],
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'role' => ['required', Rule::in(['owner', 'kasir', 'dapur_barista'])],
            'aktif' => ['required', 'boolean'],
        ]);

        if ($validated['role'] === 'owner') {
            $validated['cabang_id'] = null;
        }

        $user = User::create([
            'cabang_id' => $validated['cabang_id'] ?? null,
            'nama' => $validated['nama'],
            'username' => $validated['username'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'aktif' => $validated['aktif'],
        ]);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'TAMBAH_USER',
            'nama_tabel' => 'users',
            'record_id' => $user->id,
            'nilai_lama' => null,
            'nilai_baru' => json_encode($user->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('owner.users.index')->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        $daftarCabang = Cabang::orderBy('nama_cabang', 'asc')->get();

        return view('owner.users.edit', compact('user', 'daftarCabang'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'cabang_id' => ['nullable', 'required_unless:role,owner', 'exists:cabang,id'],
            'nama' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'role' => ['required', Rule::in(['owner', 'kasir', 'dapur_barista'])],
            'aktif' => ['required', 'boolean'],
        ]);

        if ($user->id === Auth::id() && ! $validated['aktif']) {
            return back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang digunakan login.');
        }

        if ($validated['role'] === 'owner') {
            $validated['cabang_id'] = null;
        }

        $nilaiLama = json_encode($user->toArray());

        $dataUpdate = [
            'cabang_id' => $validated['cabang_id'] ?? null,
            'nama' => $validated['nama'],
            'username' => $validated['username'],
            'role' => $validated['role'],
            'aktif' => $validated['aktif'],
        ];

        if (! empty($validated['password'])) {
            $dataUpdate['password'] = $validated['password'];
        }

        $user->update($dataUpdate);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => 'UBAH_USER',
            'nama_tabel' => 'users',
            'record_id' => $user->id,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => json_encode($user->fresh()->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()->route('owner.users.index')->with('success', 'Data akun pengguna berhasil diperbarui.');
    }

    public function toggleAktif(User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('owner.users.index')->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang digunakan login.');
        }

        $nilaiLama = json_encode($user->toArray());
        $user->update([
            'aktif' => ! $user->aktif,
        ]);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => $user->aktif ? 'AKTIFKAN_USER' : 'NONAKTIFKAN_USER',
            'nama_tabel' => 'users',
            'record_id' => $user->id,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => json_encode($user->fresh()->toArray()),
            'waktu_aksi' => now(),
        ]);

        return redirect()
            ->route('owner.users.index')
            ->with('success', 'Status akun '.$user->nama.' diubah menjadi '.($user->aktif ? 'Aktif.' : 'Nonaktif.'));
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('owner.users.index')->with('error', 'Akun yang sedang login tidak dapat dihapus.');
        }

        try {
            $nilaiLama = json_encode($user->toArray());
            $userId = $user->id;
            $user->delete();

            LogAktivitas::create([
                'user_id' => Auth::id(),
                'aksi' => 'HAPUS_USER',
                'nama_tabel' => 'users',
                'record_id' => $userId,
                'nilai_lama' => $nilaiLama,
                'nilai_baru' => null,
                'waktu_aksi' => now(),
            ]);

            return redirect()->route('owner.users.index')->with('success', 'Akun pengguna berhasil dihapus.');
        } catch (QueryException $e) {
            return redirect()->route('owner.users.index')->with('error', 'Akun tidak dapat dihapus karena sudah tercatat dalam riwayat transaksi, shift, atau log aktivitas.');
        }
    }
}
