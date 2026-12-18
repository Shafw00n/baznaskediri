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
                        <td class="px-6 py-4 font-medium text-gray-700">NRM</td>
                        <td class="px-6 py-4 font-mono">{{ $mustahik->nrm ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">NIK</td>
                        <td class="px-6 py-4 font-mono">{{ $mustahik->nik ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Jenis Kelamin</td>
                        <td class="px-6 py-4">{{ $mustahik->jenis_kelamin ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Tempat, Tanggal Lahir</td>
                        <td class="px-6 py-4">{{ $mustahik->tempat_lahir ?? '-' }}, {{ $mustahik->tanggal_lahir?->format('d/m/Y') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Wilayah Domisili</td>
                        <td class="px-6 py-4">
                            <span class="font-semibold text-emerald-800">{{ $mustahik->kelurahan ?? '-' }}</span>,
                            <span>{{ $mustahik->kecamatan ?? '-' }}</span>
                            @if ($mustahik->rt || $mustahik->rw)
                                (RT {{ $mustahik->rt ?? '00' }} / RW {{ $mustahik->rw ?? '00' }})
                            @endif
                            @if ($mustahik->kode_pos)
                                - Kode Pos: {{ $mustahik->kode_pos }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Alamat Lengkap</td>
                        <td class="px-6 py-4">{{ $mustahik->alamat_lengkap ?: ($mustahik->alamat ?? '-') }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Pekerjaan</td>
                        <td class="px-6 py-4">{{ $mustahik->pekerjaan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Penanggung Jawab / Ahli Waris</td>
                        <td class="px-6 py-4">{{ $mustahik->penanggung_jawab ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">No. HP</td>
                        <td class="px-6 py-4">{{ $mustahik->no_hp ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Email</td>
                        <td class="px-6 py-4">{{ $mustahik->email ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Kontak / PIC</td>
                        <td class="px-6 py-4">{{ $mustahik->kontak ?? '-' }}</td>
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
                        <td class="px-6 py-4 font-medium text-gray-700">Keterangan</td>
                        <td class="px-6 py-4">{{ $mustahik->keterangan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Terakhir Assessment</td>
                        <td class="px-6 py-4">{{ $mustahik->assessed_at?->format('d M Y H:i') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Petugas Assessment</td>
                        <td class="px-6 py-4">{{ $mustahik->assessor?->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Dokumen (KTP / KK / SKTM)</td>
                        <td class="px-6 py-4">
                            @php
                                $mDocs = is_array($mustahik->dokumen_persyaratan) ? $mustahik->dokumen_persyaratan : [];
                            @endphp
                            @if ($mDocs !== [])
                                <div class="flex flex-wrap gap-2">
                                    @foreach (['ktp' => 'KTP', 'kk' => 'Kartu Keluarga', 'sktm' => 'SKTM'] as $k => $lbl)
                                        @if (! empty($mDocs[$k]))
                                            <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $mDocs[$k]]) }}"
                                               target="_blank"
                                               class="inline-flex items-center px-3 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold hover:bg-emerald-100">
                                                Unduh {{ $lbl }}
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Catatan Assessment</td>
                        <td class="px-6 py-4">{{ $mustahik->assessment_notes ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-700">Bukti Assessment</td>
                        <td class="px-6 py-4">
                            @php
                                $buktiAssessment = collect($mustahik->bukti_assessment ?? [])
                                    ->only(['sktm', 'ktp', 'kk'])
                                    ->filter();
                            @endphp
                            @forelse ($buktiAssessment as $jenis => $path)
                                <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $path]) }}" target="_blank" class="inline-block text-emerald-600 hover:text-emerald-900 underline text-sm mr-3">{{ ['sktm' => 'SKTM', 'ktp' => 'KTP', 'kk' => 'KK'][$jenis] }}</a>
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
