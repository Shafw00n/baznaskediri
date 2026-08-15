<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPermohonanEnum;
use App\Enums\KategoriMustahikEnum;
use App\Enums\StatusMustahikEnum;
use App\Http\Controllers\Controller;
use App\Models\Mustahik;
use App\Models\Permohonan;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PermohonanController extends Controller
{
    public function __construct(private AuditService $auditService) {}

    public function index(Request $request)
    {
        $permohonans = Permohonan::query()
            ->with('program')
            ->withCount('files')
            ->when($request->filled('status'), function ($query) use ($request) {
                $status = StatusPermohonanEnum::tryFrom($request->string('status'));

                if ($status) {
                    $query->where('status', $status->value);
                }
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('reference_number', 'like', '%' . $request->string('q') . '%')
                        ->orWhere('nama', 'like', '%' . $request->string('q') . '%')
                        ->orWhere('nik', 'like', '%' . $request->string('q') . '%');
                });
            })
            ->when(in_array($request->get('sort'), ['nama', 'status', 'created_at'], true), function ($query) use ($request) {
                $dir = $request->get('dir') === 'asc' ? 'asc' : 'desc';
                $query->orderBy($request->get('sort'), $dir);
            }, function ($query) {
                $query->latest();
            })
            ->paginate(20)
            ->withQueryString();

        $sort = in_array($request->get('sort'), ['nama', 'status', 'created_at'], true) ? $request->get('sort') : 'created_at';
        $direction = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $statuses = collect(StatusPermohonanEnum::cases())
            ->mapWithKeys(fn ($case) => [$case->value => $case->label()]);

        $pendingCount = Permohonan::where('status', StatusPermohonanEnum::PENDING_VERIFIKASI->value)->count();

        return view('admin.permohonan.index', compact('permohonans', 'statuses', 'pendingCount'));
    }

    public function show(Permohonan $permohonan)
    {
        $permohonan->load(['program', 'verifier', 'files']);

        return view('admin.permohonan.show', compact('permohonan'));
    }

    public function verify(Request $request, Permohonan $permohonan)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'rejection_reason' => 'required_if:decision,rejected|nullable|string|max:1000',
        ]);

        $verified = DB::transaction(function () use ($validated, $permohonan) {
            $current = Permohonan::query()
                ->whereKey($permohonan->id)
                ->lockForUpdate()
                ->first();

            if (! $current || ! in_array($current->status->value, [
                StatusPermohonanEnum::PENDING_VERIFIKASI->value,
                StatusPermohonanEnum::VERIFIED->value,
            ], true)) {
                return false;
            }

            $current->status = $validated['decision'] === 'approved'
                ? StatusPermohonanEnum::APPROVED
                : StatusPermohonanEnum::REJECTED;
            $current->verified_by = auth()->id();
            $current->verified_at = now();
            $current->rejection_reason = $validated['decision'] === 'rejected'
                ? $validated['rejection_reason']
                : null;
            $current->save();

            $this->auditService->log('permohonan_verified', $current);

            return true;
        });

        if (! $verified) {
            return back()->with('error', 'Permohonan sudah diverifikasi sebelumnya.');
        }

        return redirect()->route('permohonans.show', $permohonan)
            ->with('success', $validated['decision'] === 'approved'
                ? 'Permohonan berhasil disetujui.'
                : 'Permohonan berhasil ditolak.');
    }

    public function convert(Request $request, Permohonan $permohonan)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'kategori' => ['required', 'in:fakir,miskin,lainnya'],
        ]);

        if ($permohonan->status !== StatusPermohonanEnum::APPROVED) {
            return back()->with('error', 'Hanya permohonan disetujui yang bisa didaftarkan sebagai mustahik.');
        }

        if ($permohonan->mustahik_id) {
            return back()->with('error', 'Permohonan ini sudah terdaftar sebagai mustahik.');
        }

        DB::transaction(function () use ($validated, $permohonan) {
            $mustahik = Mustahik::create([
                'nama' => $permohonan->nama,
                'nik' => $permohonan->nik,
                'no_hp' => $permohonan->no_hp,
                'email' => $permohonan->email,
                'alamat' => $permohonan->alamat,
                'kategori' => $validated['kategori'],
                'status' => StatusMustahikEnum::AKTIF->value,
                'keterangan' => 'Terdaftar dari permohonan '.$permohonan->reference_number,
            ]);

            $permohonan->mustahik_id = $mustahik->id;
            $permohonan->status = StatusPermohonanEnum::PROCESSED->value;
            $permohonan->save();

            $this->auditService->log('permohonan_converted', $permohonan, ['mustahik_id' => $mustahik->id]);
        });

        return redirect()->route('permohonans.show', $permohonan)
            ->with('success', 'Permohonan didaftarkan sebagai mustahik (kategori '.KategoriMustahikEnum::from($validated['kategori'])->label().').');
    }
}