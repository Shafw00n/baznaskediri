<x-app-layout>
    <x-slot name="title">
        {{ isset($user) ? __('Edit Amil') : __('Tambah Amil') }}
    </x-slot>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 bg-red-100 border border-red-400 text-red-700 rounded">
            <ul class="list-disc list-inside text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <form method="POST" action="{{ isset($user) ? route('amils.update', $user) : route('amils.store') }}" class="space-y-6">
                @csrf
                @isset($user)
                    @method('PUT')
                @endisset

                <div>
                    <x-input-label for="name" :value="__('Nama')" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                        value="{{ old('name', $user->name ?? '') }}" required autofocus />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full"
                        value="{{ old('email', $user->email ?? '') }}" required />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="amil_tipe" :value="__('Jenis Amil')" />
                        <select id="amil_tipe" name="amil_tipe" required
                            class="mt-1 block w-full border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm">
                            @foreach (\App\Enums\AmilTipeEnum::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('amil_tipe', $user->amil_tipe?->value ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('amil_tipe')" class="mt-2" />
                    </div>

                    <div>
                        <label class="flex items-center gap-2 mt-6">
                            <input type="checkbox" name="is_active" value="1"
                                class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                @checked(old('is_active', $user->is_active ?? true))>
                            <span class="text-sm text-gray-700">Akun aktif</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="password" :value="isset($user) ? __('Password Baru (kosongkan jika tidak diubah)') : __('Password')" />
                        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full"
                            autocomplete="new-password" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="password_confirmation" :value="__('Konfirmasi Password')" />
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password"
                            class="mt-1 block w-full" autocomplete="new-password" />
                    </div>
                </div>

                <div>
                    <x-input-label :value="__('Permission Tambahan (RBAC)')" />
                    <p class="mt-1 text-xs text-gray-500">
                        Izin tambahan di luar default staff. Izin kelola Program &amp; Media (Foto/Video) hanya dapat diberikan oleh Superadmin.
                    </p>
                    @php
                        $superadminOnlyPerms = \App\Enums\PermissionEnum::superadminManagedValues();
                        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;
                    @endphp
                    <div class="mt-2 grid grid-cols-1 md:grid-cols-2 gap-2">
                        @foreach ($permissions as $value => $label)
                            @php
                                $isProtected = in_array($value, $superadminOnlyPerms, true);
                                $disabled = $isProtected && ! $isSuperAdmin;
                            @endphp
                            <label class="flex items-center gap-2 {{ $disabled ? 'opacity-60 cursor-not-allowed' : '' }}">
                                <input type="checkbox" name="permissions[]" value="{{ $value }}"
                                    class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                    @checked(in_array($value, old('permissions', $user->permissions ?? []), true))
                                    @disabled($disabled)>
                                <span class="text-sm text-gray-700">{{ $label }}</span>
                                @if ($isProtected)
                                    <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-amber-100 text-amber-800">RBAC Superadmin</span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('permissions')" class="mt-2" />
                </div>

                <div class="flex items-center gap-4">
                    <x-primary-button><svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>{{ isset($user) ? __('Simpan') : __('Tambah Amil') }}</x-primary-button>
                    <a href="{{ route('amils.index') }}">
                        <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>