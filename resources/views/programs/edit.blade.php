<x-app-layout>
    <x-slot name="title">
        {{ __('Edit Program & Media') }}
    </x-slot>

    <div class="max-w-4xl mx-auto bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-6">
                <div>
                    <h1 class="text-xl font-bold text-gray-900 font-display">Edit Program: {{ $program->nama }}</h1>
                    <p class="text-xs text-gray-500 mt-1">Kelola informasi lengkap, foto/poster, dan video sajian untuk halaman detail publik.</p>
                </div>
                @if ($program->slug && $program->status->value === 'aktif')
                    <a href="{{ route('landing.program.show', $program->slug) }}" target="_blank"
                       class="px-3 py-1.5 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-semibold hover:bg-emerald-100">
                        Lihat Halaman Publik &rarr;
                    </a>
                @endif
            </div>

            <form method="POST" action="{{ route('programs.update', $program) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Nama Program <span class="text-red-500">*</span></label>
                        <input type="text" name="nama" value="{{ old('nama', $program->nama) }}" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('nama')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Status</label>
                        <select name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="aktif" @selected(old('status', $program->status->value) === 'aktif')>Aktif</option>
                            <option value="nonaktif" @selected(old('status', $program->status->value) === 'nonaktif')>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Ringkasan Singkat (Tampil di Kartu Beranda)</label>
                    <textarea name="deskripsi" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('deskripsi', $program->deskripsi) }}</textarea>
                    @error('deskripsi')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Informasi Lebih Lanjut (Tampil Saat Program Diklik)</label>
                    <textarea name="informasi_lengkap" rows="6" placeholder="Jelaskan tujuan, sasaran penerima, persyaratan dokumen, dan mekanisme program..."
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('informasi_lengkap', $program->informasi_lengkap) }}</textarea>
                    @error('informasi_lengkap')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-gray-100">
                    {{-- Foto / Poster --}}
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-3">
                        <label class="block text-sm font-semibold text-gray-800">Foto / Poster Program</label>
                        @if ($program->gambar_url)
                            <div>
                                <img src="{{ $program->gambar_url }}" alt="{{ $program->nama }}" class="w-full h-44 object-cover rounded-lg border border-gray-200">
                                <label class="inline-flex items-center gap-2 mt-2 text-xs text-red-600 font-medium cursor-pointer">
                                    <input type="checkbox" name="remove_gambar" value="1" class="rounded border-gray-300 text-red-600">
                                    Hapus foto saat ini
                                </label>
                            </div>
                        @endif
                        <input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp"
                            class="block w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-semibold hover:file:bg-emerald-100">
                        <p class="text-[11px] text-gray-400">JPG, PNG, WEBP maksimal 4MB.</p>
                        @error('gambar')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- Video Upload & YouTube URL --}}
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-3">
                        <label class="block text-sm font-semibold text-gray-800">Video Program</label>
                        @if ($program->video_file_url)
                            <div>
                                <video controls class="w-full h-44 rounded-lg bg-black">
                                    <source src="{{ $program->video_file_url }}">
                                </video>
                                <label class="inline-flex items-center gap-2 mt-2 text-xs text-red-600 font-medium cursor-pointer">
                                    <input type="checkbox" name="remove_video" value="1" class="rounded border-gray-300 text-red-600">
                                    Hapus file video saat ini
                                </label>
                            </div>
                        @endif
                        <div>
                            <span class="block text-xs text-gray-600 mb-1">Upload File Video (MP4/WEBM maks. 25MB):</span>
                            <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime"
                                class="block w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:bg-blue-50 file:text-blue-700 file:font-semibold hover:file:bg-blue-100">
                            @error('video')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <span class="block text-xs text-gray-600 mb-1">Atau Link Video YouTube / URL:</span>
                            <input type="url" name="video_url" value="{{ old('video_url', $program->video_url) }}" placeholder="https://www.youtube.com/watch?v=..."
                                class="block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            @error('video_url')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                    <x-primary-button>Simpan Perubahan</x-primary-button>
                    <a href="{{ route('programs.index') }}">
                        <x-secondary-button type="button">Kembali</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
