@extends('modul4.layout')

@section('title', 'Audit Aktivitas')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Jejak Perubahan Sistem</p>
        <h1 class="ws-display-title">Audit Aktivitas</h1>
    </div>
</div>

<form method="GET" action="{{ route('laporan.audit.index') }}" class="filter-bar">
    <div class="form-group">
        <label for="user_id" class="form-label">Pengguna</label>
        <select id="user_id" name="user_id" class="form-select">
            <option value="">Semua pengguna</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label for="aksi" class="form-label">Aksi</label>
        <input id="aksi" name="aksi" type="text" class="form-input ws-mono" maxlength="80" value="{{ request('aksi') }}" placeholder="KONFIRMASI_PEMBAYARAN">
    </div>
    <div class="form-group">
        <label for="nama_tabel" class="form-label">Tabel</label>
        <input id="nama_tabel" name="nama_tabel" type="text" class="form-input ws-mono" maxlength="60" value="{{ request('nama_tabel') }}">
    </div>
    <div class="form-group">
        <label for="dari" class="form-label">Dari</label>
        <input id="dari" name="dari" type="date" class="form-input ws-mono" value="{{ request('dari') }}">
    </div>
    <div class="form-group">
        <label for="sampai" class="form-label">Sampai</label>
        <input id="sampai" name="sampai" type="date" class="form-input ws-mono" value="{{ request('sampai') }}">
    </div>
    <button type="submit" class="btn btn--espresso">Filter</button>
</form>

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Pengguna</th>
                <th>Aksi</th>
                <th>Tabel &amp; ID</th>
                <th>Nilai Lama</th>
                <th>Nilai Baru</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="num">{{ $log->waktu_aksi?->format('d-m-Y H:i:s') }}</td>
                    <td><strong>{{ $log->user?->nama ?? '-' }}</strong></td>
                    <td><span class="badge badge--neutral ws-mono">{{ $log->aksi }}</span></td>
                    <td class="ws-mono">{{ $log->nama_tabel }} #{{ $log->record_id }}</td>
                    <td style="max-width: 240px; overflow-wrap: anywhere; font-size: 0.78rem; color: var(--color-smoke);">{{ $log->nilai_lama ?? '-' }}</td>
                    <td style="max-width: 240px; overflow-wrap: anywhere; font-size: 0.78rem;">{{ $log->nilai_baru ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">Tidak ada catatan aktivitas yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $logs->links() }}
@endsection
