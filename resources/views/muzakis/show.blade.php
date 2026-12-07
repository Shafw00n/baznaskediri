<x-app-layout>
    <x-slot name="title">
        {{ __('Detail Muzaki') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6">
            <table class="min-w-full divide-y divide-gray-200">
                <tbody class="divide-y divide-gray-200">
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 w-1/4">Nama</td>
                        <td class="px-6 py-4 text-sm text-gray-900">{{ $muzaki->nama }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">NPWZ</td>
                        <td class="px-6 py-4 text-sm font-mono text-emerald-700 font-bold">{{ $muzaki->npwz ?? '-' }}</td>
                    </tr>
                    @if ($muzaki->lembaga_instansi)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">Lembaga / Instansi UPZ</td>
                        <td class="px-6 py-4 text-sm text-gray-900">{{ $muzaki->lembaga_instansi }}</td>
                    </tr>
                    @endif
                    @if ($muzaki->nip)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">NIP</td>
                        <td class="px-6 py-4 text-sm font-mono text-gray-900">{{ $muzaki->nip }}</td>
                    </tr>
                    @endif
                    @if ($muzaki->nik)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">NIK</td>
                        <td class="px-6 py-4 text-sm font-mono text-gray-900">{{ $muzaki->nik }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">Alamat</td>
                        <td class="px-6 py-4 text-sm text-gray-900">{{ $muzaki->alamat_rumah ?? ($muzaki->alamat ?? '-') }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">No. HP / Kontak</td>
                        <td class="px-6 py-4 text-sm text-gray-900">{{ $muzaki->no_hp ?? ($muzaki->kontak ?? '-') }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">Jenis</td>
                        <td class="px-6 py-4 text-sm text-gray-900">{{ $muzaki->jenis->label() }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="flex gap-2 mt-6">
                <a href="{{ route('muzakis.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Kembali
                </a>
                <a href="{{ route('muzakis.edit', $muzaki) }}"
                    class="inline-flex items-center px-4 py-2 bg-emerald-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-800 focus:bg-emerald-800 active:bg-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Edit
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
