<?php

namespace App\Http\Controllers\Modul4;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\Request;

class AuditAktivitasController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'aksi' => ['nullable', 'string', 'max:80'],
            'nama_tabel' => ['nullable', 'string', 'max:60'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = LogAktivitas::with('user');

        if (!empty($validated['user_id'])) {
            $query->where('user_id', $validated['user_id']);
        }
        if (!empty($validated['aksi'])) {
            $query->where('aksi', 'like', '%' . $validated['aksi'] . '%');
        }
        if (!empty($validated['nama_tabel'])) {
            $query->where('nama_tabel', 'like', '%' . $validated['nama_tabel'] . '%');
        }
        if (!empty($validated['dari'])) {
            $query->whereDate('waktu_aksi', '>=', $validated['dari']);
        }
        if (!empty($validated['sampai'])) {
            $query->whereDate('waktu_aksi', '<=', $validated['sampai']);
        }

        $logs = $query->latest('waktu_aksi')->latest('id')->paginate(30)->withQueryString();
        $users = User::orderBy('nama')->get(['id', 'nama']);

        return view('modul4.audit.index', compact('logs', 'users'));
    }
}
