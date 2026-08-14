<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal Permohonan Bantuan | Baznas Kota Kediri</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-emerald-50 min-h-screen py-10">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-xl shadow-md p-6">
            <h1 class="text-xl font-bold text-emerald-900">Form Permohonan Bantuan</h1>
            <p class="text-sm text-gray-500 mb-6">BAZNAS Kota Kediri</p>

            @if (session('success'))
                <div class="mb-4 p-3 bg-emerald-100 border border-emerald-300 text-emerald-800 rounded-md text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('public.permohonan.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700">NIK (16 digit)</label>
                    <input type="text" id="nik" name="nik" value="{{ old('nik') }}" maxlength="16"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-200" required>
                    <p id="nik-status" class="text-xs text-gray-500 mt-1"></p>
                    @error('nik')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Nama</label>
                    <input type="text" name="nama" id="nama" value="{{ old('nama') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                    @error('nama')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Alamat</label>
                    <textarea name="alamat" id="alamat" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>{{ old('alamat') }}</textarea>
                    @error('alamat')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">No. HP</label>
                        <input type="text" name="no_hp" id="no_hp" value="{{ old('no_hp') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                        @error('no_hp')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Email (opsional)</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Program Bantuan</label>
                    <select name="program_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">-- Pilih Program --</option>
                        @foreach ($programs as $program)
                            <option value="{{ $program->id }}" {{ old('program_id') == $program->id ? 'selected' : '' }}>{{ $program->nama }}</option>
                        @endforeach
                    </select>
                    @error('program_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Keterangan (opsional)</label>
                    <textarea name="keterangan" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('keterangan') }}</textarea>
                    @error('keterangan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    @foreach (['surat' => 'Surat Permohonan', 'sktm' => 'SKTM', 'ktp' => 'KTP', 'kk' => 'KK'] as $key => $label)
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ $label }} (max 2MB)</label>
                            <input type="file" name="{{ $key }}" class="mt-1 block w-full text-sm text-gray-500">
                            @error($key)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>

                <button type="submit" class="w-full py-2 bg-emerald-700 text-white font-semibold rounded-md hover:bg-emerald-800">
                    Kirim Permohonan
                </button>
            </form>
        </div>
    </div>

    <script>
        const nikInput = document.getElementById('nik');
        const status = document.getElementById('nik-status');
        let timer = null;
        nikInput.addEventListener('input', function () {
            clearTimeout(timer);
            const nik = this.value;
            if (nik.length !== 16) {
                status.textContent = '';
                status.className = 'text-xs text-gray-500 mt-1';
                return;
            }
            timer = setTimeout(() => {
                fetch('{{ route('public.permohonan.cek-nik', ['nik' => '__NIK__']) }}'.replace('__NIK__', nik))
                    .then(r => r.json().then(d => ({ ok: r.ok, d })))
                    .then(({ ok, d }) => {
                        if (!ok) {
                            status.textContent = 'NIK tidak ditemukan. Data manual diperlukan.';
                            status.className = 'text-xs text-amber-600 mt-1';
                            return;
                        }
                        document.getElementById('nama').value = d.nama || '';
                        status.textContent = 'NIK terdaftar. Isi alamat & HP manual.';
                        status.className = 'text-xs text-emerald-600 mt-1';
                    });
            }, 400);
        });
    </script>
</body>
</html>