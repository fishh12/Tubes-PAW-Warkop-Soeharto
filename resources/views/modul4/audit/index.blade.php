@extends('modul4.layout')
@section('title', 'Audit Aktivitas')
@section('content')
<h1>Audit Aktivitas</h1>

<form method="GET" action="{{ route('laporan.audit.index') }}">
    <p><label for="user_id">Pengguna</label><br><select id="user_id" name="user_id"><option value="">Semua pengguna</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->nama }}</option>@endforeach</select></p>
    <p><label for="aksi">Aksi</label><br><input id="aksi" name="aksi" type="text" maxlength="80" value="{{ request('aksi') }}"></p>
    <p><label for="nama_tabel">Nama tabel</label><br><input id="nama_tabel" name="nama_tabel" type="text" maxlength="60" value="{{ request('nama_tabel') }}"></p>
    <p><label for="dari">Dari</label><br><input id="dari" name="dari" type="date" value="{{ request('dari') }}"></p>
    <p><label for="sampai">Sampai</label><br><input id="sampai" name="sampai" type="date" value="{{ request('sampai') }}"></p>
    <button type="submit">Filter</button>
</form>

<table border="1" cellpadding="5" cellspacing="0">
    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Tabel</th><th>ID Rekam</th><th>Nilai lama</th><th>Nilai baru</th></tr></thead>
    <tbody>
    @forelse($logs as $log)
        <tr><td>{{ $log->waktu_aksi?->format('d-m-Y H:i:s') }}</td><td>{{ $log->user?->nama ?? '-' }}</td><td>{{ $log->aksi }}</td><td>{{ $log->nama_tabel }}</td><td>{{ $log->record_id }}</td><td>{{ $log->nilai_lama ?? '-' }}</td><td>{{ $log->nilai_baru ?? '-' }}</td></tr>
    @empty
        <tr><td colspan="7">Tidak ada aktivitas.</td></tr>
    @endforelse
    </tbody>
</table>

{{ $logs->links() }}
@endsection
