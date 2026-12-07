<?php

namespace App\Http\Controllers\MuzakiUpz;

use App\Enums\DonationStatusEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\Muzaki;
use App\Models\User;
use App\Notifications\KasMasukBatchPendingNotification;
use App\Services\KasMasukImportService;
use App\Services\KasMasukTemplateWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KasMasukMassalController extends Controller
{
    public function __construct(
        private KasMasukImportService $importService,
        private KasMasukTemplateWriter $templateWriter
    ) {}

    /**
     * Halaman input massal kas masuk + riwayat batch UPZ.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('muzaki-upz.kas-masuk-massal', [
            'user' => $user,
            'muzaki' => $this->getMuzaki(),
            'batches' => DonasiBatch::where('uploaded_by', $user->id)
                ->latest()
                ->take(10)
                ->get(),
            'preview' => null,
        ]);
    }

    /**
     * Download template Excel kosong.
     */
    public function template(): StreamedResponse
    {
        $binary = $this->templateWriter->build();

        return response()->streamDownload(
            function () use ($binary) {
                echo $binary;
            },
            KasMasukTemplateWriter::FILE_NAME,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /**
     * Parse file yang diupload, tampilkan preview + checklist.
     */
    public function preview(Request $request): View|RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.extensions' => 'File harus berformat .xlsx sesuai template.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $user = Auth::user();
        $muzaki = $this->getMuzaki();
        abort_if(! $muzaki, 400, 'Data Muzaki Anda tidak ditemukan.');

        try {
            $parsed = $this->importService->parse($request->file('file'));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()])->withInput();
        }

        $rows = $parsed['rows'];
        $summary = $parsed['summary'];

        if ($summary['total_transactions'] === 0) {
            return back()->withErrors([
                'file' => 'Tidak ada transaksi valid di file ini. Periksa kembali isian template.',
            ])->withInput();
        }

        $file = $request->file('file');
        $storedPath = Storage::disk('private')->putFile('batch_kas_masuk', $file);
        if (! $storedPath) {
            return back()->withErrors(['file' => 'Gagal menyimpan file di server.'])->withInput();
        }

        $fileHash = (string) hash_file('sha256', (string) $file->getRealPath());

        $duplicateBatch = DonasiBatch::where('file_hash', $fileHash)
            ->where('uploaded_by', $user->id)
            ->first();

        $rows = $this->annotateRows($rows);

        session([
            'massal_rows' => $rows->all(),
            'massal_summary' => $summary,
            'massal_file' => [
                'path' => $storedPath,
                'name' => $file->getClientOriginalName(),
                'hash' => $fileHash,
            ],
        ]);

        return view('muzaki-upz.kas-masuk-massal', [
            'user' => $user,
            'muzaki' => $muzaki,
            'batches' => DonasiBatch::where('uploaded_by', $user->id)
                ->latest()
                ->take(10)
                ->get(),
            'preview' => [
                'rows' => $rows,
                'summary' => $summary,
                'file_name' => $file->getClientOriginalName(),
                'duplicate_batch' => $duplicateBatch,
            ],
        ]);
    }

    /**
     * Simpan baris terpilih menjadi donasi pending + batch.
     */
    public function commit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'selected' => ['required', 'array', 'min:1'],
            'selected.*' => ['integer'],
        ], [
            'selected.required' => 'Centang minimal satu baris yang ingin dikirim.',
            'selected.min' => 'Centang minimal satu baris yang ingin dikirim.',
        ]);

        $rows = collect(session('massal_rows', []));
        $fileMeta = session('massal_file');

        if ($rows->isEmpty() || ! is_array($fileMeta)) {
            return redirect()->route('muzaki-upz.massal.index')
                ->withErrors(['file' => 'Sesi upload sudah berakhir. Silakan upload ulang file Anda.']);
        }

        $selected = array_map('strval', $validated['selected']);
        $picked = $rows->filter(
            fn (array $row) => in_array((string) $row['row_number'], $selected, true)
                && $row['errors'] === []
                && $row['items'] !== []
        )->values();

        if ($picked->isEmpty()) {
            return back()->withErrors(['selected' => 'Tidak ada baris valid yang dipilih.']);
        }

        $muzaki = $this->getMuzaki();
        abort_if(! $muzaki, 400, 'Data Muzaki Anda tidak ditemukan.');

        $batch = DB::transaction(function () use ($picked, $fileMeta, $muzaki) {
            $transactions = (int) $picked->sum(fn (array $row) => count($row['items']));
            $totalAmount = (float) $picked->sum('total');

            $batch = DonasiBatch::create([
                'uploaded_by' => Auth::id(),
                'muzaki_upz_id' => $muzaki->id,
                'file_name' => (string) $fileMeta['name'],
                'file_path' => (string) $fileMeta['path'],
                'file_hash' => (string) $fileMeta['hash'],
                'total_rows' => $picked->count(),
                'total_transactions' => $transactions,
                'total_amount' => $totalAmount,
                'status' => DonasiBatch::STATUS_PENDING,
            ]);

            $cache = [];
            foreach ($picked as $row) {
                $penyumbang = $this->resolveMuzaki($row['npwz'], $row['nama'], $cache, $muzaki);

                foreach ($row['items'] as $item) {
                    Donasi::create([
                        'muzaki_id' => $penyumbang->id,
                        'created_by' => Auth::id(),
                        'batch_id' => $batch->id,
                        'jumlah' => $item['jumlah'],
                        'jenis_dana' => $item['jenis'],
                        'tanggal' => $row['tanggal'],
                        'periode' => $row['periode'] !== '' ? $row['periode'] : null,
                        'metode' => null,
                        'status' => DonationStatusEnum::PENDING,
                        'catatan' => collect([$row['keterangan'], 'Input massal UPZ: '.$muzaki->nama])
                            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                            ->implode("\n"),
                    ]);
                }
            }

            return $batch;
        });

        session()->forget(['massal_rows', 'massal_summary', 'massal_file']);

        User::query()
            ->whereIn('role', [RoleEnum::ADMIN->value, RoleEnum::SUPERADMIN->value])
            ->where('is_active', true)
            ->get()
            ->each(fn (User $admin) => $admin->notify(new KasMasukBatchPendingNotification($batch, Auth::user())));

        return redirect()->route('muzaki-upz.massal.index')
            ->with('success', 'Berhasil mengirim '.$batch->total_transactions.' transaksi (Rp '
                .number_format((float) $batch->total_amount, 0, ',', '.')
                .') ke admin untuk diverifikasi.');
    }

    /**
     * Tandai baris: NPWZ dikenal/belum dan kemungkinan duplikat.
     */
    private function annotateRows($rows)
    {
        $npwzList = $rows->pluck('npwz')->filter(fn ($v) => (string) $v !== '')->unique()->values()->all();

        $knownMuzakis = $npwzList === []
            ? collect()
            : Muzaki::whereIn('npwz', $npwzList)->get()->keyBy('npwz');

        $existingKeys = [];
        $muzakiIds = $knownMuzakis->pluck('id');
        $tanggalList = $rows->pluck('tanggal')->filter()->unique()->values()->all();

        if ($muzakiIds->isNotEmpty() && $tanggalList !== []) {
            $existingKeys = Donasi::whereIn('muzaki_id', $muzakiIds->all())
                ->whereIn('tanggal', $tanggalList)
                ->get(['muzaki_id', 'tanggal', 'jenis_dana', 'jumlah'])
                ->mapWithKeys(fn (Donasi $donasi) => [
                    $donasi->muzaki_id.'|'
                    .$donasi->tanggal->format('Y-m-d').'|'
                    .$donasi->jenis_dana->value.'|'
                    .number_format((float) $donasi->jumlah, 2, '.', '') => true,
                ])
                ->all();
        }

        return $rows->map(function (array $row) use ($knownMuzakis, $existingKeys) {
            $muzaki = $knownMuzakis->get($row['npwz']);
            $row['npwz_known'] = $muzaki !== null;
            $row['muzaki_nama'] = $muzaki?->nama;

            $row['items'] = array_map(function (array $item) use ($muzaki, $row, $existingKeys) {
                $key = $muzaki === null ? null : $muzaki->id.'|'
                    .$row['tanggal'].'|'
                    .$item['jenis'].'|'
                    .number_format($item['jumlah'], 2, '.', '');
                $item['duplikat'] = $key !== null && isset($existingKeys[$key]);

                return $item;
            }, $row['items']);

            return $row;
        });
    }

    /**
     * Resolve muzaki berdasarkan NPWZ; buat baru bila belum terdaftar.
     *
     * @param  array<string, Muzaki>  $cache
     */
    private function resolveMuzaki(string $npwz, string $nama, array &$cache, Muzaki $upzMuzaki): Muzaki
    {
        if (isset($cache[$npwz])) {
            return $cache[$npwz];
        }

        $muzaki = Muzaki::where('npwz', $npwz)->first();

        if (! $muzaki) {
            $muzaki = Muzaki::create([
                'npwz' => $npwz,
                'nama' => Str::limit($nama, 255, ''),
                'jenis' => JenisMuzakiEnum::INDIVIDU,
                'lembaga_instansi' => $upzMuzaki->nama,
            ]);
        }

        return $cache[$npwz] = $muzaki;
    }

    /**
     * Dapatkan record Muzaki untuk user yang sedang login.
     */
    private function getMuzaki(): ?Muzaki
    {
        $user = Auth::user();

        if ($user->muzaki_id && $user->muzaki) {
            return $user->muzaki;
        }

        $muzaki = Muzaki::where('email', $user->email)
            ->orWhere('no_hp', $user->email)
            ->first();

        if ($muzaki && ! $user->muzaki_id) {
            $user->update(['muzaki_id' => $muzaki->id]);
        }

        return $muzaki;
    }
}
