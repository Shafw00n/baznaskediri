<?php

namespace App\Http\Controllers;

use App\Enums\DonationStatusEnum;
use App\Enums\PermissionEnum;
use App\Models\Donasi;
use App\Models\Mustahik;
use App\Models\Penyaluran;
use App\Services\KasKeluarSimbaExportWriter;
use App\Services\KasMasukSimbaExportWriter;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermission(PermissionEnum::VIEW_LAPORAN), 403);

        $dari = $request->date('dari') ?? now()->startOfYear();
        $sampai = $request->date('sampai') ?? now();
        $jenisDana = $request->get('jenis_dana');
        $kategoriProgram = $request->get('kategori_program');
        $status = DonationStatusEnum::tryFrom((string) $request->get('status'))?->value;
        $effectiveStatus = $status ?? DonationStatusEnum::APPROVED->value;

        $donasiQuery = Donasi::whereBetween('tanggal', [$dari, $sampai])
            ->when($jenisDana, fn ($q) => $q->where('jenis_dana', $jenisDana))
            ->where('status', $effectiveStatus);

        $penyaluranQuery = Penyaluran::whereBetween('tanggal', [$dari, $sampai])
            ->when($kategoriProgram, fn ($q) => $q->where('kategori_program', $kategoriProgram))
            ->where('status', $effectiveStatus);

        $totalMasuk = (float) (clone $donasiQuery)->sum('jumlah');
        $totalKeluar = (float) (clone $penyaluranQuery)->sum('jumlah');
        $saldo = $totalMasuk - $totalKeluar;

        $masukBulanan = (clone $donasiQuery)
            ->selectRaw('DATE_FORMAT(tanggal, "%Y-%m") as bulan, SUM(jumlah) as total')
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->pluck('total', 'bulan');

        $keluarBulanan = (clone $penyaluranQuery)
            ->selectRaw('DATE_FORMAT(tanggal, "%Y-%m") as bulan, SUM(jumlah) as total')
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->pluck('total', 'bulan');

        $bulanan = collect($masukBulanan->keys()->merge($keluarBulanan->keys())->unique()->sort())
            ->map(fn (string $bulan) => [
                'bulan' => $bulan,
                'masuk' => (float) ($masukBulanan[$bulan] ?? 0),
                'keluar' => (float) ($keluarBulanan[$bulan] ?? 0),
                'selisih' => (float) ($masukBulanan[$bulan] ?? 0) - (float) ($keluarBulanan[$bulan] ?? 0),
            ])
            ->values();

        $topMuzakis = (clone $donasiQuery)
            ->select('muzaki_id')
            ->selectRaw('SUM(jumlah) as total')
            ->with('muzaki')
            ->groupBy('muzaki_id')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $distribusiMustahik = Mustahik::selectRaw('kategori, COUNT(*) as total')
            ->whereNotNull('kategori')
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->get();

        $performaProgram = Penyaluran::with('program')
            ->whereBetween('tanggal', [$dari, $sampai])
            ->when($kategoriProgram, fn ($q) => $q->where('kategori_program', $kategoriProgram))
            ->where('status', $effectiveStatus)
            ->selectRaw('program_id, COUNT(*) as jumlah_transaksi, SUM(jumlah) as total')
            ->groupBy('program_id')
            ->orderByDesc('total')
            ->get();

        $kategoriOptions = Penyaluran::query()->distinct()->pluck('kategori_program')->filter()->values();

        return view('laporan', compact(
            'dari', 'sampai', 'jenisDana', 'kategoriProgram', 'status',
            'totalMasuk', 'totalKeluar', 'saldo',
            'bulanan', 'topMuzakis', 'distribusiMustahik', 'performaProgram',
            'kategoriOptions'
        ));
    }

    public function export(
        Request $request,
        KasMasukSimbaExportWriter $kasMasukSimbaWriter,
        KasKeluarSimbaExportWriter $kasKeluarSimbaWriter
    ) {
        abort_unless($request->user()->hasPermission(PermissionEnum::VIEW_LAPORAN), 403);
        abort_unless($request->user()->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $dari = $request->date('dari') ?? now()->startOfYear();
        $sampai = $request->date('sampai') ?? now();
        $jenisDana = $request->get('jenis_dana');
        $kategoriProgram = $request->get('kategori_program');
        $effectiveStatus = DonationStatusEnum::tryFrom((string) $request->get('status'))?->value
            ?? DonationStatusEnum::APPROVED->value;
        $format = (string) $request->get('format', 'csv');

        if ($format === 'simba_kas_masuk') {
            $masuk = Donasi::with('muzaki')->whereBetween('tanggal', [$dari, $sampai])
                ->when($jenisDana, fn ($q) => $q->where('jenis_dana', $jenisDana))
                ->where('status', $effectiveStatus)
                ->orderBy('tanggal')
                ->orderBy('id')
                ->get();

            return response($kasMasukSimbaWriter->build($masuk), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.KasMasukSimbaExportWriter::FILE_PREFIX.$dari->format('Ymd').'-'.$sampai->format('Ymd').'.xlsx"',
            ]);
        }

        if ($format === 'simba_kas_keluar') {
            $keluar = Penyaluran::with('mustahik', 'program')->whereBetween('tanggal', [$dari, $sampai])
                ->when($kategoriProgram, fn ($q) => $q->where('kategori_program', $kategoriProgram))
                ->where('status', $effectiveStatus)
                ->orderBy('tanggal')
                ->orderBy('id')
                ->get();

            return response($kasKeluarSimbaWriter->build($keluar), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.KasKeluarSimbaExportWriter::FILE_PREFIX.$dari->format('Ymd').'-'.$sampai->format('Ymd').'.xlsx"',
            ]);
        }

        $masuk = Donasi::with('muzaki')->whereBetween('tanggal', [$dari, $sampai])
            ->when($jenisDana, fn ($q) => $q->where('jenis_dana', $jenisDana))
            ->where('status', $effectiveStatus)
            ->orderBy('tanggal')
            ->get();

        $keluar = Penyaluran::with('mustahik', 'program')->whereBetween('tanggal', [$dari, $sampai])
            ->when($kategoriProgram, fn ($q) => $q->where('kategori_program', $kategoriProgram))
            ->where('status', $effectiveStatus)
            ->orderBy('tanggal')
            ->get();

        $filename = 'laporan-' . $dari->format('Ymd') . '-' . $sampai->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($masuk, $keluar) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['REKAP KAS MASUK']);
            fputcsv($handle, ['Tanggal', 'Muzaki', 'Jenis Dana', 'Metode', 'Nominal', 'Status']);
            foreach ($masuk as $d) {
                fputcsv($handle, [
                    $d->tanggal?->format('Y-m-d'), $d->muzaki?->nama,
                    $d->jenis_dana?->value, $d->metode?->value,
                    (float) $d->jumlah, $d->status?->value,
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['REKAP KAS KELUAR']);
            fputcsv($handle, ['Tanggal', 'Mustahik', 'Program', 'Kategori Program', 'Jenis Bantuan', 'Nominal', 'Status']);
            foreach ($keluar as $p) {
                fputcsv($handle, [
                    $p->tanggal?->format('Y-m-d'), $p->mustahik?->nama,
                    $p->program?->nama, $p->kategori_program, $p->jenis_bantuan,
                    (float) $p->jumlah, $p->status?->value,
                ]);
            }

            fclose($handle);
        }, $filename);
    }
}