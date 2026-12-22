<?php

namespace App\Http\Controllers\MuzakiUpz;

use App\Enums\DonationStatusEnum;
use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Models\DonasiBatch;
use App\Models\Muzaki;
use App\Models\User;
use App\Notifications\KasMasukBatchPendingNotification;
use App\Services\KasMasukBatchImportService;
use App\Services\KasMasukTemplateWriter;
use App\Support\PiiCrypto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KasMasukMassalController extends Controller
{
    private const SESSION_KEY = 'upz_kas_masuk_massal';

    public function __construct(
        private KasMasukBatchImportService $batchImportService,
        private KasMasukTemplateWriter $templateWriter
    ) {}

    private function ensureLembaga(): Muzaki
    {
        $muzaki = $this->getMuzaki();
        abort_unless($muzaki && $muzaki->isLembaga(), 403, 'Fitur Input Massal hanya tersedia untuk akun Muzaki Lembaga / Instansi (UPZ).');

        return $muzaki;
    }

    /**
     * Halaman input massal kas masuk + riwayat batch UPZ.
     */
    public function index(): View
    {
        $user = Auth::user();
        $muzaki = $this->ensureLembaga();

        return view('muzaki-upz.kas-masuk-massal', [
            'user' => $user,
            'muzaki' => $muzaki,
            'batches' => $this->recentBatchesFor($user, $muzaki),
            'preview' => null,
        ]);
    }

    /**
     * Rincian status verifikasi per anggota sekantor pada sebuah batch milik UPZ.
     */
    public function show(DonasiBatch $batch): View
    {
        $user = Auth::user();
        $muzaki = $this->ensureLembaga();

        abort_unless(
            (int) $batch->uploaded_by === (int) $user->id || (int) $batch->muzaki_upz_id === (int) $muzaki->id,
            403
        );

        $batch->load([
            'uploader:id,name',
            'muzakiUpz:id,nama,npwz,lembaga_instansi',
            'donasis' => fn ($q) => $q->with(['muzaki:id,nama,npwz,lembaga_instansi', 'verifier:id,name'])->orderBy('id'),
        ]);

        return view('muzaki-upz.kas-masuk-massal-show', compact('user', 'muzaki', 'batch'));
    }

    /**
     * Download template Excel kosong.
     */
    public function template(): StreamedResponse
    {
        $this->ensureLembaga();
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
        $muzaki = $this->ensureLembaga();

        try {
            $preview = $this->batchImportService->parseAndStage(
                $request->file('file'),
                $user,
                self::SESSION_KEY,
                $muzaki
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()])->withInput();
        }

        return view('muzaki-upz.kas-masuk-massal', [
            'user' => $user,
            'muzaki' => $muzaki,
            'batches' => $this->recentBatchesFor($user, $muzaki),
            'preview' => $preview,
        ]);
    }

    /**
     * Simpan baris terpilih menjadi donasi pending + batch.
     */
    public function commit(Request $request): RedirectResponse
    {
        $muzaki = $this->ensureLembaga();

        $validated = $request->validate([
            'selected' => ['nullable', 'array'],
            'selected.*' => ['integer'],
            'selected_json' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $selectedRows = $this->batchImportService->extractSelectedRowNumbers(
            $validated['selected'] ?? null,
            $validated['selected_json'] ?? null
        );
        if ($selectedRows === []) {
            return back()->withErrors(['selected' => 'Centang minimal satu baris yang ingin dikirim.']);
        }

        try {
            $result = $this->batchImportService->commitStaged(
                self::SESSION_KEY,
                $selectedRows,
                Auth::user(),
                [
                    'upz_muzaki' => $muzaki,
                    'status' => DonationStatusEnum::PENDING,
                    'metode' => null,
                    'catatan' => $validated['catatan'] ?? null,
                    'catatan_suffix' => 'Input massal UPZ: '.$muzaki->nama,
                ]
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['selected' => $e->getMessage()]);
        }

        if ($result === null) {
            return redirect()->route('muzaki-upz.massal.index')
                ->withErrors(['file' => 'Sesi upload sudah berakhir. Silakan upload ulang file Anda.']);
        }

        $batch = $result['batch'];

        User::notificationRecipientsForPermission(PermissionEnum::VERIFY_DONASI)
            ->each(fn (User $verifier) => $verifier->notify(new KasMasukBatchPendingNotification($batch, Auth::user())));

        return redirect()->route('muzaki-upz.massal.index')
            ->with('success', 'Berhasil mengirim '.$batch->total_transactions.' transaksi (Rp '
                .number_format((float) $batch->total_amount, 0, ',', '.')
                .') ke admin untuk diverifikasi.');
    }

    /**
     * @return Collection<int, DonasiBatch>
     */
    private function recentBatchesFor(User $user, Muzaki $muzaki): Collection
    {
        return DonasiBatch::query()
            ->where(function ($q) use ($user, $muzaki) {
                $q->where('uploaded_by', $user->id)
                    ->orWhere('muzaki_upz_id', $muzaki->id);
            })
            ->withCount([
                'donasis as pending_count' => fn ($q) => $q->where('status', DonationStatusEnum::PENDING->value),
                'donasis as approved_count' => fn ($q) => $q->where('status', DonationStatusEnum::APPROVED->value),
                'donasis as rejected_count' => fn ($q) => $q->where('status', DonationStatusEnum::REJECTED->value),
            ])
            ->latest()
            ->take(10)
            ->get();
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

        $emailHash = PiiCrypto::hashEmail($user->email);
        $phoneHash = PiiCrypto::hashPhone($user->email);

        $muzaki = Muzaki::query()
            ->where(function ($q) use ($emailHash, $phoneHash) {
                if ($emailHash !== null) {
                    $q->where('email_hash', $emailHash);
                }
                if ($phoneHash !== null) {
                    $q->orWhere('no_hp_hash', $phoneHash);
                }
            })
            ->first();

        if ($muzaki && ! $user->muzaki_id) {
            $user->update(['muzaki_id' => $muzaki->id]);
        }

        return $muzaki;
    }
}
