<?php

namespace App\Http\Controllers;

use App\Enums\DonationStatusEnum;
use App\Models\Donasi;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $dashboard = [
            'totals' => $this->totals(),
            'muzakkiData' => $this->muzakkiData(),
            'mustahikData' => $this->mustahikData(),
            'transactions' => $this->transactions(),
            'asnafDistribution' => $this->asnafDistribution(),
            'reportRows' => $this->reportRows(),
            'grafik' => $this->grafikBulanan(),
        ];

        return view('dashboard', compact('dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    private function totals(): array
    {
        $totalDonasi = (float) Donasi::where('status', DonationStatusEnum::APPROVED->value)
            ->whereYear('tanggal', now()->year)
            ->sum('jumlah');
        $totalPenyaluran = (float) Penyaluran::where('status', DonationStatusEnum::APPROVED->value)
            ->whereYear('tanggal', now()->year)
            ->sum('jumlah');

        $donasiByJenis = Donasi::where('status', DonationStatusEnum::APPROVED->value)
            ->whereYear('tanggal', now()->year)
            ->selectRaw('jenis_dana, SUM(jumlah) as total')
            ->groupBy('jenis_dana')
            ->pluck('total', 'jenis_dana');

        return [
            'totalDonasi' => $totalDonasi,
            'totalPenyaluran' => $totalPenyaluran,
            'totalSaldo' => max(0, $totalDonasi - $totalPenyaluran),
            'totalMuzakki' => Muzaki::where('is_active', true)->count(),
            'totalMustahik' => Mustahik::where('status', 'aktif')->count(),
            'pendingMustahik' => Permohonan::where('status', 'pending_verifikasi')->count(),
            'pendingDonasi' => Donasi::where('status', DonationStatusEnum::PENDING->value)->count(),
            'pendingPenyaluran' => Penyaluran::where('status', DonationStatusEnum::PENDING->value)->count(),
            'totalConverted' => Permohonan::whereNotNull('mustahik_id')->count(),
            'donasiByJenis' => [
                'Zakat' => (float) ($donasiByJenis['zakat'] ?? 0),
                'Infaq' => (float) ($donasiByJenis['infaq'] ?? 0),
                'Sedekah' => (float) ($donasiByJenis['sedekah'] ?? 0),
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function muzakkiData(): array
    {
        $totals = Donasi::where('status', DonationStatusEnum::APPROVED->value)
            ->selectRaw('muzaki_id, SUM(jumlah) as total')
            ->groupBy('muzaki_id')
            ->pluck('total', 'muzaki_id');

        return Muzaki::with('donasis')->get()
            ->map(fn (Muzaki $m) => [
                'id' => $m->id,
                'nama' => $m->nama,
                'nik' => $m->nik,
                'telepon' => $m->no_hp ?: $m->kontak,
                'alamat' => $m->alamat_rumah ?: $m->alamat,
                'email' => $m->email,
                'totalZakat' => (float) ($totals[$m->id] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function mustahikData(): array
    {
        $permohonansByMustahik = Permohonan::whereNotNull('mustahik_id')->get()->keyBy('mustahik_id');

        $totals = Penyaluran::selectRaw('mustahik_id, SUM(jumlah) as total')
            ->groupBy('mustahik_id')
            ->pluck('total', 'mustahik_id');

        return Mustahik::all()
            ->map(function (Mustahik $m) use ($permohonansByMustahik, $totals) {
                $status = $permohonansByMustahik[$m->id]?->status?->value;
                $statusPersetujuan = match ($status) {
                    'approved', 'processed' => 'Disetujui',
                    'rejected' => 'Ditolak',
                    default => ((float) ($totals[$m->id] ?? 0)) > 0 ? 'Disetujui' : 'Pending',
                };

                return [
                    'id' => $m->id,
                    'nama' => $m->nama,
                    'nik' => $m->nik,
                    'telepon' => $m->no_hp ?: $m->kontak,
                    'alamat' => $m->alamat,
                    'kategori' => $m->kategori?->label() ?? 'Lainnya',
                    'statusPersetujuan' => $statusPersetujuan,
                    'bantuanDiterima' => (float) ($totals[$m->id] ?? 0),
                    'keterangan' => $m->keterangan,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function transactions(): array
    {
        $creatorIds = Donasi::withTrashed()->pluck('created_by')->filter()->unique();
        $creators = User::whereIn('id', $creatorIds)->pluck('name', 'id');

        $penerimaan = Donasi::with(['muzaki', 'verifier'])->withTrashed()->get()
            ->map(fn (Donasi $d) => [
                'id' => 'DN-'.str_pad((string) $d->id, 4, '0', STR_PAD_LEFT),
                'tipe' => 'penerimaan',
                'jenis' => $d->jenis_dana?->label() ?? 'Zakat',
                'namaPihak' => $d->muzaki?->nama ?? '-',
                'pihakType' => 'muzakki',
                'pihakId' => $d->muzaki_id,
                'metode' => $d->metode ?: 'Manual',
                'amilPetugas' => $d->verifier?->name ?? ($creators[$d->created_by] ?? 'Amil'),
                'jumlah' => (float) $d->jumlah,
                'tanggal' => $d->tanggal->format('d M Y'),
                'tanggalSort' => $d->tanggal->format('Y-m-d'),
                'keterangan' => $d->catatan ?: ($d->status->value === 'approved' ? 'Penerimaan dana' : 'Penerimaan dana (menunggu verifikasi)'),
            ]);

        $penyaluran = Penyaluran::with('mustahik')->withTrashed()->get()
            ->map(fn (Penyaluran $p) => [
                'id' => 'PY-'.str_pad((string) $p->id, 4, '0', STR_PAD_LEFT),
                'tipe' => 'penyaluran',
                'jenis' => $p->jenis_bantuan ?: 'Penyaluran',
                'namaPihak' => $p->mustahik?->nama ?? '-',
                'pihakType' => 'mustahik',
                'pihakId' => $p->mustahik_id,
                'metode' => 'Tunai',
                'amilPetugas' => 'Amil BAZNAS',
                'jumlah' => (float) $p->jumlah,
                'tanggal' => $p->tanggal->format('d M Y'),
                'tanggalSort' => $p->tanggal->format('Y-m-d'),
                'keterangan' => $p->keterangan ?: ($p->status->value === 'approved' ? 'Penyaluran bantuan' : 'Penyaluran (menunggu verifikasi)'),
            ]);

        return $penerimaan->concat($penyaluran)
            ->sortByDesc('tanggalSort')
            ->values()
            ->take(50)
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function asnafDistribution(): array
    {
        $colors = [
            'Fakir' => 'bg-red-600',
            'Miskin' => 'bg-orange-500',
            'Lainnya' => 'bg-slate-600',
        ];

        $rows = Penyaluran::where('status', DonationStatusEnum::APPROVED->value)->with('mustahik')->get()
            ->groupBy(fn (Penyaluran $p) => $p->mustahik?->kategori?->label() ?? 'Lainnya')
            ->map(fn (Collection $group) => (float) $group->sum('jumlah'));

        $total = max(1, (float) $rows->sum());

        return $rows
            ->map(fn (float $amount, string $label) => [
                'label' => $label,
                'percent' => round($amount / $total * 100),
                'amount' => $amount,
                'color' => $colors[$label] ?? 'bg-slate-600',
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function reportRows(): array
    {
        $months = collect(range(5, 0))->map(fn (int $i) => now()->subMonths($i));

        return $months->map(function ($month) {
            $income = (float) Donasi::where('status', DonationStatusEnum::APPROVED->value)
                ->whereYear('tanggal', $month->year)
                ->whereMonth('tanggal', $month->month)
                ->sum('jumlah');
            $expense = (float) Penyaluran::where('status', DonationStatusEnum::APPROVED->value)
                ->whereYear('tanggal', $month->year)
                ->whereMonth('tanggal', $month->month)
                ->sum('jumlah');

            return [
                'month' => $month->format('M'),
                'income' => $income,
                'expense' => $expense,
                'balance' => $income - $expense,
                'efficiency' => $income > 0 ? round($expense / $income * 100) : 0,
            ];
        })->values()->all();
    }

    /**
     * @return array<string, array<int, string|float>>
     */
    private function grafikBulanan(): array
    {
        $months = collect(range(5, 0))->map(fn (int $i) => now()->subMonths($i));

        $labels = $months->map(fn ($month) => $month->format('M'))->values()->toArray();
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

        return compact('labels', 'penerimaan', 'penyaluran');
    }

    /**
     * Struktur chart: labels (7 hari) + total per jenis dana.
     *
     * @return array{labels: array<int, string>, total: array<int, float>, by_jenis: array<string, array<int, float>>}
     */
    private function grafikDonasiTujuhHari(): array
    {
        $start = now()->subDays(6)->startOfDay();

        $rows = DB::table('donasis')
            ->where('status', DonationStatusEnum::APPROVED->value)
            ->where('tanggal', '>=', $start->toDateString())
            ->selectRaw('DATE(tanggal) as tanggal, jenis_dana, SUM(jumlah) as total')
            ->groupBy('tanggal', 'jenis_dana')
            ->get();

        $labels = collect(range(6, 0))->map(fn (int $i) => now()->subDays($i)->format('Y-m-d'));

        $byJenis = [];
        foreach ($rows as $row) {
            $byJenis[$row->jenis_dana][$row->tanggal] = (float) $row->total;
        }

        return [
            'labels' => $labels->map(fn (string $d) => now()->parse($d)->format('d/m'))->values()->toArray(),
            'total' => $labels->map(
                fn (string $d) => (float) $rows->where('tanggal', $d)->sum('total')
            )->values()->toArray(),
            'by_jenis' => array_map(
                fn (array $perJenis) => $labels->map(fn (string $d) => (float) ($perJenis[$d] ?? 0))->values()->toArray(),
                $byJenis
            ),
        ];
    }
}
