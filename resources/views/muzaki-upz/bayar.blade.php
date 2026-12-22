<x-muzaki-upz-layout title="Tunaikan ZIS — Muzaki UPZ">

    <div class="max-w-3xl mx-auto py-2">

        {{-- Header --}}
        <div class="mb-6">
            <h1 class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                Tunaikan Zakat, Infaq & Sedekah
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-neutral-400 mt-1">
                Setoran dicatat sebagai pengajuan — diverifikasi admin sebelum masuk kas masuk BAZNAS Kota Kediri. Wajib melampirkan bukti untuk transfer/QRIS/tunai; pembayaran Midtrans diverifikasi otomatis. Bisa untuk diri sendiri atau atas nama muzaki lain.
            </p>
        </div>

        {{-- Identity Badge Card --}}
        <div class="bg-gradient-to-r from-emerald-800 to-teal-800 rounded-3xl p-5 text-white mb-6 shadow-md flex items-center justify-between flex-wrap gap-4">
            <div class="space-y-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-200 block">Identitas Donatur Terdaftar:</span>
                <h3 class="font-bold text-base">{{ $muzaki?->nama ?? $user->name }}</h3>
                <div class="flex items-center gap-3 text-xs text-emerald-100 font-mono">
                    <span>NPWZ: {{ $muzaki?->npwz ?? '-' }}</span>
                    @if ($muzaki?->lembaga_instansi)
                        <span>&bull; {{ $muzaki->lembaga_instansi }}</span>
                    @endif
                </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/20 text-white border border-white/20">
                Akun Terverifikasi
            </span>
        </div>

        @if (session('error'))
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 rounded-2xl text-xs font-semibold">
                <i class="ti ti-alert-triangle mr-1.5"></i>{{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 rounded-2xl text-xs space-y-1">
                <span class="font-bold">Mohon perbaiki isian berikut:</span>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Kalkulator ZIS Terintegrasi --}}
        <div class="mb-6">
            <x-zakat-calculator mode="inline" :defaultOpen="true" />
        </div>

        {{-- Payment Form --}}
        <form id="muzaki-bayar-form" method="POST" action="{{ route('muzaki-upz.bayar.store') }}" enctype="multipart/form-data"
              class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm p-6 sm:p-8 space-y-6"
              x-data="{ jenisDana: '{{ old('jenis_dana', $selectedJenis ?? 'zakat_maal') }}', nominal: '{{ old('jumlah', $prefillNominal ?? 100000) }}', untuk: '{{ old('untuk', 'diri') }}', metode: '{{ old('metode', 'transfer') }}', setNominal(val) { this.nominal = val; } }"
              @zakat-calculated.window="if ($event.detail.jenis) { jenisDana = $event.detail.jenis; } if ($event.detail.nominal) { nominal = $event.detail.nominal; } $el.scrollIntoView({ behavior: 'smooth', block: 'start' });">
            @csrf

            {{-- 1. Atas Nama --}}
            @if ($muzaki?->isLembaga())
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-2.5">
                        1. Setoran Atas Nama <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-center gap-2.5 p-3.5 rounded-2xl border cursor-pointer transition-all border-slate-200 dark:border-neutral-700 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/40 dark:has-[:checked]:bg-emerald-950/40">
                            <input type="radio" name="untuk" value="diri" x-model="untuk"
                                   {{ old('untuk', 'diri') === 'diri' ? 'checked' : '' }}
                                   class="text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <div>
                                <span class="block font-bold text-xs text-slate-800 dark:text-white">Lembaga Sendiri</span>
                                <span class="block text-[10px] text-slate-400">{{ $muzaki?->nama ?? $user->name }}</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3.5 rounded-2xl border cursor-pointer transition-all border-slate-200 dark:border-neutral-700 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/40 dark:has-[:checked]:bg-emerald-950/40">
                            <input type="radio" name="untuk" value="lain" x-model="untuk"
                                   {{ old('untuk') === 'lain' ? 'checked' : '' }}
                                   class="text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <div>
                                <span class="block font-bold text-xs text-slate-800 dark:text-white">Anggota / Muzaki Lain</span>
                                <span class="block text-[10px] text-slate-400">Isi NPWZ &amp; nama penyumbang</span>
                            </div>
                        </label>
                    </div>

                    <div x-show="untuk === 'lain'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                NPWZ Muzaki <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="npwz" value="{{ old('npwz') }}" inputmode="numeric" maxlength="30"
                                   placeholder="Ketik NPWZ muzaki di sini" :required="untuk === 'lain'"
                                   class="w-full px-3 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs font-mono outline-none">
                            <span class="text-[10px] text-slate-400 mt-1 block">Angka 6-30 digit. NPWZ baru otomatis dibuatkan data muzaki.</span>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                Nama Penyumbang <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nama" value="{{ old('nama') }}" maxlength="255"
                                   placeholder="Contoh: Ahmad Fauzi / Masjid Al-Ikhlas" :required="untuk === 'lain'"
                                   class="w-full px-3 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">
                        </div>
                    </div>
                </div>
            @else
                <input type="hidden" name="untuk" value="diri">
            @endif

            {{-- 2. Pilihan Jenis ZIS --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-2.5">
                    2. Pilih Jenis Transaksi ZIS <span class="text-red-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($jenisOptions as $key => $opt)
                        <label class="relative flex items-start gap-3 p-3.5 rounded-2xl border cursor-pointer transition-all hover:border-emerald-500 dark:hover:border-emerald-600 bg-slate-50/50 dark:bg-neutral-850 border-slate-200 dark:border-neutral-700 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/40 dark:has-[:checked]:bg-emerald-950/40">
                            <input type="radio" name="jenis_dana" value="{{ $key }}" x-model="jenisDana"
                                   {{ old('jenis_dana', $selectedJenis ?? 'zakat_maal') === $key ? 'checked' : '' }}
                                   class="mt-1 text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-xs text-slate-800 dark:text-white">{{ $opt['label'] }}</span>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300">{{ $opt['badge'] }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-neutral-400 leading-tight">{{ $opt['desc'] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- 3. Nominal & Tanggal --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-2">
                    3. Nominal Penyetoran (Rp) <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-4 flex items-center font-bold text-sm text-slate-400">
                        Rp
                    </span>
                    <input type="number" name="jumlah" min="5000" step="1000" x-model="nominal" required
                           class="w-full pl-12 pr-4 py-3 text-lg font-display font-black bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-2xl outline-none transition-all">
                </div>

                {{-- Quick Buttons --}}
                <div class="flex flex-wrap gap-2 mt-2.5">
                    @foreach ([50000, 100000, 250000, 500000, 1000000, 2500000] as $amount)
                        <button type="button" @click="setNominal({{ $amount }})"
                                class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-neutral-700 hover:bg-slate-100 dark:hover:bg-neutral-700 text-xs font-semibold text-slate-600 dark:text-neutral-300 transition-colors">
                            Rp {{ number_format($amount, 0, ',', '.') }}
                        </button>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                            Tanggal Transaksi <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="tanggal" value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                               max="{{ now()->format('Y-m-d') }}" required
                               class="w-full px-3 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">
                        <span class="text-[10px] text-slate-400 mt-1 block">Bisa tanggal mundur untuk data migrasi.</span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                            Periode (Opsional)
                        </label>
                        <input type="text" name="periode" value="{{ old('periode') }}" maxlength="20" placeholder="Contoh: Oktober 2026"
                               class="w-full px-3 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">
                    </div>
                </div>
            </div>

            {{-- 4. Metode Pembayaran --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-2">
                    4. Metode Pembayaran <span class="text-red-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-2.5 p-3.5 rounded-2xl border cursor-pointer transition-all border-slate-200 dark:border-neutral-700 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/40 dark:has-[:checked]:bg-emerald-950/40">
                        <input type="radio" name="metode" value="transfer" x-model="metode" {{ old('metode', 'transfer') === 'transfer' ? 'checked' : '' }}
                               class="text-emerald-600 focus:ring-emerald-500 border-slate-300">
                        <div>
                            <span class="block font-bold text-xs text-slate-800 dark:text-white">Transfer Bank</span>
                            <span class="block text-[10px] text-slate-400">Bank Jatim &amp; Jatim Syariah</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-3.5 rounded-2xl border cursor-pointer transition-all border-slate-200 dark:border-neutral-700 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/40 dark:has-[:checked]:bg-emerald-950/40">
                        <input type="radio" name="metode" value="qris" x-model="metode" {{ old('metode') === 'qris' ? 'checked' : '' }}
                               class="text-emerald-600 focus:ring-emerald-500 border-slate-300">
                        <div>
                            <span class="block font-bold text-xs text-slate-800 dark:text-white">QRIS BAZNAS</span>
                            <span class="block text-[10px] text-slate-400">Semua e-Wallet</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-3.5 rounded-2xl border cursor-pointer transition-all border-slate-200 dark:border-neutral-700 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/40 dark:has-[:checked]:bg-emerald-950/40">
                        <input type="radio" name="metode" value="tunai" x-model="metode" {{ old('metode') === 'tunai' ? 'checked' : '' }}
                               class="text-emerald-600 focus:ring-emerald-500 border-slate-300">
                        <div>
                            <span class="block font-bold text-xs text-slate-800 dark:text-white">Tunai di Kantor</span>
                            <span class="block text-[10px] text-slate-400">Loket UPZ BAZNAS</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-3.5 rounded-2xl border cursor-pointer transition-all border-slate-200 dark:border-neutral-700 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/40 dark:has-[:checked]:bg-emerald-950/40">
                        <input type="radio" name="metode" value="midtrans" x-model="metode" {{ old('metode') === 'midtrans' ? 'checked' : '' }}
                               class="text-emerald-600 focus:ring-emerald-500 border-slate-300">
                        <div>
                            <span class="block font-bold text-xs text-slate-800 dark:text-white">Midtrans (Online)</span>
                            <span class="block text-[10px] text-slate-400">Kartu, VA, e-Wallet</span>
                        </div>
                    </label>
                </div>

                <div x-show="metode === 'transfer'" x-cloak class="mt-4 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                    <span class="block text-[11px] font-bold text-emerald-800 dark:text-emerald-300 uppercase tracking-wider mb-2.5">
                        <i class="ti ti-building-bank mr-1"></i> Rekening Resmi BAZNAS Kota Kediri:
                    </span>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div class="p-3 bg-white dark:bg-neutral-900 rounded-xl border border-emerald-100 dark:border-neutral-800">
                            <span class="text-[11px] text-slate-500 block">Bank Jatim</span>
                            <span class="font-mono font-black text-slate-900 dark:text-white text-sm">0062200855</span>
                            <span class="text-[10px] text-slate-400 block">a.n. BAZNAS KOTA KEDIRI</span>
                        </div>
                        <div class="p-3 bg-white dark:bg-neutral-900 rounded-xl border border-emerald-100 dark:border-neutral-800">
                            <span class="text-[11px] text-slate-500 block">Bank Jatim Syariah</span>
                            <span class="font-mono font-black text-slate-900 dark:text-white text-sm">6112010017</span>
                            <span class="text-[10px] text-slate-400 block">a.n. BAZNAS KOTA KEDIRI</span>
                        </div>
                    </div>
                </div>

                <div x-show="metode === 'qris'" x-cloak class="mt-4 p-4 rounded-2xl bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 text-center">
                    <span class="text-xs font-bold text-slate-700 dark:text-neutral-200 block mb-2">QRIS BAZNAS KOTA KEDIRI</span>
                    <div class="w-full max-w-md mx-auto bg-white p-3 sm:p-4 rounded-2xl border border-slate-200 shadow-sm" style="max-width: 26rem;">
                        <a href="{{ asset('img/qris-baznas.webp') }}" target="_blank" rel="noopener noreferrer" title="Klik untuk memperbesar QRIS">
                            <img src="{{ asset('img/qris-baznas.webp') }}"
                                alt="QRIS BAZNAS Kota Kediri - NMID ID2020038150104"
                                class="w-full h-auto rounded-xl object-contain"
                                loading="lazy">
                        </a>
                        <span class="block text-[11px] font-bold text-slate-700 mt-1.5">NMID: ID2020038150104</span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-neutral-400 mt-2">
                        Pastikan merchant tertera <strong class="text-slate-700 dark:text-neutral-200">BAZNAS KOTA KEDIRI</strong> lalu unggah bukti transfer QRIS di bawah.
                    </p>
                </div>
            </div>

            {{-- 5. Unggah Bukti Transfer & Catatan --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div x-show="metode !== 'midtrans'">
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                        Bukti Pembayaran <span class="text-red-500">*</span>
                    </label>
                    <input type="file" name="bukti_file" accept="image/*,.pdf" :required="metode !== 'midtrans'"
                           class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 dark:file:bg-emerald-950/60 dark:file:text-emerald-300">
                    <span class="text-[10px] text-slate-400 mt-1 block">JPG, PNG, atau PDF max 3MB — dipakai admin untuk verifikasi</span>
                </div>

                <div x-data="{ count: @js(mb_strlen((string) old('catatan', ''))) }">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider">
                            Catatan / Doa / Pengkhususan
                        </label>
                        <span class="text-[11px] font-medium"
                              :class="count >= 450 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-slate-400 dark:text-neutral-500'">
                            <span x-text="count"></span>/500
                        </span>
                    </div>
                    <textarea name="catatan" rows="2" maxlength="500"
                              @input="count = $event.target.value.length"
                              placeholder="Contoh: Zakat Maal atas nama keluarga tahun 1447 H"
                              class="w-full px-3 py-2 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">{{ old('catatan') }}</textarea>
                    <span class="text-[10px] text-slate-400 mt-1 block">Opsional, maksimal 500 karakter.</span>
                </div>
            </div>

            {{-- Submit --}}
            <div class="pt-4 border-t border-slate-100 dark:border-neutral-700 flex items-center justify-between">
                <a href="{{ route('muzaki-upz.dashboard') }}" class="text-xs font-semibold text-slate-500 hover:underline">
                    &larr; Batal & Kembali
                </a>
                <button type="submit"
                        class="px-6 py-3 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-lg shadow-emerald-700/20 transition-all flex items-center gap-2">
                    <i class="ti ti-check text-base"></i>
                    <span>Kirim Setoran ZIS</span>
                </button>
            </div>

        </form>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var sync = function () {
                    ['metode', 'untuk'].forEach(function (name) {
                        var checked = document.querySelector('input[name="' + name + '"]:checked');

                        if (checked) {
                            checked.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                };

                sync();
                window.addEventListener('pageshow', function () {
                    setTimeout(sync, 0);
                });
                setTimeout(sync, 300);
            });
        </script>

    </div>

</x-muzaki-upz-layout>
