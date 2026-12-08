@extends('layouts.owner')

@section('title', 'Kelola Meja & QR')

@section('content')
    <h2>Data Meja & QR Code</h2>
    <p>
        <a href="{{ route('owner.meja.create') }}">+ Tambah Meja Baru</a>
        |
        Filter Area:
        <a href="{{ route('owner.meja.index') }}">Semua</a> |
        <a href="{{ route('owner.meja.index', ['area' => 'indoor']) }}">Indoor</a> |
        <a href="{{ route('owner.meja.index', ['area' => 'outdoor']) }}">Outdoor</a>
    </p>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>No</th>
                <th>Cabang</th>
                <th>Nomor Meja</th>
                <th>Area</th>
                <th>Kode QR</th>
                <th>Pratinjau QR</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarMeja as $index => $meja)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $meja->cabang->nama_cabang ?? '-' }}</td>
                    <td>{{ $meja->nomor_meja }}</td>
                    <td>{{ strtoupper($meja->area) }}</td>
                    <td><code>{{ $meja->kode_qr }}</code></td>
                    <td>
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(70)->generate(route('pelanggan.order', $meja->kode_qr)) !!}
                    </td>
                    <td>{{ $meja->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    <td>
                        <a href="{{ route('owner.meja.qr', $meja->id) }}">Cetak/Unduh QR</a>
                        |
                        <a href="{{ route('owner.meja.edit', $meja->id) }}">Edit</a>
                        |
                        <form action="{{ route('owner.meja.destroy', $meja->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus meja ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">Belum ada data meja.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection