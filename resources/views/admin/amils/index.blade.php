<x-app-layout>
    <x-slot name="title">
        {{ __('Data Amil & Hak Akses') }}
    </x-slot>

    <div class="space-y-4">
        {{-- Header & Keterangan Pemisahan Amil vs UPZ --}}
        <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-neutral-100">Manajemen Amil Pengelola BAZNAS</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-neutral-400">
                        Mengatur akun pengelola internal berdasarkan 4 Bidang BAZNAS dan hak akses modul (RBAC). Akun mitra UPZ &amp; Mustahik dikelola terpisah di menu <span class="font-semibold text-slate-700 dark:text-neutral-200">Muzakki</span> dan <span class="font-semibold text-slate-700 dark:text-neutral-200">Verifikasi Registrasi</span>.
                    </p>
                </div>
                <a href="{{ route('amils.create') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-800">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Amil</span>
                </a>
            </div>
        </div>

        {{-- Filter & Tabel --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-sm">
            <div class="p-5">
                <form method="GET" action="{{ route('amils.index') }}" class="mb-5 flex flex-wrap items-center gap-2">
                    <input type="text" name="search" placeholder="Cari nama / email amil..." value="{{ request('search') }}"
                        class="w-full sm:w-64 rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <select name="bidang"
                        class="rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Bidang</option>
                        @foreach ($bidangOptions as $value => $label)
                            <option value="{{ $value }}" @selected(request('bidang') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="sort" class="rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="created_at" @selected(($sort ?? 'created_at') === 'created_at')>Terbaru</option>
                        <option value="name" @selected(($sort ?? '') === 'name')>Nama</option>
                        <option value="email" @selected(($sort ?? '') === 'email')>Email</option>
                    </select>
                    <select name="dir" class="rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500" title="Urutan">
                        <option value="desc" @selected(($direction ?? 'desc') === 'desc')>Z→A</option>
                        <option value="asc" @selected(($direction ?? 'desc') === 'asc')>A→Z</option>
                    </select>
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-800 dark:bg-emerald-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-900 dark:hover:bg-emerald-800">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Cari</span>
                    </button>
                    @if (request()->hasAny(['search', 'bidang']) && (request('search') || request('bidang')))
                        <a href="{{ route('amils.index') }}"
                            class="inline-flex items-center rounded-xl border border-slate-200 dark:border-neutral-700 px-3 py-2 text-xs font-medium text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800">
                            Reset
                        </a>
                    @endif
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-800">
                        <thead class="bg-slate-50 dark:bg-neutral-800/60">
                            <tr>
                                <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">No</th>
                                <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Amil</th>
                                <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Role</th>
                                <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Bidang Kerja</th>
                                <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Hak Akses Modul</th>
                                <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Status</th>
                                <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800 bg-white dark:bg-neutral-900">
                            @forelse ($users as $user)
                                @php
                                    $canManageRow = $user->role === \App\Enums\RoleEnum::STAFF || auth()->user()?->isSuperAdmin();
                                    $permTags = $user->permissionSummaryTags();
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-neutral-800/40">
                                    <td class="px-4 py-3.5 text-xs text-slate-500 whitespace-nowrap">{{ $users->firstItem() + $loop->index }}</td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <div class="text-sm font-semibold text-slate-800 dark:text-neutral-100">
                                            {{ $user->name }}
                                            @if ($user->is(auth()->user()))
                                                <span class="ml-1 rounded bg-slate-100 dark:bg-neutral-800 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">Anda</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500 dark:text-neutral-400">{{ $user->email }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if ($user->role === \App\Enums\RoleEnum::ADMIN)
                                            <span class="inline-flex items-center rounded-lg border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300">
                                                Admin
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">
                                                Staf Bidang
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if ($user->bidang)
                                            <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-[11px] font-semibold {{ $user->bidang->badgeClass() }}">
                                                {{ $user->bidang->shortLabel() }}
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400">Lintas Bidang / Kustom</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5">
                                        @if ($permTags === [])
                                            <span class="inline-flex items-center rounded-md bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-700 dark:bg-rose-950/50 dark:text-rose-300">
                                                Belum ada akses modul
                                            </span>
                                        @else
                                            <div class="flex max-w-xs flex-wrap gap-1">
                                                @foreach (array_slice($permTags, 0, 4) as $tag)
                                                    <span class="inline-flex items-center rounded-md bg-slate-100 dark:bg-neutral-800 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:text-neutral-300">
                                                        {{ $tag }}
                                                    </span>
                                                @endforeach
                                                @if (count($permTags) > 4)
                                                    <span class="inline-flex items-center rounded-md bg-emerald-50 dark:bg-emerald-950/40 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300"
                                                          title="{{ implode(', ', $permTags) }}">
                                                        +{{ count($permTags) - 4 }} lainnya
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if ($user->is_active)
                                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Aktif</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-[11px] font-semibold text-red-800 dark:bg-red-900/40 dark:text-red-300">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-xs font-medium">
                                        @if ($canManageRow)
                                            <div class="flex items-center gap-1.5">
                                                <a href="{{ route('amils.edit', $user) }}"
                                                    class="inline-flex items-center rounded-lg bg-amber-500 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-600">
                                                    <svg class="mr-1 h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                    Edit
                                                </a>
                                                @unless ($user->is(auth()->user()))
                                                    <form method="POST" action="{{ route('amils.destroy', $user) }}" class="inline"
                                                        onsubmit="confirmDelete(this, 'Yakin ingin menghapus amil &quot;{{ $user->name }}&quot;?'); return false;">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="inline-flex items-center rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-red-700">
                                                            <svg class="mr-1 h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @endunless
                                            </div>
                                        @else
                                            <span class="text-[11px] text-slate-400">Khusus Superadmin</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-sm text-slate-500 dark:text-neutral-400">
                                        Tidak ada data amil ditemukan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $users->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
