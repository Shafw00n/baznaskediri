<?php

namespace App\Console\Commands;

use App\Enums\DonationStatusEnum;
use App\Enums\MetodePembayaranEnum;
use App\Models\Donasi;
use App\Services\DonationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Midtrans\Config as MidtransConfig;
use Midtrans\Transaction;

class ReconcileMidtransPayments extends Command
{
    protected $signature = 'midtrans:reconcile';

    protected $description = 'Sinkronkan status donasi Midtrans yang masih pending dengan API Midtrans';

    public function handle(DonationService $donationService): int
    {
        MidtransConfig::$serverKey = (string) config('midtrans.server_key');
        MidtransConfig::$isProduction = (bool) config('midtrans.is_production');

        $expiryMinutes = max(1, (int) config('midtrans.expiry_minutes', 15));

        $pendings = Donasi::query()
            ->where('status', DonationStatusEnum::PENDING)
            ->where('metode', MetodePembayaranEnum::MIDTRANS)
            ->whereNotNull('midtrans_order_id')
            ->oldest('id')
            ->limit(200)
            ->get();

        $checked = 0;
        $approved = 0;
        $rejected = 0;

        foreach ($pendings as $donasi) {
            $checked++;

            $stale = $donasi->created_at
                && $donasi->created_at->lt(now()->subMinutes($expiryMinutes));

            try {
                $status = (array) Transaction::status($donasi->midtrans_order_id);
            } catch (\Throwable $e) {
                if ((int) $e->getCode() === 404) {
                    if ($stale) {
                        $donationService->verify(
                            $donasi,
                            DonationStatusEnum::REJECTED->value,
                            'Pembayaran Midtrans kedaluwarsa (tidak dibayar).'
                        );
                        $rejected++;
                    }

                    continue;
                }

                Log::warning('Reconcile Midtrans: cek status gagal', [
                    'donasi_id' => $donasi->id,
                    'order_id' => $donasi->midtrans_order_id,
                    'message' => $e->getMessage(),
                ]);

                continue;
            }

            $transactionStatus = $status['transaction_status'] ?? null;
            $fraudStatus = $status['fraud_status'] ?? null;

            $isApproved = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

            $isRejected = in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true);

            if (! $isApproved && ! $isRejected && $stale && $transactionStatus === 'pending') {
                try {
                    Transaction::expire($donasi->midtrans_order_id);
                    $isRejected = true;
                } catch (\Throwable $e) {
                    Log::warning('Reconcile Midtrans: expire gagal', [
                        'donasi_id' => $donasi->id,
                        'order_id' => $donasi->midtrans_order_id,
                        'message' => $e->getMessage(),
                    ]);
                }
            }

            if ($isApproved) {
                if ($donationService->verify($donasi, DonationStatusEnum::APPROVED->value)) {
                    $approved++;
                }
            } elseif ($isRejected) {
                $reason = $transactionStatus === 'pending'
                    ? 'Pembayaran Midtrans kedaluwarsa (tidak dibayar).'
                    : 'Midtrans: '.$transactionStatus;

                if ($donationService->verify($donasi, DonationStatusEnum::REJECTED->value, $reason)) {
                    $rejected++;
                }
            }
        }

        $this->info("Midtrans reconcile: {$checked} dicek, {$approved} approved, {$rejected} rejected.");

        return self::SUCCESS;
    }
}
