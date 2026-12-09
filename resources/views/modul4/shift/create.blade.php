@extends('modul4.layout')
@section('title', 'Buka Shift')
@section('content')
<h1>Buka Shift Kasir</h1>

<form method="POST" action="{{ route('shift.store') }}">
    @csrf

    <p>
        <label for="modal_awal">Modal awal (Rp)</label><br>
        <input id="modal_awal" name="modal_awal" type="number" min="0" step="0.01" value="{{ old('modal_awal', '0.00') }}" required>
    </p>

    <p>
        <label for="catatan">Catatan</label><br>
        <textarea id="catatan" name="catatan" maxlength="500">{{ old('catatan') }}</textarea>
    </p>

    <button type="submit">Buka Shift</button>
</form>
@endsection
