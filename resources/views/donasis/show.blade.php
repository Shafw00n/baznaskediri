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
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $donasi->jenis_dana }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Tanggal</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ \Carbon\Carbon::parse($donasi->tanggal)->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Metode</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $donasi->metode ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Bukti File</td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            @if ($donasi->bukti_file)
                                <a href="{{ asset('storage/' . $donasi->bukti_file) }}" target="_blank" class="text-emerald-600 hover:text-emerald-900 underline">Download</a>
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
            </div>
        </div>
    </div>
</x-app-layout>
