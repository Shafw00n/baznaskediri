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

        LandingPageSetting::batchUpdate($data);

        return redirect()->route('landing-cms.index')
            ->with('success', 'Konten landing page berhasil diperbarui.');
    }
}
