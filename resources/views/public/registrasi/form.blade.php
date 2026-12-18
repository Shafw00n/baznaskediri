<x-landing-layout
    title="{{ ucfirst($tipe) }} {{ ucfirst($kategori) }} | BAZNAS Kota Kediri"
    metaDescription="Formulir pendaftaran {{ $tipe }} {{ $kategori }} BAZNAS Kota Kediri."
    :settings="$settings"
>

    @php
        $tipeLabel = $tipe === 'muzaki' ? 'Muzaki' : 'Mustahik';
        $kategoriLabel = $kategori === 'lembaga' ? 'Lembaga' : 'Perorangan';
        $icon = $tipe === 'muzaki' ? 'ti-wallet' : 'ti-heart-handshake';
        $accent = $tipe === 'muzaki' ? 'emerald' : 'amber';
    @endphp

    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>
        <div class="relative max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-16 text-center">
            <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-600/40 border border-emerald-500/40 text-emerald-200 text-xs font-bold uppercase tracking-widest mb-4">
                <i class="ti {{ $icon }} mr-1.5"></i> Daftar {{ $tipeLabel }} — {{ $kategoriLabel }}
            </div>
            <h1 class="font-display font-extrabold text-3xl lg:text-4xl text-white">Formulir Pendaftaran</h1>
            <p class="mt-3 text-emerald-100 text-sm max-w-xl mx-auto">Isi data dengan benar. Admin BAZNAS akan memverifikasi sebelum data diaktifkan.</p>
        </div>
    </section>

    <section class="py-16 bg-slate-50 dark:bg-neutral-900/60">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-100 dark:bg-red-900/40 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-300 rounded-2xl text-sm">
                    <strong class="block mb-1">Periksa kembali isian:</strong>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('public.registrasi.store') }}" enctype="multipart/form-data" class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-lg p-6 sm:p-8">
                @csrf
                <input type="hidden" name="tipe" value="{{ $tipe }}">
                <input type="hidden" name="kategori" value="{{ $kategori }}">

                <h2 class="font-display font-bold text-lg text-slate-900 dark:text-neutral-100 mb-6 flex items-center gap-2">
                    <i class="ti ti-id-badge-2 text-xl text-emerald-600 dark:text-emerald-400"></i>
                    Data {{ $kategoriLabel }}
                </h2>

                <div class="grid gap-5 sm:grid-cols-2">
                    @if ($kategori === 'lembaga')
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Nama Lembaga / Yayasan</label>
                            <input type="text" name="nama_lembaga" value="{{ old('nama_lembaga') }}" required maxlength="255"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">NPWP</label>
                            <input type="text" name="npwp" value="{{ old('npwp') }}" maxlength="20" placeholder="00.000.000.0-000.000"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Nomor Akta / Badan Hukum</label>
                            <input type="text" name="nomor_akta" value="{{ old('nomor_akta') }}" maxlength="100"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Nama Pimpinan / Penanggung Jawab</label>
                            <input type="text" name="nama_pimpinan" value="{{ old('nama_pimpinan') }}" maxlength="255"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">
                        </div>
                    @else
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Nama Lengkap</label>
                            <input type="text" name="nama" value="{{ old('nama') }}" required maxlength="255"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">NIK (16 digit)</label>
                            <input type="text" name="nik" value="{{ old('nik') }}" required maxlength="16" pattern="\d{16}" inputmode="numeric"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Jenis Kelamin</label>
                            <select name="jenis_kelamin"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">
                                <option value="">— Pilih —</option>
                                <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Tempat Lahir</label>
                            <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}" maxlength="255"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">
                        </div>
                    @endif

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Alamat Lengkap</label>
                        <textarea name="alamat" rows="2" required maxlength="1000"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">{{ old('alamat') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">No. HP / WA</label>
                        <input type="text" name="no_hp" value="{{ old('no_hp') }}" required maxlength="15" placeholder="08xxxxxxxxxx"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Email (opsional)</label>
                        <input type="email" name="email" value="{{ old('email') }}" maxlength="255"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all">
                    </div>
                </div>

                @if ($tipe === 'mustahik')
                    <div class="mt-6 pt-6 border-t border-slate-200 dark:border-neutral-800">
                        <h3 class="font-display font-bold text-base text-slate-900 dark:text-neutral-100 mb-1 flex items-center gap-2">
                            <i class="ti ti-file-certificate text-lg text-emerald-600 dark:text-emerald-400"></i>
                            {{ $kategori === 'perorangan' ? 'Dokumen Pembuktian (Wajib)' : 'Dokumen Legalitas &amp; Pendukung Lembaga (Opsional)' }}
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-neutral-400 mb-4">
                            @if ($kategori === 'perorangan')
                                Unggah foto/scan KTP, Kartu Keluarga (KK), dan Scan SKTM untuk verifikasi faktual oleh BAZNAS (PDF/JPG/PNG, maks. 3 MB).
                            @else
                                Unggah KTP Penanggung Jawab, Legalitas/Akta Lembaga, serta Surat Keterangan Domisili di Kota Kediri apabila tersedia (PDF/JPG/PNG, maks. 3 MB).
                            @endif
                        </p>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
                                    {{ $kategori === 'perorangan' ? 'Foto / Scan KTP *' : 'KTP Penanggung Jawab' }}
                                </label>
                                <input type="file" name="ktp" {{ $kategori === 'perorangan' ? 'required' : '' }} accept=".pdf,.jpg,.jpeg,.png"
                                    class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
                                    {{ $kategori === 'perorangan' ? 'Foto / Scan KK *' : 'Akta / SK Lembaga' }}
                                </label>
                                <input type="file" name="kk" {{ $kategori === 'perorangan' ? 'required' : '' }} accept=".pdf,.jpg,.jpeg,.png"
                                    class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
                                    {{ $kategori === 'perorangan' ? 'Scan SKTM *' : 'Surat Domisili / Proposal' }}
                                </label>
                                <input type="file" name="sktm" {{ $kategori === 'perorangan' ? 'required' : '' }} accept=".pdf,.jpg,.jpeg,.png"
                                    class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                            </div>
                        </div>
                    </div>
                @endif

                <x-terms-consent-checkbox id="accept_terms_public_reg" context="pendaftaran {{ strtolower($tipeLabel) }}" />

                <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-between items-center">
                    <a href="{{ route('public.registrasi.pilih') }}"
                       class="w-full sm:w-auto px-6 py-3 text-center border border-slate-300 dark:border-neutral-700 text-slate-700 dark:text-neutral-300 font-semibold text-sm rounded-2xl hover:bg-slate-50 dark:hover:bg-neutral-800 transition-all">
                        <i class="ti ti-arrow-left mr-1.5"></i> Pilih Jenis Lain
                    </a>
                    <button type="submit"
                        class="w-full sm:w-auto px-8 py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-sm rounded-2xl shadow-lg shadow-emerald-600/25 transition-all inline-flex items-center justify-center gap-2">
                        <i class="ti ti-send"></i> Kirim Pendaftaran
                    </button>
                </div>
            </form>
        </div>
    </section>

</x-landing-layout>