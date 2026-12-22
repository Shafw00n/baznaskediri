<x-landing-layout
    title="Bayar Zakat, Infaq & Sedekah Online | BAZNAS Kota Kediri"
    metaDescription="Tunaikan Zakat Maal, Zakat Fitrah, Infaq Terikat (IST), Infaq Tidak Terikat (ISTT), dan DSKL secara online melalui BAZNAS Kota Kediri. Amanah, transparan, dan terpercaya."
    :settings="$settings"
>

    {{-- HERO --}}
    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 overflow-hidden py-14 lg:py-16">
        <div class="absolute inset-0 dot-pattern-dark opacity-40"></div>
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-white">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-xs font-semibold uppercase tracking-wider mb-3">
                <i class="ti ti-heart-handshake text-base"></i> Portal Pembayaran ZIS Online
            </span>
            <h1 class="font-display font-black text-3xl sm:text-4xl lg:text-5xl tracking-tight">
                Tunaikan ZIS Bersama BAZNAS Kota Kediri
            </h1>
            <p class="mt-3 text-emerald-100 text-sm sm:text-base max-w-2xl mx-auto">
                Sucikan harta dan raih keberkahan. Dana ZIS Anda akan dikelola secara amanah dan disalurkan tepat sasaran kepada mustahik yang berhak.
            </p>
        </div>
    </section>

    {{-- FORM SECTION --}}
    <section class="py-12 bg-slate-50 dark:bg-neutral-900/60" x-data="{
        jenis: '{{ old('jenis_dana', $selectedJenis) }}',
        jumlah: '{{ old('jumlah', $nominal ?? '') }}',
        metode: '{{ old('metode', 'transfer') }}',
        isAnonim: {{ old('is_anonim', 'false') === 'true' ? 'true' : 'false' }},
        setNominal(val) {
            this.jumlah = val;
        }
    }"
    @zakat-calculated.window="if ($event.detail.jenis) { jenis = $event.detail.jenis; } if ($event.detail.nominal) { jumlah = $event.detail.nominal; }">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            @if (session('error'))
                <div class="mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm">
                    <div class="flex items-center gap-2 font-bold">
                        <i class="ti ti-alert-triangle text-lg"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm">
                    <div class="flex items-center gap-2 font-bold mb-1">
                        <i class="ti ti-alert-circle text-lg"></i> Mohon periksa kembali isian formulir:
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs text-rose-700 dark:text-rose-300">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-8">
                <x-zakat-calculator mode="inline" :defaultOpen="false" />
            </div>

            <form method="POST" action="{{ route('public.bayar-zis.store') }}" enctype="multipart/form-data" class="space-y-8">
                @csrf

                {{-- STEP 1: PILIH JENIS TRANSAKSI ZIS --}}
                <div class="bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100 dark:border-neutral-800">
                        <span class="w-8 h-8 rounded-full bg-emerald-600 text-white font-black text-sm flex items-center justify-center shrink-0">1</span>
                        <div>
                            <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white">Pilih Tipe Transaksi ZIS</h2>
                            <p class="text-xs text-slate-500 dark:text-neutral-400">Pilih jenis dana yang ingin Anda salurkan</p>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        @foreach ($jenisOptions as $key => $opt)
                        <label class="relative flex flex-col p-4 rounded-2xl border cursor-pointer transition-all text-left"
                            :class="jenis === '{{ $key }}' ? 'border-emerald-500 ring-2 ring-emerald-500/20 bg-emerald-50/50 dark:bg-emerald-950/20' : 'border-slate-200 dark:border-neutral-800 hover:border-slate-300 dark:hover:border-neutral-700 bg-white dark:bg-neutral-900'">
                            <input type="radio" name="jenis_dana" value="{{ $key }}" class="sr-only" x-model="jenis">
                            <div class="flex items-center justify-between mb-2">
                                <span class="w-9 h-9 rounded-xl flex items-center justify-center text-lg"
                                    :class="jenis === '{{ $key }}' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-neutral-800 text-slate-600 dark:text-neutral-300'">
                                    <i class="ti ti-{{ $opt['icon'] }}"></i>
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full"
                                    :class="jenis === '{{ $key }}' ? 'bg-emerald-200 text-emerald-900 dark:bg-emerald-900 dark:text-emerald-100' : 'bg-slate-100 text-slate-600 dark:bg-neutral-800 dark:text-neutral-400'">
                                    {{ $opt['badge'] }}
                                </span>
                            </div>
                            <h3 class="font-bold text-sm text-slate-900 dark:text-white mb-1">{{ $opt['label'] }}</h3>
                            <p class="text-xs text-slate-500 dark:text-neutral-400 leading-relaxed">{{ $opt['desc'] }}</p>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- STEP 2: NOMINAL PEMBAYARAN --}}
                <div class="bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100 dark:border-neutral-800">
                        <span class="w-8 h-8 rounded-full bg-emerald-600 text-white font-black text-sm flex items-center justify-center shrink-0">2</span>
                        <div>
                            <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white">Nominal Pembayaran</h2>
                            <p class="text-xs text-slate-500 dark:text-neutral-400">Tentukan nominal ZIS yang ingin ditunaikan</p>
                        </div>
                    </div>

                    {{-- Quick preset buttons --}}
                    <div class="mb-5">
                        <span class="block text-xs font-semibold text-slate-600 dark:text-neutral-400 mb-2">Pilih Cepat:</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ([50000, 100000, 250000, 500000, 1000000, 2500000, 5000000] as $preset)
                            <button type="button" @click="setNominal('{{ $preset }}')"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all border"
                                :class="jumlah == '{{ $preset }}' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-slate-50 dark:bg-neutral-800 text-slate-700 dark:text-neutral-200 border-slate-200 dark:border-neutral-700 hover:bg-slate-100 dark:hover:bg-neutral-700'">
                                Rp {{ number_format($preset, 0, ',', '.') }}
                            </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Nominal input field --}}
                    <div>
                        <label for="jumlah" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
                            Nominal (Rp) <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-slate-400 text-base">Rp</span>
                            <input type="number" id="jumlah" name="jumlah" x-model="jumlah" required min="5000" step="1000" placeholder="0"
                                class="w-full pl-12 pr-4 py-3.5 rounded-2xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white font-display font-extrabold text-xl shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:focus:ring-emerald-800 outline-none">
                        </div>
                        <p class="text-xs text-slate-400 dark:text-neutral-500 mt-1.5">Minimal pembayaran Rp 5.000</p>
                    </div>
                </div>

                {{-- STEP 3: DATA MUZAKI (DATA DIRI) --}}
                <div class="bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8">
                    <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100 dark:border-neutral-800">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full bg-emerald-600 text-white font-black text-sm flex items-center justify-center shrink-0">3</span>
                            <div>
                                <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white">Data Muzaki / Donatur</h2>
                                <p class="text-xs text-slate-500 dark:text-neutral-400">Identitas pemberi zakat (bisa anonim)</p>
                            </div>
                        </div>

                        {{-- Toggle Hamba Allah --}}
                        <label class="inline-flex items-center gap-2 cursor-pointer bg-slate-100 dark:bg-neutral-800 px-3.5 py-1.5 rounded-xl border border-slate-200 dark:border-neutral-700 hover:bg-slate-200/60 transition-all">
                            <input type="checkbox" name="is_anonim" value="1" x-model="isAnonim" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500">
                            <span class="text-xs font-bold text-slate-700 dark:text-neutral-200">Hamba Allah (Anonim)</span>
                        </label>
                    </div>

                    {{-- Notice info Hamba Allah --}}
                    <div x-show="isAnonim" x-cloak class="mb-5 p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-xs flex items-center gap-2.5">
                        <i class="ti ti-info-circle text-lg shrink-0"></i>
                        <span>Anda memilih sebagai <strong>Hamba Allah</strong>. Data nama otomatis dicatat sebagai <strong>HAMBA ALLOH (PERORANGAN)</strong> di sistem kami demi menjaga privasi niat ibadah Anda.</span>
                    </div>

                    <div class="space-y-4" :class="isAnonim ? 'opacity-50 pointer-events-none' : ''">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">
                                    Nama Lengkap <span class="text-slate-400 font-normal">(kosongkan jika Hamba Allah)</span>
                                </label>
                                <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Contoh: Fulan bin Fulan"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">
                                    No. WhatsApp / HP <span class="text-slate-400 font-normal">(untuk kirim bukti/konfirmasi)</span>
                                </label>
                                <input type="text" name="no_hp" value="{{ old('no_hp') }}" placeholder="08xxxxxxxxxx"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Email (opsional)</label>
                                <input type="email" name="email" value="{{ old('email') }}" placeholder="email@anda.com"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">NIK (opsional)</label>
                                <input type="text" name="nik" maxlength="16" value="{{ old('nik') }}" placeholder="16 digit NIK KTP"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Alamat (opsional)</label>
                            <input type="text" name="alamat" maxlength="500" value="{{ old('alamat') }}" placeholder="Alamat domisili / kota"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                        </div>
                    </div>

                    {{-- Doa / Niat --}}
                    <div class="mt-4 pt-4 border-t border-slate-100 dark:border-neutral-800"
                         x-data="{ count: @js(mb_strlen((string) old('catatan', ''))) }">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300">
                                Doa / Niat ZIS / Catatan Khusus (opsional)
                            </label>
                            <span class="text-[11px] font-medium"
                                  :class="count >= 450 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-slate-400 dark:text-neutral-500'">
                                <span x-text="count"></span>/500 karakter
                            </span>
                        </div>
                        <textarea name="catatan" rows="2" maxlength="500"
                            @input="count = $event.target.value.length"
                            placeholder="Tuliskan doa atau permohonan kebaikan yang ingin Anda panjatkan..."
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">{{ old('catatan') }}</textarea>
                        <span class="text-[11px] text-slate-400 dark:text-neutral-500 mt-1 block">Maksimal 500 karakter.</span>
                    </div>
                </div>

                {{-- STEP 4: METODE PEMBAYARAN & REKENING --}}
                <div class="bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100 dark:border-neutral-800">
                        <span class="w-8 h-8 rounded-full bg-emerald-600 text-white font-black text-sm flex items-center justify-center shrink-0">4</span>
                        <div>
                            <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white">Pilih Metode Pembayaran</h2>
                            <p class="text-xs text-slate-500 dark:text-neutral-400">Transfer bank, QRIS, atau setor tunai</p>
                        </div>
                    </div>

                    {{-- Pilihan metode radio --}}
                    <div class="grid sm:grid-cols-3 gap-3.5 mb-6">
                        <label class="flex items-center gap-3 p-4 rounded-2xl border cursor-pointer transition-all"
                            :class="metode === 'transfer' ? 'border-emerald-500 ring-2 ring-emerald-500/20 bg-emerald-50/50 dark:bg-emerald-950/20' : 'border-slate-200 dark:border-neutral-800'">
                            <input type="radio" name="metode" value="transfer" class="sr-only" x-model="metode">
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center text-lg"
                                :class="metode === 'transfer' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-neutral-800 text-slate-600'">
                                <i class="ti ti-building-bank"></i>
                            </span>
                            <div>
                                <span class="block font-bold text-sm text-slate-900 dark:text-white">Transfer Bank</span>
                                <span class="block text-[11px] text-slate-500">Bank Jatim, Bank Jatim Syariah</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-4 rounded-2xl border cursor-pointer transition-all"
                            :class="metode === 'qris' ? 'border-emerald-500 ring-2 ring-emerald-500/20 bg-emerald-50/50 dark:bg-emerald-950/20' : 'border-slate-200 dark:border-neutral-800'">
                            <input type="radio" name="metode" value="qris" class="sr-only" x-model="metode">
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center text-lg"
                                :class="metode === 'qris' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-neutral-800 text-slate-600'">
                                <i class="ti ti-qrcode"></i>
                            </span>
                            <div>
                                <span class="block font-bold text-sm text-slate-900 dark:text-white">QRIS</span>
                                <span class="block text-[11px] text-slate-500">Gopay, OVO, BCA, Livin</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-4 rounded-2xl border cursor-pointer transition-all"
                            :class="metode === 'midtrans' ? 'border-emerald-500 ring-2 ring-emerald-500/20 bg-emerald-50/50 dark:bg-emerald-950/20' : 'border-slate-200 dark:border-neutral-800'">
                            <input type="radio" name="metode" value="midtrans" class="sr-only" x-model="metode">
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center text-lg"
                                :class="metode === 'midtrans' ? 'bg-purple-600 text-white' : 'bg-slate-100 dark:bg-neutral-800 text-slate-600'">
                                <i class="ti ti-credit-card"></i>
                            </span>
                            <div>
                                <span class="block font-bold text-sm text-slate-900 dark:text-white">Online / Midtrans</span>
                                <span class="block text-[11px] text-slate-500">Virtual Account / E-Wallet</span>
                            </div>
                        </label>
                    </div>

                    {{-- Informasi Rekening Transfer --}}
                    <div x-show="metode === 'transfer'" class="p-5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 mb-6">
                        <span class="block text-xs font-bold text-emerald-800 dark:text-emerald-300 uppercase tracking-wider mb-3">
                            <i class="ti ti-building-bank mr-1"></i> Rekening Resmi BAZNAS Kota Kediri:
                        </span>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div class="p-3.5 bg-white dark:bg-neutral-900 rounded-xl border border-emerald-100 dark:border-neutral-800">
                                <span class="text-xs text-slate-500 block">Bank Jatim</span>
                                <span class="font-mono font-black text-slate-900 dark:text-white text-base">0062200855</span>
                                <span class="text-[11px] text-slate-400 block">a.n. BAZNAS KOTA KEDIRI</span>
                            </div>
                            <div class="p-3.5 bg-white dark:bg-neutral-900 rounded-xl border border-emerald-100 dark:border-neutral-800">
                                <span class="text-xs text-slate-500 block">Bank Jatim Syariah</span>
                                <span class="font-mono font-black text-slate-900 dark:text-white text-base">6112010017</span>
                                <span class="text-[11px] text-slate-400 block">a.n. BAZNAS KOTA KEDIRI</span>
                            </div>
                        </div>
                    </div>

                    {{-- QRIS info --}}
                    <div x-show="metode === 'qris'" x-cloak class="p-5 rounded-2xl bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 text-center mb-6">
                        <span class="text-xs font-bold text-slate-700 dark:text-neutral-200 block mb-2">QRIS BAZNAS KOTA KEDIRI</span>
                        <div class="w-full max-w-md mx-auto bg-white p-3 sm:p-4 rounded-2xl border border-slate-200 shadow-sm" style="max-width: 28rem;">
                            <a href="{{ asset('img/qris-baznas.webp') }}" target="_blank" rel="noopener noreferrer" title="Klik untuk memperbesar QRIS">
                                <img src="{{ asset('img/qris-baznas.webp') }}"
                                    alt="QRIS BAZNAS Kota Kediri - NMID ID2020038150104"
                                    class="w-full h-auto rounded-xl object-contain"
                                    loading="lazy">
                            </a>
                            <span class="block text-[11px] font-bold text-slate-700 mt-2">NMID: ID2020038150104</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-neutral-400 mt-2.5">
                            Scan dengan aplikasi perbankan atau e-wallet, lalu pastikan nama merchant tertera <strong class="text-slate-700 dark:text-neutral-200">BAZNAS KOTA KEDIRI</strong>.
                        </p>
                    </div>

                    {{-- Midtrans info --}}
                    <div x-show="metode === 'midtrans'" x-cloak class="p-5 rounded-2xl bg-purple-50 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-800 mb-6">
                        <div class="flex items-start gap-3">
                            <span class="w-10 h-10 rounded-xl bg-purple-600 text-white flex items-center justify-center shrink-0">
                                <i class="ti ti-credit-card text-xl"></i>
                            </span>
                            <div>
                                <span class="block text-sm font-bold text-purple-950 dark:text-purple-100">
                                    Pembayaran Online Otomatis via Midtrans
                                    @if (! config('midtrans.is_production'))
                                        <span class="ml-1.5 inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800">Mode Sandbox</span>
                                    @endif
                                </span>
                                <p class="text-xs text-purple-900/80 dark:text-purple-200/80 mt-1 leading-relaxed">
                                    Mendukung Virtual Account (BCA, BRI, BNI, Mandiri, Permata), QRIS, GoPay, ShopeePay, OVO, dan Kartu.
                                    Klik tombol <strong>Konfirmasi &amp; Tunaikan ZIS Sekarang</strong> di bawah untuk langsung diarahkan ke halaman pembayaran Midtrans (tidak perlu unggah bukti transfer manual).
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Upload Bukti Transfer --}}
                    <div x-show="metode !== 'midtrans'" x-cloak>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5 flex items-center gap-1.5">
                            <i class="ti ti-upload text-base text-emerald-600"></i>
                            Unggah Bukti Transfer / Resi (opsional namun dianjurkan)
                        </label>
                        <input type="file" name="bukti_file" accept=".jpg,.jpeg,.png,.pdf"
                            class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:bg-emerald-600 file:text-white file:font-bold hover:file:bg-emerald-700 file:cursor-pointer cursor-pointer border border-slate-200 dark:border-neutral-700 rounded-2xl p-2 bg-slate-50 dark:bg-neutral-800">
                        <span class="text-[11px] text-slate-400 mt-1 block">Format: JPG, PNG, atau PDF (maks. 3MB)</span>
                    </div>
                </div>

                {{-- SUBMIT BUTTON --}}
                <div class="pt-2 text-center">
                    <button type="submit"
                        class="w-full sm:w-auto px-10 py-4 bg-emerald-600 hover:bg-emerald-500 text-white font-display font-bold text-base rounded-2xl shadow-xl shadow-emerald-900/20 hover:shadow-emerald-900/30 transition-all inline-flex items-center justify-center gap-2">
                        <i class="ti ti-heart-handshake text-xl"></i>
                        Konfirmasi & Tunaikan ZIS Sekarang
                    </button>
                    <p class="text-xs text-slate-400 mt-3">
                        <i class="ti ti-shield-check text-emerald-600 text-sm align-middle"></i>
                        Transaksi Anda aman dan dicatat langsung ke Sistem Informasi BAZNAS Kota Kediri.
                    </p>
                </div>
            </form>
        </div>
    </section>

</x-landing-layout>
