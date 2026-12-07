<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DonationStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Services\DonationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KasMasukBatchController extends Controller
{
    public function __construct(
        private DonationService $donationService
    ) {}

    /**
     * Daftar batch input massal dari Muzaki UPZ.
     */
    public function index(Request $request): View
    {
        $this->authorize('verify', Donasi::class);

        $query = DonasiBatch::query()
            ->with(['uploader:id,name', 'muzakiUpz:id,nama,npwz'])
            ->withCount([
                'donasis as pending_count' => fn ($q) => $q->where('status', DonationStatusEnum::PENDING->value),
                'donasis as approved_count' => fn ($q) => $q->where('status', DonationStatusEnum::APPROVED->value),
                'donasis as rejected_count' => fn ($q) => $q->where('status', DonationStatusEnum::REJECTED->value),
            ]);

        if ($request->filled('status')) {
            $status = (string) $request->string('status');
            if (in_array($status, [DonasiBatch::STATUS_PENDING, DonasiBatch::STATUS_PARTIAL, DonasiBatch::STATUS_APPROVED, DonasiBatch::STATUS_REJECTED], true)) {
                $query->where('status', $status);
            }
        }

        if ($request->filled('q')) {
            $keyword = trim((string) $request->string('q'));
            $query->where(function ($q) use ($keyword) {
                $q->where('file_name', 'like', '%'.$keyword.'%')
                    ->orWhereHas('muzakiUpz', fn ($m) => $m->where('nama', 'like', '%'.$keyword.'%'));
            });
        }

        $batches = $query->latest()->paginate(15)->withQueryString();

        return view('admin.kas-masuk-batch.index', compact('batches'));
    }

    /**
     * Detail batch + checklist verifikasi per baris.
     */
    public function show(DonasiBatch $batch): View
    {
        $this->authorize('verify', Donasi::class);

        $batch->load([
            'uploader:id,name',
            'muzakiUpz:id,nama,npwz',
            'donasis' => fn ($q) => $q->with('muzaki:id,nama,npwz')->orderBy('id'),
        ]);

        $pendingDonasis = $batch->donasis
            ->where('status', DonationStatusEnum::PENDING)
            ->values();

        return view('admin.kas-masuk-batch.show', compact('batch', 'pendingDonasis'));
    }

    /**
     * Verifikasi / tolak baris terpilih pada batch.
     */
    public function verify(Request $request, DonasiBatch $batch): RedirectResponse
    {
        $this->authorize('verify', Donasi::class);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'selected' => ['required', 'array', 'min:1'],
            'selected.*' => ['integer'],
            'rejection_reason' => ['nullable', 'string', 'max:1000', 'required_if:decision,rejected'],
        ], [
            'selected.required' => 'Centang minimal satu baris terlebih dahulu.',
            'selected.min' => 'Centang minimal satu baris terlebih dahulu.',
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        $ids = array_map('intval', $validated['selected']);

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
