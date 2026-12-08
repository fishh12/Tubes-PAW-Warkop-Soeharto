@extends('layouts.owner')

@section('title', 'Kelola Cabang')

@section('content')
    <h2>Data Cabang</h2>
    <p><a href="{{ route('owner.cabang.create') }}">+ Tambah Cabang Baru</a></p>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Cabang</th>
                <th>Nama Cabang</th>
                <th>Alamat</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarCabang as $index => $cabang)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $cabang->kode_cabang }}</td>
                    <td>{{ $cabang->nama_cabang }}</td>
                    <td>{{ $cabang->alamat }}</td>
                    <td>{{ $cabang->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    <td>
                        <a href="{{ route('owner.cabang.edit', $cabang->id) }}">Edit</a>
                        |
                        <form action="{{ route('owner.cabang.destroy', $cabang->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus cabang ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Belum ada data cabang.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection