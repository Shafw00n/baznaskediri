<?php

namespace App\Http\Controllers;

use App\Models\Donasi;
use App\Models\Muzaki;
use App\Models\Mustahik;
use App\Models\Penyaluran;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $totalMuzaki = Muzaki::count();
        $totalMustahik = Mustahik::count();
        $totalDonasi = Donasi::sum('jumlah');
        $totalPenyaluran = Penyaluran::sum('jumlah');
        $donasiBulanIni = Donasi::whereMonth('tanggal', now()->month)
                                ->whereYear('tanggal', now()->year)
                                ->sum('jumlah');
        $penyaluranBulanIni = Penyaluran::whereMonth('tanggal', now()->month)
                                        ->whereYear('tanggal', now()->year)
                                        ->sum('jumlah');
        $donasiTerbaru = Donasi::with('muzaki')->latest()->take(5)->get();
        $penyaluranTerbaru = Penyaluran::with('mustahik')->latest()->take(5)->get();

        $grafikDonasi = [0, 0, 0, 0, 0, 0, 0];
        $grafikPenyaluran = [0, 0, 0, 0, 0, 0, 0];
        for ($i = 6; $i >= 0; $i--) {
            $hari = now()->subDays($i);
            $grafikDonasi[] = Donasi::whereDate('tanggal', $hari)->sum('jumlah');
            $grafikPenyaluran[] = Penyaluran::whereDate('tanggal', $hari)->sum('jumlah');
        }

        return view('dashboard', compact(
            'totalMuzaki',
            'totalMustahik',
            'totalDonasi',
            'totalPenyaluran',
            'donasiBulanIni',
            'penyaluranBulanIni',
            'donasiTerbaru',
            'penyaluranTerbaru',
            'grafikDonasi',
            'grafikPenyaluran'
        ));
    }
}
