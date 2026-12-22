<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KategoriMustahikEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusMustahikEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Http\Controllers\Controller;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Registration;
use App\Models\User;
use App\Services\AuditService;
use App\Support\PiiCrypto;
use App\Support\WilayahKediri;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VerifikasiRegistrasiController extends Controller
{
    public function __construct(private AuditService $auditService) {}

    public function index(Request $request)
    {
        abort_unless($request->user()?->hasPermission(PermissionEnum::VIEW_REGISTRASI), 403);

        $baseQuery = Registration::query()
            ->with(['verifier', 'muzaki', 'mustahik', 'user'])
            ->when($request->filled('status'), function ($query) use ($request) {
                $status = StatusRegistrasiEnum::tryFrom((string) $request->string('status'));

                if ($status) {
                    $query->where('status', $status->value);
                }
            })
            ->when($request->filled('tipe'), function ($query) use ($request) {
                $tipe = (string) $request->string('tipe');

                if ($tipe === 'muzaki') {
                    $query->whereIn('tipe', ['muzaki', 'muzaki_upz']);
                } elseif (in_array($tipe, ['muzaki_upz', 'mustahik'], true)) {
                    $query->where('tipe', $tipe);
                }
            })
            ->when($request->filled('kategori'), function ($query) use ($request) {
                $kategori = (string) $request->string('kategori');

                if (in_array($kategori, ['perorangan', 'lembaga'], true)) {
                    $query->where('kategori', $kategori);
                }
            })
            ->latest();

        $keyword = trim((string) $request->string('q'));

        if ($keyword !== '') {
            // Data pendaftar di kolom `data` dan `nik` terenkripsi, sehingga pencarian nama/instansi dilakukan setelah filter SQL.
            $matched = $baseQuery->get()->filter(function (Registration $reg) use ($keyword) {
                $data = is_array($reg->data) ? $reg->data : [];
                $haystacks = [
                    $reg->kode,
                    $reg->nik,
                    $data['nama_daftar'] ?? null,
                    $data['nama'] ?? null,
                    $data['lembaga_instansi'] ?? null,
                    $data['nama_lembaga'] ?? null,
                    $data['no_hp'] ?? null,
                    $data['email'] ?? null,
                    $data['kelurahan'] ?? null,
                    $data['kecamatan'] ?? null,
                ];

                foreach ($haystacks as $value) {
                    if ($value !== null && $value !== '' && mb_stripos((string) $value, $keyword) !== false) {
                        return true;
                    }
                }

                return false;
            })->values();

            $perPage = 20;
            $page = max(1, (int) $request->integer('page', 1));
            $registrations = (new LengthAwarePaginator(
                $matched->forPage($page, $perPage)->values(),
                $matched->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            ));
        } else {
            $registrations = $baseQuery->paginate(20)->withQueryString();
        }

        $statuses = collect(StatusRegistrasiEnum::cases())
            ->mapWithKeys(fn ($case) => [$case->value => $case->label()]);

        $rawStatusCounts = Registration::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statusCounts = [
            'all' => (int) $rawStatusCounts->sum(),
            StatusRegistrasiEnum::PENDING_VERIFIKASI->value => (int) ($rawStatusCounts[StatusRegistrasiEnum::PENDING_VERIFIKASI->value] ?? 0),
            StatusRegistrasiEnum::APPROVED->value => (int) ($rawStatusCounts[StatusRegistrasiEnum::APPROVED->value] ?? 0),
            StatusRegistrasiEnum::REJECTED->value => (int) ($rawStatusCounts[StatusRegistrasiEnum::REJECTED->value] ?? 0),
        ];

        $pendingCount = $statusCounts[StatusRegistrasiEnum::PENDING_VERIFIKASI->value];

        return view('admin.registrasi.index', compact('registrations', 'statuses', 'statusCounts', 'pendingCount'));
    }

    public function show(Request $request, Registration $registration)
    {
        abort_unless($request->user()?->hasPermission(PermissionEnum::VIEW_REGISTRASI), 403);

        $registration->load(['verifier', 'muzaki', 'mustahik', 'user']);

        $kategoriOptions = KategoriMustahikEnum::options();
        $kecamatanList = WilayahKediri::getKecamatanList();
        $wilayahData = WilayahKediri::DATA;
        $waUrl = $this->buildWhatsAppUrl($registration);

        return view('admin.registrasi.show', compact(
            'registration',
            'kategoriOptions',
            'kecamatanList',
            'wilayahData',
            'waUrl'
        ));
    }

    public function verify(Request $request, Registration $registration)
    {
        abort_unless($request->user()?->hasPermission(PermissionEnum::VERIFY_REGISTRASI), 403);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'alasan_tolak' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
            'kategori' => ['nullable', Rule::enum(KategoriMustahikEnum::class)],
            'desil' => ['nullable', 'integer', 'min:1', 'max:10'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:500'],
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

            $data = is_array($current->data) ? $current->data : [];
            $lembaga = $current->kategori === 'lembaga';

            if (! empty($validated['catatan_verifikasi'])) {
                $data['catatan_verifikasi'] = $validated['catatan_verifikasi'];
            }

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

                $resolvedKategori = $validated['kategori']
                    ?? ($lembaga ? KategoriMustahikEnum::LAINNYA->value : KategoriMustahikEnum::MISKIN->value);
                $resolvedDesil = isset($validated['desil']) ? (int) $validated['desil'] : null;

                $kecamatanName = ! empty($validated['kecamatan'])
                    ? trim((string) $validated['kecamatan'])
                    : ($data['kecamatan'] ?? null);

                $rawKelurahan = ! empty($validated['kelurahan'])
                    ? trim((string) $validated['kelurahan'])
                    : ($data['kelurahan'] ?? null);

                if ($kecamatanName) {
                    $data['kecamatan'] = $kecamatanName;
                }
                if ($rawKelurahan && ! ctype_digit((string) $rawKelurahan)) {
                    $data['kelurahan'] = $rawKelurahan;
                }

                if ($mustahik) {
                    if ($mustahik->trashed()) {
                        $mustahik->restore();
                    }

                    $kelurahanName = $rawKelurahan && ! ctype_digit((string) $rawKelurahan)
                        ? $rawKelurahan
                        : $mustahik->kelurahan;

                    $mustahik->update(array_filter([
                        'nama' => $data['nama_daftar'],
                        'no_hp' => $data['no_hp'] ?? null,
                        'email' => $data['email'] ?? null,
                        'alamat' => $data['alamat'] ?? null,
                        'kecamatan' => $kecamatanName ?? $mustahik->kecamatan,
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
                        'kategori' => $resolvedKategori,
                        'desil' => $resolvedDesil ?? $mustahik->desil,
                        'status' => StatusMustahikEnum::AKTIF->value,
                    ], fn ($v) => $v !== null));
                } else {
                    $kelurahanName = $rawKelurahan && ! ctype_digit((string) $rawKelurahan)
                        ? $rawKelurahan
                        : null;

                    $mustahik = Mustahik::create([
                        'nama' => $data['nama_daftar'],
                        'nik' => $nik,
                        'no_hp' => $data['no_hp'] ?? null,
                        'email' => $data['email'] ?? null,
                        'alamat' => $data['alamat'] ?? null,
                        'kecamatan' => $kecamatanName,
                        'kelurahan' => $kelurahanName,
                        'rt' => $data['rt'] ?? null,
                        'rw' => $data['rw'] ?? null,
                        'pekerjaan' => $data['pekerjaan'] ?? null,
                        'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                        'tempat_lahir' => $data['tempat_lahir'] ?? null,
                        'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                        'kontak' => $data['nama_pimpinan'] ?? null,
                        'dokumen_persyaratan' => ! empty($data['dokumen']) && is_array($data['dokumen']) ? $data['dokumen'] : null,
                        'kategori' => $resolvedKategori,
                        'desil' => $resolvedDesil,
                        'status' => StatusMustahikEnum::AKTIF->value,
                        'keterangan' => 'Terdaftar via registrasi ' . $current->kode
                            . (! empty($validated['catatan_verifikasi']) ? ' (' . $validated['catatan_verifikasi'] . ')' : ''),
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

            $current->data = $data;
            $current->status = StatusRegistrasiEnum::APPROVED;
            $current->verified_by = auth()->id();
            $current->verified_at = now();
            $current->save();

            $this->auditService->log('registrasi_approved', $current, [
                'kategori_mustahik' => $validated['kategori'] ?? null,
                'desil' => $validated['desil'] ?? null,
            ]);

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

    private function buildWhatsAppUrl(Registration $registration): ?string
    {
        $data = is_array($registration->data) ? $registration->data : [];
        $digits = preg_replace('/\D+/', '', (string) ($data['no_hp'] ?? ''));

        if ($digits === '' || strlen($digits) < 9) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }

        $nama = $data['nama_daftar'] ?? ($data['nama'] ?? 'Bapak/Ibu');

        if ($registration->status === StatusRegistrasiEnum::APPROVED) {
            $nrmInfo = $registration->mustahik?->nrm
                ? " Nomor Registrasi Mustahik (NRM) Anda: *{$registration->mustahik->nrm}*."
                : '';
            $message = "Assalamu'alaikum {$nama}, pendaftaran Anda di BAZNAS Kota Kediri dengan kode *{$registration->kode}* telah *DISETUJUI* dan aktif dalam sistem.{$nrmInfo} Terima kasih.";
        } elseif ($registration->status === StatusRegistrasiEnum::REJECTED) {
            $reason = $registration->alasan_tolak ?: '-';
            $message = "Assalamu'alaikum {$nama}, mohon maaf pendaftaran Anda di BAZNAS Kota Kediri dengan kode *{$registration->kode}* belum dapat disetujui. Alasan: {$reason}. Silakan hubungi petugas kami untuk informasi lebih lanjut.";
        } else {
            $message = "Assalamu'alaikum {$nama}, kami dari BAZNAS Kota Kediri menindaklanjuti pendaftaran dengan kode *{$registration->kode}* yang sedang dalam tahap verifikasi.";
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }
}
