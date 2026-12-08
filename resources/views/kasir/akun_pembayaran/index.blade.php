@extends('layouts.kasir')

@section('title', 'Kelola Akun QRIS')

@section('content')
<section>
    <div>
        <h2>Akun Pembayaran QRIS Statis</h2>
        <p>Daftar kode QRIS cabang untuk verifikasi pembayaran non-tunai di kasir.</p>
        <a href="{{ route('kasir.akun-pembayaran.create') }}">+ Tambah Akun QRIS</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Gambar QRIS</th>
                <th>Nama Merchant</th>
                <th>Metode</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($akunList as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        @if ($item->gambar_qris && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->gambar_qris))
                            <img src="{{ asset('storage/' . $item->gambar_qris) }}" alt="QRIS {{ $item->nama_merchant }}" width="80">
                        @else
                            <span>Belum ada gambar</span>
                        @endif
                    </td>
                    <td>{{ $item->nama_merchant }}</td>
                    <td>QRIS Statis</td>
                    <td>{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    <td>
                        <a href="{{ route('kasir.akun-pembayaran.edit', $item->id) }}">Edit</a>
                        <form method="POST" action="{{ route('kasir.akun-pembayaran.destroy', $item->id) }}" onsubmit="return confirm('Hapus akun QRIS ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Belum ada akun QRIS statis terdaftar untuk cabang ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>
@endsection