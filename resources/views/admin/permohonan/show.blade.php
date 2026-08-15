<x-app-layout>
    <x-slot name="title">
        {{ __('Detail Permohonan') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6">
            @php
                    $badges = [
                        \App\Enums\StatusPermohonanEnum::PENDING_VERIFIKASI->value => ['Menunggu Verifikasi', 'bg-yellow-100 text-yellow-800'],
                        \App\Enums\StatusPermohonanEnum::VERIFIED->value => ['Terverifikasi', 'bg-blue-100 text-blue-800'],
                        \App\Enums\StatusPermohonanEnum::APPROVED->value => ['Disetujui', 'bg-emerald-100 text-emerald-800'],
                        \App\Enums\StatusPermohonanEnum::PROCESSED->value => ['Diproses', 'bg-teal-100 text-teal-800'],
                        \App\Enums\StatusPermohonanEnum::REJECTED->value => ['Ditolak', 'bg-red-100 text-red-800'],
                    ];
                    [$label, $cls] = $badges[$permohonan->status->value];
                @endphp
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 font-mono">{{ $permohonan->reference_number }}</h2>
                        <p class="text-sm text-gray-500">Diajukan {{ \Carbon\Carbon::parse($permohonan->created_at)->format('d/m/Y H:i') }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('permohonans.index') }}">
                            <x-secondary-button type="button">{{ __('Kembali') }}</x-secondary-button>
                        </a>
                        <span class="text-sm font-semibold text-gray-500">Status:</span>
                        <span class="px-2 py-1 text-xs font-semibold rounded {{ $cls }}">{{ $label }}</span>
                    </div>
                </div>

            <table class="min-w-full divide-y divide-gray-200">
                <tbody class="divide-y divide-gray-200">
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900 w-1/4">NIK</td>
                        <td class="px-6 py-4 text-sm font-mono text-gray-700">{{ $permohonan->nik }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Nama</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->nama }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Alamat</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->alamat }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">No. HP</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->no_hp }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Email</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->email ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Program</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->program?->nama ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Keterangan</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->keterangan ?? '-' }}</td>
                    </tr>
                    @if ($permohonan->verified_at && $permohonan->verifier)
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Diverifikasi Oleh</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->verifier->name }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Diverifikasi Pada</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ \Carbon\Carbon::parse($permohonan->verified_at)->format('d/m/Y H:i') }}</td>
                        </tr>
                        @if ($permohonan->status === \App\Enums\StatusPermohonanEnum::REJECTED && $permohonan->rejection_reason)
                            <tr>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">Alasan Penolakan</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->rejection_reason }}</td>
                            </tr>
                        @endif
                    @endif
                </tbody>
            </table>

            <h3 class="mt-8 mb-2 text-sm font-semibold text-gray-900">Dokumen Pendukung</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipe</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ukuran</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($permohonan->files()->get() as $file)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $file->file_type->label() }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ number_format($file->file_size / 1024, 1) }} KB</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $file->file_path]) }}"
                                        target="_blank" class="text-emerald-600 hover:text-emerald-900 underline">Download</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-center text-gray-500">Tidak ada dokumen.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($permohonan->mustahik)
                <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <div>
                            <p class="text-sm font-semibold text-emerald-800">Terdaftar sebagai Mustahik</p>
                            <p class="mt-1 text-sm text-emerald-700">{{ $permohonan->mustahik->nama }} &bull; {{ $permohonan->mustahik->kategori?->label() }} &bull; {{ $permohonan->mustahik->status?->label() }}</p>
                        </div>
                        <a href="{{ route('mustahiks.show', $permohonan->mustahik) }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-900 underline">Lihat data mustahik</a>
                    </div>
                </div>
            @elseif ($permohonan->status === \App\Enums\StatusPermohonanEnum::APPROVED)
                <form method="POST" action="{{ route('permohonans.convert', $permohonan) }}" class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                    @csrf
                    <p class="text-sm font-semibold text-emerald-800">Daftarkan sebagai Mustahik</p>
                    <p class="mt-1 text-sm text-emerald-700">Salin data permohonan ini ke master mustahik (nama, NIK, alamat, kontak tersalin otomatis).</p>
                    <div class="mt-3 flex items-center gap-3 flex-wrap">
                        <select name="kategori" required
                            class="rounded-md border-emerald-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                            @foreach (\App\Enums\KategoriMustahikEnum::options() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-primary-button type="submit">{{ __('Daftarkan sebagai Mustahik') }}</x-primary-button>
                    </div>
                </form>
            @endif

            @auth
                @if (Auth::user()->isAdmin() && in_array($permohonan->status->value, [
                    \App\Enums\StatusPermohonanEnum::PENDING_VERIFIKASI->value,
                    \App\Enums\StatusPermohonanEnum::VERIFIED->value,
                ], true))
                    <div class="flex items-center gap-4 mt-6 flex-wrap">
                        <form method="POST" action="{{ route('permohonans.verify', $permohonan) }}">
                            @csrf
                            <input type="hidden" name="decision" value="{{ \App\Enums\StatusPermohonanEnum::APPROVED->value }}">
                            <x-primary-button type="submit">{{ __('Setujui') }}</x-primary-button>
                        </form>
                        <button type="button" x-data @click="$refs.rejectForm.classList.toggle('hidden')"
                            class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            {{ __('Tolak') }}
                        </button>
                        <form x-ref="rejectForm" method="POST" action="{{ route('permohonans.verify', $permohonan) }}" class="hidden space-y-2">
                            @csrf
                            <input type="hidden" name="decision" value="{{ \App\Enums\StatusPermohonanEnum::REJECTED->value }}">
                            <textarea name="rejection_reason" required rows="2" maxlength="1000" placeholder="Alasan penolakan wajib diisi"
                                class="w-72 text-sm rounded-md border-red-300 border px-3 py-2"></textarea>
                            <button type="submit"
                                class="inline-flex items-center px-3 py-1.5 bg-red-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                {{ __('Konfirmasi Tolak') }}
                            </button>
                        </form>
                    </div>
                @endif
            @endauth
        </div>
    </div>
</x-app-layout>