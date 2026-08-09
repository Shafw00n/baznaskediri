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
                    <td class="px-4 py-3 font-medium text-gray-700">Bukti</td>
                    <td class="px-4 py-3">
                        @if ($penyaluran->bukti_file)
                            <a href="{{ asset('storage/' . $penyaluran->bukti_file) }}" target="_blank" class="text-emerald-600 hover:text-emerald-900 underline">Download Bukti</a>
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </td>
                </tr>
            </table>

            <div class="flex items-center gap-4 mt-6">
                <a href="{{ route('penyalurans.index') }}">
                    <x-secondary-button type="button">{{ __('Kembali') }}</x-secondary-button>
                </a>
                <a href="{{ route('penyalurans.edit', $penyaluran) }}">
                    <x-primary-button type="button">{{ __('Edit') }}</x-primary-button>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
