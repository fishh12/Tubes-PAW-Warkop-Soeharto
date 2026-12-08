@extends('layouts.owner')

@section('title', 'Dashboard Owner')

@section('content')
    <h2>Dashboard Owner</h2>
    <p>Ringkasan data master Warkop Soeharto:</p>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Total Cabang</th>
                <th>Total Akun Staf</th>
                <th>Total Meja QR</th>
                <th>Total Menu</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $totalCabang }}</td>
                <td>{{ $totalStaf }}</td>
                <td>{{ $totalMeja }}</td>
                <td>{{ $totalMenu }}</td>
            </tr>
        </tbody>
    </table>
@endsection