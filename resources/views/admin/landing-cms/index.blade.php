<x-app-layout>
    <x-slot name="title">Landing Page CMS</x-slot>

    @php
        $tabs = [
            ['key' => 'hero', 'label' => 'Beranda', 'sub' => 'Judul, tagline, tombol, slideshow', 'page' => 'landing',
             'icon' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
            ['key' => 'statistik', 'label' => 'Statistik', 'sub' => 'Label angka publik', 'page' => 'landing',
             'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z'],
            ['key' => 'tentang', 'label' => 'Tentang', 'sub' => 'Profil, visi, misi', 'page' => 'landing',
             'icon' => 'M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75z'],
            ['key' => 'muzaki', 'label' => 'Halaman Muzaki', 'sub' => 'Info zakat, rekening, QRIS', 'page' => 'landing.muzaki',
             'icon' => 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['key' => 'mustahik', 'label' => 'Halaman Mustahik', 'sub' => 'Syarat & dokumen pengajuan', 'page' => 'landing.mustahik',
             'icon' => 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z'],
            ['key' => 'kontak', 'label' => 'Kontak & Footer', 'sub' => 'Alamat, telepon, sosial media', 'page' => 'landing',
             'icon' => 'M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z'],
        ];
    @endphp

    <div class="relative space-y-6 p-6 lg:p-8">

        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-slate-900">Landing Page CMS</h1>
                <p class="mt-1 text-sm text-slate-500">Ubah teks, gambar, dan angka halaman publik tanpa perlu teknis.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('landing') }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition-all hover:border-emerald-300 hover:text-emerald-700">
                    <i class="ti ti-home"></i> Beranda
                    <i class="ti ti-external-link text-xs"></i>
                </a>
                <a href="{{ route('landing.muzaki') }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition-all hover:border-emerald-300 hover:text-emerald-700">
                    <i class="ti ti-wallet"></i> Muzaki
                    <i class="ti ti-external-link text-xs"></i>
                </a>
                <a href="{{ route('landing.mustahik') }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition-all hover:border-emerald-300 hover:text-emerald-700">
                    <i class="ti ti-heart-handshake"></i> Mustahik
                    <i class="ti ti-external-link text-xs"></i>
                </a>
            </div>
        </div>

        <div x-data="cmsPage()" x-init="init()">

            {{-- Tab Nav + Pencarian --}}
            <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-2 lg:flex-row lg:items-center">
                <div class="flex flex-1 gap-1 overflow-x-auto">
                    @foreach ($tabs as $t)
                        <button type="button" @click="setTab('{{ $t['key'] }}')"
                                :class="tab === '{{ $t['key'] }}' ? 'bg-white text-emerald-700 shadow-sm font-semibold' : 'text-slate-500 hover:bg-white/70 hover:text-slate-700'"
                                class="flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2.5 text-sm transition-all">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $t['icon'] }}" />
                            </svg>
                            {{ $t['label'] }}
                            <span x-show="$store.cms.tabDirty('{{ $t['key'] }}')" x-cloak
                                  class="h-1.5 w-1.5 rounded-full bg-amber-500" title="Ada perubahan belum disimpan"></span>
                        </button>
                    @endforeach
                </div>
                <div class="relative lg:w-72">
                    <i class="ti ti-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" x-model="q" placeholder="Cari pengaturan…"
                           class="w-full rounded-xl border border-slate-200 bg-white py-2 pl-9 pr-9 text-sm text-slate-700 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100">
                    <button type="button" x-show="q !== ''" x-cloak @click="q = ''"
                            class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            title="Bersihkan pencarian">
                        <i class="ti ti-x text-sm"></i>
                    </button>
                </div>
            </div>

            {{-- Form --}}
            <form id="cms-form" action="{{ route('landing-cms.update') }}" method="POST" enctype="multipart/form-data" class="mt-6">
                @csrf

                @foreach ($tabs as $t)
                    @php
                        $settings = $grouped[$t['key']] ?? collect();
                    @endphp
                    <div x-show="tab === '{{ $t['key'] }}'" x-cloak data-tab-panel>
                        <div class="overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white shadow-sm">

                            {{-- Panel Header --}}
                            <div class="flex flex-col gap-3 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50">
                                        <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $t['icon'] }}" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h2 class="text-base font-semibold text-slate-900">{{ $t['label'] }}</h2>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $t['sub'] }} · {{ $settings->count() }} pengaturan</p>
                                    </div>
                                </div>
                                <a href="{{ route($t['page']) }}" target="_blank" rel="noopener"
                                   class="inline-flex w-fit items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700">
                                    <i class="ti ti-eye"></i> Lihat halaman aslinya
                                </a>
                            </div>

                            {{-- Fields --}}
                            <div class="divide-y divide-slate-100">
                                @forelse ($settings as $setting)
                                    @php
                                        $typeLabel = match ($setting->type) {
                                            'textarea' => 'Paragraf',
                                            'image' => 'Gambar',
                                            'number' => 'Angka',
                                            'boolean' => 'Aktif / Nonaktif',
                                            default => 'Teks',
                                        };
                                        $needsLines = str_contains(strtolower($setting->label), 'baris');
                                        $isHttp = str_starts_with((string) $setting->value, 'http');
                                    @endphp

                                    <div data-field-row
                                         data-search="{{ strtolower($setting->label.' '.$setting->key.' '.$setting->type) }}"
                                         x-show="matches($el.dataset.search)"
                                         class="grid gap-4 px-6 py-5 transition-colors sm:grid-cols-[260px_1fr]">

                                        {{-- Label Kolom --}}
                                        <div>
                                            <label for="field_{{ $setting->key }}" class="block text-sm font-semibold text-slate-700">
                                                {{ $setting->label }}
                                            </label>
                                            <div class="mt-1 flex flex-wrap items-center gap-2">
                                                <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide text-slate-500">{{ $typeLabel }}</span>
                                                <code class="text-[10px] text-slate-400">{{ $setting->key }}</code>
                                            </div>
                                            <div class="mt-2 flex items-center gap-2">
                                                <button type="button" data-reset-btn onclick="cmsResetField(this)" disabled
                                                        title="Kembalikan ke nilai sebelum diubah"
                                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2 py-1 text-[11px] text-slate-600 transition enabled:hover:border-amber-300 enabled:hover:bg-amber-50 enabled:hover:text-amber-700 disabled:cursor-not-allowed disabled:opacity-40">
                                                    <i class="ti ti-rotate"></i> Reset
                                                </button>
                                                <span data-dirty-badge class="hidden rounded-md bg-amber-100 px-1.5 py-1 text-[10px] font-semibold text-amber-700">Belum disimpan</span>
                                            </div>
                                        </div>

                                        {{-- Kontrol --}}
                                        <div class="min-w-0">
                                            @if ($setting->type === 'textarea')
                                                <textarea id="field_{{ $setting->key }}" name="{{ $setting->key }}" rows="4"
                                                          data-cms-field data-field-key="{{ $setting->key }}" data-initial="{{ $setting->value }}"
                                                          oninput="cmsAutoGrow(this)"
                                                          class="w-full resize-y rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 outline-none transition-all focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-100">{{ $setting->value }}</textarea>
                                                <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
                                                    <span>
                                                        @if ($needsLines)
                                                            <i class="ti ti-list"></i> Satu item per baris (tekan Enter)
                                                        @else
                                                            <span data-line-count>{{ substr_count((string) $setting->value, "\n") + 1 }} baris</span>
                                                        @endif
                                                    </span>
                                                    <span><span data-count>{{ mb_strlen((string) $setting->value) }}</span> karakter</span>
                                                </div>

                                            @elseif ($setting->type === 'boolean')
                                                <div class="flex items-center gap-3" x-data="{ on: {{ $setting->value ? 'true' : 'false' }} }">
                                                    <input type="hidden" name="{{ $setting->key }}" value="0">
                                                    <label class="relative inline-flex cursor-pointer items-center">
                                                        <input type="checkbox" id="field_{{ $setting->key }}" name="{{ $setting->key }}" value="1"
                                                               data-cms-field data-field-key="{{ $setting->key }}" data-initial="{{ $setting->value ? '1' : '0' }}"
                                                               class="peer sr-only" x-model="on" {{ $setting->value ? 'checked' : '' }}>
                                                        <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-emerald-600"></span>
                                                        <span class="absolute left-[2px] top-[2px] h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-full"></span>
                                                    </label>
                                                    <span class="text-sm text-slate-600" x-text="on ? 'Aktif — tampil di halaman publik' : 'Nonaktif — disembunyikan'"></span>
                                                </div>

                                            @elseif ($setting->type === 'image')
                                                <div data-image-field class="space-y-3">
                                                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                                                        <div class="relative h-24 w-40 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                                                            <img data-cms-image
                                                                 src="{{ $setting->value ? ($isHttp ? $setting->value : asset($setting->value)) : '' }}"
                                                                 alt="{{ $setting->label }}"
                                                                 class="{{ $setting->value ? '' : 'hidden' }} h-full w-full object-cover">
                                                            <div data-cms-placeholder class="{{ $setting->value ? 'hidden' : '' }} flex h-full items-center justify-center text-slate-300">
                                                                <i class="ti ti-photo text-2xl"></i>
                                                            </div>
                                                        </div>
                                                        <div class="flex-1 space-y-2">
                                                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">
                                                                <i class="ti ti-upload"></i> Pilih gambar dari komputer
                                                                <input type="file" name="image_{{ $setting->key }}" accept="image/jpeg,image/png,image/webp" class="sr-only" onchange="cmsPreviewImage(this)">
                                                            </label>
                                                            <p data-file-name class="text-[11px] text-slate-400">JPG, PNG, atau WebP — maksimal 4 MB.</p>
                                                        </div>
                                                    </div>

                                                    <div class="flex items-center gap-2">
                                                        <input type="text" name="{{ $setting->key }}" value="{{ $setting->value }}"
                                                               data-cms-field data-field-key="{{ $setting->key }}" data-initial="{{ $setting->value }}"
                                                               oninput="cmsPreviewUrl(this)"
                                                               placeholder="Atau tempel URL gambar / path (img/foto.webp)"
                                                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-800 outline-none transition-all focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                                                    </div>
                                                    <p class="text-[11px] text-slate-400">
                                                        <i class="ti ti-info-circle"></i> Kosongkan kolom ini lalu simpan = gambar lama tetap dipakai.
                                                    </p>
                                                </div>

                                            @else
                                                <input type="{{ $setting->type === 'number' ? 'number' : 'text' }}"
                                                       id="field_{{ $setting->key }}" name="{{ $setting->key }}" value="{{ $setting->value }}"
                                                       data-cms-field data-field-key="{{ $setting->key }}" data-initial="{{ $setting->value }}"
                                                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 outline-none transition-all focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                                                <div class="mt-1.5 text-right text-[11px] text-slate-400">
                                                    <span data-count>{{ mb_strlen((string) $setting->value) }}</span> karakter
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="px-6 py-12 text-center">
                                        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100">
                                            <i class="ti ti-info-circle text-xl text-slate-400"></i>
                                        </div>
                                        <p class="text-sm text-slate-500">Belum ada pengaturan untuk bagian ini.</p>
                                        <p class="mt-1 text-xs text-slate-400">Jalankan seeder: <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono">php artisan db:seed --class=LandingPageSettingSeeder</code></p>
                                    </div>
                                @endforelse
                            </div>

                            {{-- Simpan --}}
                            <div class="flex flex-col gap-3 border-t border-slate-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-xs text-slate-400">
                                    <i class="ti ti-bolt"></i> Perubahan langsung tampil di halaman publik setelah disimpan.
                                </p>
                                <button type="submit"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-all hover:bg-emerald-800 focus:ring-4 focus:ring-emerald-200">
                                    <i class="ti ti-device-floppy"></i> Simpan Perubahan
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </form>

            {{-- Sticky Action Bar --}}
            <div x-show="$store.cms.count > 0" x-cloak x-transition
                 class="fixed inset-x-4 bottom-4 z-40 mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-white/95 px-5 py-3 shadow-2xl backdrop-blur">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                        <i class="ti ti-alert-triangle"></i>
                    </span>
                    <span class="text-sm text-slate-700">
                        <strong x-text="$store.cms.count"></strong> perubahan belum disimpan
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="cmsDiscard()"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" form="cms-form"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800">
                        <i class="ti ti-device-floppy"></i> Simpan Sekarang
                    </button>
                </div>
            </div>

            {{-- Panduan --}}
            <div class="mt-6 rounded-2xl border border-blue-100 bg-blue-50 p-5">
                <div class="flex items-start gap-3">
                    <i class="ti ti-help-circle mt-0.5 text-lg text-blue-500"></i>
                    <div>
                        <h3 class="text-sm font-semibold text-blue-900">Cara pakai singkat</h3>
                        <ul class="mt-2 space-y-1.5 text-xs text-blue-700">
                            <li class="flex items-start gap-2"><i class="ti ti-hand-click mt-0.5"></i><span>Pilih tab di atas, lalu ubah isian yang ingin diganti.</span></li>
                            <li class="flex items-start gap-2"><i class="ti ti-search mt-0.5"></i><span>Gunakan kotak pencarian bila bingung mencari nama pengaturan.</span></li>
                            <li class="flex items-start gap-2"><i class="ti ti-upload mt-0.5"></i><span>Untuk gambar, cukup pilih file — pratinjau langsung berubah.</span></li>
                            <li class="flex items-start gap-2"><i class="ti ti-keyboard mt-0.5"></i><span>Tekan <kbd class="rounded border border-blue-200 bg-white px-1">Ctrl</kbd> + <kbd class="rounded border border-blue-200 bg-white px-1">S</kbd> untuk menyimpan cepat.</span></li>
                            <li class="flex items-start gap-2"><i class="ti ti-rotate mt-0.5"></i><span>Tombol <strong>Reset</strong> mengembalikan satu isian ke nilai sebelum diubah.</span></li>
                            <li class="flex items-start gap-2"><i class="ti ti-chart-bar mt-0.5"></i><span>Angka statistik diambil otomatis dari database — hanya label yang bisa diubah.</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function cmsPage() {
            return {
                tab: 'hero',
                q: '',
                init() {
                    const allowed = ['hero', 'statistik', 'tentang', 'muzaki', 'mustahik', 'kontak'];
                    const hash = (location.hash || '').replace('#', '');
                    if (allowed.includes(hash)) this.tab = hash;
                    this.$nextTick(() => {
                        document.querySelectorAll('textarea[data-cms-field]').forEach(cmsAutoGrow);
                    });
                },
                setTab(key) {
                    this.tab = key;
                    this.q = '';
                    history.replaceState(null, '', '#' + key);
                    this.$nextTick(() => {
                        document.querySelectorAll('textarea[data-cms-field]').forEach(cmsAutoGrow);
                    });
                },
                matches(haystack) {
                    const q = this.q.toLowerCase().trim();
                    return q === '' || (haystack || '').includes(q);
                },
            };
        }

        document.addEventListener('alpine:init', () => {
            Alpine.store('cms', {
                fields: {},
                count: 0,
                mark(key, dirty) {
                    if (dirty) {
                        this.fields[key] = true;
                    } else {
                        delete this.fields[key];
                    }
                    this.count = Object.keys(this.fields).length;
                },
                tabDirty(group) {
                    const prefixes = {
                        hero: ['hero_'],
                        statistik: ['stats_'],
                        tentang: ['about_'],
                        muzaki: ['muzaki_'],
                        mustahik: ['mustahik_'],
                        kontak: ['contact_', 'footer_'],
                    };
                    const list = prefixes[group] || [group + '_'];
                    return Object.keys(this.fields).some((key) => list.some((p) => key.startsWith(p)));
                },
            });
        });

        function cmsAutoGrow(el) {
            if (!el || el.offsetParent === null) return;
            el.style.height = 'auto';
            el.style.height = Math.max(el.scrollHeight, 96) + 'px';
        }

        function cmsTrack(el) {
            if (!el || !el.matches || !el.matches('[data-cms-field]')) return;

            const key = el.dataset.fieldKey;
            const dirty = el.type === 'checkbox'
                ? el.checked !== (el.dataset.initial === '1')
                : el.value !== (el.dataset.initial || '');

            const row = el.closest('[data-field-row]');
            if (row) {
                row.classList.toggle('bg-amber-50/50', dirty);
                const badge = row.querySelector('[data-dirty-badge]');
                if (badge) badge.classList.toggle('hidden', !dirty);
                const reset = row.querySelector('[data-reset-btn]');
                if (reset) reset.disabled = !dirty;
                const count = row.querySelector('[data-count]');
                if (count) count.textContent = el.value.length;
                const lines = row.querySelector('[data-line-count]');
                if (lines) lines.textContent = el.value.split('\n').length + ' baris';
            }

            try {
                if (window.Alpine && Alpine.store && Alpine.store('cms')) {
                    Alpine.store('cms').mark(key, dirty);
                }
            } catch (e) {
                /* store belum siap */
            }
        }

        document.addEventListener('input', (e) => cmsTrack(e.target));
        document.addEventListener('change', (e) => cmsTrack(e.target));

        function cmsResetField(btn) {
            const row = btn.closest('[data-field-row]');
            if (!row) return;

            row.querySelectorAll('[data-cms-field]').forEach((el) => {
                if (el.type === 'checkbox') {
                    el.checked = el.dataset.initial === '1';
                } else {
                    el.value = el.dataset.initial || '';
                }
                if (el.tagName === 'TEXTAREA') cmsAutoGrow(el);
                if (el.type !== 'file' && el.closest('[data-image-field]') && el.type === 'text') {
                    cmsPreviewUrl(el);
                }
                el.dispatchEvent(new Event('input', { bubbles: true }));
            });

            row.querySelectorAll('input[type=file]').forEach((f) => { f.value = ''; });
        }

        function cmsPreviewImage(input) {
            const wrap = input.closest('[data-image-field]');
            if (!wrap || !input.files || !input.files[0]) return;

            const img = wrap.querySelector('[data-cms-image]');
            const placeholder = wrap.querySelector('[data-cms-placeholder]');
            const name = wrap.querySelector('[data-file-name]');

            if (img) {
                img.src = URL.createObjectURL(input.files[0]);
                img.classList.remove('hidden');
            }
            if (placeholder) placeholder.classList.add('hidden');
            if (name) name.textContent = input.files[0].name + ' — siap disimpan';
        }

        function cmsPreviewUrl(input) {
            const wrap = input.closest('[data-image-field]');
            if (!wrap) return;

            const img = wrap.querySelector('[data-cms-image]');
            const placeholder = wrap.querySelector('[data-cms-placeholder]');
            const value = input.value.trim();

            if (value === '') {
                if (img) {
                    img.removeAttribute('src');
                    img.classList.add('hidden');
                }
                if (placeholder) placeholder.classList.remove('hidden');
                return;
            }

            const url = /^https?:\/\//i.test(value) ? value : '/' + value.replace(/^\/+/, '');
            if (img) {
                img.src = url;
                img.classList.remove('hidden');
            }
            if (placeholder) placeholder.classList.add('hidden');
        }

        function cmsDiscard() {
            if (typeof Swal === 'undefined') {
                if (confirm('Buang semua perubahan yang belum disimpan?')) location.reload();
                return;
            }

            Swal.fire({
                title: 'Buang perubahan?',
                text: 'Semua isian yang belum disimpan akan kembali ke kondisi terakhir.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, buang',
                cancelButtonText: 'Lanjut mengedit',
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#f8fafc',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-[1.5rem] shadow-2xl border border-slate-100',
                    confirmButton: 'rounded-xl font-semibold px-5 py-2.5',
                    cancelButton: 'rounded-xl font-semibold px-5 py-2.5 border border-slate-200',
                },
            }).then((result) => {
                if (result.isConfirmed) location.reload();
            });
        }

        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                const form = document.getElementById('cms-form');
                if (form) form.requestSubmit();
            }
        });

        window.addEventListener('beforeunload', (e) => {
            try {
                if (window.Alpine && Alpine.store && Alpine.store('cms') && Alpine.store('cms').count > 0) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            } catch (err) {
                /* abaikan */
            }
        });
    </script>
    @endpush
</x-app-layout>
