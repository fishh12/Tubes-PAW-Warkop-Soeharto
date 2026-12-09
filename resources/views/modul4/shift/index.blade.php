@extends('modul4.layout')
@section('title', 'Riwayat Shift')
@section('content')
<h1>Shift Kasir</h1>

@if(auth()->user()->role === 'kasir')
    @if($activeShift)
        <h2>Shift Aktif</h2>
        <p>
            <strong>Shift #{{ $activeShift->id }}</strong><br>
            Dibuka: {{ $activeShift->waktu_buka->format('d-m-Y H:i') }}<br>
            Modal awal: Rp {{ number_format((float) $activeShift->modal_awal, 2, ',', '.') }}
        </p>
        <p><a href="{{ route('shift.show', $activeShift->id) }}">Lihat detail shift aktif</a></p>
    @else
        <p><a href="{{ route('shift.create') }}">Buka Shift Baru</a></p>
    @endif
@endif

<h2>Filter Riwayat</h2>
<form method="GET" action="{{ route('shift.index') }}">
    @if(auth()->user()->role === 'owner')
        <p>
            <label for="cabang_id">Cabang</label><br>
            <select id="cabang_id" name="cabang_id">
                <option value="">Semua cabang</option>
                @foreach($cabangs as $cabang)
                    <option value="{{ $cabang->id }}" @selected(request('cabang_id') == $cabang->id)>
                        {{ $cabang->nama_cabang }}
                    </option>
                @endforeach
            </select>
        </p>
    @endif

    <p>
        <label for="status">Status</label><br>
        <select id="status" name="status">
            <option value="">Semua</option>
            <option value="buka" @selected(request('status') === 'buka')>Buka</option>
            <option value="tutup" @selected(request('status') === 'tutup')>Tutup</option>
        </select>
    </p>

    <p>
        <label for="tanggal">Tanggal buka</label><br>
        <input id="tanggal" name="tanggal" type="date" value="{{ request('tanggal') }}">
    </p>

    <button type="submit">Filter</button>
</form>

<h2>Riwayat</h2>
<table border="1" cellpadding="5" cellspacing="0">
    <thead>
        <tr>
            <th>ID</th>
            <th>Cabang</th>
            <th>Kasir</th>
            <th>Waktu buka</th>
            <th>Waktu tutup</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($shifts as $shift)
            <tr>
                <td>{{ $shift->id }}</td>
                <td>{{ $shift->cabang?->nama_cabang ?? '-' }}</td>
                <td>{{ $shift->kasir?->nama ?? '-' }}</td>
                <td>{{ $shift->waktu_buka?->format('d-m-Y H:i') }}</td>
                <td>{{ $shift->waktu_tutup?->format('d-m-Y H:i') ?? '-' }}</td>
                <td>{{ $shift->status }}</td>
                <td><a href="{{ route('shift.show', $shift->id) }}">Detail</a></td>
            </tr>
        @empty
            <tr>
                <td colspan="7">Belum ada riwayat shift.</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{ $shifts->links() }}
@endsection
