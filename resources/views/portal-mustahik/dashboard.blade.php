<x-mustahik-portal-layout title="Dashboard Mustahik">

    {{-- Welcome Hero Card --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-900 via-emerald-800 to-teal-800 text-white p-6 sm:p-8 lg:p-10 shadow-xl mb-8">
        <div class="absolute -right-10 -bottom-10 w-64 h-64 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
        <div class="absolute top-0 right-1/4 w-48 h-48 rounded-full bg-amber-400/10 blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2.5">
                @if ($mustahik)
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/25 border border-emerald-400/30 text-xs font-semibold text-emerald-100">
                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                        Mustahik Terverifikasi BAZNAS Kota Kediri
                    </div>
                @elseif ($registration?->status === \App\Enums\StatusRegistrasiEnum::REJECTED)
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-red-500/25 border border-red-300/40 text-xs font-semibold text-red-100">
                        <i class="ti ti-alert-triangle text-sm"></i>
                        Pendaftaran Ditolak — Periksa Catatan
                    </div>
                @else
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-400/25 border border-amber-300/40 text-xs font-semibold text-amber-100">
                        <span class="inline-block w-2 h-2 rounded-full bg-amber-300 animate-pulse"></span>
                        Pendaftaran Menunggu Verifikasi Admin
                    </div>
                @endif

                <h1 class="font-display font-black text-2xl sm:text-3xl lg:text-4xl">
                    Assalamu'alaikum, {{ $mustahik?->nama ?? $user->name }}!
                </h1>
                <p class="text-xs sm:text-sm text-emerald-100 max-w-2xl leading-relaxed">
                    Selamat datang di <strong>Dashboard Mustahik</strong>. Anda dapat meninjau seluruh permohonan bantuan yang telah diajukan, memantau tahapan verifikasi, dan melihat bantuan yang telah disalurkan.
                </p>

                <div class="flex flex-wrap items-center gap-2.5 pt-1 text-xs text-emerald-100">
                    @if ($mustahik?->nrm)
                        <span class="bg-black/20 px-3 py-1.5 rounded-xl font-mono">
                            <i class="ti ti-id-badge mr-1"></i> NRM: {{ $mustahik->nrm }}
                        </span>
                    @elseif ($registration)
                        <span class="bg-black/20 px-3 py-1.5 rounded-xl font-mono">
                            <i class="ti ti-ticket mr-1"></i> Kode Daftar: {{ $registration->kode }}
                        </span>
                    @endif
                    @if ($mustahik?->kategori)
                        <span class="bg-black/20 px-3 py-1.5 rounded-xl">
                            <i class="ti ti-category mr-1"></i> Kategori: {{ ucfirst($mustahik->kategori->value) }}
                        </span>
                    @endif
                    @if ($mustahik?->kelurahan)
                        <span class="bg-black/20 px-3 py-1.5 rounded-xl">
                            <i class="ti ti-map-pin mr-1"></i> {{ $mustahik->kelurahan }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col sm:flex-row md:flex-col gap-2.5 shrink-0">
                @if ($registration && $registration->status === \App\Enums\StatusRegistrasiEnum::REJECTED)
                    <span class="px-5 py-3 rounded-2xl bg-red-500/25 border border-red-300/40 text-red-100 font-bold text-sm flex items-center justify-center gap-2 cursor-not-allowed">
                        <i class="ti ti-lock text-lg"></i>
                        <span>Pengajuan Dinonaktifkan</span>
                    </span>
                @else
                    <a href="{{ route('portal-mustahik.ajukan') }}"
                       class="px-5 py-3 rounded-2xl bg-amber-400 hover:bg-amber-300 text-slate-900 font-bold text-sm shadow-lg shadow-amber-400/25 transition-all flex items-center justify-center gap-2">
                        <i class="ti ti-file-plus text-lg"></i>
                        <span>Ajukan Bantuan Baru</span>
                    </a>
                @endif
                <a href="{{ route('portal-mustahik.profil') }}"
                   class="px-5 py-3 rounded-2xl bg-white/15 hover:bg-white/25 backdrop-blur border border-white/20 text-white font-semibold text-sm transition-all flex items-center justify-center gap-2">
                    <i class="ti ti-user-shield text-lg"></i>
                    <span>Profil &amp; Data Saya</span>
                </a>
            </div>
        </div>
    </div>

    @if (session('error'))
        <div class="mb-6 p-4 rounded-2xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 text-sm flex items-start gap-3">
            <i class="ti ti-alert-circle text-xl shrink-0 mt-0.5"></i>
            <p class="font-semibold">{{ session('error') }}</p>
        </div>
    @endif

    {{-- Registration Rejection Notice (if any) --}}
    @if ($registration && $registration->status === \App\Enums\StatusRegistrasiEnum::REJECTED)
        <div class="mb-6 p-4 rounded-2xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 text-sm flex items-start gap-3">
            <i class="ti ti-alert-circle text-xl shrink-0 mt-0.5"></i>
            <div>
                <p class="font-bold">Catatan Penolakan Pendaftaran ({{ $registration->kode }}):</p>
                <p class="mt-0.5 text-xs">{{ $registration->alasan_tolak ?: 'Silakan hubungi petugas BAZNAS Kota Kediri untuk informasi lebih lanjut.' }}</p>
            </div>
        </div>
    @endif

    {{-- Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 mb-8">
        <div class="bg-white dark:bg-neutral-800 rounded-3xl p-5 border border-slate-200 dark:border-neutral-700 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Total Pengajuan</span>
                <div class="w-10 h-10 rounded-2xl bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 flex items-center justify-center text-xl">
                    <i class="ti ti-file-description"></i>
                </div>
            </div>
            <div class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                {{ $totalPengajuan }}
            </div>
            <p class="mt-1.5 text-xs text-slate-500 dark:text-neutral-400">Permohonan bantuan tercatat</p>
        </div>

        <div class="bg-white dark:bg-neutral-800 rounded-3xl p-5 border border-slate-200 dark:border-neutral-700 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Sedang Ditinjau</span>
                <div class="w-10 h-10 rounded-2xl bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 flex items-center justify-center text-xl">
                    <i class="ti ti-clock-hour-4"></i>
                </div>
            </div>
            <div class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                {{ $menungguCount }}
            </div>
            <p class="mt-1.5 text-xs text-amber-600 dark:text-amber-400 font-semibold">Menunggu / tahap verifikasi</p>
        </div>

        <div class="bg-white dark:bg-neutral-800 rounded-3xl p-5 border border-slate-200 dark:border-neutral-700 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Disetujui / Diproses</span>
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-xl">
                    <i class="ti ti-circle-check"></i>
                </div>
            </div>
            <div class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                {{ $disetujuiCount }}
            </div>
            <p class="mt-1.5 text-xs text-emerald-600 dark:text-emerald-400 font-semibold">
                Disetujui: Rp {{ number_format($totalNominalDisetujui, 0, ',', '.') }}
            </p>
        </div>

        <div class="bg-white dark:bg-neutral-800 rounded-3xl p-5 border border-slate-200 dark:border-neutral-700 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Bantuan Disalurkan</span>
                <div class="w-10 h-10 rounded-2xl bg-teal-100 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 flex items-center justify-center text-xl">
                    <i class="ti ti-heart-handshake"></i>
                </div>
            </div>
            <div class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                Rp {{ number_format($totalBantuanDiterima, 0, ',', '.') }}
            </div>
            <p class="mt-1.5 text-xs text-slate-500 dark:text-neutral-400">
                {{ $penyalurans->count() }} riwayat penyaluran
            </p>
        </div>
    </div>

    {{-- Daftar Pengajuan Bantuan --}}
    <div id="daftar-pengajuan-section" class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm overflow-hidden mb-8 transition-opacity duration-150">
        <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-neutral-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white flex items-center gap-2">
                    <i class="ti ti-list-check text-xl text-emerald-600 dark:text-emerald-400"></i>
                    Daftar Pengajuan Bantuan Saya
                </h2>
                <p class="text-xs text-slate-500 dark:text-neutral-400 mt-0.5">
                    Klik <strong>Lihat Detail</strong> untuk melihat tahapan verifikasi, nominal disetujui, catatan petugas, dan berkas pendukung.
                </p>
            </div>

            {{-- Status filter pills --}}
            <div class="flex flex-wrap gap-1.5">
                @php
                    $statusTabs = [
                        '' => 'Semua',
                        'pending_verifikasi' => 'Menunggu',
                        'verified' => 'Terverifikasi',
                        'approved' => 'Disetujui',
                        'processed' => 'Diproses',
                        'rejected' => 'Ditolak',
                    ];
                @endphp
                @foreach ($statusTabs as $val => $label)
                    <a href="{{ route('portal-mustahik.dashboard', $val !== '' ? ['status' => $val] : []) }}"
                       data-permohonan-filter
                       class="px-3 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $selectedStatus === $val ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-neutral-700 text-slate-600 dark:text-neutral-300 hover:bg-slate-200 dark:hover:bg-neutral-600' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($permohonans->isEmpty())
            <div class="p-10 sm:p-14 text-center">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-neutral-700 text-slate-400 mx-auto flex items-center justify-center text-3xl mb-4">
                    <i class="ti ti-file-off"></i>
                </div>
                <h3 class="font-display font-bold text-base text-slate-800 dark:text-white">
                    Belum Ada Pengajuan Bantuan
                </h3>
                <p class="text-xs text-slate-500 dark:text-neutral-400 max-w-md mx-auto mt-1.5 mb-5">
                    @if ($registration && $registration->status === \App\Enums\StatusRegistrasiEnum::REJECTED)
                        Pengajuan bantuan dinonaktifkan karena pendaftaran akun berstatus Ditolak. Hubungi petugas BAZNAS Kota Kediri untuk informasi lebih lanjut.
                    @else
                        Anda belum memiliki pengajuan bantuan pada filter ini. Klik tombol di bawah untuk mengajukan permohonan bantuan ke BAZNAS Kota Kediri.
                    @endif
                </p>
                @if (! ($registration && $registration->status === \App\Enums\StatusRegistrasiEnum::REJECTED))
                    <a href="{{ route('portal-mustahik.ajukan') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-all">
                        <i class="ti ti-file-plus text-base"></i>
                        Ajukan Bantuan Sekarang
                    </a>
                @endif
            </div>
        @else
            <div class="divide-y divide-slate-100 dark:divide-neutral-700">
                @foreach ($permohonans as $item)
                    @php
                        $st = $item->status->value;
                        $badgeClass = match ($st) {
                            'approved', 'processed' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                            'verified' => 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300',
                            'rejected' => 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300',
                            default => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                        };
                        $progress = match ($st) {
                            'pending_verifikasi' => 25,
                            'verified' => 55,
                            'approved' => 80,
                            'processed' => 100,
                            'rejected' => 100,
                            default => 25,
                        };
                        $barColor = $st === 'rejected' ? 'bg-red-500' : 'bg-emerald-500';
                    @endphp
                    <div class="p-5 sm:p-6 hover:bg-slate-50/70 dark:hover:bg-neutral-700/30 transition-colors">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="space-y-1.5 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                        {{ $item->reference_number }}
                                    </span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $item->status->label() }}
                                    </span>
                                    <span class="text-xs text-slate-400">
                                        &middot; {{ $item->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}
                                    </span>
                                </div>

                                <h3 class="font-display font-bold text-base text-slate-900 dark:text-white">
                                    {{ $item->program?->nama ?? 'Program Bantuan BAZNAS' }}
                                </h3>

                                @if ($item->keterangan)
                                    <p class="text-xs text-slate-500 dark:text-neutral-400 line-clamp-2">
                                        {{ $item->keterangan }}
                                    </p>
                                @endif

                                @if ($st === 'rejected' && $item->rejection_reason)
                                    <p class="text-xs text-red-600 dark:text-red-400 font-medium">
                                        <i class="ti ti-info-circle mr-1"></i> Alasan: {{ $item->rejection_reason }}
                                    </p>
                                @endif

                                {{-- Progress Bar --}}
                                <div class="pt-2 max-w-md">
                                    <div class="h-1.5 w-full rounded-full bg-slate-200 dark:bg-neutral-700 overflow-hidden">
                                        <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $progress }}%"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap sm:flex-nowrap items-center justify-between lg:justify-end gap-4 shrink-0">
                                <div class="text-left lg:text-right">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Nominal Diajukan</span>
                                    <span class="font-display font-bold text-sm text-slate-800 dark:text-neutral-100">
                                        Rp {{ number_format((float) $item->nominal_pengajuan, 0, ',', '.') }}
                                    </span>
                                    @if ($item->nominal_disetujui && in_array($st, ['approved', 'processed'], true))
                                        <span class="block text-xs font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">
                                            Disetujui: Rp {{ number_format((float) $item->nominal_disetujui, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>

                                <a href="{{ route('portal-mustahik.permohonan.show', $item) }}"
                                   class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-neutral-700 hover:bg-emerald-600 hover:text-white text-slate-700 dark:text-neutral-200 text-xs font-bold transition-all inline-flex items-center gap-1.5">
                                    <span>Lihat Detail</span>
                                    <i class="ti ti-arrow-right text-sm"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($permohonans->hasPages())
                <div data-permohonan-pagination class="px-6 py-4 border-t border-slate-100 dark:border-neutral-700">
                    {{ $permohonans->links() }}
                </div>
            @endif
        @endif
    </div>

    {{-- Riwayat Penyaluran Bantuan --}}
    <div class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm overflow-hidden">
        <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-neutral-700">
            <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white flex items-center gap-2">
                <i class="ti ti-cash-banknote text-xl text-teal-600 dark:text-teal-400"></i>
                Riwayat Bantuan Disalurkan
            </h2>
            <p class="text-xs text-slate-500 dark:text-neutral-400 mt-0.5">
                Daftar realisasi penyaluran bantuan dari BAZNAS Kota Kediri kepada Anda.
            </p>
        </div>

        @if ($penyalurans->isEmpty())
            <div class="p-8 text-center text-xs text-slate-400">
                Belum ada riwayat penyaluran bantuan yang tercatat.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-sm">
                    <thead class="bg-slate-50 dark:bg-neutral-900/50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Tanggal</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Program / Jenis Bantuan</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold text-slate-500 uppercase">Nominal</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold text-slate-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                        @foreach ($penyalurans as $salur)
                            <tr>
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600 dark:text-neutral-300">
                                    {{ $salur->tanggal?->locale('id')->translatedFormat('d M Y') ?? '-' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-800 dark:text-white">
                                        {{ $salur->program?->nama ?? $salur->jenis_bantuan ?? 'Bantuan ZIS' }}
                                    </div>
                                    @if ($salur->keterangan)
                                        <div class="text-xs text-slate-400">{{ $salur->keterangan }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right font-bold text-emerald-700 dark:text-emerald-400">
                                    Rp {{ number_format((float) $salur->jumlah, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $salur->status?->value === 'approved' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' }}">
                                        {{ $salur->status?->value === 'approved' ? 'Tersalurkan' : ucfirst((string) $salur->status?->value) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <script>
        (function () {
            const containerId = 'daftar-pengajuan-section';
            let activeRequest = null;

            async function loadPengajuanSection(url, pushHistory = true) {
                const section = document.getElementById(containerId);
                if (!section) {
                    window.location.href = url;
                    return;
                }

                if (activeRequest) {
                    activeRequest.abort();
                }
                activeRequest = new AbortController();
                section.classList.add('opacity-60', 'pointer-events-none');

                try {
                    const res = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: activeRequest.signal,
                    });
                    if (!res.ok) {
                        window.location.href = url;
                        return;
                    }

                    const html = await res.text();
                    const parsed = new DOMParser().parseFromString(html, 'text/html');
                    const nextSection = parsed.getElementById(containerId);
                    if (!nextSection) {
                        window.location.href = url;
                        return;
                    }

                    section.innerHTML = nextSection.innerHTML;
                    if (pushHistory) {
                        window.history.pushState({ permohonanFilterUrl: url }, '', url);
                    }
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        window.location.href = url;
                    }
                } finally {
                    section.classList.remove('opacity-60', 'pointer-events-none');
                }
            }

            document.addEventListener('click', function (e) {
                const section = document.getElementById(containerId);
                if (!section || !section.contains(e.target)) {
                    return;
                }

                const link = e.target.closest('a[data-permohonan-filter], [data-permohonan-pagination] a');
                if (!link || !link.href) {
                    return;
                }

                e.preventDefault();
                loadPengajuanSection(link.href, true);
            });

            window.addEventListener('popstate', function () {
                if (document.getElementById(containerId)) {
                    loadPengajuanSection(window.location.href, false);
                }
            });
        })();
    </script>

</x-mustahik-portal-layout>
