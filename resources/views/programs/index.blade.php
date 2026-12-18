<x-app-layout>
    <x-slot name="title">
        {{ __('Program Bantuan & Unggulan') }}
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @can('create', \App\Models\Program::class)
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-emerald-900 mb-1">Tambah Program</h2>
                <p class="text-xs text-gray-500 mb-4">Tambahkan detail informasi serta foto/video untuk ditampilkan pada halaman Program Unggulan.</p>

                <form method="POST" action="{{ route('programs.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nama Program <span class="text-red-500">*</span></label>
                        <input type="text" name="nama" value="{{ old('nama') }}" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-200 text-sm">
                        @error('nama')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Ringkasan Singkat (di Kartu Beranda)</label>
                        <textarea name="deskripsi" rows="2" placeholder="Ringkasan singkat 1-2 kalimat..."
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Informasi Lebih Lanjut (Halaman Detail)</label>
                        <textarea name="informasi_lengkap" rows="3" placeholder="Tujuan program, sasaran penerima manfaat, syarat pengajuan, mekanisme penyaluran..."
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">{{ old('informasi_lengkap') }}</textarea>
                        @error('informasi_lengkap')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Ketentuan (1 baris per poin)</label>
                            <textarea name="ketentuan" rows="2" placeholder="1. Warga Kota Kediri&#10;2. Tergolong asnaf miskin"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-xs">{{ old('ketentuan') }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Persyaratan (1 baris per poin)</label>
                            <textarea name="persyaratan" rows="3" placeholder="1. Surat Permohonan&#10;2. KTP & KK&#10;3. SKTM Kelurahan"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-xs">{{ old('persyaratan') }}</textarea>
                        </div>
                    </div>

                    <div class="p-3 rounded-lg bg-emerald-50/70 border border-emerald-200 space-y-2">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-800 cursor-pointer">
                            <input type="checkbox" name="is_recurring" value="1" @checked(old('is_recurring'))
                                class="rounded border-gray-300 text-emerald-600">
                            Program Berkelanjutan Bulanan (Fakir — bebas batas 1x/tahun)
                        </label>
                        <div>
                            <label class="block text-[11px] font-medium text-gray-700">Nominal Referensi (opsional)</label>
                            <input type="number" name="nominal_referensi" min="0" step="1000" value="{{ old('nominal_referensi') }}" placeholder="Mis. 200000"
                                class="mt-0.5 block w-full rounded-md border-gray-300 shadow-sm text-xs">
                        </div>
                        <div class="pt-1 space-y-1">
                            <span class="block text-[11px] font-semibold text-gray-700">Berkas Tambahan Wajib:</span>
                            @foreach (\App\Models\Program::EXTRA_DOC_OPTIONS as $docKey => $docLabel)
                                <label class="flex items-start gap-2 text-[11px] text-gray-700 cursor-pointer">
                                    <input type="checkbox" name="dokumen_tambahan[]" value="{{ $docKey }}"
                                        @checked(in_array($docKey, old('dokumen_tambahan', []), true))
                                        class="mt-0.5 rounded border-gray-300 text-emerald-600">
                                    <span>{{ $docLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Foto / Poster Program (opsional)</label>
                        <input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp"
                            class="mt-1 block w-full text-xs text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-semibold hover:file:bg-emerald-100">
                        <p class="mt-1 text-[11px] text-gray-400">JPG, PNG, WEBP maks. 4MB.</p>
                        @error('gambar')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Upload Video Program (opsional)</label>
                        <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime"
                            class="mt-1 block w-full text-xs text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:bg-blue-50 file:text-blue-700 file:font-semibold hover:file:bg-blue-100">
                        <p class="mt-1 text-[11px] text-gray-400">MP4 / WEBM maks. 25MB.</p>
                        @error('video')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Atau Link Video YouTube / URL (opsional)</label>
                        <input type="url" name="video_url" value="{{ old('video_url') }}" placeholder="https://www.youtube.com/watch?v=..."
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        @error('video_url')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Status</label>
                        <select name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="aktif" {{ old('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="nonaktif" {{ old('status') == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>

                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-700 text-white rounded-md font-semibold text-xs uppercase hover:bg-emerald-800">
                        <svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                        Simpan
                    </button>
                </form>
            </div>
        @endcan

        <div class="{{ auth()->user()->can('create', \App\Models\Program::class) ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-emerald-900">Daftar Program</h2>
                        @cannot('create', \App\Models\Program::class)
                            <p class="text-xs text-amber-700 mt-0.5">Pengelolaan program dan media (foto/video) dikontrol oleh Superadmin melalui RBAC.</p>
                        @endcannot
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left font-medium text-gray-700">Media</th>
                                <th class="px-4 py-2 text-left font-medium text-gray-700">Nama &amp; Ringkasan</th>
                                <th class="px-4 py-2 text-left font-medium text-gray-700">Status</th>
                                <th class="px-4 py-2 text-right font-medium text-gray-700">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($programs as $program)
                                <tr>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            @if ($program->gambar_url)
                                                <img src="{{ $program->gambar_url }}" alt="{{ $program->nama }}" class="w-12 h-12 rounded-lg object-cover border border-gray-200">
                                            @else
                                                <div class="w-12 h-12 rounded-lg bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 text-xs font-semibold">
                                                    No Img
                                                </div>
                                            @endif
                                            @if ($program->video_path || $program->video_url)
                                                <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-blue-100 text-blue-700">Video</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-900 flex flex-wrap items-center gap-1.5">
                                            <span>{{ $program->nama }}</span>
                                            @if ($program->is_recurring)
                                                <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-amber-100 text-amber-800">Berkelanjutan</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-gray-500">{{ Str::limit($program->deskripsi, 60) }}</div>
                                        @if ($program->slug && $program->status->value === 'aktif')
                                            <a href="{{ route('landing.program.show', $program->slug) }}" target="_blank" class="text-[11px] text-emerald-700 hover:underline">
                                                Lihat Halaman Publik &rarr;
                                            </a>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 text-xs rounded-full {{ $program->status->value === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $program->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                        @can('update', $program)
                                            <form method="POST" action="{{ route('programs.update', $program) }}" class="inline">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="quick_status_only" value="1">
                                                <select name="status" onchange="this.form.submit()" class="text-xs border-gray-300 rounded-md">
                                                    <option value="aktif" {{ $program->status->value === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                                    <option value="nonaktif" {{ $program->status->value === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                                                </select>
                                            </form>
                                            <a href="{{ route('programs.edit', $program) }}"
                                               class="inline-flex items-center px-3 py-1.5 bg-amber-500 text-white rounded-md text-xs font-semibold hover:bg-amber-600">
                                                Edit / Media
                                            </a>
                                        @endcan

                                        @can('delete', $program)
                                            <form method="POST" action="{{ route('programs.destroy', $program) }}" class="inline" onsubmit="confirmDelete(this, 'Hapus program &quot;{{ $program->nama }}&quot;?'); return false;">
                                                @csrf
                                                @method('DELETE')
                                                <button class="inline-flex items-center px-3 py-1.5 bg-red-600 text-white rounded-md text-xs font-semibold hover:bg-red-700">Hapus</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Belum ada program.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $programs->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
