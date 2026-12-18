<x-app-layout>
    <x-slot name="title">
        {{ __('Audit Log Sistem') }}
    </x-slot>

    @php
        $detailPayloads = [];
        foreach ($logs as $item) {
            $meta = $item->actionMeta();
            $detailPayloads[$item->id] = [
                'id' => $item->id,
                'waktu' => $item->created_at?->format('d M Y, H:i:s') ?? '-',
                'pelaku' => $item->user?->name ?? 'Sistem / Publik',
                'email' => $item->user?->email ?? null,
                'role' => $item->user?->role?->label() ?? 'Sistem',
                'aksi' => $meta['label'],
                'aksi_raw' => $item->action,
                'modul' => $item->modelLabel(),
                'model_id' => $item->model_id,
                'rows' => $item->diffRows(),
            ];
        }
    @endphp

    <div class="p-4 sm:p-6 space-y-5" x-data="auditLogModal()">
        {{-- Header & Summary --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-5 shadow-sm">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-bold text-slate-900 dark:text-neutral-100">Audit Log Perubahan Data</h1>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Khusus Superadmin · Read-Only
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-neutral-400 mt-1">
                    Jejak seluruh penambahan, perubahan (sebelum → sesudah), penghapusan, dan verifikasi sistem. Field identitas sensitif otomatis disamarkan (`[TERENKRIPSI]`).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 text-right">
                    <div class="text-[10px] uppercase tracking-wider font-semibold text-slate-400 dark:text-neutral-500">Hari Ini</div>
                    <div class="text-base font-bold text-slate-800 dark:text-neutral-100 tabular-nums">{{ number_format($todayCount, 0, ',', '.') }}</div>
                </div>
                <div class="px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 text-right">
                    <div class="text-[10px] uppercase tracking-wider font-semibold text-slate-400 dark:text-neutral-500">Total Hasil</div>
                    <div class="text-base font-bold text-emerald-700 dark:text-emerald-400 tabular-nums">{{ number_format($logs->total(), 0, ',', '.') }}</div>
                </div>
                <a href="{{ route('admin.audit-logs.export', request()->query()) }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Ekspor CSV
                </a>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.audit-logs.index') }}"
            class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Kata Kunci / ID / Nama</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama petugas, aksi, isi perubahan, atau ID..."
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Modul Data</label>
                    <select name="model_type"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Modul</option>
                        @foreach ($moduleOptions as $class => $label)
                            <option value="{{ $class }}" @selected(request('model_type') === $class)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Jenis Aksi</label>
                    <select name="action"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Aksi</option>
                        @foreach ($actionOptions as $key => $label)
                            <option value="{{ $key }}" @selected(request('action') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Pelaku</label>
                    <select name="user_id"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Pelaku</option>
                        <option value="system" @selected(request('user_id') === 'system')>Sistem / Publik</option>
                        @foreach ($actors as $actor)
                            <option value="{{ $actor->id }}" @selected((string) request('user_id') === (string) $actor->id)>
                                {{ $actor->name }} ({{ $actor->role->label() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Dari Tanggal</label>
                        <input type="date" name="dari" value="{{ request('dari') }}"
                            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Sampai</label>
                        <input type="date" name="sampai" value="{{ request('sampai') }}"
                            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 mt-3 pt-3 border-t border-slate-100 dark:border-neutral-700">
                @if (request()->anyFilled(['q', 'model_type', 'action', 'user_id', 'dari', 'sampai']))
                    <a href="{{ route('admin.audit-logs.index') }}"
                        class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-neutral-600 text-xs font-semibold text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-700 transition">
                        Reset Filter
                    </a>
                @endif
                <button type="submit"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 dark:bg-emerald-600 text-white text-xs font-semibold hover:bg-slate-800 dark:hover:bg-emerald-700 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    Terapkan Filter
                </button>
            </div>
        </form>

        {{-- Table --}}
        <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-sm">
                    <thead class="bg-slate-50 dark:bg-neutral-900/60">
                        <tr>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Waktu</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Pelaku</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Aksi</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Modul &amp; ID</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Ringkasan Perubahan</th>
                            <th class="px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                        @forelse ($logs as $log)
                            @php $meta = $log->actionMeta(); @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-neutral-700/30 transition">
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="text-xs font-semibold text-slate-800 dark:text-neutral-200 tabular-nums">
                                        {{ $log->created_at?->format('d/m/Y') ?? '-' }}
                                    </div>
                                    <div class="text-[11px] font-mono text-slate-400 dark:text-neutral-500">
                                        {{ $log->created_at?->format('H:i:s') ?? '' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="text-xs font-semibold text-slate-800 dark:text-neutral-100">
                                        {{ $log->user?->name ?? 'Sistem / Publik' }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 dark:text-neutral-500">
                                        {{ $log->user?->role?->label() ?? 'Otomatis / Tamu' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold {{ $meta['badge'] }}">
                                        {{ $meta['label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="text-xs font-semibold text-slate-800 dark:text-neutral-200">{{ $log->modelLabel() }}</div>
                                    <div class="text-[11px] font-mono text-slate-400 dark:text-neutral-500">#{{ $log->model_id }}</div>
                                </td>
                                <td class="px-4 py-3.5 max-w-md">
                                    <p class="text-xs text-slate-600 dark:text-neutral-300 line-clamp-2">{{ $log->summaryText() }}</p>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                    <button type="button" @click="openDetail({{ $log->id }})"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-neutral-700 hover:bg-emerald-50 dark:hover:bg-emerald-900/40 text-slate-700 dark:text-neutral-200 hover:text-emerald-700 dark:hover:text-emerald-300 text-xs font-semibold transition">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        Lihat Diff
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400 dark:text-neutral-500">
                                    Belum ada catatan audit log sesuai filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="px-4 py-3 border-t border-slate-100 dark:border-neutral-700">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>

        {{-- Modal Detail Sebelum vs Sesudah --}}
        <div x-show="selected" x-cloak
            @keydown.escape.window="selected = null"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.outside="selected = null"
                class="w-full max-w-3xl max-h-[85vh] flex flex-col bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 shadow-2xl overflow-hidden">
                <div class="flex items-start justify-between gap-4 px-5 py-4 border-b border-slate-100 dark:border-neutral-700 shrink-0">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-neutral-100">
                            Detail Audit #<span x-text="selected?.id"></span> · <span x-text="selected?.aksi"></span>
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-neutral-400 mt-0.5">
                            <span x-text="selected?.modul"></span> #<span x-text="selected?.model_id"></span> ·
                            Pelaku: <strong x-text="selected?.pelaku"></strong> (<span x-text="selected?.role"></span>) ·
                            <span x-text="selected?.waktu"></span>
                        </p>
                    </div>
                    <button type="button" @click="selected = null"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-neutral-200 hover:bg-slate-100 dark:hover:bg-neutral-700">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5">
                    <template x-if="!selected || selected.rows.length === 0">
                        <div class="text-center py-8 text-sm text-slate-400 dark:text-neutral-500">
                            Aksi ini tidak memiliki rincian perubahan kolom.
                        </div>
                    </template>

                    <template x-if="selected && selected.rows.length > 0">
                        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-neutral-700">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs">
                                <thead class="bg-slate-50 dark:bg-neutral-900/70">
                                    <tr>
                                        <th class="px-3.5 py-2.5 text-left font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Kolom / Field</th>
                                        <th class="px-3.5 py-2.5 text-left font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">Sebelum</th>
                                        <th class="px-3.5 py-2.5 text-left font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Sesudah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                                    <template x-for="row in selected.rows" :key="row.field">
                                        <tr>
                                            <td class="px-3.5 py-2.5 font-mono font-semibold text-slate-700 dark:text-neutral-200 whitespace-nowrap" x-text="row.field"></td>
                                            <td class="px-3.5 py-2.5 text-slate-600 dark:text-neutral-300 break-all">
                                                <template x-if="row.before === '[TERENKRIPSI]'">
                                                    <span class="px-2 py-0.5 rounded bg-slate-200 dark:bg-neutral-700 text-[10px] font-mono font-semibold">[TERENKRIPSI]</span>
                                                </template>
                                                <template x-if="row.before !== '[TERENKRIPSI]'">
                                                    <span x-text="row.before ?? '—'"></span>
                                                </template>
                                            </td>
                                            <td class="px-3.5 py-2.5 text-slate-800 dark:text-neutral-100 font-medium break-all">
                                                <template x-if="row.after === '[TERENKRIPSI]'">
                                                    <span class="px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300 text-[10px] font-mono font-semibold">[TERENKRIPSI]</span>
                                                </template>
                                                <template x-if="row.after !== '[TERENKRIPSI]'">
                                                    <span x-text="row.after ?? '—'"></span>
                                                </template>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </div>

                <div class="px-5 py-3 border-t border-slate-100 dark:border-neutral-700 flex justify-end bg-slate-50/70 dark:bg-neutral-900/40 shrink-0">
                    <button type="button" @click="selected = null"
                        class="px-4 py-2 rounded-xl bg-slate-800 dark:bg-neutral-700 text-white text-xs font-semibold hover:bg-slate-900 dark:hover:bg-neutral-600 transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function auditLogModal() {
            const payloads = {{ \Illuminate\Support\Js::from($detailPayloads) }};
            return {
                selected: null,
                openDetail(id) {
                    this.selected = payloads[id] ?? null;
                },
            };
        }
    </script>
</x-app-layout>
