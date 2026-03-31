<?php

namespace Tests\Feature;

use App\Connectors\MicrosoftAdsConnector;
use App\Models\Connector;
use App\Models\Event;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class MicrosoftAdsConnectorTest extends TestCase
{
    use RefreshDatabase;

    private function createSite(): Site
    {
        return Site::create([
            'name' => 'Test Site',
            'domain' => 'test.example.com',
            'token' => 'test-token-msads',
        ]);
    }

    private function createConnector(Site $site): Connector
    {
        return Connector::create([
            'site_id' => $site->id,
            'name' => 'Microsoft Ads',
            'slug' => 'microsoft-ads',
            'driver' => MicrosoftAdsConnector::class,
            'is_active' => true,
            'connector_settings' => [
                'tag_id' => 'UET_TAG_12345',
                'api_token' => 'ms-bearer-token-abc',
            ],
        ]);
    }

    private function createEvent(Site $site, array $overrides = []): Event
    {
        return Event::create(array_merge([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $site->id,
            'event_name' => 'purchase',
            'client_id' => 'grg.123.456',
            'source' => 'pixel',
            'payload' => [
                'properties' => [
                    'value' => 199.99,
                    'currency' => 'EUR',
                    'page_url' => 'https://example.com/order-complete',
                    'transaction_id' => 'ORDER-MS-001',
                ],
                'user_data' => [
                    'email' => hash('sha256', 'test@example.com'),
                    'msclkid' => 'dd4afcccb1c9a4cad9544dd7e5006',
                ],
            ],
            'received_at' => now(),
        ], $overrides));
    }

    public function test_sends_event_to_microsoft_ads_capi(): void
    {
        Http::fake([
            'capi.uet.microsoft.com/*' => Http::response(null, 200),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new MicrosoftAdsConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);
        $this->assertEquals(200, $result->statusCode);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'capi.uet.microsoft.com/v1/UET_TAG_12345/events')
                && $request->hasHeader('Authorization', 'Bearer ms-bearer-token-abc')
                && $request['data'][0]['eventType'] === 'custom'
                && $request['data'][0]['eventName'] === 'purchase'
                && $request['data'][0]['customData']['value'] === 199.99
                && $request['data'][0]['customData']['currency'] === 'EUR'
                && $request['data'][0]['customData']['transactionId'] === 'ORDER-MS-001'
                && $request['data'][0]['userData']['msclkid'] === 'dd4afcccb1c9a4cad9544dd7e5006'
                && $request['data'][0]['eventSourceUrl'] === 'https://example.com/order-complete';
        });
    }

    public function test_returns_failure_on_http_error(): void
    {
        Http::fake([
            'capi.uet.microsoft.com/*' => Http::response([
                'error' => ['code' => 'Unauthorized', 'message' => 'You are not authorized.'],
            ], 401),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new MicrosoftAdsConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(401, $result->statusCode);
    }

    public function test_sends_items_for_retail(): void
    {
        Http::fake([
            'capi.uet.microsoft.com/*' => Http::response(null, 200),
        ]);

        $site = $this->createSite();
        $connector = $this->createConnector($site);
        $event = Event::create([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $site->id,
            'event_name' => 'purchase',
            'client_id' => 'grg.789',
            'source' => 'pixel',
            'payload' => [
                'properties' => [
                    'value' => 50.20,
                    'currency' => 'EUR',
                    'items' => [
                        ['item_id' => 'prod123', 'item_name' => 'T-Shirt', 'price' => 25.10, 'quantity' => 2],
                    ],
                ],
                'user_data' => ['email' => hash('sha256', 'buyer@example.com')],
            ],
            'received_at' => now(),
        ]);

        $driver = new MicrosoftAdsConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);

        Http::assertSent(function ($request) {
            $custom = $request['data'][0]['customData'];
            return $custom['items'][0]['id'] === 'prod123'
                && $custom['items'][0]['quantity'] === 2
                && $custom['pageType'] === 'purchase'
                && $custom['ecommTotalValue'] === 50.20;
        });
    }

    public function test_handles_validation_error(): void
    {
        Http::fake([
            'capi.uet.microsoft.com/*' => Http::response([
                'error' => [
                    'code' => 'ValidationError',
                    'message' => 'One or multiple parameters did not pass validation checks.',
                ],
            ], 400),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new MicrosoftAdsConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(400, $result->statusCode);
    }
}
