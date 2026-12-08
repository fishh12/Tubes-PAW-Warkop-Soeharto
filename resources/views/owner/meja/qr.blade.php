@extends('layouts.owner')

@section('title', 'QR Code Meja ' . $meja->nomor_meja)

@section('content')
    <h2>Kartu QR Code Meja</h2>

    <table border="1" cellpadding="16" cellspacing="0">
        <tr>
            <td align="center">
                <strong>{{ $meja->cabang->nama_cabang ?? 'Warkop Soeharto' }}</strong><br>
                <span>Meja {{ $meja->nomor_meja }} ({{ strtoupper($meja->area) }})</span>
                <p>
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(220)->generate($urlOrder) !!}
                </p>
                <code>{{ $meja->kode_qr }}</code><br>
                <small>{{ $urlOrder }}</small>
            </td>
        </tr>
    </table>

    <p>
        <button type="button" onclick="window.print()">Cetak QR</button>
        |
        <a href="{{ route('owner.meja.qr.download', $meja->id) }}">Unduh SVG</a>
        |
        <a href="{{ route('owner.meja.index') }}">Kembali ke Daftar Meja</a>
    </p>
@endsection