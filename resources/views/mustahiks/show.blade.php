<x-app-layout>
    <x-slot name="title">
        {{ __('Detail Mustahik') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <table class="min-w-full divide-y divide-gray-200">
                <tbody class="divide-y divide-gray-200">
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700 w-1/4">Nama</td>
                        <td class="px-6 py-4">{{ $mustahik->nama }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Alamat</td>
                        <td class="px-6 py-4">{{ $mustahik->alamat }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Kontak</td>
                        <td class="px-6 py-4">{{ $mustahik->kontak }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Kategori</td>
                        <td class="px-6 py-4">{{ $mustahik->kategori->label() }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Status</td>
                        <td class="px-6 py-4">{{ $mustahik->status->label() }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Desil</td>
                        <td class="px-6 py-4">{{ $mustahik->desil ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Program</td>
                        <td class="px-6 py-4">
                            @forelse ($mustahik->programs as $program)
                                <span class="inline-block bg-emerald-100 text-emerald-800 text-xs font-medium rounded-full px-2.5 py-0.5 mr-1">{{ $program->nama }}</span>
                            @empty
                                <span class="text-gray-400">Belum ada program</span>
                            @endforelse
                        </td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Terakhir Assessment</td>
                        <td class="px-6 py-4">{{ $mustahik->assessed_at?->format('d M Y H:i') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Bukti Assessment</td>
                        <td class="px-6 py-4">
                            @forelse (['sktm' => 'SKTM', 'ktp' => 'KTP', 'kk' => 'KK'] as $jenis => $label)
                                @if (! empty($mustahik->bukti_assessment[$jenis]))
                                    <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $mustahik->bukti_assessment[$jenis]]) }}" target="_blank" class="inline-block text-emerald-600 hover:text-emerald-900 underline text-sm mr-3">{{ $label }}</a>
                                @endif
                            @empty
                                <span class="text-gray-400">Belum ada bukti</span>
                            @endforelse
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="flex items-center gap-2 mt-6">
                <a href="{{ route('mustahiks.index') }}">
                    <x-secondary-button type="button">{{ __('Kembali') }}</x-secondary-button>
                </a>
                <a href="{{ route('mustahiks.edit', $mustahik) }}">
                    <x-primary-button type="button">{{ __('Edit') }}</x-primary-button>
                </a>
                <a href="{{ route('mustahiks.assessment', $mustahik) }}">
                    <x-primary-button type="button">{{ __('Assessment') }}</x-primary-button>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
