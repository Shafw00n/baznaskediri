<?php

namespace App\Services;

use App\Enums\DonationStatusEnum;
use App\Enums\MetodePembayaranEnum;
use App\Models\Donasi;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct(
        private DonationService $donationService
    ) {}

    public function configure(): void
    {
        MidtransConfig::$serverKey = (string) config('midtrans.server_key');
        MidtransConfig::$isProduction = (bool) config('midtrans.is_production');
        MidtransConfig::$isSanitized = true;
        MidtransConfig::$is3ds = true;
    }

    /**
     * Buat transaksi Midtrans Snap untuk sebuah donasi pending dan kembalikan redirect_url.
     *
     * @param  array{first_name: string, email?: ?string, phone?: ?string}  $customerDetails
     * @param  array{finish: string, unfinish: string, error: string}  $callbacks
     * @return array{ok: bool, redirect_url?: string, outcome?: 'approved'|'rejected'|'pending'|'deleted', message?: string}
     */
    public function createSnapRedirect(Donasi $donasi, array $customerDetails, array $callbacks): array
    {
        $this->configure();

        $grossAmount = (int) round((float) $donasi->jumlah);
        $orderId = 'ZIS-' . $donasi->id . '-' . strtoupper(Str::random(8));

        $customer = $this->sanitizeCustomerDetails($customerDetails);

        try {
            $donasi->midtrans_order_id = $orderId;
            $donasi->save();

            $snap = Snap::createTransaction([
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $grossAmount,
                ],
                'expiry' => [
                    'start_time' => now()->format('Y-m-d H:i:s O'),
                    'unit' => 'minutes',
                    'duration' => max(1, (int) config('midtrans.expiry_minutes', 15)),
                ],
                'item_details' => [[
                    'id' => $donasi->jenis_dana->value,
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => Str::limit($donasi->jenis_dana->label(), 45, ''),
                ]],
                'customer_details' => $customer,
                'callbacks' => $callbacks,
            ]);

            return [
                'ok' => true,
                'redirect_url' => (string) $snap->redirect_url,
            ];
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap gagal dibuat', [
                'donasi_id' => $donasi->id,
                'order_id' => $orderId,
                'message' => $e->getMessage(),
            ]);

            return $this->recoverAfterSnapFailure($donasi, $orderId);
        }
    }

    /**
     * Sinkronkan status satu transaksi Midtrans pending dengan API Midtrans.
     */
    public function syncDonation(Donasi $donasi): ?string
    {
        if (
            $donasi->status !== DonationStatusEnum::PENDING
            || $donasi->metode !== MetodePembayaranEnum::MIDTRANS
            || empty($donasi->midtrans_order_id)
        ) {
            return null;
        }

        $this->configure();

        $expiryMinutes = max(1, (int) config('midtrans.expiry_minutes', 15));
        $stale = $donasi->created_at
            && $donasi->created_at->lt(now()->subMinutes($expiryMinutes));

        try {
            $status = (array) Transaction::status($donasi->midtrans_order_id);
        } catch (\Throwable $e) {
            if ((int) $e->getCode() === 404) {
                if ($stale) {
                    $this->donationService->verify(
                        $donasi,
                        DonationStatusEnum::REJECTED->value,
                        'Pembayaran Midtrans kedaluwarsa (tidak dibayar).'
                    );

                    return DonationStatusEnum::REJECTED->value;
                }

                return null;
            }

            Log::warning('Cek status Midtrans gagal', [
                'donasi_id' => $donasi->id,
                'order_id' => $donasi->midtrans_order_id,
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        $transactionStatus = $status['transaction_status'] ?? null;
        $fraudStatus = $status['fraud_status'] ?? null;

        $approved = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

        $expired = in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true);

        if (! $approved && ! $expired && $stale && $transactionStatus === 'pending') {
            try {
                Transaction::expire($donasi->midtrans_order_id);
                $expired = true;
            } catch (\Throwable $e) {
                Log::warning('Expire transaksi Midtrans gagal', [
                    'donasi_id' => $donasi->id,
                    'order_id' => $donasi->midtrans_order_id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        if ($approved) {
            $this->donationService->verify($donasi, DonationStatusEnum::APPROVED->value);

            return DonationStatusEnum::APPROVED->value;
        }

        if ($expired) {
            $this->donationService->verify(
                $donasi,
                DonationStatusEnum::REJECTED->value,
                $transactionStatus === 'pending'
                    ? 'Pembayaran Midtrans kedaluwarsa (tidak dibayar).'
                    : 'Pembayaran Midtrans ' . $transactionStatus
            );

            return DonationStatusEnum::REJECTED->value;
        }

        return null;
    }

    /**
     * Bersihkan customer_details agar Midtrans API tidak menolak format email/telepon yang tidak valid.
     *
     * @param  array{first_name?: ?string, email?: ?string, phone?: ?string}  $customerDetails
     * @return array<string, string>
     */
    public function sanitizeCustomerDetails(array $customerDetails): array
    {
        $firstName = trim((string) ($customerDetails['first_name'] ?? ''));
        $rawEmail = trim((string) ($customerDetails['email'] ?? ''));
        $validEmail = $this->isPublicEmailFormat($rawEmail) ? $rawEmail : null;
        $rawPhone = (string) preg_replace('/[^0-9+]/', '', (string) ($customerDetails['phone'] ?? ''));
        $validPhone = strlen($rawPhone) >= 8 && strlen($rawPhone) <= 20 ? $rawPhone : null;

        return array_filter([
            'first_name' => Str::limit($firstName !== '' ? $firstName : 'Muzaki', 45, ''),
            'email' => $validEmail,
            'phone' => $validPhone,
        ], fn ($v) => $v !== null && $v !== '');
    }

    private function isPublicEmailFormat(string $email): bool
    {
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $domain = strtolower((string) substr(strrchr($email, '@') ?: '', 1));
        if ($domain === '' || ! str_contains($domain, '.')) {
            return false;
        }

        foreach (['.baznas-kediri', '.local', '.localhost', '.internal', '.test', '.invalid'] as $blockedSuffix) {
            if (str_ends_with($domain, $blockedSuffix)) {
                return false;
            }
        }

        return preg_match('/\.[a-z]{2,10}$/', $domain) === 1;
    }

    /**
     * Cek ulang status order di Midtrans ketika Snap gagal dibuat agar state lokal tetap konsisten.
     *
     * @return array{ok: bool, outcome: 'approved'|'rejected'|'pending'|'deleted', message: string}
     */
    private function recoverAfterSnapFailure(Donasi $donasi, string $orderId): array
    {
        $orderExists = false;
        $orderStatus = null;
        $fraudStatus = null;

        try {
            $status = (array) Transaction::status($orderId);
            $orderExists = true;
            $orderStatus = $status['transaction_status'] ?? null;
            $fraudStatus = $status['fraud_status'] ?? null;
        } catch (\Throwable $statusError) {
            $orderExists = (int) $statusError->getCode() !== 404;
        }

        $approved = $orderStatus === 'settlement'
            || ($orderStatus === 'capture' && $fraudStatus === 'accept');

        if ($orderExists && $approved) {
            $this->donationService->verify($donasi, DonationStatusEnum::APPROVED->value, 'Midtrans: ' . $orderStatus);

            return [
                'ok' => false,
                'outcome' => 'approved',
                'message' => 'Pembayaran Midtrans berhasil diverifikasi.',
            ];
        }

        if ($orderExists && in_array($orderStatus, ['deny', 'cancel', 'expire', 'failure'], true)) {
            $this->donationService->verify($donasi, DonationStatusEnum::REJECTED->value, 'Midtrans: ' . $orderStatus);

            return [
                'ok' => false,
                'outcome' => 'rejected',
                'message' => 'Pembayaran Midtrans gagal atau kedaluwarsa.',
            ];
        }

        if (! $orderExists) {
            $donasi->forceDelete();

            return [
                'ok' => false,
                'outcome' => 'deleted',
                'message' => 'Gagal membuat transaksi Midtrans. Silakan coba lagi.',
            ];
        }

        return [
            'ok' => false,
            'outcome' => 'pending',
            'message' => 'Transaksi Midtrans sudah dibuat tetapi belum selesai.',
        ];
    }
}
