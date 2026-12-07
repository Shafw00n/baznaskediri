<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>SPJ {{ $nomor }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #111; }
        .header { width: 100%; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 14px; overflow: hidden; }
        .logo { float: left; }
        .qr { float: right; }
        .kop { text-align: center; }
        .kop h1 { font-size: 15px; margin: 0; letter-spacing: 1px; }
        .kop h2 { font-size: 13px; margin: 2px 0 0; }
        .kop p { font-size: 9px; margin: 2px 0 0; }
        .title { text-align: center; text-decoration: underline; margin: 10px 0 2px; font-size: 14px; }
        .sub { text-align: center; margin: 0 0 12px; font-size: 11px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data td { border: 1px solid #444; padding: 5px 8px; }
        table.data td.label { width: 32%; font-weight: bold; background: #f2f2f2; }
        .ttd { width: 100%; margin-top: 42px; }
        .ttd td { width: 33%; text-align: center; font-size: 11px; vertical-align: top; padding: 0 4px; }
        .space { height: 64px; }
        .footer { margin-top: 24px; font-size: 9px; text-align: center; color: #555; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">@if ($logo)<img src="{{ $logo }}" width="70">@endif</div>
        <div class="qr">@if ($qr)<img src="{{ $qr }}" width="70">@endif</div>
        <div class="kop">
            <h1>BADAN AMIL ZAKAT NASIONAL</h1>
            <h2>BAZNAS KOTA KEDIRI</h2>
            <p>Jl. Soekarno Hatta No. 1, Kota Kediri, Jawa Timur 64114</p>
        </div>
    </div>

    <h3 class="title">SURAT PERTANGGUNGJAWABAN (SPJ)</h3>
    <p class="sub">Nomor: {{ $nomor }}</p>

    <table class="data">
        <tr><td class="label">Tanggal Penyaluran</td><td>{{ $penyaluran->tanggal?->format('d F Y') }}</td></tr>
        <tr><td class="label">Nama Mustahik</td><td>{{ $penyaluran->mustahik?->nama }}</td></tr>
        <tr><td class="label">Alamat</td><td>{{ $penyaluran->mustahik?->alamat ?? '-' }}</td></tr>
        <tr><td class="label">NIK</td><td>{{ $penyaluran->mustahik?->nik ?? '-' }}</td></tr>
        <tr><td class="label">Program Bantuan</td><td>{{ $penyaluran->program?->nama ?? $penyaluran->kategori_program }}</td></tr>
        <tr><td class="label">Sumber Dana</td><td>{{ $penyaluran->sumber_dana ?? '-' }}</td></tr>
        <tr><td class="label">Asnaf</td><td>{{ $penyaluran->asnaf?->label() ?? '-' }}</td></tr>
        <tr><td class="label">Jenis Bantuan</td><td>{{ $penyaluran->jenis_bantuan }}</td></tr>
        <tr><td class="label">Jumlah</td><td>Rp {{ number_format((float) $penyaluran->jumlah, 2, ',', '.') }}</td></tr>
        <tr><td class="label">Terbilang</td><td>{{ ucfirst($terbilang) }}</td></tr>
        <tr><td class="label">Status</td><td>{{ $penyaluran->status?->label() }}</td></tr>
        <tr><td class="label">Keterangan</td><td>{{ $penyaluran->keterangan ?? '-' }}</td></tr>
    </table>

    <table class="ttd">
        <tr>
            <td>Mengetahui,<br>Ketua BAZNAS Kota Kediri<br><div class="space"></div><u>........................................</u></td>
            <td>Menyetujui,<br>Bendahara<br><div class="space"></div><u>........................................</u></td>
            <td>Melaksanakan,<br>Petugas Penyalur<br><div class="space"></div><u>........................................</u></td>
        </tr>
    </table>

    <div class="footer">Dokumen ini dibuat otomatis oleh sistem SIMBAZNAS Kota Kediri &middot; Scan QR untuk verifikasi keaslian</div>
</body>
</html>