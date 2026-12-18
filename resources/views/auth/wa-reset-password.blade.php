<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/webp" href="{{ asset('img/garuda.webp') }}">

    <title>Atur Ulang Kata Sandi {{ $meta['label'] }} — BAZNAS Kota Kediri</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full font-sans antialiased bg-slate-50 text-slate-800" x-data="{ showPass: false, showConfirm: false }">

    <div class="min-h-screen bg-slate-50 flex flex-col md:flex-row relative overflow-hidden">

        <div class="w-full md:w-6/12 lg:w-5/12 min-h-screen flex flex-col justify-between p-6 sm:p-10 md:p-14 bg-white shadow-2xl z-10">

            <div class="flex items-center justify-between">
                <a href="{{ route('landing') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('img/garuda.webp') }}" alt="Garuda" class="w-11 h-11 object-contain drop-shadow">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-display font-black text-xl text-emerald-800 tracking-tight leading-none">BAZNAS</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 uppercase tracking-wider">
                                {{ $meta['badge'] }}
                            </span>
                        </div>
                        <p class="text-[11px] font-semibold text-slate-500 tracking-wider">KOTA KEDIRI</p>
                    </div>
                </a>
                <a href="{{ route($meta['login_route']) }}" class="text-xs font-semibold text-slate-500 hover:text-emerald-700 transition-colors inline-flex items-center gap-1">
                    <i class="ti ti-arrow-left text-sm"></i> Halaman Masuk
                </a>
            </div>

            <div class="my-auto max-w-sm w-full mx-auto py-8">
                <div class="mb-7">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold mb-3">
                        <i class="ti ti-shield-lock text-sm"></i> Buat Kata Sandi Baru
                    </div>
                    <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900 tracking-tight">Atur Ulang Sandi</h2>
                    <p class="text-slate-500 text-xs sm:text-sm mt-2 leading-relaxed">
                        Silakan buat kata sandi baru minimal 8 karakter untuk akun <strong>{{ $meta['label'] }}</strong> Anda.
                    </p>
                </div>

                @if (! $tokenValid)
                    <div class="p-4 bg-red-50 border border-red-200 rounded-xl text-red-800 text-xs space-y-3">
                        <div class="flex items-start gap-2 font-bold">
                            <i class="ti ti-alert-circle text-base text-red-600 shrink-0"></i>
                            <span>Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa.</span>
                        </div>
                        <p class="text-[11px] leading-relaxed text-red-700">
                            Demi keamanan, setiap tautan hanya dapat digunakan satu kali dan memiliki batas waktu 60 menit. Silakan minta tautan baru melalui WhatsApp.
                        </p>
                        <a href="{{ route($meta['request_route']) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs transition-colors">
                            <i class="ti ti-refresh text-sm"></i> Minta Tautan Baru
                        </a>
                    </div>
                @else
                    @if ($errors->any())
                        <div class="mb-5 p-3.5 bg-red-50 border border-red-200 rounded-xl text-red-800 text-xs space-y-1">
                            <div class="flex items-center gap-1.5 font-bold">
                                <i class="ti ti-alert-triangle text-base text-red-600"></i> Terjadi Kesalahan:
                            </div>
                            <ul class="list-disc list-inside pl-1 text-[11px] space-y-0.5">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route($meta['update_route']) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <input type="hidden" name="u" value="{{ $userId }}">

                        @if ($requiresNikLast4)
                            <div>
                                <label for="nik_last4" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                                    4 Digit Terakhir NIK (Verifikasi)
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="ti ti-id text-base"></i>
                                    </span>
                                    <input id="nik_last4" type="text" name="nik_last4" value="{{ old('nik_last4') }}"
                                           inputmode="numeric" maxlength="4" minlength="4" pattern="[0-9]{4}" required autofocus
                                           placeholder="Contoh: 0001"
                                           class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm font-mono tracking-widest transition-all outline-none">
                                </div>
                                <p class="mt-1 text-[11px] text-slate-400">Masukkan 4 angka terakhir pada KTP/NIK terdaftar untuk mencegah penyalahgunaan nomor WA.</p>
                            </div>
                        @endif

                        <div>
                            <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                                Kata Sandi Baru
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <i class="ti ti-lock text-base"></i>
                                </span>
                                <input id="password" :type="showPass ? 'text' : 'password'" name="password" required minlength="8"
                                       placeholder="Minimal 8 karakter"
                                       class="w-full pl-10 pr-11 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                                <button type="button" @click="showPass = !showPass"
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                                    <i class="ti" :class="showPass ? 'ti-eye-off' : 'ti-eye'"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                                Ulangi Kata Sandi Baru
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <i class="ti ti-lock-check text-base"></i>
                                </span>
                                <input id="password_confirmation" :type="showConfirm ? 'text' : 'password'" name="password_confirmation" required minlength="8"
                                       placeholder="Ketik ulang kata sandi baru"
                                       class="w-full pl-10 pr-11 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                                <button type="button" @click="showConfirm = !showConfirm"
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                                    <i class="ti" :class="showConfirm ? 'ti-eye-off' : 'ti-eye'"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit"
                                class="w-full mt-2 py-3 px-4 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-700 hover:to-teal-800 shadow-lg shadow-emerald-700/20 transition-all flex items-center justify-center gap-2">
                            <i class="ti ti-check text-base"></i>
                            <span>Simpan Kata Sandi Baru</span>
                        </button>
                    </form>
                @endif
            </div>

            <div class="text-[11px] text-slate-400 flex items-center justify-between">
                <span>&copy; {{ date('Y') }} BAZNAS Kota Kediri</span>
                <span class="inline-flex items-center gap-1 text-emerald-700 font-medium">
                    <i class="ti ti-shield-lock"></i> Enkripsi AES-256
                </span>
            </div>
        </div>

        <div class="hidden md:flex md:w-6/12 lg:w-7/12 bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-800 text-white p-12 lg:p-16 flex-col justify-between relative overflow-hidden">
            <div class="relative z-10 flex items-center justify-between text-xs text-emerald-200">
                <span class="px-3 py-1 rounded-full bg-white/10 border border-white/15 font-semibold">{{ $meta['label'] }} (SIMBAZNAS)</span>
                <span>Kota Kediri</span>
            </div>

            <div class="relative z-10 max-w-lg space-y-6">
                <div class="w-14 h-14 rounded-2xl bg-amber-400/20 border border-amber-300/30 flex items-center justify-center text-amber-300 text-3xl">
                    <i class="ti ti-shield-check"></i>
                </div>
                <h1 class="font-display font-black text-3xl lg:text-4xl leading-tight">
                    Lindungi Akun Anda dengan Kata Sandi Kuat
                </h1>
                <p class="text-emerald-100 text-sm lg:text-base leading-relaxed">
                    Setelah kata sandi baru disimpan, seluruh sesi login pada perangkat lain otomatis dikeluarkan demi menjaga kerahasiaan data pribadi Anda.
                </p>
            </div>

            <div class="relative z-10 text-xs text-emerald-200/70">
                Badan Amil Zakat Nasional (BAZNAS) Kota Kediri
            </div>
        </div>
    </div>

</body>

</html>
