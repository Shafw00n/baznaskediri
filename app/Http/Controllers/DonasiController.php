<?php

namespace App\Http\Controllers;

use App\Enums\PermissionEnum;
use App\Http\Requests\StoreDonasiRequest;
use App\Http\Requests\UpdateDonasiRequest;
use App\Http\Requests\VerifyDonasiRequest;
use App\Models\Donasi;
use App\Models\Muzaki;
use App\Services\DonationService;
use App\Services\FileUploadService;
use App\Services\WaNotificationService;
use Illuminate\Http\Request;

class DonasiController extends Controller
{
    public function __construct(
        private DonationService $donationService,
        private FileUploadService $fileUploadService,
        private WaNotificationService $waNotificationService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Donasi::class);

        $query = Donasi::with('muzaki');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('muzaki', function ($q) use ($search) {
                    $q->where('nama', 'like', '%' . $search . '%');
                })->orWhere('jenis_dana', 'like', '%' . $search . '%')
                  ->orWhere('jumlah', 'like', '%' . $search . '%');
            });
        }

        $sort = in_array($request->get('sort'), ['tanggal', 'jumlah', 'status', 'created_at'], true) ? $request->get('sort') : 'created_at';
        $direction = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $donasis = $query->orderBy($sort, $direction)->paginate(10);

        return view('donasis.index', compact('donasis', 'sort', 'direction'));
    }

    public function export(Request $request)
    {
        abort_unless($request->user()->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $query = Donasi::with('muzaki');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('jenis_dana')) {
            $query->where('jenis_dana', $request->jenis_dana);
        }
        if ($request->has('dari') && $request->has('sampai')) {
            $query->whereBetween('tanggal', [$request->dari, $request->sampai]);
        }

        $filename = 'kas-masuk-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID', 'Tanggal', 'Muzaki', 'Jenis Dana', 'Nominal', 'Metode', 'Status', 'Tanggal Verifikasi']);
            foreach ($query->get() as $d) {
                fputcsv($handle, [
                    $d->id, $d->tanggal?->format('Y-m-d'), $d->muzaki?->nama,
                    $d->jenis_dana?->value, (float) $d->jumlah, $d->metode,
                    $d->status?->value, $d->verified_at?->format('Y-m-d'),
                ]);
            }
            fclose($handle);
        }, $filename);
    }

    public function create()
    {
        $this->authorize('create', Donasi::class);

        $muzakis = Muzaki::all();
        return view('donasis.create', compact('muzakis'));
    }

    public function store(StoreDonasiRequest $request)
    {
        $this->authorize('create', Donasi::class);

        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        if ($request->hasFile('bukti_file')) {
            $data['bukti_file'] = $this->fileUploadService->storeDonationProof($request->file('bukti_file'));
        }

        $donasi = Donasi::create($data);

        if (! empty($donasi->muzaki?->no_hp)) {
            $this->waNotificationService->sendDonationThanks(
                $donasi->muzaki->no_hp,
                $donasi->muzaki->nama,
                (float) $donasi->jumlah,
                $donasi->jenis_dana?->label() ?? $donasi->jenis_dana
            );
        }

        return redirect()->route('donasis.index')
                         ->with('success', 'Donasi berhasil ditambahkan.');
    }

    public function show(Donasi $donasi)
    {
        $this->authorize('view', $donasi);

        return view('donasis.show', compact('donasi'));
    }

    public function edit(Donasi $donasi)
    {
        $this->authorize('update', $donasi);

        $muzakis = Muzaki::all();
        return view('donasis.edit', compact('donasi', 'muzakis'));
    }

    public function update(UpdateDonasiRequest $request, Donasi $donasi)
    {
        $this->authorize('update', $donasi);

        $data = $request->validated();

        if ($request->hasFile('bukti_file')) {
            if ($donasi->bukti_file) {
                $this->fileUploadService->delete($donasi->bukti_file);
            }
            $data['bukti_file'] = $this->fileUploadService->storeDonationProof($request->file('bukti_file'));
        }

        $donasi->update($data);

        return redirect()->route('donasis.index')
                         ->with('success', 'Donasi berhasil diperbarui.');
    }

    public function destroy(Donasi $donasi)
    {
        $this->authorize('delete', $donasi);

        if ($donasi->bukti_file) {
            $this->fileUploadService->delete($donasi->bukti_file);
        }

        $donasi->delete();

        return redirect()->route('donasis.index')
                         ->with('success', 'Donasi berhasil dihapus.');
    }

    public function verify(VerifyDonasiRequest $request, Donasi $donasi)
    {
        $this->authorize('verify', $donasi);

        $decision = $request->validated('decision');

        $updated = $this->donationService->verify(
            $donasi,
            $decision,
            $request->validated('rejection_reason')
        );

        if (! $updated) {
            return response()->json(['message' => 'Donasi sudah diverifikasi.'], 409);
        }

        return redirect()->route('donasis.index')
                         ->with('success', $decision === 'approved'
                             ? 'Donasi berhasil disetujui.'
                             : 'Donasi berhasil ditolak.');
    }
}