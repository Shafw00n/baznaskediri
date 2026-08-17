<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LandingCmsController extends Controller
{
    public function index()
    {
        $grouped = LandingPageSetting::allGrouped();

        return view('admin.landing-cms.index', compact('grouped'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->except(['_token', '_method']);

        // Hapus nilai kosong dari field teks yang hanya placeholder (biar tak menimpa saat upload)
        $data = array_filter($data, fn ($v) => $v !== '' && $v !== null);

        // Upload gambar: input name image_{key} → simpan ke storage/public/cms, value = storage/...
        foreach ($request->allFiles() as $input => $file) {
            if (str_starts_with($input, 'image_')) {
                $key = substr($input, 6);
                $validated = $request->validate([
                    $input => 'image|mimes:jpg,jpeg,png,webp|max:4096',
                ]);
                $path = $file->store('cms', 'public');
                $data[$key] = 'storage/' . $path;
            }
        }

        LandingPageSetting::batchUpdate($data);

        return redirect()->route('landing-cms.index')
            ->with('success', 'Konten landing page berhasil diperbarui.');
    }
}
