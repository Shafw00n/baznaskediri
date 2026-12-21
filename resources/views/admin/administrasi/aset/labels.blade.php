<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Desain Label Inventaris Aset — BAZNAS Kota Kediri</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            body { background: #ffffff !important; margin: 0; padding: 0; }
            .no-print { display: none !important; }
            .label-sheet { gap: 10px !important; padding: 0 !important; }
            .aset-sticker { break-inside: avoid; page-break-inside: avoid; box-shadow: none !important; }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen font-sans text-slate-800">
    {{-- Toolbar atas (tersembunyi saat print) --}}
    <div class="no-print sticky top-0 z-20 flex items-center justify-between border-b border-slate-200 bg-white px-6 py-3 shadow-sm">
        <div>
            <h1 class="text-sm font-bold text-slate-800">Desain Label Inventaris Aset BAZNAS Kota Kediri</h1>
            <p class="text-xs text-slate-500">Menampilkan {{ $labels->count() }} stiker label siap cetak (Barcode Code 128 + QR Code offline).</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.administrasi.aset.index') }}" class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Kembali ke Daftar Aset
            </a>
            <button type="button" onclick="window.print()" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                Cetak Stiker / Simpan PDF
            </button>
        </div>
    </div>

    <div class="label-sheet mx-auto max-w-6xl p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
        @forelse ($labels as $entry)
            @php
                /** @var \App\Models\Aset $aset */
                $aset = $entry['aset'];
            @endphp
            <div class="aset-sticker relative overflow-hidden rounded-[22px] border-[5px] border-teal-700 bg-white p-4 shadow-md">
                {{-- Header label INVENTARIS ASET --}}
                <div class="text-center">
                    <span class="inline-block border-b-2 border-slate-800 px-4 pb-0.5 text-lg font-black uppercase tracking-[0.2em] text-slate-800">
                        INVENTARIS ASET
                    </span>
                </div>

                {{-- Body: Logo kiri + Barcode kanan --}}
                <div class="mt-3 flex items-center gap-4">
                    <div class="flex w-32 shrink-0 flex-col items-center text-center border-r-2 border-teal-700 pr-3">
                        <img src="{{ asset('img/garuda.webp') }}" alt="BAZNAS" class="h-12 w-12 object-contain">
                        <div class="mt-1 text-sm font-black leading-tight text-emerald-800">BAZNAS</div>
                        <div class="text-[8px] font-semibold leading-tight text-slate-700">Badan Amil Zakat Nasional</div>
                        <div class="text-[10px] font-extrabold text-emerald-900">KOTA KEDIRI</div>
                        <div class="mt-1.5 inline-flex h-7 w-7 items-center justify-center rounded-full bg-rose-600 text-[11px] font-black text-white shadow">
                            {{ $aset->kategori_aset_kode }}
                        </div>
                    </div>

                    <div class="min-w-0 flex-1 flex flex-col items-center justify-center">
                        <div class="h-14 w-full max-w-[300px]">
                            {!! $entry['barcode_svg'] !!}
                        </div>
                        <div class="mt-1.5 font-mono text-xs font-extrabold tracking-widest text-slate-900">
                            {{ $aset->no_aset }}
                        </div>
                        <div class="mt-0.5 truncate max-w-full text-[10px] font-semibold text-slate-500">
                            {{ $aset->nama_barang }} ({{ $aset->tahun }})
                        </div>
                    </div>
                </div>

                {{-- Footer Tagline + Kontak + QR --}}
                <div class="mt-3 flex items-end justify-between gap-3 border-t border-slate-200 pt-2.5">
                    <div class="flex-1">
                        <div class="text-[11px] font-black tracking-[0.18em] text-slate-800">
                            AMANAH · PROFESIONAL · TRANSPARAN
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-3 text-[11px] font-extrabold">
                            <span class="text-pink-600">IG: @BAZNASKOTAKEDIRI</span>
                            <span class="text-emerald-700">WA: 0852 3236 1010</span>
                        </div>
                    </div>
                    <div class="h-16 w-16 shrink-0 rounded-lg border-2 border-teal-700 bg-white p-0.5">
                        {!! $entry['qr_svg'] !!}
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2 rounded-2xl bg-white p-10 text-center text-sm text-slate-500 shadow">
                Tidak ada aset yang dipilih untuk dicetak labelnya.
            </div>
        @endforelse
    </div>
</body>
</html>
