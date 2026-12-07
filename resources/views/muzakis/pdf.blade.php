<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Muzaki</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #111; }
        .header { width: 100%; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 12px; text-align: center; }
        .header h1 { font-size: 14px; margin: 0; letter-spacing: 1px; }
        .header h2 { font-size: 12px; margin: 2px 0 0; }
        .header p { font-size: 8px; margin: 2px 0 0; }
        .title { text-align: center; text-decoration: underline; margin: 8px 0 2px; font-size: 12px; }
        .sub { text-align: center; margin: 0 0 10px; font-size: 9px; color: #444; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #666; padding: 3px 5px; }
        table.data th { background: #efefef; font-size: 9px; text-align: left; }
        table.data td.center { text-align: center; }
        .footer { margin-top: 14px; font-size: 8px; text-align: center; color: #555; }
    </style>
</head>
<body>
    <div class="header">
        <h1>BADAN AMIL ZAKAT NASIONAL</h1>
        <h2>BAZNAS KOTA KEDIRI</h2>
        <p>Jl. Soekarno Hatta No. 1, Kota Kediri, Jawa Timur 64114</p>
    </div>

    <h3 class="title">DAFTAR MUZAKI</h3>
    <p class="sub">Dicetak: {{ now()->format('d/m/Y H:i') }} WIB &middot; Total: {{ $muzakis->count() }} muzaki</p>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th>No. Registrasi</th>
                <th>Tgl Registrasi</th>
                <th>Nama Muzaki</th>
                <th>Instansi</th>
                <th>NPWZ</th>
                <th>Jenis</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($muzakis as $muzaki)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $muzaki->no_registrasi ?? '-' }}</td>
                    <td class="center">{{ \Carbon\Carbon::parse($muzaki->created_at)->format('d/m/Y') }}</td>
                    <td>{{ $muzaki->nama }}</td>
                    <td>{{ $muzaki->lembaga_instansi ?? '-' }}</td>
                    <td>{{ $muzaki->npwz ?? '-' }}</td>
                    <td class="center">{{ $muzaki->jenis?->label() ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="center">Tidak ada data muzaki.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Dokumen ini dibuat otomatis oleh sistem SIMBAZNAS Kota Kediri</div>
</body>
</html>
