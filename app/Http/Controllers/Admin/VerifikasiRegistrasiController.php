<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KategoriMustahikEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusMustahikEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Http\Controllers\Controller;
use App\Models\Muzaki;
use App\Models\Mustahik;
use App\Models\Registration;
use App\Models\User;
use App\Services\AuditService;
use App\Support\PiiCrypto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerifikasiRegistrasiController extends Controller
{
    public function __construct(private AuditService $auditService) {}

    public function index(Request $request)
    {
        abort_unless($request->user()?->hasPermission(PermissionEnum::VIEW_REGISTRASI), 403);

        $registrations = Registration::query()
            ->with('verifier')
            ->when($request->filled('status'), function ($query) use ($request) {
                $status = StatusRegistrasiEnum::tryFrom($request->string('status'));

                if ($status) {
                    $query->where('status', $status->value);
                }
            })
            ->when($request->filled('tipe'), function ($query) use ($request) {
                $query->where('tipe', $request->string('tipe'));
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = (string) $request->string('q');
                $idHash = PiiCrypto::hashId($keyword);

                $query->where(function ($sub) use ($keyword, $idHash) {
                    $sub->where('kode', 'like', '%' . $keyword . '%');
                    if ($idHash !== null) {
                        $sub->orWhere('nik_hash', $idHash);
                    }
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $statuses = collect(StatusRegistrasiEnum::cases())
            ->mapWithKeys(fn ($case) => [$case->value => $case->label()]);

        $pendingCount = Registration::where('status', StatusRegistrasiEnum::PENDING_VERIFIKASI->value)->count();

        return view('admin.registrasi.index', compact('registrations', 'statuses', 'pendingCount'));
    }

    public function show(Request $request, Registration $registration)
    {
        abort_unless($request->user()?->hasPermission(PermissionEnum::VIEW_REGISTRASI), 403);

        $registration->load(['verifier', 'muzaki', 'mustahik']);

        return view('admin.registrasi.show', compact('registration'));
    }

    public function verify(Request $request, Registration $registration)
    {
        abort_unless($request->user()?->hasPermission(PermissionEnum::VERIFY_REGISTRASI), 403);

        $validated = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'alasan_tolak' => 'required_if:decision,rejected|nullable|string|max:1000',
        ]);

        $verified = DB::transaction(function () use ($validated, $registration) {
            $current = Registration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->first();

            if (! $current || $current->status !== StatusRegistrasiEnum::PENDING_VERIFIKASI) {
                return false;
            }

            if ($validated['decision'] === 'rejected') {
                $current->status = StatusRegistrasiEnum::REJECTED;
                $current->alasan_tolak = $validated['alasan_tolak'];
                $current->verified_by = auth()->id();
                $current->verified_at = now();
                $current->save();

                $this->auditService->log('registrasi_rejected', $current);

                return true;
            }

            $data = $current->data;
            $lembaga = $current->kategori === 'lembaga';

            if ($current->tipe === 'muzaki_upz') {
                $lembagaNama = ! empty($data['lembaga_instansi']) ? trim((string) $data['lembaga_instansi']) : null;
                $isLembagaAccount = $lembaga || $lembagaNama !== null;
                $picNama = $data['nama_daftar'] ?? ($data['nama'] ?? 'Muzaki');

                $muzaki = Muzaki::create([
                    'nama' => $isLembagaAccount ? ($lembagaNama ?: $picNama) : $picNama,
                    'jenis' => $isLembagaAccount ? 'lembaga' : 'individu',
                    'kontak' => $isLembagaAccount ? $picNama : null,
                    'nik' => $data['nik'] ?? null,
                    'nip' => $isLembagaAccount ? ($data['nip'] ?? null) : null,
                    'npwp' => $data['npwp'] ?? null,
                    'no_hp' => $data['no_hp'] ?? null,
                    'email' => $data['email'] ?? null,
                    'alamat' => $data['alamat_rumah'] ?? ($data['alamat'] ?? null),
                    'alamat_rumah' => $data['alamat_rumah'] ?? ($data['alamat'] ?? null),
                    'lembaga_instansi' => $isLembagaAccount ? ($lembagaNama ?: $picNama) : null,
                    'tempat_lahir' => $data['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                    'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                    'is_active' => true,
                ]);

                // Buat akun login User untuk portal Muzaki (Perorangan maupun Lembaga/UPZ)
                User::create([
                    'name' => $picNama,
                    'email' => $muzaki->email,
                    'password' => $data['password_hash'] ?? bcrypt(str()->random(12)),
                    'role' => RoleEnum::MUZAKI_UPZ,
                    'muzaki_id' => $muzaki->id,
                    'is_active' => true,
                ]);

                $current->muzaki_id = $muzaki->id;
            } elseif ($current->tipe === 'muzaki') {
                $muzaki = Muzaki::create([
                    'nama' => $data['nama_daftar'],
                    'jenis' => $lembaga ? 'lembaga' : 'individu',
                    'nik' => $data['nik'] ?? null,
                    'npwp' => $data['npwp'] ?? null,
                    'no_hp' => $data['no_hp'] ?? null,
                    'email' => $data['email'] ?? null,
                    'alamat' => $data['alamat'] ?? null,
                    'kontak' => $data['nama_pimpinan'] ?? null,
                    'tempat_lahir' => $data['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                    'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                    'is_active' => true,
                ]);
                $current->muzaki_id = $muzaki->id;
            } else {
                $nik = $current->nik ?? ($data['nik'] ?? null);
                $mustahik = $nik
                    ? Mustahik::withTrashed()->whereNik($nik)->first()
                    : null;

                if ($mustahik) {
                    if ($mustahik->trashed()) {
                        $mustahik->restore();
                    }

                    $kelurahanName = ! empty($data['kelurahan']) && ! ctype_digit((string) $data['kelurahan'])
                        ? $data['kelurahan']
                        : $mustahik->kelurahan;

                    $mustahik->update(array_filter([
                        'nama' => $data['nama_daftar'],
                        'no_hp' => $data['no_hp'] ?? null,
                        'email' => $data['email'] ?? null,
                        'alamat' => $data['alamat'] ?? null,
                        'kecamatan' => $data['kecamatan'] ?? null,
                        'kelurahan' => $kelurahanName,
                        'rt' => $data['rt'] ?? null,
                        'rw' => $data['rw'] ?? null,
                        'pekerjaan' => $data['pekerjaan'] ?? null,
                        'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                        'tempat_lahir' => $data['tempat_lahir'] ?? null,
                        'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                        'kontak' => $data['nama_pimpinan'] ?? null,
                        'dokumen_persyaratan' => ! empty($data['dokumen']) && is_array($data['dokumen'])
                            ? array_merge($mustahik->dokumen_persyaratan ?? [], $data['dokumen'])
                            : null,
                        'kategori' => $lembaga ? KategoriMustahikEnum::LAINNYA->value : KategoriMustahikEnum::MISKIN->value,
                        'status' => StatusMustahikEnum::AKTIF->value,
                    ], fn ($v) => $v !== null));
                } else {
                    $kelurahanName = ! empty($data['kelurahan']) && ! ctype_digit((string) $data['kelurahan'])
                        ? $data['kelurahan']
                        : null;

                    $mustahik = Mustahik::create([
                        'nama' => $data['nama_daftar'],
                        'nik' => $nik,
                        'no_hp' => $data['no_hp'] ?? null,
                        'email' => $data['email'] ?? null,
                        'alamat' => $data['alamat'] ?? null,
                        'kecamatan' => $data['kecamatan'] ?? null,
                        'kelurahan' => $kelurahanName,
                        'rt' => $data['rt'] ?? null,
                        'rw' => $data['rw'] ?? null,
                        'pekerjaan' => $data['pekerjaan'] ?? null,
                        'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                        'tempat_lahir' => $data['tempat_lahir'] ?? null,
                        'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                        'kontak' => $data['nama_pimpinan'] ?? null,
                        'dokumen_persyaratan' => ! empty($data['dokumen']) && is_array($data['dokumen']) ? $data['dokumen'] : null,
                        'kategori' => $lembaga ? KategoriMustahikEnum::LAINNYA->value : KategoriMustahikEnum::MISKIN->value,
                        'status' => StatusMustahikEnum::AKTIF->value,
                        'keterangan' => 'Terdaftar via registrasi ' . $current->kode,
                    ]);
                }

                $current->mustahik_id = $mustahik->id;

                if ($current->user_id) {
                    User::whereKey($current->user_id)->update(['mustahik_id' => $mustahik->id]);
                } elseif (! empty($data['email'])) {
                    User::where('role', RoleEnum::MUSTAHIK)
                        ->where('email', $data['email'])
                        ->whereNull('mustahik_id')
                        ->update(['mustahik_id' => $mustahik->id]);
                }
            }

            $current->status = StatusRegistrasiEnum::APPROVED;
            $current->verified_by = auth()->id();
            $current->verified_at = now();
            $current->save();

            $this->auditService->log('registrasi_approved', $current);

            return true;
        });

        if (! $verified) {
            return back()->with('error', 'Pendaftaran sudah diproses sebelumnya.');
        }

        return redirect()->route('verifikasi.registrasi.show', $registration)
            ->with('success', $validated['decision'] === 'approved'
                ? 'Pendaftaran disetujui dan data masuk ke daftar muzaki/mustahik.'
                : 'Pendaftaran ditolak.');
    }
}