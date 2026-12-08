@extends('layouts.owner')

@section('title', 'Kelola Akun Pengguna')

@section('content')
    <h2>Data Akun Pengguna & Staf</h2>
    <p><a href="{{ route('owner.users.create') }}">+ Tambah Akun Baru</a></p>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>Username</th>
                <th>Role</th>
                <th>Cabang Penugasan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarUser as $index => $user)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $user->nama }}</td>
                    <td>{{ $user->username }}</td>
                    <td>{{ $user->role }}</td>
                    <td>{{ $user->cabang->nama_cabang ?? 'Semua Cabang (Owner)' }}</td>
                    <td>{{ $user->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    <td>
                        <a href="{{ route('owner.users.edit', $user->id) }}">Edit</a>
                        @if ($user->id !== auth()->id())
                            |
                            <form action="{{ route('owner.users.destroy', $user->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus akun ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">Belum ada data pengguna.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection