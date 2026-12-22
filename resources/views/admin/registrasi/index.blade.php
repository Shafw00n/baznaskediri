<x-app-layout>
    <x-slot name="title">
        {{ __('Verifikasi Registrasi') }}
    </x-slot>

    @php
        $user = Auth::user();
        $canVerify = $user?->hasPermission(\App\Enums\PermissionEnum::VERIFY_REGISTRASI) ?? false;
        $canViewMuzakis = $user?->hasPermission(\App\Enums\PermissionEnum::VIEW_MUZAKIS) ?? false;
        $canViewMustahiks = $user?->hasPermission(\App\Enums\PermissionEnum::VIEW_MUSTAHIKS) ?? false;

        $activeStatus = (string) request('status', '');
        $activeTipe = (string) request('tipe', '');
        $activeKategori = (string) request('kategori', '');

        $badges = [
            \App\Enums\StatusRegistrasiEnum::PENDING_VERIFIKASI->value => [
                'Menunggu Verifikasi',
                'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300',
            ],
            \App\Enums\StatusRegistrasiEnum::APPROVED->value => [
                'Disetujui',
                'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300',
            ],
            \App\Enums\StatusRegistrasiEnum::REJECTED->value => [
                'Ditolak',
                'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300',
            ],
        ];

        $statusPills = [
            ['value' => '', 'label' => 'Semua', 'count' => $statusCounts['all']],
            [
                'value' => \App\Enums\StatusRegistrasiEnum::PENDING_VERIFIKASI->value,
                'label' => 'Menunggu Verifikasi',
                'count' => $statusCounts[\App\Enums\StatusRegistrasiEnum::PENDING_VERIFIKASI->value],
            ],
            [
                'value' => \App\Enums\StatusRegistrasiEnum::APPROVED->value,
                'label' => 'Disetujui',
                'count' => $statusCounts[\App\Enums\StatusRegistrasiEnum::APPROVED->value],
            ],
            [
                'value' => \App\Enums\StatusRegistrasiEnum::REJECTED->value,
                'label' => 'Ditolak',
                'count' => $statusCounts[\App\Enums\StatusRegistrasiEnum::REJECTED->value],
            ],
        ];
    @endphp

    <div class="space-y-4 p-4 sm:p-6">
        <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-sm overflow-hidden">
            {{-- Header --}}
            <div class="border-b border-slate-100 dark:border-neutral-800 p-5 sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-neutral-100">Verifikasi Registrasi</h1>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-neutral-400">
                            Tinjau berkas KTP/KK/SKTM dan aktifkan pendaftaran akun &amp; data Muzaki, UPZ Lembaga, maupun Mustahik baru.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if ($pendingCount > 0)
                            <span class="inline-flex items-center rounded-lg bg-amber-100 dark:bg-amber-950/60 px-3 py-1.5 text-xs font-semibold text-amber-800 dark:text-amber-300">
                                {{ $pendingCount }} menunggu verifikasi
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-lg bg-emerald-50 dark:bg-emerald-950/50 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                Semua antrean terverifikasi
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Status Quick Pills --}}
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($statusPills as $pill)
                        @php $isActive = $activeStatus === $pill['value']; @endphp
                        <a href="{{ route('verifikasi.registrasi.index', array_merge(request()->except('page'), ['status' => $pill['value'] !== '' ? $pill['value'] : null])) }}"
                            class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $isActive
                                ? 'border-emerald-700 bg-emerald-700 text-white'
                                : 'border-slate-200 dark:border-neutral-700 bg-slate-50 dark:bg-neutral-800 text-slate-600 dark:text-neutral-300 hover:bg-slate-100' }}">
                            <span>{{ $pill['label'] }}</span>
                            <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-white dark:bg-neutral-700 text-slate-700 dark:text-neutral-200' }}">
                                {{ $pill['count'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="p-5 sm:p-6">
                {{-- Filter Bar --}}
                <form method="GET" action="{{ route('verifikasi.registrasi.index') }}" class="mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-center">
                    <input type="text" name="q" placeholder="Cari kode, nama, NIK, atau instansi..." value="{{ request('q') }}"
                        class="lg:col-span-2 rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">

                    <select name="tipe" class="rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                        <option value="">Semua Jenis</option>
                        <option value="muzaki" @selected($activeTipe === 'muzaki')>Muzaki / UPZ (Semua)</option>
                        <option value="muzaki_upz" @selected($activeTipe === 'muzaki_upz')>Muzaki UPZ Berakun</option>
                        <option value="mustahik" @selected($activeTipe === 'mustahik')>Mustahik</option>
                    </select>

                    <select name="kategori" class="rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                        <option value="">Semua Kategori</option>
                        <option value="perorangan" @selected($activeKategori === 'perorangan')>Perorangan</option>
                        <option value="lembaga" @selected($activeKategori === 'lembaga')>Lembaga / Instansi</option>
                    </select>

                    <select name="status" class="rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected($activeStatus === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 px-4 py-2 text-xs font-semibold text-white shadow-sm transition">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            Cari
                        </button>
                        @if (request()->hasAny(['q', 'status', 'tipe', 'kategori']))
                            <a href="{{ route('verifikasi.registrasi.index') }}" class="text-xs font-semibold text-slate-500 hover:text-emerald-700 underline">Reset</a>
                        @endif
                    </div>
                </form>

                {{-- Tabel 6 Kolom Tanpa Terpotong --}}
                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-neutral-700">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs">
                        <thead class="bg-slate-50 dark:bg-neutral-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-neutral-400">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Pendaftar &amp; Kode</th>
                                <th class="px-4 py-3 text-left font-semibold">Jenis &amp; Kategori</th>
                                <th class="px-4 py-3 text-left font-semibold">Kontak &amp; Wilayah</th>
                                <th class="px-4 py-3 text-left font-semibold">Berkas &amp; Tautan</th>
                                <th class="px-4 py-3 text-left font-semibold">Status</th>
                                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800 bg-white dark:bg-neutral-900">
                            @forelse ($registrations as $registration)
                                @php
                                    $data = is_array($registration->data) ? $registration->data : [];
                                    $displayName = $data['nama_daftar'] ?? ($data['nama'] ?? '-');
                                    $instansiName = $data['lembaga_instansi'] ?? ($data['nama_lembaga'] ?? null);
                                    $docs = is_array($data['dokumen'] ?? null) ? $data['dokumen'] : [];

                                    $isMuzakiUpz = $registration->tipe === 'muzaki_upz';
                                    $isMuzaki = $isMuzakiUpz || $registration->tipe === 'muzaki';

                                    $tipeLabel = $isMuzakiUpz ? 'Muzaki / UPZ' : ($registration->tipe === 'muzaki' ? 'Muzaki' : 'Mustahik');
                                    $tipeBadgeClass = $isMuzaki
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800'
                                        : 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800';

                                    [$statusLabel, $statusCls] = $badges[$registration->status->value] ?? ['-', 'bg-slate-100 text-slate-700'];

                                    $kel = $data['kelurahan'] ?? null;
                                    $kec = $data['kecamatan'] ?? null;
                                    $kelText = ($kel && ! ctype_digit((string) $kel)) ? $kel : null;
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-neutral-800/40 transition-colors">
                                    <td class="px-4 py-3.5 align-top">
                                        <div class="font-semibold text-slate-900 dark:text-neutral-100">{{ $displayName }}</div>
                                        @if ($instansiName && $instansiName !== $displayName)
                                            <div class="mt-0.5 text-[11px] font-medium text-emerald-700 dark:text-emerald-400">
                                                {{ $instansiName }}
                                            </div>
                                        @endif
                                        <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-500 dark:text-neutral-400">
                                            <span class="font-mono bg-slate-100 dark:bg-neutral-800 px-1.5 py-0.5 rounded text-slate-700 dark:text-neutral-300">{{ $registration->kode }}</span>
                                            <span>{{ $registration->created_at->format('d/m/Y H:i') }}</span>
                                        </div>
                                    </td>

                                    <td class="px-4 py-3.5 align-top">
                                        <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold {{ $tipeBadgeClass }}">
                                            {{ $tipeLabel }}
                                        </span>
                                        <div class="mt-1 text-[11px] text-slate-500 dark:text-neutral-400">
                                            {{ $registration->kategori === 'lembaga' ? 'Lembaga / Instansi' : 'Perorangan' }}
                                        </div>
                                    </td>

                                    <td class="px-4 py-3.5 align-top text-slate-600 dark:text-neutral-300">
                                        <div class="font-medium">{{ $data['no_hp'] ?? '-' }}</div>
                                        @if (! empty($data['email']))
                                            <div class="text-[11px] text-slate-400 truncate max-w-[180px]">{{ $data['email'] }}</div>
                                        @endif
                                        @if ($kelText || $kec)
                                            <div class="mt-1 text-[11px] text-slate-500 dark:text-neutral-400">
                                                {{ collect([$kelText, $kec])->filter()->implode(', ') }}
                                            </div>
                                        @elseif (! empty($data['alamat_rumah'] ?? ($data['alamat'] ?? null)))
                                            <div class="mt-1 text-[11px] text-slate-400 line-clamp-1 max-w-[190px]">
                                                {{ $data['alamat_rumah'] ?? $data['alamat'] }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 align-top">
                                        @if ($registration->tipe === 'mustahik')
                                            <div class="flex flex-wrap gap-1">
                                                @foreach (['ktp' => 'KTP', 'kk' => 'KK', 'sktm' => 'SKTM'] as $docKey => $docText)
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ ! empty($docs[$docKey]) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800' : 'bg-slate-100 text-slate-400 dark:bg-neutral-800' }}">
                                                        {{ $docText }}{{ ! empty($docs[$docKey]) ? ' ✓' : '' }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @elseif ($isMuzakiUpz)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800">
                                                Aktivasi Akun UPZ
                                            </span>
                                        @else
                                            <span class="text-[11px] text-slate-400">Registrasi Publik</span>
                                        @endif

                                        <div class="mt-1.5 flex flex-wrap gap-1.5 text-[11px]">
                                            @if ($registration->mustahik)
                                                @if ($canViewMustahiks)
                                                    <a href="{{ route('mustahiks.show', $registration->mustahik) }}" class="font-semibold text-teal-700 hover:underline dark:text-teal-400">
                                                        Mustahik {{ $registration->mustahik->nrm ? '(' . $registration->mustahik->nrm . ')' : '' }}
                                                    </a>
                                                @else
                                                    <span class="font-semibold text-teal-700 dark:text-teal-400">Masuk Daftar Mustahik</span>
                                                @endif
                                            @elseif ($registration->muzaki)
                                                @if ($canViewMuzakis)
                                                    <a href="{{ route('muzakis.show', $registration->muzaki) }}" class="font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                                        Muzakki Terdaftar
                                                    </a>
                                                @else
                                                    <span class="font-semibold text-emerald-700 dark:text-emerald-400">Masuk Daftar Muzakki</span>
                                                @endif
                                            @elseif ($registration->user_id)
                                                <span class="text-slate-500">Akun Portal Siap</span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusCls }}">
                                            {{ $statusLabel }}
                                        </span>
                                        @if ($registration->verifier)
                                            <div class="mt-1 text-[10px] text-slate-400">
                                                oleh {{ $registration->verifier->name }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                        @if ($registration->status === \App\Enums\StatusRegistrasiEnum::PENDING_VERIFIKASI && $canVerify)
                                            <a href="{{ route('verifikasi.registrasi.show', $registration) }}"
                                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition">
                                                Verifikasi
                                            </a>
                                        @else
                                            <a href="{{ route('verifikasi.registrasi.show', $registration) }}"
                                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50 transition">
                                                Lihat Detail
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-sm text-slate-500 dark:text-neutral-400">
                                        Tidak ada data pendaftaran yang sesuai dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $registrations->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
