<x-app-layout>
    <x-slot name="title">
        {{ __('Detail Penyaluran') }}
    </x-slot>

    @php
        $user = Auth::user();
        $canViewMustahiks = $user?->hasPermission(\App\Enums\PermissionEnum::VIEW_MUSTAHIKS) ?? false;
        $noTransaksi = optional($penyaluran->tanggal)->format('d/m/y') . '/kk/1/' . str_pad((string) $penyaluran->id, 7, '0', STR_PAD_LEFT);
    @endphp

    <div class="bg-white dark:bg-neutral-900 rounded-xl shadow-sm border border-gray-200 dark:border-neutral-800 overflow-hidden">
        <div class="p-6 text-gray-900 dark:text-neutral-100">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-4 border-b border-gray-100 dark:border-neutral-800">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-neutral-100">Detail Transaksi Kas Keluar</h2>
                    <p class="text-xs font-mono text-emerald-700 dark:text-emerald-400 mt-0.5">{{ $noTransaksi }}</p>
                </div>
                <div>
                    @if ($penyaluran->status === \App\Enums\DonationStatusEnum::PENDING)
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">{{ $penyaluran->status->label() }}</span>
                    @elseif ($penyaluran->status === \App\Enums\DonationStatusEnum::APPROVED)
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">{{ $penyaluran->status->label() }}</span>
                    @else
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">{{ $penyaluran->status->label() }}</span>
                    @endif
                </div>
            </div>

            <table class="w-full text-sm">
                <tr class="border-b border-gray-100 dark:border-neutral-800">
                    <td class="px-4 py-3 font-medium text-gray-700 dark:text-neutral-300 w-48">Mustahik</td>
                    <td class="px-4 py-3">
                        @if ($penyaluran->mustahik && $canViewMustahiks)
                            <a href="{{ route('mustahiks.show', $penyaluran->mustahik) }}" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">
                                {{ $penyaluran->mustahik->nama }}
                            </a>
                        @else
                            <span class="font-semibold">{{ $penyaluran->mustahik?->nama ?? '-' }}</span>
                        @endif
                        @if ($penyaluran->mustahik?->nrm)
                            <span class="ml-2 text-xs font-mono text-gray-500">NRM {{ $penyaluran->mustahik->nrm }}</span>
                        @endif
                    </td>
                </tr>
                <tr class="border-b border-gray-100 dark:border-neutral-800">
                    <td class="px-4 py-3 font-medium text-gray-700 dark:text-neutral-300">Jumlah</td>
                    <td class="px-4 py-3 font-bold">Rp {{ number_format((float) $penyaluran->jumlah, 0, ',', '.') }}</td>
                </tr>
                <tr class="border-b border-gray-100 dark:border-neutral-800">
                    <td class="px-4 py-3 font-medium text-gray-700 dark:text-neutral-300">Program</td>
                    <td class="px-4 py-3">{{ $penyaluran->program?->nama ?? $penyaluran->kategori_program ?? '-' }}</td>
                </tr>
                <tr class="border-b border-gray-100 dark:border-neutral-800">
                    <td class="px-4 py-3 font-medium text-gray-700 dark:text-neutral-300">Jenis Bantuan</td>
                    <td class="px-4 py-3">{{ $penyaluran->jenis_bantuan ?? '-' }}</td>
                </tr>
                <tr class="border-b border-gray-100 dark:border-neutral-800">
                    <td class="px-4 py-3 font-medium text-gray-700 dark:text-neutral-300">Sumber Dana &amp; Asnaf</td>
                    <td class="px-4 py-3">
                        {{ $sumberLabel }}@if ($penyaluran->asnaf), Asnaf {{ $penyaluran->asnaf->label() }}@endif
                    </td>
                </tr>
                <tr class="border-b border-gray-100 dark:border-neutral-800">
                    <td class="px-4 py-3 font-medium text-gray-700 dark:text-neutral-300">Tanggal</td>
                    <td class="px-4 py-3">{{ optional($penyaluran->tanggal)->format('d/m/Y') }}</td>
                </tr>
                @if ($penyaluran->keterangan)
                    <tr class="border-b border-gray-100 dark:border-neutral-800">
                        <td class="px-4 py-3 font-medium text-gray-700 dark:text-neutral-300">Keterangan</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-neutral-300">{{ $penyaluran->keterangan }}</td>
                    </tr>
                @endif
                @if ($penyaluran->status !== \App\Enums\DonationStatusEnum::PENDING && $penyaluran->verified_by)
                    <tr class="border-b border-gray-100 dark:border-neutral-800">
                        <td class="px-4 py-3 font-medium text-gray-700 dark:text-neutral-300">Diverifikasi Oleh</td>
                        <td class="px-4 py-3">{{ $penyaluran->verifier?->name ?? 'Admin' }}</td>
                    </tr>
                    <tr class="border-b border-gray-100 dark:border-neutral-800">
                        <td class="px-4 py-3 font-medium text-gray-700 dark:text-neutral-300">Diverifikasi Pada</td>
                        <td class="px-4 py-3">{{ \Carbon\Carbon::parse($penyaluran->verified_at)->format('d/m/Y H:i') }}</td>
                    </tr>
                    @if ($penyaluran->status === \App\Enums\DonationStatusEnum::REJECTED && $penyaluran->rejection_reason)
                        <tr class="border-b border-gray-100 dark:border-neutral-800">
                            <td class="px-4 py-3 font-medium text-gray-700 dark:text-neutral-300">Alasan Penolakan</td>
                            <td class="px-4 py-3 text-red-700">{{ $penyaluran->rejection_reason }}</td>
                        </tr>
                    @endif
                @endif
                <tr class="border-b border-gray-100 dark:border-neutral-800">
                    <td class="px-4 py-3 font-medium text-gray-700 dark:text-neutral-300">Bukti</td>
                    <td class="px-4 py-3">
                        @if ($penyaluran->bukti_file)
                            <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $penyaluran->bukti_file]) }}" target="_blank" class="text-emerald-600 hover:text-emerald-900 underline">Download Bukti</a>
                        @else
                            <span class="text-gray-400">Tanpa bukti</span>
                        @endif
                    </td>
                </tr>
            </table>

            <div class="flex items-center gap-4 mt-6 flex-wrap">
                <a href="{{ route('penyalurans.index') }}">
                    <x-secondary-button type="button">{{ __('Kembali') }}</x-secondary-button>
                </a>
                @can('update', $penyaluran)
                    <a href="{{ route('penyalurans.edit', $penyaluran) }}">
                        <x-primary-button type="button">{{ __('Edit') }}</x-primary-button>
                    </a>
                @endcan
                @if ($penyaluran->status === \App\Enums\DonationStatusEnum::APPROVED)
                    <a href="{{ route('transaksi.kas-keluar.spj', $penyaluran) }}" target="_blank">
                        <x-primary-button type="button">{{ __('Cetak SPJ') }}</x-primary-button>
                    </a>
                    <a href="{{ route('transaksi.kas-keluar.kwitansi', $penyaluran) }}" target="_blank">
                        <x-secondary-button type="button">{{ __('Cetak Kwitansi') }}</x-secondary-button>
                    </a>
                @endif
                @can('verify', $penyaluran)
                    @if ($penyaluran->status === \App\Enums\DonationStatusEnum::PENDING)
                        <span x-data="{ open: false }" class="inline-flex items-start gap-2">
                            <form method="POST" action="{{ route('transaksi.kas-keluar.verify', $penyaluran) }}">
                                @csrf
                                <input type="hidden" name="decision" value="{{ \App\Enums\DonationStatusEnum::APPROVED->value }}">
                                <x-primary-button type="submit">{{ __('Setujui') }}</x-primary-button>
                            </form>
                            <button type="button" @click="open = !open"
                                class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                {{ __('Tolak') }}
                            </button>
                            <form x-show="open" x-cloak method="POST" action="{{ route('transaksi.kas-keluar.verify', $penyaluran) }}" class="space-y-2">
                                @csrf
                                <input type="hidden" name="decision" value="{{ \App\Enums\DonationStatusEnum::REJECTED->value }}">
                                <textarea name="rejection_reason" required rows="2" maxlength="500" placeholder="Alasan penolakan wajib diisi" class="w-72 text-sm rounded-md border-red-300 border px-3 py-2"></textarea>
                                <button type="submit"
                                    class="inline-flex items-center px-3 py-1.5 bg-red-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    {{ __('Konfirmasi Tolak') }}
                                </button>
                            </form>
                        </span>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</x-app-layout>
