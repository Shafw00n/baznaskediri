@props([
    'mode' => 'navigate', // 'navigate' (buka halaman bayar) | 'inline' (isikan langsung ke form)
    'basePayUrl' => '',
    'defaultOpen' => true,
])

@php
    $instanceId = 'zakat-calc-' . \Illuminate\Support\Str::random(6);
@endphp

<div id="{{ $instanceId }}"
     x-data="zakatCalculatorComponent({ mode: @js($mode), basePayUrl: @js($basePayUrl), open: @js((bool) $defaultOpen) })"
     class="bg-white dark:bg-neutral-900 rounded-3xl border border-emerald-200 dark:border-emerald-800 shadow-lg overflow-hidden">
    {{-- Header & Tab Selector --}}
    <div class="bg-gradient-to-r from-emerald-800 to-teal-700 px-5 sm:px-7 py-5 text-white">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 flex items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm shrink-0">
                    <i class="ti ti-calculator text-2xl text-amber-300"></i>
                </div>
                <div>
                    <h2 class="font-display font-extrabold text-lg sm:text-xl leading-tight">Kalkulator Hitung Zakat &amp; ZIS</h2>
                    <p class="text-emerald-100 text-xs mt-0.5">Pilih jenis perhitungan zakat, fidyah, atau infaq untuk menghitung nominal kewajiban secara otomatis.</p>
                </div>
            </div>

            @if ($mode === 'inline')
                <button type="button" @click="isOpen = !isOpen"
                        class="self-start sm:self-center inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold text-white transition shrink-0">
                    <i class="ti" :class="isOpen ? 'ti-chevron-up' : 'ti-chevron-down'"></i>
                    <span x-text="isOpen ? 'Sembunyikan Kalkulator' : 'Buka Kalkulator ZIS'"></span>
                </button>
            @endif
        </div>

        {{-- Tabs Perhitungan --}}
        <div x-show="isOpen" x-transition class="flex flex-wrap gap-1.5 mt-4">
            @php
                $calcTabs = [
                    'penghasilan' => 'Zakat Penghasilan',
                    'maal' => 'Zakat Maal (Harta)',
                    'logam' => 'Zakat Emas & Perak',
                    'perdagangan' => 'Zakat Perdagangan',
                    'fitrah' => 'Zakat Fitrah',
                    'fidyah' => 'Fidyah',
                    'infaq' => 'Infaq / Sedekah',
                ];
            @endphp
            @foreach ($calcTabs as $tabKey => $tabLabel)
                <button type="button" @click="tab = '{{ $tabKey }}'"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all"
                        :class="tab === '{{ $tabKey }}' ? 'bg-amber-400 text-slate-900 shadow' : 'bg-white/10 text-emerald-100 hover:bg-white/20'">
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>
    </div>

    <div x-show="isOpen" class="p-5 sm:p-7 space-y-5">
        {{-- 1. ZAKAT PENGHASILAN --}}
        <div x-show="tab === 'penghasilan'" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-neutral-800">
                <div>
                    <span class="text-xs font-bold text-slate-700 dark:text-neutral-200 block">Periode &amp; Rumus Penghasilan</span>
                    <span class="text-[11px] text-slate-500 dark:text-neutral-400">2,5% x (Penghasilan + Bonus - Kebutuhan Pokok), wajib jika melebihi nishab 85g emas.</span>
                </div>
                <div class="inline-flex rounded-xl bg-slate-100 dark:bg-neutral-800 p-1">
                    <button type="button" @click="periode = 'bulanan'"
                            class="px-3 py-1 rounded-lg text-xs font-bold transition-all"
                            :class="periode === 'bulanan' ? 'bg-white dark:bg-neutral-700 text-emerald-700 dark:text-emerald-300 shadow-sm' : 'text-slate-500'">
                        Per Bulan
                    </button>
                    <button type="button" @click="periode = 'tahunan'"
                            class="px-3 py-1 rounded-lg text-xs font-bold transition-all"
                            :class="periode === 'tahunan' ? 'bg-white dark:bg-neutral-700 text-emerald-700 dark:text-emerald-300 shadow-sm' : 'text-slate-500'">
                        Per Tahun
                    </button>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5"
                           x-text="periode === 'bulanan' ? 'Penghasilan / Gaji per Bulan (Rp)' : 'Penghasilan / Gaji per Tahun (Rp)'"></label>
                    <input type="number" min="0" step="50000" x-model.number="gaji" placeholder="Contoh: 10000000"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5"
                           x-text="periode === 'bulanan' ? 'Pendapatan Tambahan / Tunjangan (Rp)' : 'Bonus / THR / Pendapatan Lain (Rp)'"></label>
                    <input type="number" min="0" step="50000" x-model.number="bonus" placeholder="0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Pengeluaran Pokok / Cicilan Jatuh Tempo (Rp)</label>
                    <input type="number" min="0" step="50000" x-model.number="pengeluaran" placeholder="0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Harga Emas per Gram Acuan Nishab (Rp)</label>
                    <input type="number" min="100000" step="10000" x-model.number="hargaEmas"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                    <p class="text-[11px] text-slate-400 mt-1" x-text="'Nishab ' + (periode === 'bulanan' ? 'bulanan (85g / 12)' : 'tahunan (85g)') + ': ' + formatRp(nishabPenghasilan)"></p>
                </div>
            </div>
        </div>

        {{-- 2. ZAKAT MAAL --}}
        <div x-show="tab === 'maal'" x-cloak class="space-y-4">
            <div class="pb-2 border-b border-slate-100 dark:border-neutral-800">
                <span class="text-xs font-bold text-slate-700 dark:text-neutral-200 block">Rumus Zakat Maal (Harta Simpanan)</span>
                <span class="text-[11px] text-slate-500 dark:text-neutral-400">2,5% x Total Harta Bersih (mencapai nishab 85 gram emas dan telah tersimpan 1 tahun / haul).</span>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Nilai Emas / Perak / Logam Mulia (Rp)</label>
                    <input type="number" min="0" step="100000" x-model.number="emas" placeholder="0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Uang Tunai, Tabungan &amp; Deposito (Rp)</label>
                    <input type="number" min="0" step="100000" x-model.number="tabungan" placeholder="0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Aset Investasi / Saham / Piutang Lancar (Rp)</label>
                    <input type="number" min="0" step="100000" x-model.number="asetLain" placeholder="0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Hutang Jatuh Tempo Saat Ini (Rp)</label>
                    <input type="number" min="0" step="100000" x-model.number="hutangMaal" placeholder="0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Harga Emas per Gram Acuan Nishab 85 Gram (Rp)</label>
                    <input type="number" min="100000" step="10000" x-model.number="hargaEmas"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                    <p class="text-[11px] text-slate-400 mt-1" x-text="'Nishab 85 gram emas (haul 1 tahun): ' + formatRp(nishabTahunan)"></p>
                </div>
            </div>
        </div>

        {{-- 3. ZAKAT EMAS & PERAK --}}
        <div x-show="tab === 'logam'" x-cloak class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-neutral-800">
                <div>
                    <span class="text-xs font-bold text-slate-700 dark:text-neutral-200 block">Rumus Zakat Emas &amp; Perak</span>
                    <span class="text-[11px] text-slate-500 dark:text-neutral-400">Emas: nishab 85 gram (2,5%). Perak: nishab 595 gram (2,5%).</span>
                </div>
                <div class="inline-flex rounded-xl bg-slate-100 dark:bg-neutral-800 p-1">
                    <button type="button" @click="logamJenis = 'emas'"
                            class="px-3 py-1 rounded-lg text-xs font-bold transition-all"
                            :class="logamJenis === 'emas' ? 'bg-white dark:bg-neutral-700 text-emerald-700 dark:text-emerald-300 shadow-sm' : 'text-slate-500'">
                        Emas (Nishab 85g)
                    </button>
                    <button type="button" @click="logamJenis = 'perak'"
                            class="px-3 py-1 rounded-lg text-xs font-bold transition-all"
                            :class="logamJenis === 'perak' ? 'bg-white dark:bg-neutral-700 text-emerald-700 dark:text-emerald-300 shadow-sm' : 'text-slate-500'">
                        Perak (Nishab 595g)
                    </button>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5"
                           x-text="logamJenis === 'emas' ? 'Berat Emas Simpanan (gram)' : 'Berat Perak Simpanan (gram)'"></label>
                    <input type="number" min="0" step="0.5" x-model.number="beratLogam"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div x-show="logamJenis === 'emas'">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Harga Emas per Gram (Rp)</label>
                    <input type="number" min="100000" step="10000" x-model.number="hargaEmas"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div x-show="logamJenis === 'perak'">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Harga Perak per Gram (Rp)</label>
                    <input type="number" min="1000" step="1000" x-model.number="hargaPerak"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
            </div>
        </div>

        {{-- 4. ZAKAT PERDAGANGAN / USAHA --}}
        <div x-show="tab === 'perdagangan'" x-cloak class="space-y-4">
            <div class="pb-2 border-b border-slate-100 dark:border-neutral-800">
                <span class="text-xs font-bold text-slate-700 dark:text-neutral-200 block">Rumus Zakat Perdagangan / Perusahaan</span>
                <span class="text-[11px] text-slate-500 dark:text-neutral-400">2,5% x (Modal Berputar + Stok Barang + Laba - Hutang Usaha Jatuh Tempo) dengan nishab 85g emas.</span>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Modal Diputar &amp; Nilai Persediaan Stok (Rp)</label>
                    <input type="number" min="0" step="100000" x-model.number="modalPutar" placeholder="0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Keuntungan / Laba Usaha &amp; Piutang Lancar (Rp)</label>
                    <input type="number" min="0" step="100000" x-model.number="labaUsaha" placeholder="0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Hutang Usaha Jatuh Tempo (Rp)</label>
                    <input type="number" min="0" step="100000" x-model.number="hutangUsaha" placeholder="0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Harga Emas per Gram Acuan Nishab (Rp)</label>
                    <input type="number" min="100000" step="10000" x-model.number="hargaEmas"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                    <p class="text-[11px] text-slate-400 mt-1" x-text="'Nishab usaha 85g emas: ' + formatRp(nishabTahunan)"></p>
                </div>
            </div>
        </div>

        {{-- 5. ZAKAT FITRAH --}}
        <div x-show="tab === 'fitrah'" x-cloak class="space-y-4">
            <div class="pb-2 border-b border-slate-100 dark:border-neutral-800">
                <span class="text-xs font-bold text-slate-700 dark:text-neutral-200 block">Rumus Zakat Fitrah</span>
                <span class="text-[11px] text-slate-500 dark:text-neutral-400">Jumlah Jiwa x Tarif per Jiwa (setara 2,5 kg atau 3,5 liter beras pokok, standar SK BAZNAS Rp 45.000/jiwa).</span>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Jumlah Jiwa / Anggota Keluarga</label>
                    <input type="number" min="1" step="1" x-model.number="jumlahJiwa"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Besaran Zakat Fitrah per Jiwa (Rp)</label>
                    <input type="number" min="10000" step="1000" x-model.number="tarifFitrah"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                    <p class="text-[11px] text-slate-400 mt-1">Setara <span x-text="((Math.max(1, Number(jumlahJiwa) || 1)) * 2.5).toFixed(1)"></span> kg beras secara total.</p>
                </div>
            </div>
        </div>

        {{-- 6. FIDYAH --}}
        <div x-show="tab === 'fidyah'" x-cloak class="space-y-4">
            <div class="pb-2 border-b border-slate-100 dark:border-neutral-800">
                <span class="text-xs font-bold text-slate-700 dark:text-neutral-200 block">Rumus Fidyah</span>
                <span class="text-[11px] text-slate-500 dark:text-neutral-400">Jumlah Hari Tidak Berpuasa x Tarif 1 Hari Makan (standar BAZNAS Rp 30.000/hari untuk 1 orang miskin).</span>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Jumlah Hari Tidak Berpuasa</label>
                    <input type="number" min="1" step="1" x-model.number="jumlahHari"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Tarif Fidyah per Hari (Rp)</label>
                    <input type="number" min="10000" step="1000" x-model.number="tarifFidyah"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
            </div>
        </div>

        {{-- 7. INFAQ / SEDEKAH --}}
        <div x-show="tab === 'infaq'" x-cloak class="space-y-4">
            <div class="pb-2 border-b border-slate-100 dark:border-neutral-800">
                <span class="text-xs font-bold text-slate-700 dark:text-neutral-200 block">Simulasi Infaq &amp; Sedekah</span>
                <span class="text-[11px] text-slate-500 dark:text-neutral-400">Bebas nishab. Hitung berdasarkan persentase pemasukan Anda atau tentukan langsung sesuai keikhlasan.</span>
            </div>
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Pendapatan / Dana Acuan (Rp)</label>
                    <input type="number" min="0" step="50000" x-model.number="basisInfaq"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Persentase Infaq (%)</label>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ([2.5, 5, 10] as $pct)
                            <button type="button" @click="persenInfaq = {{ $pct }}"
                                    class="px-3 py-2 rounded-xl border text-xs font-bold transition"
                                    :class="persenInfaq === {{ $pct }} ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white dark:bg-neutral-800 text-slate-700 dark:text-neutral-300 border-slate-300 dark:border-neutral-700'">
                                {{ $pct }}%
                            </button>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Jenis Infaq</label>
                    <select x-model="tipeInfaq"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 outline-none">
                        <option value="istt">ISTT (Umum / Kemaslahatan)</option>
                        <option value="ist">IST (Program Khusus Terikat)</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- HASIL PERHITUNGAN --}}
        <div class="p-4 sm:p-5 rounded-2xl border transition-all"
             :class="wajibZakat ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800' : 'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800'">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider"
                              :class="wajibZakat ? 'bg-emerald-200 text-emerald-900 dark:bg-emerald-900 dark:text-emerald-200' : 'bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-200'"
                              x-text="statusLabel"></span>
                        <span x-show="appliedNotice" x-cloak class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                            <i class="ti ti-circle-check"></i> Nominal &amp; jenis dana diterapkan ke formulir!
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-neutral-300" x-text="summaryText"></p>
                    <div class="mt-1.5 font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white"
                         x-text="formatRp(hasilNominal)"></div>
                </div>

                <div class="flex flex-col sm:items-end gap-2 shrink-0">
                    @if ($mode === 'inline')
                        <button type="button" @click="applyToInlineForm()"
                                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl font-bold text-xs sm:text-sm shadow-md transition-all"
                                :class="hasilNominal >= 5000 ? 'bg-emerald-600 hover:bg-emerald-500 text-white' : 'bg-amber-500 hover:bg-amber-400 text-slate-900'">
                            <i class="ti ti-arrow-down-circle text-lg"></i>
                            <span x-text="hasilNominal >= 5000 ? 'Gunakan ke Form Setoran' : 'Salurkan sebagai Infaq'"></span>
                        </button>
                    @else
                        <a :href="bayarUrl"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-2xl font-bold text-sm shadow-md transition-all"
                           :class="hasilNominal >= 5000 ? 'bg-emerald-600 hover:bg-emerald-500 text-white' : 'bg-amber-500 hover:bg-amber-400 text-slate-900'">
                            <i class="ti ti-heart-handshake text-lg"></i>
                            <span x-text="wajibZakat ? 'Tunaikan Sekarang' : 'Salurkan sebagai Infaq'"></span>
                        </a>
                    @endif
                    <button type="button" @click="resetForm()" class="text-xs text-slate-500 hover:text-slate-700 dark:text-neutral-400 underline">
                        Reset Hitungan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@once
