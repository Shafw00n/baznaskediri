<x-app-layout>
    <x-slot name="title">
        {{ __('Detail Penyaluran') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <table class="w-full text-sm">
                <tr class="border-b border-gray-100">
                    <td class="px-4 py-3 font-medium text-gray-700 w-48">Mustahik</td>
                    <td class="px-4 py-3">{{ $penyaluran->mustahik->nama }}</td>
                </tr>
                <tr class="border-b border-gray-100">
                    <td class="px-4 py-3 font-medium text-gray-700">Jumlah</td>
                    <td class="px-4 py-3">Rp {{ number_format($penyaluran->jumlah, 0, ',', '.') }}</td>
                </tr>
                <tr class="border-b border-gray-100">
                    <td class="px-4 py-3 font-medium text-gray-700">Jenis Bantuan</td>
                    <td class="px-4 py-3">{{ $penyaluran->jenis_bantuan }}</td>
                </tr>
                <tr class="border-b border-gray-100">
                    <td class="px-4 py-3 font-medium text-gray-700">Tanggal</td>
                    <td class="px-4 py-3">{{ $penyaluran->tanggal->format('d/m/Y') }}</td>
                </tr>
                <tr class="border-b border-gray-100">
                    <td class="px-4 py-3 font-medium text-gray-700">Status</td>
                    <td class="px-4 py-3">
                        @if ($penyaluran->status === \App\Enums\DonationStatusEnum::PENDING)
                            <span class="px-2 py-1 text-xs font-semibold rounded bg-yellow-100 text-yellow-800">{{ $penyaluran->status->label() }}</span>
                        @elseif ($penyaluran->status === \App\Enums\DonationStatusEnum::APPROVED)
                            <span class="px-2 py-1 text-xs font-semibold rounded bg-emerald-100 text-emerald-800">{{ $penyaluran->status->label() }}</span>
                        @else
                            <span class="px-2 py-1 text-xs font-semibold rounded bg-red-100 text-red-800">{{ $penyaluran->status->label() }}</span>
                        @endif
                    </td>
                </tr>
                @if ($penyaluran->status !== \App\Enums\DonationStatusEnum::PENDING && $penyaluran->verified_by)
                    <tr class="border-b border-gray-100">
                        <td class="px-4 py-3 font-medium text-gray-700">Diverifikasi Oleh</td>
                        <td class="px-4 py-3">{{ $penyaluran->verifier?->name ?? 'Admin' }}</td>
                    </tr>
                    <tr class="border-b border-gray-100">
                        <td class="px-4 py-3 font-medium text-gray-700">Diverifikasi Pada</td>
                        <td class="px-4 py-3">{{ \Carbon\Carbon::parse($penyaluran->verified_at)->format('d/m/Y H:i') }}</td>
                    </tr>
                    @if ($penyaluran->status === \App\Enums\DonationStatusEnum::REJECTED && $penyaluran->rejection_reason)
                        <tr class="border-b border-gray-100">
                            <td class="px-4 py-3 font-medium text-gray-700">Alasan Penolakan</td>
                            <td class="px-4 py-3">{{ $penyaluran->rejection_reason }}</td>
                        </tr>
                    @endif
                @endif
                <tr class="border-b border-gray-100">
                    <td class="px-4 py-3 font-medium text-gray-700">Bukti</td>
                    <td class="px-4 py-3">
                        @if ($penyaluran->bukti_file)
                            <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $penyaluran->bukti_file]) }}" target="_blank" class="text-emerald-600 hover:text-emerald-900 underline">Download Bukti</a>
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </td>
                </tr>
            </table>

            <div class="flex items-center gap-4 mt-6 flex-wrap">
                <a href="{{ route('penyalurans.index') }}">
                    <x-secondary-button type="button">{{ __('Kembali') }}</x-secondary-button>
                </a>
                <a href="{{ route('penyalurans.edit', $penyaluran) }}">
                    <x-primary-button type="button">{{ __('Edit') }}</x-primary-button>
                </a>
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
