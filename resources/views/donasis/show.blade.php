<x-app-layout>
    <x-slot name="title">
        {{ __('Detail Donasi') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6">
            <table class="min-w-full divide-y divide-gray-200">
                <tbody class="divide-y divide-gray-200">
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900 w-1/4">Nama Muzaki</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $donasi->muzaki->nama }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Jumlah</td>
                        <td class="px-6 py-4 text-sm text-gray-500">Rp {{ number_format($donasi->jumlah, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Jenis Dana</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $donasi->jenis_dana->label() }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Tanggal</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ \Carbon\Carbon::parse($donasi->tanggal)->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Status</td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            @if ($donasi->status === \App\Enums\DonationStatusEnum::PENDING)
                                <span class="px-2 py-1 text-xs font-semibold rounded bg-yellow-100 text-yellow-800">{{ $donasi->status->label() }}</span>
                            @elseif ($donasi->status === \App\Enums\DonationStatusEnum::APPROVED)
                                <span class="px-2 py-1 text-xs font-semibold rounded bg-emerald-100 text-emerald-800">{{ $donasi->status->label() }}</span>
                            @else
                                <span class="px-2 py-1 text-xs font-semibold rounded bg-red-100 text-red-800">{{ $donasi->status->label() }}</span>
                            @endif
                        </td>
                    </tr>
                    @if ($donasi->status !== \App\Enums\DonationStatusEnum::PENDING && $donasi->verified_by)
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Diverifikasi Oleh</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $donasi->verifier?->name ?? 'Admin' }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Diverifikasi Pada</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ \Carbon\Carbon::parse($donasi->verified_at)->format('d/m/Y H:i') }}</td>
                        </tr>
                        @if ($donasi->status === \App\Enums\DonationStatusEnum::REJECTED && $donasi->rejection_reason)
                            <tr>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">Alasan Penolakan</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $donasi->rejection_reason }}</td>
                            </tr>
                        @endif
                    @endif
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Metode</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $donasi->metode ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Bukti File</td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            @if ($donasi->bukti_file)
                                <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $donasi->bukti_file]) }}" target="_blank" class="text-emerald-600 hover:text-emerald-900 underline">Download</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="flex items-center gap-4 mt-6">
                <a href="{{ route('donasis.index') }}">
                    <x-secondary-button type="button">{{ __('Kembali') }}</x-secondary-button>
                </a>
                <a href="{{ route('donasis.edit', $donasi) }}">
                    <x-primary-button type="button">{{ __('Edit') }}</x-primary-button>
                </a>
                @can('verify', $donasi)
                    @if ($donasi->status === \App\Enums\DonationStatusEnum::PENDING)
                        <span x-data="{ open: false }" class="inline-flex items-start gap-2">
                            <form method="POST" action="{{ route('donasis.verify', $donasi) }}">
                                @csrf
                                <input type="hidden" name="decision" value="{{ \App\Models\Donasi::STATUS_APPROVED }}">
                                <x-primary-button type="submit">{{ __('Approve') }}</x-primary-button>
                            </form>
                            <button type="button" @click="open = !open"
                                class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                {{ __('Reject') }}
                            </button>
                            <form x-show="open" x-cloak method="POST" action="{{ route('donasis.verify', $donasi) }}" class="space-y-2">
                                @csrf
                                <input type="hidden" name="decision" value="{{ \App\Models\Donasi::STATUS_REJECTED }}">
                                <textarea name="rejection_reason" required rows="2" maxlength="1000" placeholder="Alasan penolakan wajib diisi" class="w-72 text-sm rounded-md border-red-300 border px-3 py-2"></textarea>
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
