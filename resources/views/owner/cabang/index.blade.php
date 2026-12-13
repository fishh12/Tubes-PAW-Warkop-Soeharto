@extends('layouts.owner')

@section('title', 'Kelola Cabang')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Lokasi Usaha</p>
        <h1 class="ws-display-title">Data Cabang</h1>
    </div>
    <a href="{{ route('owner.cabang.create') }}" class="btn btn--primary">+ Tambah Cabang Baru</a>
</div>

<div class="table-wrap">
    <table class="ws-table">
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
                    <td class="num">{{ $index + 1 }}</td>
                    <td class="ws-mono"><strong>{{ $cabang->kode_cabang }}</strong></td>
                    <td><strong>{{ $cabang->nama_cabang }}</strong></td>
                    <td>{{ $cabang->alamat }}</td>
                    <td>
                        <span class="badge {{ $cabang->aktif ? 'badge--ok' : 'badge--err' }}">
                            {{ $cabang->aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a href="{{ route('owner.cabang.edit', $cabang->id) }}" class="btn btn--outline btn--sm">Edit</a>
                            <form action="{{ route('owner.cabang.destroy', $cabang->id) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Yakin ingin menghapus cabang ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">Belum ada data cabang terdaftar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
