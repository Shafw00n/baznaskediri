<x-muzaki-upz-layout title="Riwayat Kas Masuk & Pembayaran ZIS">

    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                    Riwayat Kas Masuk & Pembayaran ZIS
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-neutral-400 mt-1">
                    Daftar seluruh transaksi penerimaan Zakat, Infaq, dan Sedekah atas nama {{ $muzaki?->nama ?? $user->name }}.
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('muzaki-upz.bayar') }}"
                   class="px-4 py-2.5 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-md transition-all inline-flex items-center gap-1.5">
                    <i class="ti ti-plus text-sm"></i>
                    <span>Tunaikan ZIS Baru</span>
                </a>
            </div>
        </div>

        {{-- Filter Box --}}
        <div class="bg-white dark:bg-neutral-800 rounded-3xl p-5 border border-slate-200 dark:border-neutral-700 shadow-sm">
            <form method="GET" action="{{ route('muzaki-upz.riwayat') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 items-end">

                {{-- Status --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider mb-1">
                        Status Verifikasi
                    </label>
                    <select name="status" class="w-full px-3 py-2 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 rounded-xl text-xs outline-none focus:border-emerald-600">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}" {{ request('status') === $st->value ? 'selected' : '' }}>
                                {{ $st->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Jenis Dana --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider mb-1">
                        Jenis ZIS
                    </label>
                    <select name="jenis_dana" class="w-full px-3 py-2 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 rounded-xl text-xs outline-none focus:border-emerald-600">
                        <option value="">Semua Jenis Dana</option>
                        @foreach ($jenisDanases as $jd)
                            <option value="{{ $jd->value }}" {{ request('jenis_dana') === $jd->value ? 'selected' : '' }}>
                                {{ $jd->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Dari Tanggal --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider mb-1">
                        Dari Tanggal
                    </label>
                    <input type="date" name="dari_tanggal" value="{{ request('dari_tanggal') }}"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 rounded-xl text-xs outline-none focus:border-emerald-600">
                </div>

                {{-- Sampai Tanggal --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider mb-1">
                        Sampai Tanggal
                    </label>
                    <input type="date" name="sampai_tanggal" value="{{ request('sampai_tanggal') }}"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 rounded-xl text-xs outline-none focus:border-emerald-600">
                </div>

                {{-- Filter Buttons --}}
                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-colors flex items-center justify-center gap-1">
                        <i class="ti ti-filter text-sm"></i> Filter
                    </button>
                    @if (request()->hasAny(['status', 'jenis_dana', 'dari_tanggal', 'sampai_tanggal']))
                        <a href="{{ route('muzaki-upz.riwayat') }}"
                           class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-neutral-700 dark:hover:bg-neutral-600 text-slate-600 dark:text-neutral-200 font-bold text-xs transition-colors"
                           title="Reset Filter">
                            <i class="ti ti-rotate text-sm"></i>
                        </a>
                    @endif
                </div>

            </form>
        </div>

        {{-- Table Container --}}
        <div class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm overflow-hidden">
            @if ($donasis->isEmpty())
                <div class="p-16 text-center">
                    <div class="w-16 h-16 rounded-3xl bg-slate-100 dark:bg-neutral-700 text-slate-400 flex items-center justify-center text-3xl mx-auto mb-3">
                        <i class="ti ti-search"></i>
                    </div>
                    <h3 class="font-bold text-base text-slate-800 dark:text-neutral-200">Tidak Ada Data Ditemukan</h3>
                    <p class="text-xs text-slate-500 dark:text-neutral-400 mt-1 max-w-sm mx-auto">
                        Tidak ada riwayat pembayaran yang cocok dengan kriteria filter Anda. Coba reset filter atau lakukan pencarian lain.
                    </p>
                    <a href="{{ route('muzaki-upz.riwayat') }}"
                       class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-emerald-700 bg-emerald-50 dark:bg-emerald-950/60 dark:text-emerald-300">
                        <i class="ti ti-rotate"></i> Reset Filter
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-neutral-900/60 text-slate-500 dark:text-neutral-400 font-bold uppercase tracking-wider text-[11px] border-b border-slate-100 dark:border-neutral-700">
                                <th class="py-4 px-4 w-12 text-center">#</th>
                                <th class="py-4 px-4">Tanggal & No. Transaksi</th>
                                <th class="py-4 px-4">Jenis Transaksi ZIS</th>
                                <th class="py-4 px-4 text-right">Nominal</th>
                                <th class="py-4 px-4">Metode Bayar</th>
                                <th class="py-4 px-4 text-center">Status Kas Masuk</th>
                                <th class="py-4 px-4">Verifikasi Amil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-700 text-slate-700 dark:text-neutral-200 font-medium">
                            @foreach ($donasis as $index => $donasi)
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-neutral-750 transition-colors">
                                    <td class="py-4 px-4 text-center text-slate-400 font-mono text-[11px]">
                                        {{ $donasis->firstItem() + $index }}
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="font-bold text-slate-900 dark:text-white">
                                            {{ \Carbon\Carbon::parse($donasi->tanggal)->translatedFormat('d F Y') }}
                                        </div>
                                        <span class="text-[10px] text-slate-400 font-mono">
                                            {{ now()->format('d/m/y') }}/km/1/{{ str_pad($donasi->id, 7, '0', STR_PAD_LEFT) }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-4">
                                        <div class="font-bold text-slate-900 dark:text-white">
                                            {{ $donasi->jenis_dana->label() }}
                                        </div>
                                        @if ($donasi->muzaki && (int) $donasi->muzaki_id !== (int) $muzaki?->id)
                                            <div class="mt-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
                                                Atas nama: {{ $donasi->muzaki->nama }}
                                                @if ($donasi->muzaki->npwz)
                                                    <span class="font-mono text-[10px] text-slate-500">({{ $donasi->muzaki->npwz }})</span>
                                                @endif
                                            </div>
                                        @endif
                                        @if ($donasi->batch_id && $muzaki?->isLembaga())
                                            <a href="{{ route('muzaki-upz.massal.show', $donasi->batch_id) }}"
                                               class="inline-block mt-0.5 text-[10px] font-semibold text-sky-600 hover:underline">
                                                Dari Batch #{{ $donasi->batch_id }}
                                            </a>
                                        @endif
                                        @if ($donasi->catatan)
                                            <p class="text-[10px] text-slate-400 italic mt-0.5 max-w-[200px] truncate">
                                                "{{ $donasi->catatan }}"
                                            </p>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 text-right font-display font-black text-sm text-emerald-700 dark:text-emerald-400 whitespace-nowrap">
                                        Rp {{ number_format($donasi->jumlah, 0, ',', '.') }}
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap uppercase font-bold text-[10px] text-slate-600 dark:text-neutral-300">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-neutral-700">
                                            {{ $donasi->metode ?? 'Transfer' }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-4 text-center whitespace-nowrap">
                                        @if ($donasi->status === \App\Enums\DonationStatusEnum::APPROVED)
                                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300">
                                                <i class="ti ti-check text-xs"></i> Masuk Kas BAZNAS
                                            </span>
                                        @elseif ($donasi->status === \App\Enums\DonationStatusEnum::PENDING)
                                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/80 dark:text-amber-300">
                                                <i class="ti ti-clock text-xs"></i> Menunggu Verifikasi
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[10px] font-bold bg-red-100 text-red-800 dark:bg-red-950/80 dark:text-red-300">
                                                <i class="ti ti-x text-xs"></i> Ditolak
                                            </span>
                                            @if ($donasi->rejection_reason)
                                                <p class="text-[10px] text-red-600 mt-0.5 italic max-w-[120px] truncate" title="{{ $donasi->rejection_reason }}">
                                                    {{ $donasi->rejection_reason }}
                                                </p>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap text-[11px]">
                                        @if ($donasi->verified_by)
                                            <span class="text-slate-800 dark:text-neutral-200 font-semibold block">
                                                {{ $donasi->verifier?->name ?? 'Admin BAZNAS' }}
                                            </span>
                                            <span class="text-[10px] text-slate-400 block">
                                                {{ $donasi->verified_at?->translatedFormat('d/m/Y H:i') }}
                                            </span>
                                        @else
                                            <span class="text-slate-400 italic text-[11px]">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Pagination Links --}}
                <div class="px-6 py-4 border-t border-slate-100 dark:border-neutral-700">
                    {{ $donasis->links() }}
                </div>
            @endif
        </div>

    </div>

</x-muzaki-upz-layout>
