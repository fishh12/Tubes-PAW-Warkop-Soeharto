@extends('modul4.layout')

@section('title', 'Shift Kasir')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Rekonsiliasi Kas &amp; Shift</p>
        <h1 class="ws-display-title">Shift Kasir</h1>
    </div>
    @if (auth()->user()->role === 'kasir' && ! $activeShift)
        <a href="{{ route('shift.create') }}" class="btn btn--primary">+ Buka Shift Baru</a>
    @endif
</div>

@if (auth()->user()->role === 'kasir' && $activeShift)
    <section class="ws-card" style="margin-bottom: var(--sp-5); border-color: var(--status-ok-border); background: var(--status-ok-bg);">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px;">
            <div>
                <span class="badge badge--ok">Shift Sedang Buka</span>
                <h2 style="margin: 8px 0 4px; font-family: var(--font-display); font-size: 1.4rem;">Shift #{{ $activeShift->id }}</h2>
                <div style="font-size: 0.88rem;">
                    Dibuka: <strong class="ws-mono">{{ $activeShift->waktu_buka->format('d-m-Y H:i') }}</strong> &middot;
                    Modal awal: <strong class="ws-mono">Rp {{ number_format((float) $activeShift->modal_awal, 0, ',', '.') }}</strong>
                </div>
            </div>
            <a href="{{ route('shift.show', $activeShift->id) }}" class="btn btn--primary">Detail / Tutup Shift</a>
        </div>
    </section>
@endif

<form method="GET" action="{{ route('shift.index') }}" class="filter-bar">
    @if (auth()->user()->role === 'owner')
        <div class="form-group">
            <label for="cabang_id" class="form-label">Cabang</label>
            <select id="cabang_id" name="cabang_id" class="form-select">
                <option value="">Semua cabang</option>
                @foreach ($cabangs as $cabang)
                    <option value="{{ $cabang->id }}" @selected(request('cabang_id') == $cabang->id)>{{ $cabang->nama_cabang }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <div class="form-group">
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" class="form-select">
            <option value="">Semua</option>
            <option value="buka" @selected(request('status') === 'buka')>Buka</option>
            <option value="tutup" @selected(request('status') === 'tutup')>Tutup</option>
        </select>
    </div>
    <div class="form-group">
        <label for="tanggal" class="form-label">Tanggal Buka</label>
        <input id="tanggal" name="tanggal" type="date" class="form-input ws-mono" value="{{ request('tanggal') }}">
    </div>
    <button type="submit" class="btn btn--espresso">Filter</button>
</form>

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Cabang</th>
                <th>Kasir</th>
                <th>Waktu Buka</th>
                <th>Waktu Tutup</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($shifts as $shift)
                <tr>
                    <td class="ws-mono">#{{ $shift->id }}</td>
                    <td>{{ $shift->cabang?->nama_cabang ?? '-' }}</td>
                    <td><strong>{{ $shift->kasir?->nama ?? '-' }}</strong></td>
                    <td class="num">{{ $shift->waktu_buka?->format('d-m-Y H:i') }}</td>
                    <td class="num">{{ $shift->waktu_tutup?->format('d-m-Y H:i') ?? '-' }}</td>
                    <td>
                        <span class="badge {{ $shift->status === 'buka' ? 'badge--ok' : 'badge--neutral' }}">
                            {{ ucfirst($shift->status) }}
                        </span>
                    </td>
                    <td><a href="{{ route('shift.show', $shift->id) }}" class="btn btn--outline btn--sm">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-state">Belum ada riwayat shift kasir.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $shifts->links() }}
@endsection
