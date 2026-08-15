<?php

namespace App\Http\Controllers;

use App\Enums\DonationStatusEnum;
use App\Enums\StatusMustahikEnum;
use App\Models\Donasi;
use App\Models\LandingPageSetting;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Program;

class LandingController extends Controller
{
    /**
     * Homepage / beranda landing page.
     */
    public function index()
    {
        $settings = LandingPageSetting::allAsArray();
        $stats    = $this->publicStats();
        $programs = Program::where('status', StatusMustahikEnum::AKTIF)->orderBy('nama')->take(6)->get();

        return view('landing.index', compact('settings', 'stats', 'programs'));
    }

    /**
     * Halaman khusus Muzaki (pemberi zakat).
     */
    public function muzaki()
    {
        $settings = LandingPageSetting::allAsArray();
        $stats    = $this->publicStats();

        return view('landing.muzaki', compact('settings', 'stats'));
    }

    /**
     * Halaman khusus Mustahik (penerima zakat).
     */
    public function mustahik()
    {
        $settings = LandingPageSetting::allAsArray();
        $stats    = $this->publicStats();
        $programs = Program::where('status', StatusMustahikEnum::AKTIF)->orderBy('nama')->get();

        return view('landing.mustahik', compact('settings', 'stats', 'programs'));
    }

    /**
     * Aggregate public statistics (non-sensitive).
     */
    private function publicStats(): array
    {
        return [
            'total_dana'    => (float) Donasi::where('status', DonationStatusEnum::APPROVED->value)->sum('jumlah'),
            'total_muzaki'  => Muzaki::where('is_active', true)->count(),
            'total_mustahik'=> Mustahik::where('status', StatusMustahikEnum::AKTIF)->count(),
            'total_program' => Program::where('status', StatusMustahikEnum::AKTIF)->count(),
        ];
    }
}
