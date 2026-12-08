@extends('modul4.layout')
@section('title', 'Detail Shift')
@section('content')
<h1>Detail Shift #{{ $shiftData->id }}</h1>

<table>
    <tbody>
        <tr>
            <th>Cabang</th>
            <td>{{ $shiftData->cabang_id }}</td>
        </tr>
        <tr>
            <th>Kasir</th>
            <td>{{ $shiftData->kasir_id }}</td>
        </tr>
        <tr>
            <th>Waktu buka</th>
            <td>{{ $shiftData->waktu_buka }}</td>
        </tr>
        <tr>
            <th>Modal awal</th>
            <td>Rp {{ number_format((float) $shiftData->modal_awal, 2, ',', '.') }}</td>
        </tr>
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
@endsection
