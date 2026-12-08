@extends('modul4.layout')
@section('title', 'Mutasi & Riwayat Stok')
@section('content')
<h1>Mutasi dan Riwayat Stok</h1>
<p><a href="{{ route('stok.mutasi.create') }}">Tambah Mutasi Stok</a></p>
@endsection
