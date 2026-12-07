<x-app-layout>
    <x-slot name="title">
        {{ __('Detail Registrasi') }}
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Data pendaftaran --}}
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center flex-wrap gap-2">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">{{ $registration->data['nama_daftar'] ?? '-' }}</h2>
                    <p class="text-sm text-gray-500 font-mono">{{ $registration->kode }}</p>
                </div>
                <span class="px-3 py-1 text-xs font-semibold rounded
                    {{ $registration->status->value === \App\Enums\StatusRegistrasiEnum::PENDING_VERIFIKASI->value ? 'bg-yellow-100 text-yellow-800' : ($registration->status->value === \App\Enums\StatusRegistrasiEnum::APPROVED->value ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800') }}">
                    {{ $registration->status->label() }}
                </span>
            </div>

            <div class="p-6">
                <dl class="grid sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                    @php
                        $labels = [
                            'nama_daftar' => 'Nama Terdaftar',
                            'nama' => 'Nama',
                            'nama_lembaga' => 'Nama Lembaga',
                            'nik' => 'NIK',
                            'nip' => 'NIP',
                            'npwp' => 'NPWP',
                            'nomor_akta' => 'Nomor Akta',
                            'nama_pimpinan' => 'Pimpinan / Penanggung Jawab',
                            'lembaga_instansi' => 'Lembaga / Instansi (UPZ)',
                            'tempat_lahir' => 'Tempat Lahir',
                            'tanggal_lahir' => 'Tanggal Lahir',
                            'jenis_kelamin' => 'Jenis Kelamin',
                            'alamat' => 'Alamat',
                            'alamat_rumah' => 'Alamat Rumah',
                            'no_hp' => 'No. HP',
                            'email' => 'Email',
                        ];
                    @endphp
                    <div>
                        <dt class="text-gray-400 uppercase tracking-wide text-[11px] font-semibold">Jenis</dt>
                        <dd class="mt-0.5 text-gray-900 font-medium">
                            @if ($registration->tipe === 'muzaki_upz')
                                Muzaki UPZ (Terdaftar)
                            @elseif ($registration->tipe === 'muzaki')
                                Muzaki — {{ ucfirst($registration->kategori) }}
                            @else
                                Mustahik — {{ ucfirst($registration->kategori) }}
                            @endif
                        </dd>
                    </div>
                    @foreach ($registration->data as $key => $value)
                        @if ($key === 'nama_daftar' || $key === 'password_hash' || $value === null || $value === '')
                            @continue
                        @endif
                        <div>
                            <dt class="text-gray-400 uppercase tracking-wide text-[11px] font-semibold">{{ $labels[$key] ?? ucwords(str_replace('_', ' ', $key)) }}</dt>
                            <dd class="mt-0.5 text-gray-900 font-medium">
                                {{ $key === 'jenis_kelamin' ? ($value === 'L' ? 'Laki-laki' : 'Perempuan') : ($key === 'tanggal_lahir' ? \Carbon\Carbon::parse($value)->translatedFormat('d F Y') : $value) }}
                            </dd>
                        </div>
                    @endforeach
                    <div>
                        <dt class="text-gray-400 uppercase tracking-wide text-[11px] font-semibold">Tanggal Daftar</dt>
                        <dd class="mt-0.5 text-gray-900 font-medium">{{ $registration->created_at->translatedFormat('d F Y, H:i') }}</dd>
                    </div>
                    @if ($registration->verified_by)
                        <div>
                            <dt class="text-gray-400 uppercase tracking-wide text-[11px] font-semibold">Diverifikasi oleh</dt>
                            <dd class="mt-0.5 text-gray-900 font-medium">{{ $registration->verifier?->name }} — {{ $registration->verified_at?->translatedFormat('d F Y, H:i') }}</dd>
                        </div>
                    @endif
                    @if ($registration->status->value === \App\Enums\StatusRegistrasiEnum::APPROVED->value && ($registration->muzaki || $registration->mustahik))
                        <div>
                            <dt class="text-gray-400 uppercase tracking-wide text-[11px] font-semibold">Hasil</dt>
                            <dd class="mt-0.5">
                                <a href="{{ $registration->muzaki_id ? route('muzakis.show', $registration->muzaki) : route('mustahiks.show', $registration->mustahik) }}"
                                   class="text-emerald-600 hover:text-emerald-900 font-medium">Terdaftar sebagai {{ $registration->muzaki_id ? 'muzaki' : 'mustahik' }} →</a>
                            </dd>
                        </div>
                    @endif
                    @if ($registration->alasan_tolak)
                        <div class="sm:col-span-2">
                            <dt class="text-gray-400 uppercase tracking-wide text-[11px] font-semibold">Alasan Penolakan</dt>
                            <dd class="mt-0.5 text-red-700 bg-red-50 rounded-lg px-3 py-2">{{ $registration->alasan_tolak }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        {{-- Verifikasi --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden self-start">
            <div class="px-6 py-5 border-b border-gray-100">
                <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wide">Verifikasi</h3>
            </div>
            <div class="p-6">
                @if ($registration->status->value === \App\Enums\StatusRegistrasiEnum::PENDING_VERIFIKASI->value)
                    <form method="POST" action="{{ route('verifikasi.registrasi.verify', $registration) }}"
                          onsubmit="return confirm('Yakin dengan keputusan ini?')">
                        @csrf
                        <div class="space-y-3 mb-4">
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="radio" name="decision" value="approved" checked
                                    class="text-emerald-600 focus:ring-emerald-500">
                                <span class="font-semibold text-emerald-700">Terima & aktifkan</span>
                            </label>
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="radio" name="decision" value="rejected"
                                    class="text-red-600 focus:ring-red-500"
                                    onclick="document.getElementById('alasan-tolak').disabled = false">
                                <span class="font-semibold text-red-700">Tolak</span>
                            </label>
                        </div>
                        <textarea id="alasan-tolak" name="alasan_tolak" rows="3" placeholder="Alasan penolakan (wajib jika ditolak)" disabled
                            class="w-full border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm text-sm mb-4"></textarea>
                        <button type="submit"
                            class="w-full px-4 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold rounded-lg transition-colors">
                            Simpan Keputusan
                        </button>
                    </form>
                @else
                    <p class="text-sm text-gray-500">Pendaftaran ini sudah diproses
                        {{ $registration->verified_at?->translatedFormat('d F Y, H:i') }}.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="mt-6">
        <a href="{{ route('verifikasi.registrasi.index') }}"
           class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="h-4 w-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali ke daftar
        </a>
    </div>
</x-app-layout>