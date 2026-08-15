<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tracking Permohonan | Baznas Kota Kediri</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-emerald-50 min-h-screen py-10">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-xl shadow-md p-6">
            <h1 class="text-xl font-bold text-emerald-900">Status Permohonan</h1>
            <p class="text-sm text-gray-500 mb-4">Nomor Pengajuan: <strong>{{ $permohonan->reference_number }}</strong></p>

            @if ($permohonan->rejection_reason)
                <div class="mb-4 p-3 bg-red-100 border border-red-300 text-red-800 rounded-md text-sm">
                    Catatan penolakan: {{ $permohonan->rejection_reason }}
                </div>
            @endif

            <ol class="space-y-4">
                @php
                    $flow = ['pending_verifikasi' => 'Menunggu Verifikasi', 'verified' => 'Terverifikasi', 'approved' => 'Disetujui', 'processed' => 'Diproses'];
                    $idx = array_search($permohonan->status->value, ['pending_verifikasi', 'verified', 'approved', 'processed'], true);
                @endphp
                @foreach ($flow as $key => $label)
                    @php $done = array_search($key, array_keys($flow), true) <= ($idx === false ? -1 : $idx); @endphp
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full flex-shrink-0 {{ $done ? 'bg-emerald-600' : 'bg-gray-300' }} text-white text-xs flex items-center justify-center">
                            {{ $done ? '✓' : (int) (array_search($key, array_keys($flow), true) + 1) }}
                        </span>
                        <div>
                            <p class="font-medium {{ $done ? 'text-emerald-800' : 'text-gray-500' }}">{{ $label }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            <div class="mt-6 text-sm text-gray-600">
                <p>Nama: {{ $permohonan->nama }}</p>
                <p>NIK: {{ $permohonan->nik }}</p>
                <p>Program: {{ $permohonan->program?->nama ?? '-' }}</p>
                @if ($permohonan->files)
                    <p class="mt-2">File pendukung: {{ count($permohonan->files) }} file terkirim</p>
                @endif
            </div>
        </div>
    </div>
</body>
</html>