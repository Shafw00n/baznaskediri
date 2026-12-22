<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DonationStatusEnum;
use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\Muzaki;
use App\Services\DonationService;
use App\Services\KasMasukBatchImportService;
use App\Support\PiiCrypto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KasMasukBatchController extends Controller
{
    public function __construct(
        private DonationService $donationService,
        private KasMasukBatchImportService $batchImportService
    ) {}

    /**
     * Daftar batch input massal dari Perwakilan Muzaki UPZ & import penghimpunan Admin.
     */
    public function index(Request $request): View
    {
        $this->authorize('verify', Donasi::class);

        $sumber = (string) $request->get('sumber', '');
        if (! in_array($sumber, ['upz', 'admin'], true)) {
            $sumber = '';
        }

        $status = (string) $request->get('status', '');
        if (! in_array($status, [
            DonasiBatch::STATUS_PENDING,
            DonasiBatch::STATUS_PARTIAL,
            DonasiBatch::STATUS_APPROVED,
            DonasiBatch::STATUS_REJECTED,
        ], true)) {
            $status = '';
        }

        $upzId = $request->integer('upz_id') > 0 ? $request->integer('upz_id') : null;
        $keyword = trim((string) $request->string('q'));

        $baseQuery = DonasiBatch::query()
            ->when($sumber === 'upz', fn ($q) => $q->whereNotNull('muzaki_upz_id'))
            ->when($sumber === 'admin', fn ($q) => $q->whereNull('muzaki_upz_id'))
            ->when($upzId !== null, fn ($q) => $q->where('muzaki_upz_id', $upzId))
            ->when($keyword !== '', function ($q) use ($keyword) {
                $idHash = PiiCrypto::hashId($keyword);

                $q->where(function ($sub) use ($keyword, $idHash) {
                    $sub->where('file_name', 'like', '%'.$keyword.'%')
                        ->orWhere('catatan', 'like', '%'.$keyword.'%')
                        ->orWhereHas('uploader', fn ($u) => $u->where('name', 'like', '%'.$keyword.'%'))
                        ->orWhereHas('muzakiUpz', function ($m) use ($keyword, $idHash) {
                            $m->where('nama', 'like', '%'.$keyword.'%')
                                ->orWhere('lembaga_instansi', 'like', '%'.$keyword.'%');
                            if ($idHash !== null) {
                                $m->orWhere('npwz_hash', $idHash);
                            }
                        })
                        ->orWhereHas('donasis.muzaki', function ($dm) use ($keyword, $idHash) {
                            $dm->where('nama', 'like', '%'.$keyword.'%')
                                ->orWhere('lembaga_instansi', 'like', '%'.$keyword.'%');
                            if ($idHash !== null) {
                                $dm->orWhere('npwz_hash', $idHash)
                                    ->orWhere('nik_hash', $idHash);
                            }
                        });
                });
            });

        $rawStatusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [
            'all' => (int) $rawStatusCounts->sum(),
            DonasiBatch::STATUS_PENDING => (int) ($rawStatusCounts[DonasiBatch::STATUS_PENDING] ?? 0),
            DonasiBatch::STATUS_PARTIAL => (int) ($rawStatusCounts[DonasiBatch::STATUS_PARTIAL] ?? 0),
            DonasiBatch::STATUS_APPROVED => (int) ($rawStatusCounts[DonasiBatch::STATUS_APPROVED] ?? 0),
            DonasiBatch::STATUS_REJECTED => (int) ($rawStatusCounts[DonasiBatch::STATUS_REJECTED] ?? 0),
        ];

        $sourceCounts = [
            'upz' => DonasiBatch::whereNotNull('muzaki_upz_id')->count(),
            'admin' => DonasiBatch::whereNull('muzaki_upz_id')->count(),
        ];

        if ($status !== '') {
            $baseQuery->where('status', $status);
        }

        $batches = $baseQuery
            ->with(['uploader:id,name', 'muzakiUpz:id,nama,npwz,lembaga_instansi'])
            ->withCount([
                'donasis as pending_count' => fn ($q) => $q->where('status', DonationStatusEnum::PENDING->value),
                'donasis as approved_count' => fn ($q) => $q->where('status', DonationStatusEnum::APPROVED->value),
                'donasis as rejected_count' => fn ($q) => $q->where('status', DonationStatusEnum::REJECTED->value),
            ])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $pendingDonasisAgg = Donasi::query()
            ->whereNotNull('batch_id')
            ->where('status', DonationStatusEnum::PENDING->value)
            ->selectRaw('COUNT(*) as total_tx, COALESCE(SUM(jumlah), 0) as total_rp')
            ->first();

        $approvedDonasisAmount = (float) Donasi::query()
            ->whereNotNull('batch_id')
            ->where('status', DonationStatusEnum::APPROVED->value)
            ->sum('jumlah');

        $stats = [
            'pending_batches' => DonasiBatch::whereIn('status', [DonasiBatch::STATUS_PENDING, DonasiBatch::STATUS_PARTIAL])->count(),
            'pending_tx' => (int) ($pendingDonasisAgg->total_tx ?? 0),
            'pending_amount' => (float) ($pendingDonasisAgg->total_rp ?? 0),
            'approved_amount' => $approvedDonasisAmount,
        ];

        // Hitung setoran kolektif / satuan non-batch yang dikirim lewat Portal UPZ
        $pendingManualUpzCount = Donasi::query()
            ->whereNull('batch_id')
            ->where('status', DonationStatusEnum::PENDING->value)
            ->whereHas('creator', fn ($q) => $q->where('role', RoleEnum::MUZAKI_UPZ->value))
            ->count();

        $upzIds = DonasiBatch::whereNotNull('muzaki_upz_id')
            ->distinct()
            ->pluck('muzaki_upz_id')
            ->all();

        $upzOptions = $upzIds !== []
            ? Muzaki::whereIn('id', $upzIds)->orderBy('nama')->get(['id', 'nama', 'lembaga_instansi', 'npwz'])
            : collect();

        $hasFilter = $sumber !== '' || $status !== '' || $upzId !== null || $keyword !== '';

        return view('admin.kas-masuk-batch.index', compact(
            'batches',
            'sumber',
            'status',
            'upzId',
            'keyword',
            'statusCounts',
            'sourceCounts',
            'stats',
            'pendingManualUpzCount',
            'upzOptions',
            'hasFilter'
        ));
    }

    /**
     * Detail batch + checklist verifikasi per anggota/muzaki.
     */
    public function show(DonasiBatch $batch): View
    {
        $this->authorize('verify', Donasi::class);

        $batch->load([
            'uploader:id,name',
            'muzakiUpz:id,nama,npwz,lembaga_instansi,no_hp',
            'donasis' => fn ($q) => $q->with([
                'muzaki:id,nama,npwz,nik,no_hp,lembaga_instansi,jenis',
                'verifier:id,name',
            ])->orderBy('id'),
        ]);

        $pendingDonasis = $batch->donasis
            ->where('status', DonationStatusEnum::PENDING)
            ->values();

        $batchStats = [
            'pending_count' => $pendingDonasis->count(),
            'approved_count' => $batch->donasis->where('status', DonationStatusEnum::APPROVED)->count(),
            'rejected_count' => $batch->donasis->where('status', DonationStatusEnum::REJECTED)->count(),
            'approved_amount' => (float) $batch->donasis->where('status', DonationStatusEnum::APPROVED)->sum('jumlah'),
            'pending_amount' => (float) $pendingDonasis->sum('jumlah'),
        ];

        return view('admin.kas-masuk-batch.show', compact('batch', 'pendingDonasis', 'batchStats'));
    }

    /**
     * Verifikasi / tolak baris terpilih pada batch.
     */
    public function verify(Request $request, DonasiBatch $batch): RedirectResponse
    {
        $this->authorize('verify', Donasi::class);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'selected' => ['nullable', 'array'],
            'selected.*' => ['integer'],
            'selected_json' => ['nullable', 'string'],
            'rejection_reason' => ['nullable', 'string', 'max:1000', 'required_if:decision,rejected'],
        ], [
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        $ids = $this->batchImportService->extractSelectedRowNumbers(
            $validated['selected'] ?? null,
            $validated['selected_json'] ?? null
        );

        if ($ids === []) {
            return back()->withErrors(['selected' => 'Centang minimal satu baris terlebih dahulu.']);
        }

        $donasis = $batch->donasis()
            ->whereIn('id', $ids)
            ->where('status', DonationStatusEnum::PENDING->value)
            ->get();

        $processed = 0;
        foreach ($donasis as $donasi) {
            if ($this->donationService->verify($donasi, $validated['decision'], $validated['rejection_reason'] ?? null)) {
                $processed++;
            }
        }

        $this->syncBatchStatus($batch);

        $message = $validated['decision'] === DonationStatusEnum::APPROVED->value
            ? $processed.' transaksi disetujui masuk kas masuk.'
            : $processed.' transaksi ditolak.';

        return redirect()->route('admin.kas-masuk-batch.show', $batch)->with('success', $message);
    }

    /**
     * Sinkronkan status batch dari status seluruh donasinya.
     */
    private function syncBatchStatus(DonasiBatch $batch): void
    {
        $counts = $batch->donasis()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pending = (int) ($counts[DonationStatusEnum::PENDING->value] ?? 0);
        $approved = (int) ($counts[DonationStatusEnum::APPROVED->value] ?? 0);
        $rejected = (int) ($counts[DonationStatusEnum::REJECTED->value] ?? 0);
        $total = $pending + $approved + $rejected;

        $status = DonasiBatch::STATUS_PENDING;

        if ($total > 0 && $pending === 0) {
            $status = $approved > 0 ? DonasiBatch::STATUS_APPROVED : DonasiBatch::STATUS_REJECTED;
        } elseif ($pending < $total) {
            $status = DonasiBatch::STATUS_PARTIAL;
        }

        if ($batch->status !== $status) {
            $batch->update(['status' => $status]);
        }
    }
}
