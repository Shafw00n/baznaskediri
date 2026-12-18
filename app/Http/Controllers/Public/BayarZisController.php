<?php

namespace App\Http\Controllers\Public;

use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\MetodePembayaranEnum;
use App\Http\Controllers\Controller;
use App\Models\Donasi;
use App\Models\LandingPageSetting;
use App\Models\Muzaki;
use App\Models\User;
use App\Notifications\DonasiPendingNotification;
use App\Services\FileUploadService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BayarZisController extends Controller
{
    public function __construct(
        private FileUploadService $fileUploadService,
        private MidtransService $midtransService
    ) {}

    /**
     * Tampilkan formulir pembayaran ZIS publik / front end.
     */
    public function index(Request $request)
    {
        $settings = LandingPageSetting::allAsArray();
        $selectedJenis = $request->query('jenis', 'zakat_maal');
        $nominal = $request->query('nominal');

        $jenisOptions = [
            'zakat_maal' => [
                'label' => 'Zakat Maal',
                'desc' => 'Zakat atas simpanan, emas, tabungan, perdagangan (2.5%)',
                'badge' => '2.5% Harta',
                'icon' => 'cash',
            ],
            'zakat_fitrah' => [
                'label' => 'Zakat Fitrah',
                'desc' => 'Zakat jiwa yang ditunaikan di bulan Ramadhan (Rp 45.000 / jiwa)',
                'badge' => 'Per Jiwa',
                'icon' => 'wheat',
            ],
            'ist' => [
                'label' => 'Infaq Sedekah Terikat (IST)',
                'desc' => 'Infaq/sedekah untuk program atau mustahik tertentu yang ditentukan donatur',
                'badge' => 'Program Khusus',
                'icon' => 'heart-handshake',
            ],
            'istt' => [
                'label' => 'Infaq Sedekah Tidak Terikat (ISTT)',
                'desc' => 'Infaq/sedekah umum untuk kemaslahatan umat tanpa pengikatan program',
                'badge' => 'Umum',
                'icon' => 'coins',
            ],
            'dskl' => [
                'label' => 'DSKL (Dana Sosial Keagamaan Lainnya)',
                'desc' => 'CSR perusahaan, dana sosial, warisan, fidyah, denda keagamaan',
                'badge' => 'Sosial Keagamaan',
                'icon' => 'building-bank',
            ],
            'fidyah' => [
                'label' => 'Fidyah',
                'desc' => 'Pengganti puasa bagi yang berhalangan tetap (Rp 30.000 / hari)',
                'badge' => 'Per Hari',
                'icon' => 'calendar',
            ],
        ];

        return view('public.bayar-zis.index', compact('settings', 'selectedJenis', 'nominal', 'jenisOptions'));
    }

    /**
     * Proses pembayaran ZIS dari front end.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jenis_dana' => ['required', Rule::enum(JenisDanaEnum::class)],
            'jumlah' => 'required|numeric|min:5000',
            'metode' => 'required|string|in:transfer,qris,tunai,midtrans',
            'is_anonim' => 'nullable|boolean',
            'nama' => 'nullable|string|max:255',
            'no_hp' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'nik' => 'nullable|string|max:16',
            'alamat' => 'nullable|string|max:500',
            'catatan' => 'nullable|string|max:500',
            'bukti_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:3072',
        ], [
            'jenis_dana.required' => 'Pilih jenis transaksi ZIS terlebih dahulu.',
            'jumlah.required' => 'Nominal pembayaran wajib diisi.',
            'jumlah.min' => 'Nominal minimal pembayaran adalah Rp 5.000.',
            'metode.required' => 'Pilih metode pembayaran.',
            'catatan.max' => 'Doa / catatan khusus maksimal 500 karakter.',
        ]);

        $isMidtrans = $validated['metode'] === MetodePembayaranEnum::MIDTRANS->value;

        [$donasi, $muzaki] = DB::transaction(function () use ($request, $validated, $isMidtrans) {
            $isAnonim = $request->boolean('is_anonim') || empty(trim($validated['nama'] ?? ''));

            if ($isAnonim) {
                // Otomatis default jadi nama Hamba Allah di data muzaki
                $muzaki = Muzaki::firstOrCreate(
                    ['nama' => 'HAMBA ALLOH (PERORANGAN)'],
                    [
                        'jenis' => 'individu',
                        'npwz' => '357130010000008',
                        'alamat' => 'Kota Kediri',
                        'is_active' => true,
                    ]
                );
            } else {
                $nama = trim($validated['nama']);
                $muzaki = null;

                if (!empty($validated['nik'])) {
                    $muzaki = Muzaki::whereNik($validated['nik'])->first();
                }

                if (!$muzaki && !empty($validated['no_hp'])) {
                    $muzaki = Muzaki::whereNoHp($validated['no_hp'])
                        ->where('nama', $nama)
                        ->first();
                }

                if (!$muzaki) {
                    $muzaki = Muzaki::create([
                        'nama' => $nama,
                        'jenis' => 'individu',
                        'nik' => $validated['nik'] ?? null,
                        'no_hp' => $validated['no_hp'] ?? null,
                        'email' => $validated['email'] ?? null,
                        'alamat' => $validated['alamat'] ?? null,
                        'alamat_rumah' => $validated['alamat'] ?? null,
                        'is_active' => true,
                    ]);
                }
            }

            // Simpan bukti transfer jika diunggah
            $buktiPath = null;
            if ($request->hasFile('bukti_file')) {
                $buktiPath = $this->fileUploadService->storeDonationProof($request->file('bukti_file'));
            }

            // Untuk metode Midtrans wajib PENDING dulu sampai terverifikasi lewat webhook/sync.
            // Metode non-Midtrans langsung APPROVED sesuai alur kas masuk publik.
            $status = $isMidtrans
                ? DonationStatusEnum::PENDING
                : DonationStatusEnum::APPROVED;

            $donasi = Donasi::create([
                'muzaki_id' => $muzaki->id,
                'jumlah' => $validated['jumlah'],
                'jenis_dana' => $validated['jenis_dana'],
                'tanggal' => now()->toDateString(),
                'metode' => $validated['metode'],
                'bukti_file' => $buktiPath,
                'status' => $status,
                'catatan' => $validated['catatan'] ?? null,
                'verified_at' => $status === DonationStatusEnum::APPROVED ? now() : null,
            ]);

            if (! $isMidtrans) {
                User::query()
                    ->where('role', 'admin')
                    ->where('is_active', true)
                    ->get()
                    ->each(fn (User $admin) => $admin->notify(new DonasiPendingNotification($donasi, null)));
            }

            return [$donasi, $muzaki];
        });

        if ($isMidtrans) {
            $callbackUrl = $donasi->successUrl();
            $snapResult = $this->midtransService->createSnapRedirect(
                $donasi,
                [
                    'first_name' => $muzaki->nama,
                    'email' => $validated['email'] ?? $muzaki->email,
                    'phone' => $validated['no_hp'] ?? $muzaki->no_hp,
                ],
                [
                    'finish' => $callbackUrl,
                    'unfinish' => $callbackUrl,
                    'error' => $callbackUrl,
                ]
            );

            if ($snapResult['ok'] && ! empty($snapResult['redirect_url'])) {
                return redirect()->away($snapResult['redirect_url']);
            }

            if (($snapResult['outcome'] ?? null) === 'deleted') {
                return back()->withInput()->with('error', $snapResult['message'] ?? 'Gagal membuat transaksi Midtrans. Silakan coba lagi.');
            }

            $flashType = ($snapResult['outcome'] ?? null) === 'approved' ? 'success' : 'error';

            return redirect()->to($donasi->successUrl())
                ->with($flashType, $snapResult['message'] ?? 'Silakan periksa status pembayaran Anda.');
        }

        return redirect()->to($donasi->successUrl())
            ->with('success', 'Alhamdulillah! Pembayaran ZIS Anda berhasil dicatat.');
    }

    /**
     * Tampilan tanda terima / sukses bayar ZIS.
     */
    public function success(Donasi $donasi, string $token)
    {
        abort_unless(hash_equals($donasi->receiptToken(), $token), 404);

        if (
            $donasi->metode === MetodePembayaranEnum::MIDTRANS
            && $donasi->status === DonationStatusEnum::PENDING
            && $donasi->midtrans_order_id
        ) {
            $this->midtransService->syncDonation($donasi);
            $donasi->refresh();
        }

        $donasi->load('muzaki');
        $settings = LandingPageSetting::allAsArray();

        return view('public.bayar-zis.success', compact('donasi', 'settings'));
    }
}