<script>
    function zakatCalculatorComponent(config) {
        return {
            mode: (config && config.mode) || 'navigate',
            basePayUrl: (config && config.basePayUrl) || '',
            isOpen: config && typeof config.open === 'boolean' ? config.open : true,
            appliedNotice: false,
            tab: 'penghasilan',
            periode: 'bulanan',
            gaji: 8000000,
            bonus: 0,
            pengeluaran: 0,
            emas: 0,
            tabungan: 120000000,
            asetLain: 0,
            hutangMaal: 0,
            hargaEmas: 1400000,
            logamJenis: 'emas',
            beratLogam: 100,
            hargaPerak: 18000,
            modalPutar: 100000000,
            labaUsaha: 35000000,
            hutangUsaha: 0,
            jumlahJiwa: 1,
            tarifFitrah: 45000,
            jumlahHari: 1,
            tarifFidyah: 30000,
            basisInfaq: 5000000,
            persenInfaq: 2.5,
            tipeInfaq: 'istt',

            get nishabTahunan() {
                return Math.max(0, Number(this.hargaEmas) || 0) * 85;
            },
            get nishabPenghasilan() {
                return this.periode === 'bulanan'
                    ? Math.round(this.nishabTahunan / 12)
                    : this.nishabTahunan;
            },
            get totalBersihPenghasilan() {
                return Math.max(0, (Number(this.gaji) || 0) + (Number(this.bonus) || 0) - (Number(this.pengeluaran) || 0));
            },
            get totalBersihMaal() {
                return Math.max(0, (Number(this.emas) || 0) + (Number(this.tabungan) || 0) + (Number(this.asetLain) || 0) - (Number(this.hutangMaal) || 0));
            },
            get nilaiLogam() {
                const berat = Math.max(0, Number(this.beratLogam) || 0);
                const harga = this.logamJenis === 'emas' ? Math.max(0, Number(this.hargaEmas) || 0) : Math.max(0, Number(this.hargaPerak) || 0);
                return berat * harga;
            },
            get nishabLogamGram() {
                return this.logamJenis === 'emas' ? 85 : 595;
            },
            get totalBersihPerdagangan() {
                return Math.max(0, (Number(this.modalPutar) || 0) + (Number(this.labaUsaha) || 0) - (Number(this.hutangUsaha) || 0));
            },
            get wajibZakat() {
                if (this.tab === 'penghasilan') {
                    return this.totalBersihPenghasilan >= this.nishabPenghasilan && this.totalBersihPenghasilan > 0;
                }
                if (this.tab === 'maal') {
                    return this.totalBersihMaal >= this.nishabTahunan && this.totalBersihMaal > 0;
                }
                if (this.tab === 'logam') {
                    return (Number(this.beratLogam) || 0) >= this.nishabLogamGram && this.nilaiLogam > 0;
                }
                if (this.tab === 'perdagangan') {
                    return this.totalBersihPerdagangan >= this.nishabTahunan && this.totalBersihPerdagangan > 0;
                }
                return true;
            },
            get hasilNominal() {
                if (this.tab === 'penghasilan') {
                    return this.wajibZakat ? Math.round(this.totalBersihPenghasilan * 0.025) : 0;
                }
                if (this.tab === 'maal') {
                    return this.wajibZakat ? Math.round(this.totalBersihMaal * 0.025) : 0;
                }
                if (this.tab === 'logam') {
                    return this.wajibZakat ? Math.round(this.nilaiLogam * 0.025) : 0;
                }
                if (this.tab === 'perdagangan') {
                    return this.wajibZakat ? Math.round(this.totalBersihPerdagangan * 0.025) : 0;
                }
                if (this.tab === 'fitrah') {
                    return Math.max(1, Math.round(Number(this.jumlahJiwa) || 0)) * Math.max(0, Number(this.tarifFitrah) || 0);
                }
                if (this.tab === 'fidyah') {
                    return Math.max(1, Math.round(Number(this.jumlahHari) || 0)) * Math.max(0, Number(this.tarifFidyah) || 0);
                }
                return Math.round(Math.max(0, Number(this.basisInfaq) || 0) * (Math.max(0, Number(this.persenInfaq) || 0) / 100));
            },
            get mappedJenisDana() {
                if (this.tab === 'fitrah') return 'zakat_fitrah';
                if (this.tab === 'fidyah') return 'fidyah';
                if (this.tab === 'infaq') return this.tipeInfaq || 'istt';
                if (!this.wajibZakat) return 'istt';
                return 'zakat_maal';
            },
            get statusLabel() {
                if (this.tab === 'fitrah') return 'Wajib Zakat Fitrah';
                if (this.tab === 'fidyah') return 'Kewajiban Fidyah';
                if (this.tab === 'infaq') return 'Simulasi Infaq & Sedekah';
                return this.wajibZakat ? 'Mencapai Nishab | Wajib Zakat (2,5%)' : 'Belum Mencapai Nishab';
            },
            get summaryText() {
                if (this.tab === 'penghasilan') {
                    return 'Penghasilan bersih: ' + this.formatRp(this.totalBersihPenghasilan) + ' (Nishab: ' + this.formatRp(this.nishabPenghasilan) + ')';
                }
                if (this.tab === 'maal') {
                    return 'Total harta bersih: ' + this.formatRp(this.totalBersihMaal) + ' (Nishab: ' + this.formatRp(this.nishabTahunan) + ')';
                }
                if (this.tab === 'logam') {
                    return (Number(this.beratLogam) || 0) + ' gram ' + this.logamJenis + ' = ' + this.formatRp(this.nilaiLogam) + ' (Nishab minimal ' + this.nishabLogamGram + ' gram)';
                }
                if (this.tab === 'perdagangan') {
                    return 'Aset usaha bersih: ' + this.formatRp(this.totalBersihPerdagangan) + ' (Nishab: ' + this.formatRp(this.nishabTahunan) + ')';
                }
                if (this.tab === 'fitrah') {
                    return (Number(this.jumlahJiwa) || 1) + ' jiwa x ' + this.formatRp(this.tarifFitrah);
                }
                if (this.tab === 'fidyah') {
                    return (Number(this.jumlahHari) || 1) + ' hari x ' + this.formatRp(this.tarifFidyah);
                }
                return this.persenInfaq + '% dari ' + this.formatRp(this.basisInfaq);
            },
            get bayarUrl() {
                const jenis = this.mappedJenisDana;
                const nominal = (!this.wajibZakat && ['penghasilan', 'maal', 'logam', 'perdagangan'].includes(this.tab))
                    ? ''
                    : this.hasilNominal;
                const params = new URLSearchParams({ jenis });
                if (nominal && nominal >= 5000) {
                    params.set('nominal', String(nominal));
                }
                return this.basePayUrl + '?' + params.toString();
            },
            applyToInlineForm() {
                const jenis = this.mappedJenisDana;
                const nominal = (!this.wajibZakat && ['penghasilan', 'maal', 'logam', 'perdagangan'].includes(this.tab))
                    ? 50000
                    : Math.max(5000, this.hasilNominal || 0);
                const labelMap = {
                    penghasilan: 'Zakat Penghasilan (' + this.periode + ')',
                    maal: 'Zakat Maal (Harta)',
                    logam: 'Zakat ' + (this.logamJenis === 'emas' ? 'Emas' : 'Perak'),
                    perdagangan: 'Zakat Perdagangan',
                    fitrah: 'Zakat Fitrah (' + (Number(this.jumlahJiwa) || 1) + ' jiwa)',
                    fidyah: 'Fidyah (' + (Number(this.jumlahHari) || 1) + ' hari)',
                    infaq: 'Infaq (' + this.persenInfaq + '%)',
                };
                window.dispatchEvent(new CustomEvent('zakat-calculated', {
                    detail: {
                        jenis,
                        nominal,
                        note: labelMap[this.tab] || 'Perhitungan Kalkulator ZIS',
                    }
                }));
                this.appliedNotice = true;
                setTimeout(() => { this.appliedNotice = false; }, 3500);
            },
            formatRp(val) {
                return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
            },
            resetForm() {
                this.gaji = 0;
                this.bonus = 0;
                this.pengeluaran = 0;
                this.emas = 0;
                this.tabungan = 0;
                this.asetLain = 0;
                this.hutangMaal = 0;
                this.beratLogam = 0;
                this.modalPutar = 0;
                this.labaUsaha = 0;
                this.hutangUsaha = 0;
                this.jumlahJiwa = 1;
                this.jumlahHari = 1;
                this.basisInfaq = 0;
                this.appliedNotice = false;
            }
        };
    }
</script>
@endonce
