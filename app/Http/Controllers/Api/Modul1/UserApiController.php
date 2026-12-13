<?php

namespace App\Http\Controllers\Api\Modul1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $query = User::with('cabang')->orderBy('id');

        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }

        if ($request->filled('cabang_id')) {
            $query->where('cabang_id', $request->integer('cabang_id'));
        }

        if ($request->filled('aktif')) {
            $query->where('aktif', $request->boolean('aktif'));
        }

        return $this->ok($query->get(), 'Daftar user berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $validated = $request->validate([
            'cabang_id' => ['nullable', 'exists:cabang,id'],
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(['owner', 'kasir', 'dapur_barista'])],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $validated['aktif'] = $request->has('aktif') ? $request->boolean('aktif') : true;

        // Password otomatis di-hash oleh cast 'password' => 'hashed' di model User
        $user = User::create($validated)->load('cabang');

        return $this->ok($user, 'User berhasil ditambahkan.', 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        return $this->ok($user->load('cabang'), 'Detail user berhasil diambil.');
    }

    public function update(Request $request, User $user): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $validated = $request->validate([
            'cabang_id' => ['nullable', 'exists:cabang,id'],
            'nama' => ['sometimes', 'required', 'string', 'max:100'],
            'username' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['sometimes', 'required', Rule::in(['owner', 'kasir', 'dapur_barista'])],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        if ($request->has('aktif')) {
            $validated['aktif'] = $request->boolean('aktif');
        }

        $user->update($validated);

        return $this->ok($user->fresh()->load('cabang'), 'User berhasil diperbarui.');
    }

    public function toggleAktif(Request $request, User $user): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        if ($user->id === $request->user()->id) {
            return $this->fail('Anda tidak dapat menonaktifkan akun sendiri.', 422);
        }

        $user->update(['aktif' => ! $user->aktif]);

        return $this->ok($user->fresh(), 'Status aktif user berhasil diubah.');
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        if ($user->id === $request->user()->id) {
            return $this->fail('Anda tidak dapat menghapus akun sendiri.', 422);
        }

        try {
            $user->delete();
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000') {
                return $this->fail('User tidak dapat dihapus karena masih memiliki riwayat transaksi/aktivitas.', 409);
            }
            throw $e;
        }

        return $this->ok(null, 'User berhasil dihapus.');
    }
}