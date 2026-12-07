<?php

namespace App\Http\Controllers;

use App\Enums\DonationStatusEnum;
use App\Enums\StatusMustahikEnum;
use App\Models\Donasi;
use App\Models\LandingPageSetting;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Penyaluran;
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
        $grafik   = $this->grafikBulanan();
        $programs = Program::where('status', StatusMustahikEnum::AKTIF)->orderBy('nama')->take(6)->get();

        return view('landing.index', compact('settings', 'stats', 'grafik', 'programs'));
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
     * Halaman detail program unggulan beserta foto, video, dan informasi lengkap.
     */
    public function showProgram(Program $program)
    {
        abort_unless($program->status === StatusMustahikEnum::AKTIF, 404);

        $settings = LandingPageSetting::allAsArray();
        $otherPrograms = Program::where('status', StatusMustahikEnum::AKTIF)
            ->where('id', '!=', $program->id)
            ->orderBy('nama')
            ->take(3)
            ->get();

        $totalPenyaluranProgram = (float) Penyaluran::where('program_id', $program->id)
            ->where('status', DonationStatusEnum::APPROVED->value)
            ->sum('jumlah');

        $jumlahPenerima = Penyaluran::where('program_id', $program->id)
            ->where('status', DonationStatusEnum::APPROVED->value)
            ->distinct('mustahik_id')
            ->count('mustahik_id');

        return view('landing.program-show', compact(
            'program',
            'settings',
            'otherPrograms',
            'totalPenyaluranProgram',
            'jumlahPenerima'
        ));
    }

    /**
     * Aggregate public statistics (non-sensitive).
     */
    private function publicStats(): array
    {
        $totalPenerimaan = (float) Donasi::where('status', DonationStatusEnum::APPROVED->value)->sum('jumlah');
        $totalPenyaluran = (float) Penyaluran::where('status', DonationStatusEnum::APPROVED->value)->sum('jumlah');

        return [
            'total_dana'        => $totalPenerimaan,
            'total_penerimaan'  => $totalPenerimaan,
            'total_penyaluran'  => $totalPenyaluran,
            'saldo_dana'        => $totalPenerimaan - $totalPenyaluran,
            'total_muzaki'      => Muzaki::where('is_active', true)->count(),
            'total_mustahik'    => Mustahik::where('status', StatusMustahikEnum::AKTIF)->count(),
            'total_program'     => Program::where('status', StatusMustahikEnum::AKTIF)->count(),
        ];
    }

    /**
     * Grafik penerimaan dan penyaluran 6 bulan terakhir dengan kalkulasi skala dinamis.
     */
    private function grafikBulanan(): array
    {
        $months = collect(range(5, 0))->map(fn (int $i) => now()->subMonths($i));

        $bulanIndo = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Ags', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];
        $bulanLengkap = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $labels = $months->map(fn ($m) => $bulanIndo[(int) $m->format('n')])->values()->toArray();
        $labelsFull = $months->map(fn ($m) => $bulanLengkap[(int) $m->format('n')] . ' ' . $m->format('Y'))->values()->toArray();

        $penerimaan = $months->map(function ($month) {
            return (float) Donasi::where('status', DonationStatusEnum::APPROVED->value)
                ->whereYear('tanggal', $month->year)
                ->whereMonth('tanggal', $month->month)
                ->sum('jumlah');
        })->values()->toArray();

        $penyaluran = $months->map(function ($month) {
            return (float) Penyaluran::where('status', DonationStatusEnum::APPROVED->value)
                ->whereYear('tanggal', $month->year)
                ->whereMonth('tanggal', $month->month)
                ->sum('jumlah');
        })->values()->toArray();

        // Cari nilai puncak
        $maxRaw = max(array_merge($penerimaan, $penyaluran));
        
        // Hitung batas atas (chart ceiling) yang rapi
        $chartMax = $this->calculateChartCeil($maxRaw);

        // Buat 5 garis tick (0%, 25%, 50%, 75%, 100%)
        $ticks = [];
        for ($i = 0; $i <= 4; $i++) {
            $val = ($chartMax / 4) * $i;
            $ticks[] = [
                'val'   => $val,
                'label' => $this->formatTickLabel($val),
                'ratio' => $i / 4,
            ];
        }

        return [
            'labels'      => $labels,
            'labelsFull'  => $labelsFull,
            'penerimaan'  => $penerimaan,
            'penyaluran'  => $penyaluran,
            'chartMax'    => $chartMax,
            'ticks'       => $ticks,
            'maxRaw'      => $maxRaw,
        ];
    }

    /**
     * Tentukan batas atas (ceiling) grafik yang rapi dengan margin 25%.
     */
    private function calculateChartCeil(float $val): float
    {
        if ($val <= 0) {
            return 1000000.0; // Default 1 Juta jika belum ada transaksi
        }

        $target = $val * 1.25; // 25% ruang atas agar puncak grafik tidak terpotong garis batas
        $power = pow(10, floor(log10($target)));
        $fraction = $target / $power;

        if ($fraction <= 1.2) {
            $ceil = 1.2 * $power;
        } elseif ($fraction <= 1.5) {
            $ceil = 1.5 * $power;
        } elseif ($fraction <= 2.0) {
            $ceil = 2.0 * $power;
        } elseif ($fraction <= 2.5) {
            $ceil = 2.5 * $power;
        } elseif ($fraction <= 5.0) {
            $ceil = 5.0 * $power;
        } elseif ($fraction <= 7.5) {
            $ceil = 7.5 * $power;
        } else {
            $ceil = 10.0 * $power;
        }

        return (float) max($ceil, 1000000.0);
    }

    /**
     * Format label tick sumbu Y agar ringkas dan elegan.
     */
    private function formatTickLabel(float $val): string
    {
        if ($val <= 0) {
            return '0';
        }
        if ($val >= 1000000000) {
            $num = $val / 1000000000;
            return (fmod($num, 1) === 0.0 ? number_format($num, 0) : number_format($num, 1, ',', '.')) . ' M';
        }
        if ($val >= 1000000) {
            $num = $val / 1000000;
            return (fmod($num, 1) === 0.0 ? number_format($num, 0) : number_format($num, 1, ',', '.')) . ' Jt';
        }
        if ($val >= 1000) {
            $num = $val / 1000;
            return (fmod($num, 1) === 0.0 ? number_format($num, 0) : number_format($num, 1, ',', '.')) . ' Rb';
        }
        return number_format($val, 0, ',', '.');
    }
}
