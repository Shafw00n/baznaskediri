<x-landing-layout
    title="Muzaki - Tunaikan Zakat | BAZNAS Kota Kediri"
    metaDescription="Tunaikan zakat, infaq, dan sedekah Anda melalui BAZNAS Kota Kediri. Dana dikelola secara profesional dan disalurkan kepada yang berhak menerimanya."
    :settings="$settings"
>

    {{-- ═══════════════════════════════════════════════════════════════
         HERO — MUZAKI
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <div class="text-white space-y-6 reveal">
                    <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-600/40 border border-emerald-500/40 text-emerald-200 text-xs font-bold uppercase tracking-widest">
                        Halaman Muzaki - Pemberi Zakat
                    </div>
                    <h1 class="font-display font-extrabold text-4xl lg:text-5xl leading-tight">
                        {{ $settings['muzaki_hero_title'] ?? 'Tunaikan Zakat Anda Bersama BAZNAS' }}
                    </h1>
                    <p class="text-emerald-100 text-lg leading-relaxed">
                        {{ $settings['muzaki_hero_sub'] ?? '' }}
                    </p>
                    <div class="flex flex-wrap gap-4 pt-2">
                        <a href="{{ route('public.permohonan.create') }}"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-emerald-500 hover:bg-emerald-400 text-white font-semibold rounded-2xl shadow-lg shadow-emerald-900/40 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-950">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Bayar Zakat Sekarang
                        </a>
                        @if(!empty($settings['contact_whatsapp']))
                        <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}" target="_blank"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white font-semibold rounded-2xl border border-white/20 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-950">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                            </svg>
                            Tanya via WhatsApp
                        </a>
                        @endif
                    </div>
                </div>

                {{-- Stats mini --}}
                <div class="reveal" style="transition-delay:0.15s">
                    <div class="bg-white/10 backdrop-blur-md rounded-3xl border border-white/20 p-8 space-y-5">
                        <h3 class="text-white font-bold text-lg">Statistik Terkini</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="text-center p-4 rounded-2xl bg-white/10">
                                <div class="font-display font-extrabold text-2xl text-white">
                                    <span class="text-sm text-emerald-300">Rp</span>
                                    <span data-target="{{ floor($stats['total_dana'] / 1000000) }}">{{ number_format(floor($stats['total_dana'] / 1000000)) }}</span>
                                    <span class="text-sm text-emerald-300">Jt</span>
                                </div>
                                <p class="text-emerald-200 text-xs mt-1 font-medium">Total ZIS Terkumpul</p>
                            </div>
                            <div class="text-center p-4 rounded-2xl bg-white/10">
                                <div class="font-display font-extrabold text-2xl text-white">
                                    <span data-target="{{ $stats['total_muzaki'] }}">{{ number_format($stats['total_muzaki']) }}</span>
                                </div>
                                <p class="text-emerald-200 text-xs mt-1 font-medium">Muzaki Aktif</p>
                            </div>
                        </div>
                        {{-- Ayat --}}
                        <blockquote class="p-4 bg-white/5 rounded-2xl border border-white/10">
                            <p class="text-xs italic text-emerald-100 leading-relaxed">
                                "Ambillah zakat dari harta mereka, dengan zakat itu kamu membersihkan dan mensucikan mereka..."
                            </p>
                            <footer class="mt-1.5 text-[11px] font-bold text-amber-400">(QS. At-Taubah: 103)</footer>
                        </blockquote>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         JENIS-JENIS ZAKAT
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900">Jenis Zakat yang Bisa Anda Tunaikan</h2>
            </div>

            @php
                $jenisZakat = [
                    ['name' => 'Zakat Maal', 'icon' => 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'desc' => 'Zakat atas harta yang telah mencapai nishab dan haul. Kadar: 2,5% dari total harta.', 'tag' => '2,5% Harta', 'color' => 'emerald'],
                    ['name' => 'Zakat Fitrah', 'icon' => 'M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z', 'desc' => 'Zakat jiwa yang wajib dikeluarkan setiap muslim di bulan Ramadan. 2,5 kg makanan pokok per jiwa.', 'tag' => 'Per Jiwa', 'color' => 'blue'],
                    ['name' => 'Infaq', 'icon' => 'M21 11.25v8.25a1.5 1.5 0 01-1.5 1.5H5.25a1.5 1.5 0 01-1.5-1.5v-8.25M12 4.875A2.625 2.625 0 109.375 7.5H12m0-2.625V7.5m0-2.625A2.625 2.625 0 1114.625 7.5H12m0 0V21m-8.625-9.75h18c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125h-18c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z', 'desc' => 'Pemberian sukarela di jalan Allah tanpa batasan jumlah. Tidak ada nishab dan haul.', 'tag' => 'Bebas Jumlah', 'color' => 'amber'],
                    ['name' => 'Sedekah', 'icon' => 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z', 'desc' => 'Derma kebaikan kepada sesama. Bisa berupa uang, barang, atau jasa yang bermanfaat.', 'tag' => 'Kebaikan Apapun', 'color' => 'rose'],
                    ['name' => 'Fidyah', 'icon' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5', 'desc' => 'Denda pengganti puasa bagi yang tidak mampu berpuasa karena sakit atau lansia.', 'tag' => 'Per Hari', 'color' => 'violet'],
                    ['name' => 'ISTT / DSKL', 'icon' => 'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z', 'desc' => 'Dana dari instansi, lembaga, perusahaan, atau kontribusi sosial badan hukum.', 'tag' => 'Lembaga', 'color' => 'teal'],
                ];
                $zCls = [
                    'emerald' => ['box' => 'bg-emerald-50 group-hover:bg-emerald-100', 'ic' => 'text-emerald-600', 'pill' => 'bg-emerald-50 text-emerald-700', 'bord' => 'hover:border-emerald-300'],
                    'blue'    => ['box' => 'bg-blue-50 group-hover:bg-blue-100',    'ic' => 'text-blue-600',    'pill' => 'bg-blue-50 text-blue-700',    'bord' => 'hover:border-blue-300'],
                    'amber'   => ['box' => 'bg-amber-50 group-hover:bg-amber-100',  'ic' => 'text-amber-600',   'pill' => 'bg-amber-50 text-amber-700',  'bord' => 'hover:border-amber-300'],
                    'rose'    => ['box' => 'bg-rose-50 group-hover:bg-rose-100',    'ic' => 'text-rose-600',    'pill' => 'bg-rose-50 text-rose-700',    'bord' => 'hover:border-rose-300'],
                    'violet'  => ['box' => 'bg-violet-50 group-hover:bg-violet-100','ic' => 'text-violet-600',  'pill' => 'bg-violet-50 text-violet-700','bord' => 'hover:border-violet-300'],
                    'teal'    => ['box' => 'bg-teal-50 group-hover:bg-teal-100',    'ic' => 'text-teal-600',    'pill' => 'bg-teal-50 text-teal-700',    'bord' => 'hover:border-teal-300'],
                ];
            @endphp

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($jenisZakat as $i => $zakat)
                <div class="reveal bg-white rounded-2xl border border-slate-200 {{ $zCls[$zakat['color']]['bord'] }} hover:shadow-lg transition-all p-6 group" style="transition-delay:{{ $i * 0.07 }}s">
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 flex items-center justify-center rounded-xl {{ $zCls[$zakat['color']]['box'] }} transition-colors">
                            <svg class="w-5 h-5 {{ $zCls[$zakat['color']]['ic'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $zakat['icon'] }}" />
                            </svg>
                        </div>
                        <span class="px-2.5 py-1 rounded-full {{ $zCls[$zakat['color']]['pill'] }} text-[10px] font-bold uppercase tracking-wider">{{ $zakat['tag'] }}</span>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base mb-2">{{ $zakat['name'] }}</h3>
                    <p class="text-slate-500 text-sm leading-relaxed">{{ $zakat['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         KALKULATOR NISHAB (Info)
    ═══════════════════════════════════════════════════════════════ --}}
    @if(!empty($settings['muzaki_nishab_info']))
    <section class="py-16 bg-slate-50">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal bg-white rounded-3xl border border-emerald-200 shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-emerald-700 to-emerald-600 px-8 py-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 flex items-center justify-center rounded-xl bg-white/20">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                            </svg>
                        </div>
                        <h3 class="font-display font-bold text-white text-xl">Informasi Nishab Zakat</h3>
                    </div>
                </div>
                <div class="px-8 py-6">
                    <p class="text-slate-700 leading-relaxed">{{ $settings['muzaki_nishab_info'] }}</p>
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════
         CARA MEMBAYAR — STEP BY STEP
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900">Cara Membayar Zakat</h2>
                <p class="mt-3 text-slate-500 text-base max-w-xl mx-auto">Proses yang mudah dan cepat, hanya dalam beberapa langkah</p>
            </div>

            @php
                $steps = [
                    ['num' => '01', 'title' => 'Hitung Zakat Anda', 'desc' => 'Hitung jumlah zakat berdasarkan jenis dan total harta yang Anda miliki sesuai nishab yang berlaku.', 'icon' => 'M15.75 15.75V18m-7.5-6.75h.008v.008H8.25v-.008zm0 2.25h.008v.008H8.25V13.5zm0 2.25h.008v.008H8.25v-.008zm0 2.25h.008v.008H8.25V18zm2.498-6.75h.007v.008h-.007v-.008zm0 2.25h.007v.008h-.007V13.5zm0 2.25h.007v.008h-.007v-.008zm0 2.25h.007v.008h-.007V18zm2.504-6.75h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V13.5zm0 2.25h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V18zm2.498-6.75h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V13.5zM8.25 6h7.5v2.25h-7.5V6zM12 2.25c-1.892 0-3.758.11-5.593.322C5.307 2.7 4.5 3.638 4.5 4.718V21a.75.75 0 001.422.328l.657-1.971a1.5 1.5 0 011.423-1.035h6.996a1.5 1.5 0 011.423 1.035l.657 1.971A.75.75 0 0018 21V4.718c0-1.08-.807-2.018-1.907-2.146A48.798 48.798 0 0012 2.25z'],
                    ['num' => '02', 'title' => 'Pilih Metode Bayar', 'desc' => 'Bayar melalui transfer bank, tunai di kantor BAZNAS, atau via QRIS yang tersedia.', 'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z'],
                    ['num' => '03', 'title' => 'Konfirmasi Pembayaran', 'desc' => 'Hubungi BAZNAS via WhatsApp atau datang ke kantor untuk konfirmasi dan mendapatkan bukti bayar.', 'icon' => 'M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z'],
                    ['num' => '04', 'title' => 'Terima Bukti & Kwitansi', 'desc' => 'Anda akan mendapatkan bukti pembayaran resmi dari BAZNAS Kota Kediri sebagai tanda terima zakat.', 'icon' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                ];
            @endphp

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($steps as $i => $step)
                <div class="reveal text-center" style="transition-delay:{{ $i * 0.1 }}s">
                    <div class="relative mx-auto w-16 h-16 mb-5 flex items-center justify-center rounded-2xl bg-emerald-700 text-white shadow-lg shadow-emerald-700/30">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $step['icon'] }}" />
                        </svg>
                        <span class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-amber-400 text-emerald-900 text-[10px] font-extrabold flex items-center justify-center">{{ $step['num'] }}</span>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base mb-2">{{ $step['title'] }}</h3>
                    <p class="text-slate-500 text-sm leading-relaxed">{{ $step['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         REKENING PEMBAYARAN
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-16 bg-emerald-50">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-10 reveal">
                <h2 class="font-display font-extrabold text-2xl lg:text-3xl text-slate-900">Rekening Pembayaran</h2>
                <p class="mt-2 text-slate-500 text-sm">Transfer ke rekening resmi BAZNAS Kota Kediri berikut:</p>
            </div>
            <div class="grid sm:grid-cols-2 gap-5 reveal">
                @if(!empty($settings['muzaki_rekening']))
                <div class="bg-white rounded-2xl border border-emerald-200 p-6 shadow-sm hover:shadow-md transition-all">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-9 h-9 flex items-center justify-center rounded-xl bg-emerald-100">
                            <svg class="w-4.5 h-4.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21" />
                            </svg>
                        </div>
                        <span class="font-semibold text-slate-700 text-sm">Rekening Utama</span>
                    </div>
                    <p class="font-mono font-bold text-slate-900 text-base">{{ $settings['muzaki_rekening'] }}</p>
                </div>
                @endif
                @if(!empty($settings['muzaki_rekening2']))
                <div class="bg-white rounded-2xl border border-emerald-200 p-6 shadow-sm hover:shadow-md transition-all">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-9 h-9 flex items-center justify-center rounded-xl bg-blue-100">
                            <svg class="w-4.5 h-4.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21" />
                            </svg>
                        </div>
                        <span class="font-semibold text-slate-700 text-sm">Rekening Alternatif</span>
                    </div>
                    <p class="font-mono font-bold text-slate-900 text-base">{{ $settings['muzaki_rekening2'] }}</p>
                </div>
                @endif
            </div>
            @if(!empty($settings['muzaki_qris_info']))
            <div class="mt-5 p-4 bg-white rounded-2xl border border-slate-200 text-center reveal">
                <p class="text-sm text-slate-600">
                    <svg class="w-4 h-4 inline text-emerald-600 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5z" /><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5z" /><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 3.75h.008v.008H13.5V3.75zm0 0h4.5v4.5h-4.5v-4.5z" />
                    </svg>
                    {{ $settings['muzaki_qris_info'] }}
                </p>
            </div>
            @endif
        </div>
    </section>

    {{-- CTA Akhir --}}
    <section class="py-16 bg-emerald-900 relative overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>
        <div class="relative max-w-3xl mx-auto px-4 text-center reveal">
            <h2 class="font-display font-extrabold text-3xl text-white mb-4">Siap Tunaikan Zakat Anda?</h2>
            <p class="text-emerald-200 mb-8">Hubungi kami atau kunjungi kantor BAZNAS Kota Kediri. Tim kami siap membantu Anda.</p>
            <div class="flex flex-wrap justify-center gap-4">
                @if(!empty($settings['contact_whatsapp']))
                <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}" target="_blank"
                   class="px-6 py-3 bg-emerald-500 hover:bg-emerald-400 text-white font-semibold rounded-2xl transition-all shadow-lg">
                    Hubungi via WhatsApp
                </a>
                @endif
                <a href="{{ route('landing') }}"
                   class="px-6 py-3 bg-white/10 hover:bg-white/20 text-white font-semibold rounded-2xl border border-white/20 transition-all">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </section>

</x-landing-layout>
