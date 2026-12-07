<?php

namespace Tests\Unit;

use App\Services\WaNotificationService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WaNotificationServiceTest extends TestCase
{
    public function test_send_posts_to_fonnte_with_normalized_phone_and_auth_header(): void
    {
        config([
            'services.fonnte.url' => 'https://api.fonnte.com/send',
            'services.fonnte.token' => 'test-fonnte-token',
            'services.fonnte.enabled' => true,
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => true,
                'id' => ['msg-123'],
            ], 200),
        ]);

        $service = new WaNotificationService();
        $result = $service->send('0812-3456-7890', 'Assalamualaikum');

        $this->assertTrue($result);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'test-fonnte-token')
                && $request['target'] === '6281234567890'
                && $request['message'] === 'Assalamualaikum'
                && $request['countryCode'] === '62';
        });
    }

    public function test_send_donation_thanks_formats_message_and_succeeds(): void
    {
        config([
            'services.fonnte.url' => 'https://api.fonnte.com/send',
            'services.fonnte.token' => 'test-fonnte-token',
            'services.fonnte.enabled' => true,
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => true,
                'id' => ['msg-456'],
            ], 200),
        ]);

        $service = new WaNotificationService();
        $result = $service->sendDonationThanks('081234567890', 'Ahmad', 250000, 'Zakat Maal');

        $this->assertTrue($result);

        Http::assertSent(function (Request $request): bool {
            return $request['target'] === '6281234567890'
                && str_contains((string) $request['message'], 'Ahmad')
                && str_contains((string) $request['message'], 'Zakat Maal')
                && str_contains((string) $request['message'], '250.000');
        });
    }

    public function test_send_skips_http_when_notifications_disabled(): void
    {
        config([
            'services.fonnte.url' => 'https://api.fonnte.com/send',
            'services.fonnte.token' => 'test-fonnte-token',
            'services.fonnte.enabled' => false,
        ]);

        Http::fake();

        $service = new WaNotificationService();
        $result = $service->send('081234567890', 'Halo');

        $this->assertFalse($result);
        Http::assertNothingSent();
    }

    public function test_send_now_returns_false_when_token_is_empty(): void
    {
        config([
            'services.fonnte.url' => 'https://api.fonnte.com/send',
            'services.fonnte.token' => '',
            'services.fonnte.enabled' => true,
        ]);

        Http::fake();

        $service = new WaNotificationService();
        $result = $service->sendNow('081234567890', 'Halo');

        $this->assertFalse($result);
        Http::assertNothingSent();
    }

    public function test_send_now_returns_false_when_fonnte_reports_failure(): void
    {
        config([
            'services.fonnte.url' => 'https://api.fonnte.com/send',
            'services.fonnte.token' => 'test-fonnte-token',
            'services.fonnte.enabled' => true,
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => false,
                'reason' => 'device disconnected',
            ], 200),
        ]);

        $service = new WaNotificationService();
        $result = $service->sendNow('081234567890', 'Halo');

        $this->assertFalse($result);
    }
}
