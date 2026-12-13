@extends('layouts.owner')

@section('title', 'Akun Staf & Pengguna')

@section('content')
@php
    $roleLabels = [
        'owner' => 'Owner / Admin',
        'kasir' => 'Kasir',
        'dapur_barista' => 'Dapur & Barista',
    ];
@endphp

<div class="page-head">
    <div>
        <p class="ws-eyebrow">Manajemen Tim &amp; Akses</p>
        <h1 class="ws-display-title">Akun Staf &amp; Admin</h1>
        <p class="page-head__sub">Atur ID staf, peran kerja, dan aktif/nonaktifkan akses login kapan saja.</p>
    </div>
    <a href="{{ route('owner.users.create') }}" class="btn btn--primary">+ Tambah Akun Staf</a>
</div>

<form method="GET" action="{{ route('owner.users.index') }}" class="filter-bar" aria-label="Cari akun staf">
    <div class="form-group">
        <label for="cari" class="form-label">Cari Nama atau ID Staf</label>
        <input type="search" id="cari" name="cari" class="form-input" value="{{ request('cari') }}" placeholder="Ketik nama lengkap atau ID staf">
    </div>
    <div class="form-group">
        <label for="role" class="form-label">Peran</label>
        <select id="role" name="role" class="form-select">
            <option value="">Semua peran</option>
            <option value="kasir" @selected(request('role') === 'kasir')>Kasir</option>
            <option value="dapur_barista" @selected(request('role') === 'dapur_barista')>Dapur &amp; Barista</option>
            <option value="owner" @selected(request('role') === 'owner')>Owner / Admin</option>
        </select>
    </div>
    <button type="submit" class="btn btn--espresso">Cari</button>
    @if (request()->filled('cari') || request()->filled('role'))
        <a href="{{ route('owner.users.index') }}" class="btn btn--ghost">Reset</a>
    @endif
</form>

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>ID Staf</th>
                <th>Nama Lengkap</th>
                <th>Peran</th>
                <th>Cabang Penugasan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarUser as $user)
                <tr>
                    <td class="ws-mono"><strong>{{ $user->username }}</strong></td>
                    <td><strong>{{ $user->nama }}</strong></td>
                    <td>
                        <span class="badge {{ $user->role === 'owner' ? 'badge--espresso' : 'badge--corten' }}">
                            {{ $roleLabels[$user->role] ?? $user->role }}
                        </span>
                    </td>
                    <td>{{ $user->cabang->nama_cabang ?? 'Semua Cabang (Owner)' }}</td>
                    <td>
                        <span class="badge {{ $user->aktif ? 'badge--ok' : 'badge--err' }}">
                            {{ $user->aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            @if ($user->id !== auth()->id())
                                <form action="{{ route('owner.users.toggle-aktif', $user->id) }}" method="POST" style="margin: 0;">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn {{ $user->aktif ? 'btn--ghost' : 'btn--outline' }} btn--sm">
                                        {{ $user->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('owner.users.edit', $user->id) }}" class="btn btn--outline btn--sm">Edit</a>
                            @if ($user->id !== auth()->id())
                                <form action="{{ route('owner.users.destroy', $user->id) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Yakin ingin menghapus akun ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">Tidak ada akun staf yang cocok dengan pencarian Anda.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
