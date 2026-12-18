<x-app-layout>
    <x-slot name="title">
        {{ __('Kontrol WA') }}
    </x-slot>

    <div class="p-4 md:p-6 space-y-5">

        {{-- Info card --}}
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 shadow-sm p-5">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0">
                    <i class="ti ti-brand-whatsapp text-2xl"></i>
                </div>
                <div>
                    <h2 class="font-display font-bold text-slate-900 dark:text-white">Kontrol WA Terima Kasih</h2>
                    <p class="text-xs text-slate-500 dark:text-neutral-400 mt-1">
                        Daftar donasi <strong>terverifikasi (approved)</strong> yang memiliki nomor HP.
                        Kirim satuan per baris, atau centang banyak lalu <strong>Kirim WA Terpilih</strong> —
                        transaksi dari donatur yang sama otomatis digabung jadi <strong>satu pesan</strong>.
                        Total: <strong>{{ $donasis->total() }}</strong> transaksi.
                    </p>
                    <p class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-2">
                        <i class="ti ti-circle-check"></i> Pesan <strong>dikirim langsung</strong> via gateway WhatsApp aktif ({{ strtoupper((string) config('services.whatsapp.driver', 'fonnte')) }}). Pastikan device terhubung dan kuota aktif — cek log bila WA tidak masuk.
                    </p>
                </div>
            </div>
        </div>

        {{-- Filter & preview --}}
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 shadow-sm p-4">
            <form method="GET" action="{{ route('admin.wa-kontrol') }}" class="grid gap-3 md:grid-cols-5">
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Cari</label>
                    <input type="text" name="q" value="{{ $q }}"
                        placeholder="Nama / NPWZ / NIK / No. HP / Order ID"
                        class="w-full rounded-lg border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Jenis Dana</label>
                    <select name="jenis_dana" class="w-full rounded-lg border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua</option>
                        @foreach ($jenisOptions as $option)
                            <option value="{{ $option['value'] }}" @selected($selectedJenis === $option['value'])>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Metode</label>
                    <select name="metode" class="w-full rounded-lg border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua</option>
                        @foreach ($metodeOptions as $option)
                            <option value="{{ $option['value'] }}" @selected($selectedMetode === $option['value'])>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Status WA</label>
                    <select name="wa_status" class="w-full rounded-lg border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="semua" @selected($selectedWa === 'semua')>Semua</option>
                        <option value="belum" @selected($selectedWa === 'belum')>Belum dikirim</option>
                        <option value="terkirim" @selected($selectedWa === 'terkirim')>Terkirim</option>
                        <option value="gagal" @selected($selectedWa === 'gagal')>Gagal</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Rentang Tanggal</label>
                    <div class="flex gap-1.5">
                        <input type="date" name="dari" value="{{ $dari }}"
                            class="w-full rounded-lg border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <input type="date" name="sampai" value="{{ $sampai }}"
                            class="w-full rounded-lg border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                    </div>
                </div>
                <div class="md:col-span-5 flex items-center gap-3">
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-slate-700 rounded-lg hover:bg-slate-800 transition-colors">
                        <i class="ti ti-filter"></i> Terapkan Filter
                    </button>
                    @if ($q !== '' || $dari !== '' || $sampai !== '' || $selectedJenis !== '' || $selectedMetode !== '' || $selectedWa !== 'semua')
                        <a href="{{ route('admin.wa-kontrol') }}" class="text-xs text-slate-500 hover:text-emerald-600 underline">Reset</a>
                    @endif
                    <p class="text-[11px] text-slate-500 dark:text-neutral-400">
                        Preview hasil filter:
                        <strong class="text-emerald-700 dark:text-emerald-400">{{ $preview['transaksi'] }}</strong> transaksi,
                        <strong class="text-emerald-700 dark:text-emerald-400">{{ $preview['donatur'] }}</strong> donatur,
                        total <strong class="text-emerald-700 dark:text-emerald-400">Rp {{ number_format($preview['total'], 0, ',', '.') }}</strong>.
                        Pesan dikirim per donatur, bukan per transaksi.
                    </p>
                </div>
            </form>
        </div>

        {{-- Bulk action bar --}}
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 shadow-sm p-4 flex flex-wrap items-center justify-between gap-3">
            <label class="flex items-center gap-2 text-xs font-medium text-slate-600 dark:text-neutral-300 cursor-pointer select-none">
                <input type="checkbox" id="wa-select-all"
                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                Pilih semua di halaman ini
            </label>
            <form id="wa-bulk-form" method="POST"
                action="{{ route('admin.wa-kontrol.kirim', '__IDS__') }}">
                @csrf
                <button type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-emerald-700 rounded-lg hover:bg-emerald-800 active:bg-emerald-900 transition-colors">
                    <i class="ti ti-send"></i> Kirim WA Terpilih
                </button>
            </form>
        </div>

        {{-- Table --}}
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-800">
                    <thead class="bg-slate-50 dark:bg-neutral-800/60">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Pilih</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">No</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Muzaki</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Jenis Dana</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Nominal</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Metode</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Tanggal</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Status WA</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                        @forelse ($donasis as $donasi)
                            <tr class="hover:bg-slate-50 dark:hover:bg-neutral-800/60 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <input type="checkbox"
                                        class="wa-pick rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                        value="{{ $donasi->id }}"
                                        aria-label="Pilih transaksi {{ $donasi->id }}">
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-sm text-slate-400">
                                    {{ $donasis->firstItem() + $loop->index }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-semibold text-slate-800 dark:text-neutral-100">{{ $donasi->muzaki->nama }}</div>
                                    <div class="text-[11px] text-slate-400 dark:text-neutral-500">
                                        NPWZ: {{ $donasi->muzaki->npwz ?? '-' }}
                                        &middot; {{ $donasi->muzaki->jenis?->label() ?? '-' }}
                                        &middot; <i class="ti ti-phone text-xs"></i> {{ $donasi->muzaki->no_hp }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-sm text-slate-600 dark:text-neutral-300">
                                    {{ $donasi->jenis_dana?->label() ?? '-' }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-sm font-bold text-emerald-700 dark:text-emerald-400">
                                    Rp {{ number_format((float) $donasi->jumlah, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-sm text-slate-600 dark:text-neutral-300">
                                    {{ $donasi->metode?->label() ?? '-' }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-neutral-400">
                                    {{ $donasi->tanggal?->locale('id')->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center">
                                    @if ($donasi->wa_status === 'terkirim')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 dark:bg-emerald-950/40 px-2 py-1 text-[10px] font-semibold text-emerald-700 dark:text-emerald-400" title="{{ optional($donasi->wa_sent_at)->format('d/m/Y H:i') }}">
                                            <i class="ti ti-circle-check"></i> Terkirim
                                        </span>
                                    @elseif ($donasi->wa_status === 'gagal')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-red-50 dark:bg-red-950/40 px-2 py-1 text-[10px] font-semibold text-red-700 dark:text-red-400" title="{{ $donasi->wa_error }}">
                                            <i class="ti ti-circle-x"></i> Gagal
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 dark:bg-neutral-800 px-2 py-1 text-[10px] font-semibold text-slate-500 dark:text-neutral-400">
                                            Belum
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right">
                                    <form method="POST" action="{{ route('admin.wa-kontrol.kirim', $donasi->id) }}"
                                        onsubmit="return confirm('Kirim WA ucapan terima kasih untuk transaksi ini sekarang?');">
                                        @csrf
                                        <button type="submit"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 active:bg-emerald-800 transition-colors">
                                            <i class="ti ti-brand-whatsapp"></i> Kirim WA
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-12 text-center text-sm text-slate-400">
                                    Belum ada donasi terverifikasi yang memiliki nomor HP.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($donasis->hasPages())
                <div class="px-5 py-4 border-t border-slate-100 dark:border-neutral-800">
                    {{ $donasis->links() }}
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
    <script>
        // Bulk: kumpulkan ID terpilih, masukkan ke URL, lalu submit form biasa (CSRF tetap jalan).
        var picks = Array.prototype.slice.call(document.querySelectorAll('.wa-pick'));
        var selectAll = document.getElementById('wa-select-all');
        var bulkForm = document.getElementById('wa-bulk-form');
        var bulkAction = bulkForm.getAttribute('action');

        selectAll.addEventListener('change', function () {
            picks.forEach(function (cb) { cb.checked = selectAll.checked; });
        });

        picks.forEach(function (cb) {
            cb.addEventListener('change', function () {
                selectAll.checked = picks.length > 0 && picks.every(function (item) { return item.checked; });
            });
        });

        bulkForm.addEventListener('submit', function (event) {
            var ids = picks.filter(function (cb) { return cb.checked; })
                .map(function (cb) { return cb.value; });

            if (ids.length === 0) {
                event.preventDefault();
                alert('Pilih minimal satu transaksi.');
                return;
            }
            if (!confirm('Kirim WA terima kasih sekarang untuk ' + ids.length + ' transaksi terpilih?')) {
                event.preventDefault();
                return;
            }

            bulkForm.setAttribute('action', bulkAction.replace('__IDS__', ids.join(',')));
        });
    </script>
    @endpush
</x-app-layout>
