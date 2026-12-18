<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LandingCmsController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $grouped = LandingPageSetting::allGrouped();

        return view('admin.landing-cms.index', compact('grouped'));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $request->except(['_token', '_method']);

        // File mentah (image_*) tidak ikut disimpan sebagai nilai teks
        foreach (array_keys($data) as $key) {
            if (str_starts_with($key, 'image_')) {
                unset($data[$key]);
            }
        }

        // Field gambar yang dikosongkan tidak menimpa gambar lama
        $imageKeys = LandingPageSetting::where('type', 'image')->pluck('key')->all();
        $data = array_filter(
            $data,
            fn ($value, $key) => ! ($value === '' && in_array($key, $imageKeys, true)),
            ARRAY_FILTER_USE_BOTH
        );

        // Upload gambar: input name image_{key} → simpan ke storage/public/cms, value = storage/...
        foreach ($request->allFiles() as $input => $file) {
            if (str_starts_with($input, 'image_')) {
                $request->validate([
                    $input => 'image|mimes:jpg,jpeg,png,webp|max:4096',
                ]);
                $key = substr($input, 6);
                $data[$key] = 'storage/' . $file->store('cms', 'public');
            }
        }

        LandingPageSetting::batchUpdate($data);

        return redirect()->route('landing-cms.index')
            ->with('success', 'Konten landing page berhasil diperbarui.');
    }
}
