<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kwitansi {{ $nomor }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #111; }
        .box { border: 2px solid #000; padding: 18px 22px; margin: 20px; }
        .header { overflow: hidden; margin-bottom: 12px; }
        .logo { float: left; }
        .qr { float: right; }
        .kop { text-align: center; }
        .kop h1 { font-size: 15px; margin: 0; letter-spacing: 1px; }
        .kop h2 { font-size: 13px; margin: 2px 0 0; }
        .title { text-align: center; font-size: 18px; font-weight: bold; margin: 14px 0 2px; }
        .sub { text-align: center; margin: 0 0 16px; font-size: 11px; }
        table.kwitansi { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.kwitansi td { padding: 7px 8px; vertical-align: top; }
        table.kwitansi td.label { width: 28%; font-weight: bold; }
        .garis { border-bottom: 1px dotted #555; }
        .ttd { width: 100%; margin-top: 46px; }
        .ttd td { width: 50%; text-align: center; font-size: 11px; vertical-align: top; }
        .space { height: 64px; }
    </style>
</head>
<body>
    <div class="box">
        <div class="header">
            <div class="logo">@if ($logo)<img src="{{ $logo }}" width="60">@endif</div>
            <div class="qr">@if ($qr)<img src="{{ $qr }}" width="60">@endif</div>
            <div class="kop">
                <h1>BADAN AMIL ZAKAT NASIONAL</h1>
                <h2>BAZNAS KOTA KEDIRI</h2>
            </div>
        </div>

        <h3 class="title">K W I T A N S I</h3>
        <p class="sub">Nomor: {{ $nomor }}</p>

        <table class="kwitansi">
            <tr>
                <td class="label">Sudah Terima Dari</td>
                <td class="garis">: BAZNAS Kota Kediri</td>
            </tr>
            <tr>
                <td class="label">Uang Sejumlah</td>
                <td class="garis">: Rp {{ number_format((float) $penyaluran->jumlah, 2, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Terbilang</td>
                <td>: <b>{{ ucfirst($terbilang) }}</b></td>
            </tr>
            <tr>
                <td class="label">Untuk Pembayaran</td>
                <td class="garis">: Penyaluran bantuan {{ $penyaluran->jenis_bantuan }} atas nama {{ $penyaluran->mustahik?->nama }} ({{ $penyaluran->program?->nama ?? $penyaluran->kategori_program }})</td>
            </tr>
            <tr>
                <td class="label">Tanggal</td>
                <td class="garis">: {{ $penyaluran->tanggal?->format('d F Y') }}</td>
            </tr>
        </table>

        <table class="ttd">
            <tr>
                <td>Penerima,<br><div class="space"></div><u>........................................</u><br>({{ $penyaluran->mustahik?->nama }})</td>
                <td>Bendahara,<br><div class="space"></div><u>........................................</u></td>
            </tr>
        </table>
    </div>
</body>
</html>