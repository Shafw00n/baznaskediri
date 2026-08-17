<x-app-layout>
    <x-slot name="title">Landing Page CMS</x-slot>

    <div class="space-y-6 p-6 lg:p-8">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-bold text-slate-900">Landing Page CMS</h1>
                <p class="mt-1 text-sm text-slate-500">Kelola konten halaman publik Muzaki, Mustahik, dan Beranda.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('landing') }}" target="_blank"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:border-emerald-300 hover:text-emerald-700 transition-all">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                    Lihat Beranda
                </a>
                <a href="{{ route('landing.muzaki') }}" target="_blank"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:border-emerald-300 hover:text-emerald-700 transition-all">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                    Halaman Muzaki
                </a>
                <a href="{{ route('landing.mustahik') }}" target="_blank"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:border-emerald-300 hover:text-emerald-700 transition-all">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                    Halaman Mustahik
                </a>
            </div>
        </div>

        {{-- Tabs --}}
        <div x-data="{ tab: 'hero' }">

            {{-- Tab Nav --}}
            <div class="flex flex-wrap gap-1 rounded-2xl border border-slate-200 bg-slate-50 p-1">
                @php
                    $tabs = [
                        ['key' => 'hero',      'label' => '🏠 Beranda (Hero)',    'icon' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
                        ['key' => 'statistik', 'label' => '📊 Statistik',          'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z'],
                        ['key' => 'tentang',   'label' => '🏛 Tentang',            'icon' => 'M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75z'],
                        ['key' => 'muzaki',    'label' => '💰 Halaman Muzaki',    'icon' => 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                        ['key' => 'mustahik',  'label' => '🤝 Halaman Mustahik', 'icon' => 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z'],
                        ['key' => 'kontak',    'label' => '📞 Kontak & Footer',   'icon' => 'M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z'],
                    ];
                @endphp
                @foreach($tabs as $t)
                <button @click="tab = '{{ $t['key'] }}'"
                        :class="tab === '{{ $t['key'] }}' ? 'bg-white shadow-sm text-emerald-700 font-semibold' : 'text-slate-500 hover:text-slate-700 hover:bg-white/60'"
                        class="flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm transition-all">
                    {{ $t['label'] }}
                </button>
                @endforeach
            </div>

            {{-- Unified Form --}}
            <form action="{{ route('landing-cms.update') }}" method="POST" enctype="multipart/form-data" class="mt-6">
                @csrf

                @foreach($tabs as $t)
                <div x-show="tab === '{{ $t['key'] }}'" x-cloak>
                    <div class="rounded-[1.75rem] border border-slate-200 bg-white shadow-sm">
                        {{-- Tab Header --}}
                        <div class="border-b border-slate-100 px-6 py-5">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50">
                                    <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $t['icon'] }}" />
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="font-semibold text-slate-900 text-base">{{ $t['label'] }}</h2>
                                    <p class="text-xs text-slate-500 mt-0.5">Edit konten untuk bagian ini</p>
                                </div>
                            </div>
                        </div>

                        {{-- Fields --}}
                        <div class="divide-y divide-slate-100">
                            @if(isset($grouped[$t['key']]))
                                @foreach($grouped[$t['key']] as $setting)
                                <div class="grid sm:grid-cols-[260px_1fr] gap-4 px-6 py-5">
                                    <div>
                                        <label for="field_{{ $setting->key }}"
                                               class="block text-sm font-semibold text-slate-700">{{ $setting->label }}</label>
                                        <p class="mt-0.5 text-xs text-slate-400 font-mono">{{ $setting->key }}</p>
                                    </div>
                                    <div>
                                        @if($setting->type === 'textarea')
                                            <textarea
                                                id="field_{{ $setting->key }}"
                                                name="{{ $setting->key }}"
                                                rows="4"
                                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 outline-none transition-all focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-100 resize-y font-sans">{{ $setting->value }}</textarea>
                                            @if(str_contains(strtolower($setting->label), 'baris'))
                                            <p class="mt-1.5 text-xs text-slate-400">💡 Pisahkan setiap item dengan Enter (baris baru)</p>
                                            @endif
                                        @elseif($setting->type === 'boolean')
                                            <div class="flex items-center gap-3 mt-1">
                                                <label class="relative inline-flex items-center cursor-pointer">
                                                    <input type="hidden" name="{{ $setting->key }}" value="0">
                                                    <input type="checkbox"
                                                           id="field_{{ $setting->key }}"
                                                           name="{{ $setting->key }}"
                                                           value="1"
                                                           class="sr-only peer"
                                                           {{ $setting->value ? 'checked' : '' }}>
                                                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                                                </label>
                                                <span class="text-sm text-slate-600">{{ $setting->value ? 'Aktif (Tampil)' : 'Nonaktif (Tersembunyi)' }}</span>
                                            </div>
                                        @elseif($setting->type === 'image')
                                            <div class="space-y-3">
                                                <div class="flex items-start gap-4">
                                                    <img src="{{ str_starts_with($setting->value ?? '', 'http') ? $setting->value : asset($setting->value ?? '') }}"
                                                         alt="{{ $setting->label }}"
                                                         class="h-24 w-40 rounded-xl border border-slate-200 object-cover bg-slate-100"
                                                         onerror="this.style.opacity=0.3">
                                                    <div class="flex-1 space-y-2">
                                                        <input type="file"
                                                               id="field_{{ $setting->key }}"
                                                               name="image_{{ $setting->key }}"
                                                               accept="image/*"
                                                               class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-semibold file:text-xs hover:file:bg-emerald-100">
                                                        <p class="text-xs text-slate-400">Upload gambar baru (JPG/PNG/WebP, maks 4MB).</p>
                                                    </div>
                                                </div>
                                                <input type="text"
                                                       name="{{ $setting->key }}"
                                                       value="{{ $setting->value }}"
                                                       placeholder="atau isi URL gambar / path (img/namafile.webp)"
                                                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-800 outline-none transition-all focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                                                <p class="text-xs text-slate-400 font-mono">{{ $setting->key }}</p>
                                            </div>
                                        @elseif($setting->type === 'number')
                                            <input type="number"
                                                   id="field_{{ $setting->key }}"
                                                   name="{{ $setting->key }}"
                                                   value="{{ $setting->value }}"
                                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 outline-none transition-all focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                                        @else
                                            <input type="text"
                                                   id="field_{{ $setting->key }}"
                                                   name="{{ $setting->key }}"
                                                   value="{{ $setting->value }}"
                                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 outline-none transition-all focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                                        @endif
                                    </div>
                                </div>
                                @endforeach
                            @else
                                <div class="px-6 py-12 text-center">
                                    <div class="mx-auto h-12 w-12 flex items-center justify-center rounded-2xl bg-slate-100 mb-4">
                                        <svg class="h-6 w-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                                        </svg>
                                    </div>
                                    <p class="text-sm text-slate-500">Belum ada setting untuk grup ini.</p>
                                    <p class="text-xs text-slate-400 mt-1">Jalankan seeder: <code class="bg-slate-100 px-1.5 py-0.5 rounded font-mono">php artisan db:seed --class=LandingPageSettingSeeder</code></p>
                                </div>
                            @endif
                        </div>

                        {{-- Save Button --}}
                        <div class="flex items-center justify-between border-t border-slate-100 px-6 py-4">
                            <p class="text-xs text-slate-400">Semua perubahan akan langsung tampil di halaman publik.</p>
                            <button type="submit"
                                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 transition-all focus:ring-4 focus:ring-emerald-200">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                Simpan Semua Perubahan
                            </button>
                        </div>
                    </div>
                </div>
                @endforeach

            </form>
        </div>

        {{-- Info Card --}}
        <div class="rounded-2xl border border-blue-100 bg-blue-50 p-5">
            <div class="flex items-start gap-3">
                <svg class="h-5 w-5 text-blue-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                </svg>
                <div>
                    <h3 class="font-semibold text-blue-900 text-sm">Panduan Penggunaan CMS</h3>
                    <ul class="mt-2 space-y-1 text-xs text-blue-700">
                        <li>• Pilih tab yang sesuai (Hero, Statistik, Muzaki, Mustahik, Kontak) lalu edit konten</li>
                        <li>• Klik <strong>Simpan Semua Perubahan</strong> untuk menyimpan — perubahan langsung tampil di halaman publik</li>
                        <li>• Field bertanda <em>"pisahkan baris"</em> dapat diisi banyak item, satu item per baris</li>
                        <li>• Statistik (total dana, muzaki, mustahik) ditarik otomatis dari database — tidak perlu diisi manual</li>
                        <li>• Gunakan tombol <em>Lihat Beranda / Halaman Muzaki / Mustahik</em> di atas untuk preview hasil</li>
                    </ul>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
