<?php

namespace App\Http\Controllers;

use App\Enums\DonationStatusEnum;
use App\Models\Donasi;
use App\Services\DonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, DonationService $donationService): JsonResponse
    {
        $payload = $request->validate([
            'order_id' => ['required', 'string'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required', 'string'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'fraud_status' => ['nullable', 'string'],
        ]);

        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('midtrans.server_key'));

        if (! hash_equals($expected, $payload['signature_key'])) {
            Log::warning('Midtrans: signature tidak valid', ['order_id' => $payload['order_id']]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        if (! preg_match('/^ZIS-(\d+)-[A-Za-z0-9]+$/', $payload['order_id'], $match)) {
            Log::warning('Midtrans: order_id tidak dikenali', ['order_id' => $payload['order_id']]);

            return response()->json(['message' => 'Unknown order'], 404);
        }

        $donasi = Donasi::find((int) $match[1]);

        if (! $donasi) {
            return response()->json(['message' => 'Donation not found'], 404);
        }

        $expectedAmount = (int) round(((float) $donasi->jumlah) * 100);
        $paidAmount = (int) round(((float) $payload['gross_amount']) * 100);

        if ($expectedAmount !== $paidAmount) {
            Log::warning('Midtrans: nominal tidak cocok', [
                'donasi_id' => $donasi->id,
                'order_id' => $payload['order_id'],
                'expected' => $donasi->jumlah,
                'received' => $payload['gross_amount'],
            ]);

            return response()->json(['message' => 'Amount mismatch'], 409);
        }

        if (in_array($payload['transaction_status'], ['refund', 'chargeback'], true)) {
            $revoked = $donationService->revoke($donasi, 'Midtrans: '.$payload['transaction_status']);

            if (! $revoked) {
                return response()->json(['message' => 'Not approved']);
            }

            Log::warning('Midtrans: donasi dibatalkan', [
                'donasi_id' => $donasi->id,
                'order_id' => $payload['order_id'],
                'status' => $payload['transaction_status'],
            ]);

            return response()->json(['message' => 'OK']);
        }

        if (in_array($payload['transaction_status'], ['partial_refund', 'partial_chargeback'], true)) {
            Log::warning('Midtrans: refund/chargeback sebagian, perlu review manual', [
                'donasi_id' => $donasi->id,
                'order_id' => $payload['order_id'],
                'status' => $payload['transaction_status'],
            ]);

            return response()->json(['message' => 'Ignored: '.$payload['transaction_status']]);
        }

        $decision = $this->decision($payload['transaction_status'], $payload['fraud_status'] ?? null);

        if ($decision === null) {
            return response()->json(['message' => 'Ignored: '.$payload['transaction_status']]);
        }

        $updated = $donationService->verify($donasi, $decision->value, 'Midtrans: '.$payload['transaction_status']);

        if (! $updated) {
            return response()->json(['message' => 'Already processed']);
        }

        Log::info('Midtrans: donasi '.$decision->value, [
            'donasi_id' => $donasi->id,
            'order_id' => $payload['order_id'],
        ]);

        return response()->json(['message' => 'OK']);
    }

    private function decision(string $transactionStatus, ?string $fraudStatus): ?DonationStatusEnum
    {
        if ($transactionStatus === 'settlement') {
            return DonationStatusEnum::APPROVED;
        }

        if ($transactionStatus === 'capture' && $fraudStatus === 'accept') {
            return DonationStatusEnum::APPROVED;
        }

        if (in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true)) {
            return DonationStatusEnum::REJECTED;
        }

        return null;
    }
}
