@php
    $isEdit = isset($user);
    $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;
    $initialRole = old('role', $user->role?->value ?? \App\Enums\RoleEnum::STAFF->value);
    $initialBidang = old('bidang', $user->bidang?->value ?? '');
    $initialPerms = array_values(old('permissions', $user->permissions ?? []));
    $superadminOnlyPerms = \App\Enums\PermissionEnum::superadminManagedValues();
@endphp

<x-app-layout>
    <x-slot name="title">
        {{ $isEdit ? __('Edit Amil & Hak Akses') : __('Tambah Amil & Hak Akses') }}
    </x-slot>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-red-700">
            <ul class="list-disc list-inside text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-sm overflow-hidden"
         x-data="amilRbacForm({
             isEdit: @js($isEdit),
             isSuperAdmin: @js($isSuperAdmin),
             initialRole: @js($initialRole),
             initialBidang: @js($initialBidang),
             initialPerms: @js($initialPerms),
             presets: @js($bidangPresets),
             superadminPerms: @js($superadminOnlyPerms),
             modules: @js($permissionGroups),
         })">
        <form method="POST" action="{{ $isEdit ? route('amils.update', $user) : route('amils.store') }}" class="divide-y divide-slate-100 dark:divide-neutral-800">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            {{-- Bagian 1: Identitas & Role --}}
            <div class="p-6 space-y-5">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-neutral-100">Identitas Akun Amil</h2>
                    <p class="text-xs text-slate-500 dark:text-neutral-400">Akun pengelola internal BAZNAS Kota Kediri.</p>
                </div>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <x-input-label for="name" :value="__('Nama Lengkap')" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                            value="{{ old('name', $user->name ?? '') }}" required autofocus />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="email" :value="__('Email Login')" />
                        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full"
                            value="{{ old('email', $user->email ?? '') }}" required />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="role" :value="__('Peran Sistem (Role)')" />
                        @if ($isSuperAdmin)
                            <select id="role" name="role" x-model="role"
                                class="mt-1 block w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @foreach ($roleOptions as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="role" value="{{ \App\Enums\RoleEnum::STAFF->value }}">
                            <div class="mt-1 rounded-xl border border-slate-200 dark:border-neutral-700 bg-slate-50 dark:bg-neutral-800 px-3 py-2 text-sm font-medium text-slate-700 dark:text-neutral-200">
                                Staf / Pelaksana Bidang
                            </div>
                        @endif
                        <x-input-error :messages="$errors->get('role')" class="mt-2" />
                    </div>

                    <div class="flex items-end pb-1">
                        <label class="inline-flex items-center gap-2.5 rounded-xl border border-slate-200 dark:border-neutral-700 px-4 py-2.5 cursor-pointer hover:bg-slate-50 dark:hover:bg-neutral-800">
                            <input type="checkbox" name="is_active" value="1"
                                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                @checked(old('is_active', $user->is_active ?? true))>
                            <div>
                                <span class="block text-sm font-semibold text-slate-700 dark:text-neutral-200">Akun Aktif</span>
                                <span class="block text-[11px] text-slate-500 dark:text-neutral-400">Nonaktifkan jika amil sedang non-tugas</span>
                            </div>
                        </label>
                    </div>

                    <div>
                        <x-input-label for="password" :value="$isEdit ? __('Password Baru (kosongkan jika tidak diubah)') : __('Password')" />
                        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="password_confirmation" :value="__('Konfirmasi Password')" />
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                    </div>
                </div>
            </div>

            {{-- Bagian 2: Penempatan Bidang BAZNAS --}}
            <div class="p-6 space-y-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-neutral-100">Bidang Kerja BAZNAS</h2>
                        <p class="text-xs text-slate-500 dark:text-neutral-400">
                            Pilih Bidang penugasan utama. Preset akses modul sesuai bidang dapat langsung diterapkan lalu disesuaikan secara manual di bawah.
                        </p>
                    </div>
                    <template x-if="bidang && role === 'staff'">
                        <button type="button" @click="applyBidangPreset(bidang)"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 px-3 py-2 text-xs font-semibold text-emerald-800 dark:text-emerald-300 hover:bg-emerald-100 transition">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            <span>Terapkan Preset Bidang Terpilih</span>
                        </button>
                    </template>
                </div>

                <input type="hidden" name="bidang" :value="bidang">

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach (\App\Enums\BidangEnum::cases() as $bCase)
                        <button type="button"
                            @click="selectBidang('{{ $bCase->value }}')"
                            :class="bidang === '{{ $bCase->value }}'
                                ? 'border-emerald-600 bg-emerald-50/70 dark:bg-emerald-950/30 ring-1 ring-emerald-600'
                                : 'border-slate-200 dark:border-neutral-700 hover:border-slate-300 dark:hover:border-neutral-600 hover:bg-slate-50/60 dark:hover:bg-neutral-800/40'"
                            class="flex flex-col rounded-xl border p-4 text-left transition">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-slate-800 dark:text-neutral-100">{{ $bCase->label() }}</span>
                                <span x-show="bidang === '{{ $bCase->value }}'" x-cloak class="rounded-full bg-emerald-700 px-2 py-0.5 text-[10px] font-bold text-white">Dipilih</span>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-neutral-400">{{ $bCase->description() }}</p>
                        </button>
                    @endforeach
                </div>

                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-neutral-400">
                    <button type="button" x-show="bidang !== ''" @click="bidang = ''"
                        class="font-semibold text-slate-600 dark:text-neutral-300 hover:text-slate-900 underline">
                        Lepas label Bidang (mode Lintas Bidang / Kustom)
                    </button>
                    <span x-show="presetNotice" x-text="presetNotice" class="font-semibold text-emerald-700 dark:text-emerald-400"></span>
                </div>
                <x-input-error :messages="$errors->get('bidang')" class="mt-1" />
            </div>

            {{-- Bagian 3: Matriks RBAC per Modul --}}
            <div class="p-6 space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-bold text-slate-800 dark:text-neutral-100">Hak Akses Modul (RBAC Ketat)</h2>
                            <span x-show="role === 'staff'" x-text="selectedPerms.length + ' izin aktif'"
                                class="rounded-full bg-emerald-100 dark:bg-emerald-900/50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 dark:text-emerald-300"></span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-neutral-400">
                            Staf hanya dapat mengakses menu dan melakukan aksi yang dicentang. Mencabut akses <em>Lihat</em> otomatis menonaktifkan aksi di modul tersebut.
                        </p>
                    </div>

                    <div x-show="role === 'staff'" class="flex items-center gap-2">
                        <button type="button" @click="selectAllAllowed()"
                            class="rounded-xl border border-slate-200 dark:border-neutral-700 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50 dark:hover:bg-neutral-800">
                            Pilih Semua
                        </button>
                        <button type="button" @click="clearAllAllowed()"
                            class="rounded-xl border border-slate-200 dark:border-neutral-700 px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30">
                            Kosongkan
                        </button>
                    </div>
                </div>

                <div x-show="role === 'admin'" x-cloak
                    class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-xs text-indigo-800 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-200">
                    Akun ber-role <strong>Admin</strong> otomatis memiliki akses penuh ke seluruh modul operasional lintas bidang. Di bawah ini hanya izin khusus <strong>Program &amp; Media (Superadmin)</strong> yang tetap dikontrol terpisah.
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    @foreach ($permissionGroups as $group)
                        <div class="rounded-xl border border-slate-200 dark:border-neutral-800 bg-slate-50/50 dark:bg-neutral-800/30 p-4">
                            <div class="flex items-start justify-between gap-2 pb-3 border-b border-slate-200/70 dark:border-neutral-700/70">
                                <div>
                                    <span class="inline-block rounded bg-white dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:text-neutral-300">
                                        {{ $group['bidang_tag'] }}
                                    </span>
                                    <h3 class="mt-1.5 text-sm font-bold text-slate-800 dark:text-neutral-100">{{ $group['title'] }}</h3>
                                    <p class="text-[11px] text-slate-500 dark:text-neutral-400">{{ $group['description'] }}</p>
                                </div>
                                <button type="button"
                                    x-show="role === 'staff'"
                                    @click="toggleGroup(@js($group['key']))"
                                    class="shrink-0 rounded-lg border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30">
                                    <span x-text="isGroupAllSelected(@js($group['key'])) ? 'Lepas Modul' : 'Pilih Modul'"></span>
                                </button>
                            </div>

                            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach ($group['items'] as $item)
                                    @php
                                        $isProtected = $item['is_superadmin'];
                                        $hardDisabled = $isProtected && ! $isSuperAdmin;
                                    @endphp
                                    <label
                                        :class="{
                                            'opacity-50 cursor-not-allowed': {{ $hardDisabled ? 'true' : 'false' }} || (role === 'admin' && !{{ $isProtected ? 'true' : 'false' }}),
                                            'cursor-pointer hover:bg-white dark:hover:bg-neutral-800': !({{ $hardDisabled ? 'true' : 'false' }} || (role === 'admin' && !{{ $isProtected ? 'true' : 'false' }})),
                                            'border-emerald-300 bg-white dark:bg-neutral-800/90': selectedPerms.includes(@js($item['value'])) || (role === 'admin' && !{{ $isProtected ? 'true' : 'false' }})
                                        }"
                                        class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 dark:border-neutral-700/80 px-3 py-2 text-xs transition">
                                        <span class="flex items-center gap-2 min-w-0">
                                            <input type="checkbox"
                                                name="permissions[]"
                                                value="{{ $item['value'] }}"
                                                x-model="selectedPerms"
                                                @change="onTogglePermission(@js($item['value']), @js($group['key']))"
                                                :disabled="{{ $hardDisabled ? 'true' : 'false' }} || (role === 'admin' && !{{ $isProtected ? 'true' : 'false' }})"
                                                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                            <span class="truncate font-medium text-slate-700 dark:text-neutral-200">{{ $item['action_label'] }}</span>
                                        </span>
                                        @if ($isProtected)
                                            <span class="shrink-0 rounded bg-amber-100 px-1.5 py-0.5 text-[9px] font-bold text-amber-800">Superadmin</span>
                                        @elseif ($item['value'] === $group['view_permission'])
                                            <span class="shrink-0 rounded bg-slate-100 dark:bg-neutral-700 px-1.5 py-0.5 text-[9px] font-semibold text-slate-500 dark:text-neutral-300">Wajib buka menu</span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('permissions')" class="mt-2" />
            </div>

            {{-- Footer Action --}}
            <div class="flex items-center justify-end gap-3 bg-slate-50/70 dark:bg-neutral-800/40 px-6 py-4">
                <a href="{{ route('amils.index') }}"
                    class="rounded-xl border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    <span>{{ $isEdit ? __('Simpan Perubahan') : __('Simpan Amil Baru') }}</span>
                </button>
            </div>
        </form>
    </div>

    <script>
        function amilRbacForm(config) {
            const moduleByKey = {};
            for (const m of config.modules) {
                moduleByKey[m.key] = m;
            }

            return {
                isEdit: config.isEdit,
                isSuperAdmin: config.isSuperAdmin,
                role: config.initialRole || 'staff',
                bidang: config.initialBidang || '',
                selectedPerms: Array.isArray(config.initialPerms) ? [...config.initialPerms] : [],
                presets: config.presets || {},
                superadminPerms: new Set(config.superadminPerms || []),
                moduleByKey,
                presetNotice: '',

                isAllowedForActor(permValue) {
                    return this.isSuperAdmin || !this.superadminPerms.has(permValue);
                },

                selectBidang(bidangKey) {
                    this.bidang = bidangKey;
                    if (!this.isEdit && this.role === 'staff') {
                        this.applyBidangPreset(bidangKey);
                    }
                },

                applyBidangPreset(bidangKey) {
                    const preset = this.presets[bidangKey];
                    if (!preset) return;

                    // Pertahankan izin superadmin jika saat ini bukan superadmin
                    const preservedProtected = this.isSuperAdmin
                        ? []
                        : this.selectedPerms.filter(p => this.superadminPerms.has(p));

                    const next = new Set(preservedProtected);
                    for (const p of preset.permissions) {
                        if (this.isAllowedForActor(p)) {
                            next.add(p);
                        }
                    }
                    this.selectedPerms = Array.from(next);
                    this.presetNotice = 'Preset ' + preset.short_label + ' diterapkan (' + this.selectedPerms.length + ' izin).';
                },

                onTogglePermission(permValue, modKey) {
                    const mod = this.moduleByKey[modKey];
                    if (!mod || !mod.view_permission) return;

                    const viewPerm = mod.view_permission;
                    const isChecked = this.selectedPerms.includes(permValue);

                    if (permValue === viewPerm && !isChecked) {
                        // Jika izin Lihat dicabut, hapus aksi lain di modul yang sama agar konsisten
                        const childValues = new Set(mod.items.map(i => i.value));
                        this.selectedPerms = this.selectedPerms.filter(p => !childValues.has(p) || !this.isAllowedForActor(p));
                        return;
                    }

                    if (permValue !== viewPerm && isChecked && !this.selectedPerms.includes(viewPerm)) {
                        this.selectedPerms = [...this.selectedPerms, viewPerm];
                    }
                },

                isGroupAllSelected(modKey) {
                    const mod = this.moduleByKey[modKey];
                    if (!mod) return false;
                    const editable = mod.items.map(i => i.value).filter(v => this.isAllowedForActor(v));
                    return editable.length > 0 && editable.every(v => this.selectedPerms.includes(v));
                },

                toggleGroup(modKey) {
                    const mod = this.moduleByKey[modKey];
                    if (!mod) return;
                    const editable = mod.items.map(i => i.value).filter(v => this.isAllowedForActor(v));
                    if (this.isGroupAllSelected(modKey)) {
                        const removeSet = new Set(editable);
                        this.selectedPerms = this.selectedPerms.filter(p => !removeSet.has(p));
                    } else {
                        const next = new Set(this.selectedPerms);
                        for (const v of editable) next.add(v);
                        this.selectedPerms = Array.from(next);
                    }
                },

                selectAllAllowed() {
                    const next = new Set(this.selectedPerms);
                    for (const mod of Object.values(this.moduleByKey)) {
                        for (const item of mod.items) {
                            if (this.isAllowedForActor(item.value)) {
                                next.add(item.value);
                            }
                        }
                    }
                    this.selectedPerms = Array.from(next);
                    this.presetNotice = '';
                },

                clearAllAllowed() {
                    this.selectedPerms = this.isSuperAdmin
                        ? []
                        : this.selectedPerms.filter(p => this.superadminPerms.has(p));
                    this.presetNotice = '';
                },
            };
        }
    </script>
</x-app-layout>
