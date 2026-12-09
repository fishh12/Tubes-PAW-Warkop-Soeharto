@extends('modul4.layout')
@section('title', 'Detail Shift')
@section('content')
<h1>Detail Shift #{{ $shiftData->id }}</h1>

<table border="1" cellpadding="5" cellspacing="0">
    <tbody>
        <tr>
            <th>Cabang</th>
            <td>{{ $shiftData->cabang?->nama_cabang ?? '-' }}</td>
        </tr>
        <tr>
            <th>Kasir</th>
            <td>{{ $shiftData->kasir?->nama ?? '-' }}</td>
        </tr>
        <tr>
            <th>Waktu buka</th>
            <td>{{ $shiftData->waktu_buka?->format('d-m-Y H:i') }}</td>
        </tr>
        <tr>
            <th>Waktu tutup</th>
            <td>{{ $shiftData->waktu_tutup?->format('d-m-Y H:i') ?? '-' }}</td>
        </tr>
        <tr>
            <th>Modal awal</th>
            <td>Rp {{ number_format((float) $shiftData->modal_awal, 2, ',', '.') }}</td>
        </tr>
        <tr>
            <th>Total tunai sistem</th>
            <td>Rp {{ number_format((float) $shiftData->total_tunai_sistem, 2, ',', '.') }}</td>
        </tr>
        <tr>
            <th>Total QRIS sistem</th>
            <td>Rp {{ number_format((float) $shiftData->total_qris_sistem, 2, ',', '.') }}</td>
        </tr>
        @if($shiftData->status === 'tutup')
            <tr>
                <th>Kas tunai fisik</th>
                <td>Rp {{ number_format((float) $shiftData->kas_tunai_fisik, 2, ',', '.') }}</td>
            </tr>
            <tr>
                <th>Selisih kas</th>
                <td>Rp {{ number_format((float) $shiftData->selisih_kas, 2, ',', '.') }}</td>
            </tr>
        @endif
        <tr>
            <th>Status</th>
            <td>{{ $shiftData->status }}</td>
        </tr>
        <tr>
            <th>Catatan</th>
            <td>{{ $shiftData->catatan ?? '-' }}</td>
        </tr>
    </tbody>
</table>

@if(auth()->user()->role === 'kasir' && $shiftData->status === 'buka' && $shiftData->kasir_id === auth()->id())
    <h2>Tutup Shift</h2>
    <form method="POST" action="{{ route('shift.close', $shiftData->id) }}">
        @csrf

        <p>
            <label for="kas_tunai_fisik">Kas tunai fisik (Rp)</label><br>
            <input id="kas_tunai_fisik" name="kas_tunai_fisik" type="number" min="0" step="0.01" value="{{ old('kas_tunai_fisik', '0.00') }}" required>
        </p>

        <p>
            <label for="catatan_tutup">Catatan penutupan</label><br>
            <textarea id="catatan_tutup" name="catatan" maxlength="500">{{ old('catatan') }}</textarea>
        </p>

        <button type="submit">Tutup Shift</button>
    </form>
@endif

<p><a href="{{ route('shift.index') }}">Kembali ke riwayat shift</a></p>
@endsection
