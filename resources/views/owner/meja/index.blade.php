@extends('layouts.owner')

@section('title', 'Kelola Meja & QR')

@section('content')
@php
    $totalMeja = $daftarMeja->count();
    $totalTerisi = collect($mejaTerisiIds ?? [])->count();
    $totalKosong = $daftarMeja->filter(fn ($m) => $m->aktif && ! in_array($m->id, $mejaTerisiIds ?? [], true))->count();

    $statusPesananText = [
        'menunggu_pembayaran' => 'Menunggu Bayar',
        'dibayar'             => 'Dibayar',
        'diproses'            => 'Diproses Dapur',
        'siap'                => 'Siap Diambil',
    ];
@endphp

<style>
    .floor-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(82px, 1fr));
        gap: 8px;
    }
    .floor-cell {
        min-height: 92px;
        border: 1.5px dashed var(--color-driftwood);
        border-radius: 8px;
        padding: 6px;
        background: rgba(255, 255, 255, 0.65);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        transition: background-color 0.15s ease;
    }
    .floor-cell.is-dragover {
        background: #fef3c7;
    }
    .floor-table-card {
        cursor: grab;
        border-radius: 6px;
        padding: 6px;
        margin-top: 4px;
        user-select: none;
        border: 1.5px solid #d1d5db;
        background: #f3f4f6;
    }
    .floor-table-card--kosong {
        background: #f0fdf4;
        border-color: var(--status-ok-ink, #166534);
    }
    .floor-table-card--terisi {
        background: #fff7ed;
        border-color: var(--color-corten, #c2410c);
    }
    .floor-table-card--off {
        background: #f3f4f6;
        border-color: #d1d5db;
    }
    .floor-table-card.is-selected {
        outline: 2px solid var(--color-corten, #b45309);
    }
</style>

<div class="page-head">
    <div>
        <p class="ws-eyebrow">Titik Pemesanan Mandiri</p>
        <h1 class="ws-display-title">Meja, Denah &amp; Kode QR</h1>
        <p class="page-head__sub">Atur tata letak denah meja indoor/outdoor, pantau okupansi real-time, dan cetak kartu QR.</p>
    </div>
    <div class="page-head__actions" style="display: flex; flex-wrap: wrap; gap: 8px;">
        <a href="{{ route('owner.meja.create') }}" class="btn btn--primary">+ Tambah Meja Baru</a>
    </div>
</div>

{{-- Ringkasan Okupansi --}}
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: var(--sp-5);">
    <div class="ws-card" style="padding: 14px 16px;">
        <div class="ws-eyebrow">Total Meja</div>
        <div class="ws-mono" style="font-size: 1.45rem; font-weight: 700;">{{ $totalMeja }}</div>
    </div>
    <div class="ws-card" style="padding: 14px 16px; border-left: 4px solid var(--status-ok-ink, #166534);">
        <div class="ws-eyebrow">Meja Kosong (Aktif)</div>
        <div class="ws-mono" style="font-size: 1.45rem; font-weight: 700; color: var(--status-ok-ink, #166534);">{{ $totalKosong }}</div>
    </div>
    <div class="ws-card" style="padding: 14px 16px; border-left: 4px solid var(--color-corten, #b45309);">
        <div class="ws-eyebrow">Meja Terisi</div>
        <div class="ws-mono" style="font-size: 1.45rem; font-weight: 700; color: var(--color-corten-deep, #92400e);">{{ $totalTerisi }}</div>
    </div>
</div>

{{-- Denah Meja Interaktif --}}
@if ($daftarMeja->isNotEmpty())
<section class="ws-card" style="margin-bottom: var(--sp-6);" aria-label="Denah meja interaktif">
    <div class="ws-card__head" style="flex-wrap: wrap; gap: 10px;">
        <div>
            <h2 class="ws-card__title">Denah Tata Letak &amp; Okupansi Meja</h2>
            <p style="margin: 4px 0 0; font-size: 0.84rem; color: var(--color-smoke);">
                Seret kartu meja ke kotak grid tujuan (atau klik kartu meja lalu klik kotak tujuan), kemudian klik <strong>Simpan Tata Letak Denah</strong>.
            </p>
        </div>
        <form id="form-denah-meja" method="POST" action="{{ route('owner.meja.layout.update') }}" style="margin: 0; display: flex; align-items: center; gap: 8px;">
            @csrf
            @method('PATCH')
            @foreach ($daftarMeja as $m)
                <input type="hidden" name="posisi[{{ $m->id }}][baris]" id="input-baris-{{ $m->id }}" value="{{ max(1, (int) ($m->posisi_baris ?? 1)) }}">
                <input type="hidden" name="posisi[{{ $m->id }}][kolom]" id="input-kolom-{{ $m->id }}" value="{{ max(1, (int) ($m->posisi_kolom ?? 1)) }}">
            @endforeach
            <span id="denah-dirty-badge" class="badge badge--warn" hidden>Perubahan belum disimpan</span>
            <button type="submit" class="btn btn--primary btn--sm">Simpan Tata Letak Denah</button>
        </form>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 18px;">
        @foreach (['indoor' => 'Area Indoor', 'outdoor' => 'Area Outdoor'] as $areaKey => $areaLabel)
            @php
                $mejaArea = $daftarMeja->where('area', $areaKey)->values();
                $maxBaris = max(4, (int) $mejaArea->max('posisi_baris'));
                $maxKolom = max(4, (int) $mejaArea->max('posisi_kolom'));
                $slotMap = [];
                $unplaced = [];
                foreach ($mejaArea as $m) {
                    $r = max(1, (int) ($m->posisi_baris ?? 1));
                    $c = max(1, (int) ($m->posisi_kolom ?? 1));
                    $key = $r.'-'.$c;
                    if (! isset($slotMap[$key])) {
                        $slotMap[$key] = $m;
                    } else {
                        $unplaced[] = $m;
                    }
                }
                foreach ($unplaced as $m) {
                    $placed = false;
                    for ($r = 1; $r <= $maxBaris + 2 && ! $placed; $r++) {
                        for ($c = 1; $c <= $maxKolom && ! $placed; $c++) {
                            if (! isset($slotMap[$r.'-'.$c])) {
                                $slotMap[$r.'-'.$c] = $m;
                                $maxBaris = max($maxBaris, $r);
                                $placed = true;
                            }
                        }
                    }
                }
            @endphp

            <div style="background: var(--color-sandstone-tint, #faf7f2); border: 1px solid var(--color-driftwood); border-radius: var(--radius-card, 10px); padding: 14px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <strong style="font-size: 0.98rem;">{{ $areaLabel }}</strong>
                    <span class="badge badge--neutral">{{ $mejaArea->count() }} meja</span>
                </div>

                <div class="floor-grid" data-area="{{ $areaKey }}" data-cols="{{ $maxKolom }}">
                    @for ($r = 1; $r <= $maxBaris; $r++)
                        @for ($c = 1; $c <= $maxKolom; $c++)
                            @php
                                $cellKey = $r.'-'.$c;
                                $mejaCell = $slotMap[$cellKey] ?? null;
                            @endphp
                            <div
                                class="floor-cell"
                                data-area="{{ $areaKey }}"
                                data-baris="{{ $r }}"
                                data-kolom="{{ $c }}"
                            >
                                <span class="ws-mono" style="font-size: 0.66rem; color: var(--color-smoke);">B{{ $r }}&middot;K{{ $c }}</span>

                                @if ($mejaCell)
                                    @php
                                        $terisi = in_array($mejaCell->id, $mejaTerisiIds ?? [], true);
                                        $orderAktif = $pesananAktifPerMeja[$mejaCell->id] ?? null;
                                        $tileModifier = ! $mejaCell->aktif
                                            ? 'floor-table-card--off'
                                            : ($terisi ? 'floor-table-card--terisi' : 'floor-table-card--kosong');
                                    @endphp
                                    <div
                                        class="floor-table-card {{ $tileModifier }}"
                                        draggable="true"
                                        data-meja-id="{{ $mejaCell->id }}"
                                        data-area="{{ $mejaCell->area }}"
                                        title="Seret atau klik untuk memindahkan posisi Meja {{ $mejaCell->nomor_meja }}"
                                    >
                                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 4px;">
                                            <strong class="ws-mono" style="font-size: 0.85rem;">{{ $mejaCell->nomor_meja }}</strong>
                                            @if (! $mejaCell->aktif)
                                                <span class="badge badge--err" style="font-size: 0.65rem; padding: 1px 5px;">Off</span>
                                            @elseif ($terisi)
                                                <span class="badge badge--warn" style="font-size: 0.65rem; padding: 1px 5px;">Terisi</span>
                                            @else
                                                <span class="badge badge--ok" style="font-size: 0.65rem; padding: 1px 5px;">Kosong</span>
                                            @endif
                                        </div>

                                        @if ($orderAktif)
                                            <div style="font-size: 0.72rem; margin-top: 3px; line-height: 1.25;">
                                                <strong class="ws-mono">{{ $orderAktif->no_antrean }}</strong> &middot; {{ \Illuminate\Support\Str::limit($orderAktif->nama_pelanggan, 12) }}
                                                <div style="color: var(--color-corten-deep);">{{ $statusPesananText[$orderAktif->status] ?? $orderAktif->status }}</div>
                                            </div>
                                        @else
                                            <div style="font-size: 0.7rem; color: var(--color-smoke); margin-top: 4px;">Siap ditempati</div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endfor
                    @endfor
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif

<form method="GET" action="{{ route('owner.meja.index') }}" class="filter-bar" aria-label="Cari dan filter meja">
    <div class="form-group">
        <label for="cari" class="form-label">Cari Nomor Meja atau Kode QR</label>
        <input type="search" id="cari" name="cari" class="form-input" value="{{ request('cari') }}" placeholder="Contoh: IN-01, OUT-02, 13">
    </div>
    <div class="form-group">
        <label for="area" class="form-label">Area Meja</label>
        <select id="area" name="area" class="form-select">
            <option value="">Semua area</option>
            <option value="indoor" @selected(request('area') === 'indoor')>Indoor</option>
            <option value="outdoor" @selected(request('area') === 'outdoor')>Outdoor</option>
        </select>
    </div>
    <button type="submit" class="btn btn--espresso">Cari</button>
    @if (request()->filled('cari') || request()->filled('area'))
        <a href="{{ route('owner.meja.index') }}" class="btn btn--ghost">Reset</a>
    @endif
</form>

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Nomor Meja</th>
                <th>Area &amp; Posisi</th>
                <th>Keterisian</th>
                <th>Kode QR</th>
                <th>Pratinjau</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarMeja as $index => $meja)
                @php
                    $terisi = in_array($meja->id, $mejaTerisiIds ?? [], true);
                    $orderAktif = $pesananAktifPerMeja[$meja->id] ?? null;
                @endphp
                <tr>
                    <td class="num">{{ $index + 1 }}</td>
                    <td><strong class="ws-mono" style="font-size: 1rem;">Meja {{ $meja->nomor_meja }}</strong></td>
                    <td>
                        <span class="badge badge--neutral">{{ strtoupper($meja->area) }}</span>
                        <span class="ws-mono" style="font-size: 0.78rem; color: var(--color-smoke); margin-left: 4px;">
                            Baris {{ $meja->posisi_baris ?? 1 }}, Kolom {{ $meja->posisi_kolom ?? 1 }}
                        </span>
                        <div style="font-size: 0.78rem; color: var(--color-smoke); margin-top: 3px;">{{ $meja->cabang->nama_cabang ?? '-' }}</div>
                    </td>
                    <td>
                        <span class="badge {{ $terisi ? 'badge--warn' : 'badge--ok' }}">
                            {{ $terisi ? 'Terisi' : 'Kosong' }}
                        </span>
                        @if ($orderAktif)
                            <div style="font-size: 0.76rem; color: var(--color-smoke); margin-top: 2px;">
                                {{ $orderAktif->no_antrean }} ({{ $orderAktif->nama_pelanggan }})
                            </div>
                        @endif
                    </td>
                    <td class="ws-mono" style="font-size: 0.8rem;">{{ $meja->kode_qr }}</td>
                    <td>
                        <div style="display: inline-block; padding: 4px; background: var(--color-bone); border: 1px solid var(--color-driftwood);">
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(58)->margin(0)->generate(route('pelanggan.order', $meja->kode_qr)) !!}
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $meja->aktif ? 'badge--ok' : 'badge--err' }}">
                            {{ $meja->aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a href="{{ route('owner.meja.qr', $meja->id) }}" class="btn btn--outline btn--sm">Cetak QR</a>
                            <a href="{{ route('owner.meja.edit', $meja->id) }}" class="btn btn--ghost btn--sm">Edit</a>
                            <form action="{{ route('owner.meja.destroy', $meja->id) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Yakin ingin menghapus meja ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-state">Belum ada data meja yang cocok. Tambahkan meja baru untuk membuat kode QR.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        document.querySelectorAll('.floor-grid').forEach((grid) => {
            const cols = parseInt(grid.dataset.cols || '4', 10);
            grid.style.gridTemplateColumns = 'repeat(' + cols + ', minmax(82px, 1fr))';
        });

        let draggedCard = null;
        let selectedCard = null;
        const dirtyBadge = document.getElementById('denah-dirty-badge');

        function markDirty() {
            if (dirtyBadge) dirtyBadge.hidden = false;
        }

        function syncCoordinates() {
            document.querySelectorAll('.floor-cell').forEach((cell) => {
                const card = cell.querySelector('.floor-table-card');
                if (!card) return;
                const id = card.dataset.mejaId;
                const inBaris = document.getElementById('input-baris-' + id);
                const inKolom = document.getElementById('input-kolom-' + id);
                if (inBaris) inBaris.value = cell.dataset.baris;
                if (inKolom) inKolom.value = cell.dataset.kolom;
            });
        }

        function moveOrSwapCard(card, targetCell) {
            if (!card || !targetCell) return;
            if (card.dataset.area !== targetCell.dataset.area) return;

            const originCell = card.parentElement;
            if (!originCell || originCell === targetCell) return;

            const existingCard = targetCell.querySelector('.floor-table-card');
            targetCell.appendChild(card);
            if (existingCard) {
                originCell.appendChild(existingCard);
            }

            syncCoordinates();
            markDirty();
        }

        document.querySelectorAll('.floor-table-card').forEach((card) => {
            card.addEventListener('dragstart', (e) => {
                draggedCard = card;
                card.style.opacity = '0.55';
                if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
            });

            card.addEventListener('dragend', () => {
                card.style.opacity = '1';
                draggedCard = null;
            });

            card.addEventListener('click', (e) => {
                e.stopPropagation();
                if (selectedCard === card) {
                    card.classList.remove('is-selected');
                    selectedCard = null;
                    return;
                }
                if (selectedCard && selectedCard.dataset.area === card.dataset.area) {
                    moveOrSwapCard(selectedCard, card.parentElement);
                    selectedCard.classList.remove('is-selected');
                    selectedCard = null;
                    return;
                }
                if (selectedCard) selectedCard.classList.remove('is-selected');
                selectedCard = card;
                card.classList.add('is-selected');
            });
        });

        document.querySelectorAll('.floor-cell').forEach((cell) => {
            cell.addEventListener('dragover', (e) => {
                if (draggedCard && draggedCard.dataset.area === cell.dataset.area) {
                    e.preventDefault();
                    cell.classList.add('is-dragover');
                }
            });

            cell.addEventListener('dragleave', () => {
                cell.classList.remove('is-dragover');
            });

            cell.addEventListener('drop', (e) => {
                e.preventDefault();
                cell.classList.remove('is-dragover');
                if (draggedCard) {
                    moveOrSwapCard(draggedCard, cell);
                }
            });

            cell.addEventListener('click', () => {
                if (selectedCard && selectedCard.dataset.area === cell.dataset.area) {
                    moveOrSwapCard(selectedCard, cell);
                    selectedCard.classList.remove('is-selected');
                    selectedCard = null;
                }
            });
        });
    })();
</script>
@endpush