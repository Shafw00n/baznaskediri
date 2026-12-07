<?php

namespace App\Http\Controllers;

use App\Enums\JenisDanaEnum;
use App\Enums\MetodePembayaranEnum;
use App\Enums\PermissionEnum;
use App\Http\Requests\StoreDonasiRequest;
use App\Http\Requests\UpdateDonasiRequest;
use App\Http\Requests\VerifyDonasiRequest;
use App\Models\Donasi;
use App\Models\Muzaki;
use App\Services\DonationService;
use App\Services\FileUploadService;
use Illuminate\Http\Request;

class DonasiController extends Controller
{
    public function __construct(
        private DonationService $donationService,
        private FileUploadService $fileUploadService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Donasi::class);

        $search = trim((string) $request->get('search', ''));
        $status = (string) $request->get('status', '');
        $jenis = (string) $request->get('jenis_dana', '');
        $metode = (string) $request->get('metode', '');
        $dari = (string) $request->get('dari', '');
        $sampai = (string) $request->get('sampai', '');

        $query = Donasi::with(['muzaki', 'verifier']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('muzaki', function ($q) use ($search) {
                    $q->where('nama', 'like', '%' . $search . '%')
                      ->orWhere('npwz', 'like', '%' . $search . '%')
                      ->orWhere('nik', 'like', '%' . $search . '%')
                      ->orWhere('no_hp', 'like', '%' . $search . '%');
                })->orWhere('jenis_dana', 'like', '%' . $search . '%')
                  ->orWhere('jumlah', 'like', '%' . $search . '%')
                  ->orWhere('midtrans_order_id', 'like', '%' . $search . '%');
            });
        }

        if ($status !== '' && \App\Enums\DonationStatusEnum::tryFrom($status)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        if ($metode !== '' && MetodePembayaranEnum::tryFrom($metode)) {
            $query->where('metode', $metode);
        } else {
            $metode = '';
        }

        if (\Illuminate\Support\Carbon::hasFormat($dari, 'Y-m-d')) {
            $query->whereDate('tanggal', '>=', $dari);
        }
        if (\Illuminate\Support\Carbon::hasFormat($sampai, 'Y-m-d')) {
            $query->whereDate('tanggal', '<=', $sampai);
        }

        $jenisQuery = clone $query;

        if ($jenis !== '' && JenisDanaEnum::tryFrom($jenis)) {
            $query->where('jenis_dana', $jenis);
        } else {
            $jenis = '';
        }

        $sort = in_array($request->get('sort'), ['tanggal', 'jumlah', 'status', 'created_at', 'jenis_dana', 'metode'], true)
            ? $request->get('sort') : 'created_at';
        $direction = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $perPage = (int) $request->get('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $summary = (clone $query)
            ->setEagerLoads([])
            ->reorder()
            ->selectRaw(
                'COUNT(*) as transaksi, COALESCE(SUM(jumlah), 0) as total, COALESCE(SUM(CASE WHEN status = ? THEN jumlah ELSE 0 END), 0) as total_approved',
                [Donasi::STATUS_APPROVED]
            )
            ->first();

        $jenisSummary = (clone $jenisQuery)
            ->setEagerLoads([])
            ->reorder()
            ->selectRaw('jenis_dana, COUNT(*) as transaksi, COALESCE(SUM(jumlah), 0) as total')
            ->groupBy('jenis_dana')
            ->get()
            ->mapWithKeys(fn ($row) => [
                ($row->jenis_dana instanceof JenisDanaEnum ? $row->jenis_dana->value : (string) $row->jenis_dana) => [
                    'transaksi' => (int) $row->transaksi,
                    'total' => (float) $row->total,
                ],
            ])
            ->sortByDesc('total')
            ->all();

        $donasis = $query->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $hasFilter = $search !== '' || $status !== '' || $jenis !== '' || $metode !== '' || $dari !== '' || $sampai !== '';

        $jenisOptions = JenisDanaEnum::options();
        $metodeOptions = MetodePembayaranEnum::options();

        return view('donasis.index', compact(
            'donasis', 'sort', 'direction', 'perPage', 'hasFilter', 'summary', 'jenisSummary',
            'search', 'status', 'jenis', 'metode', 'dari', 'sampai',
            'jenisOptions', 'metodeOptions'
        ));
    }

    public function export(Request $request)
    {
        abort_unless($request->user()->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $query = Donasi::with('muzaki');

        $search = trim((string) $request->get('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('muzaki', function ($q) use ($search) {
                    $q->where('nama', 'like', '%'.$search.'%')
                      ->orWhere('npwz', 'like', '%'.$search.'%')
                      ->orWhere('nik', 'like', '%'.$search.'%')
                      ->orWhere('no_hp', 'like', '%'.$search.'%');
                })->orWhere('jenis_dana', 'like', '%'.$search.'%')
                  ->orWhere('jumlah', 'like', '%'.$search.'%')
                  ->orWhere('midtrans_order_id', 'like', '%'.$search.'%');
            });
        }

        if (\App\Enums\DonationStatusEnum::tryFrom((string) $request->get('status'))) {
            $query->where('status', $request->get('status'));
        }
        if (JenisDanaEnum::tryFrom((string) $request->get('jenis_dana'))) {
            $query->where('jenis_dana', $request->get('jenis_dana'));
        }
        if (MetodePembayaranEnum::tryFrom((string) $request->get('metode'))) {
            $query->where('metode', $request->get('metode'));
        }
        if (\Illuminate\Support\Carbon::hasFormat((string) $request->get('dari'), 'Y-m-d')) {
            $query->whereDate('tanggal', '>=', $request->get('dari'));
        }
        if (\Illuminate\Support\Carbon::hasFormat((string) $request->get('sampai'), 'Y-m-d')) {
            $query->whereDate('tanggal', '<=', $request->get('sampai'));
        }

        $query->orderByDesc('tanggal')->orderByDesc('id');

        $filename = 'kas-masuk-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID', 'Tanggal', 'Muzaki', 'Jenis Dana', 'Nominal', 'Metode', 'Status', 'Tanggal Verifikasi']);
            foreach ($query->get() as $d) {
                fputcsv($handle, [
                    $d->id, $d->tanggal?->format('Y-m-d'), $d->muzaki?->nama,
                    $d->jenis_dana?->value, (float) $d->jumlah, $d->metode?->value,
                    $d->status?->value, $d->verified_at?->format('Y-m-d'),
                ]);
            }
            fclose($handle);
        }, $filename);
    }

    public function create()
    {
        $this->authorize('create', Donasi::class);

        $muzakis = Muzaki::query()
            ->orderBy('nama')
            ->get(['id', 'nama', 'npwz']);

        return view('donasis.create', compact('muzakis'));
    }

    public function store(StoreDonasiRequest $request)
    {
        $this->authorize('create', Donasi::class);

        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        if (in_array($data['metode'] ?? null, ['transfer', 'qris', 'tunai'], true)
            && ! $request->hasFile('bukti_file')) {
            return back()
                ->withInput()
                ->withErrors(['bukti_file' => 'Bukti pembayaran wajib diunggah untuk transfer, QRIS, dan tunai.']);
        }

        if ($request->hasFile('bukti_file')) {
            $data['bukti_file'] = $this->fileUploadService->storeDonationProof($request->file('bukti_file'));
        }

        Donasi::create($data);

        return redirect()->route('donasis.index')
                         ->with('success', 'Donasi berhasil ditambahkan. WA terkirim setelah donasi terverifikasi.');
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