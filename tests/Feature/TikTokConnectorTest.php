<?php

namespace Tests\Feature;

use App\Connectors\TikTokConnector;
use App\Models\Connector;
use App\Models\Event;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class TikTokConnectorTest extends TestCase
{
    use RefreshDatabase;

    private function createSite(): Site
    {
        return Site::create([
            'name' => 'Test Site',
            'domain' => 'test.example.com',
            'token' => 'test-token-tiktok',
        ]);
    }

    private function createConnector(Site $site): Connector
    {
        return Connector::create([
            'site_id' => $site->id,
            'name' => 'TikTok',
            'slug' => 'tiktok',
            'driver' => TikTokConnector::class,
            'is_active' => true,
            'connector_settings' => [
                'pixel_code' => 'TIKTOK_PIXEL_123',
                'access_token' => 'tt-access-token-abc',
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
                    'value' => 89.99,
                    'currency' => 'EUR',
                    'page_url' => 'https://example.com/checkout',
                    'transaction_id' => 'ORDER-TT-001',
                ],
                'user_data' => [
                    'email' => hash('sha256', 'test@example.com'),
                    'ttclid' => 'tt_click_id_123',
                ],
            ],
            'received_at' => now(),
        ], $overrides));
    }

    public function test_sends_event_to_tiktok_events_api(): void
    {
        Http::fake([
            'business-api.tiktok.com/*' => Http::response([
                'code' => 0,
                'message' => 'OK',
            ], 200),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new TikTokConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);
        $this->assertEquals(200, $result->statusCode);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'business-api.tiktok.com/open_api/v1.3/event/track')
                && $request->hasHeader('Access-Token', 'tt-access-token-abc')
                && $request['event_source_id'] === 'TIKTOK_PIXEL_123'
                && $request['event_source'] === 'web'
                && $request['data'][0]['event'] === 'CompletePayment'
                && $request['data'][0]['properties']['value'] === 89.99
                && $request['data'][0]['properties']['currency'] === 'EUR'
                && $request['data'][0]['properties']['order_id'] === 'ORDER-TT-001'
                && isset($request['data'][0]['user']['em'])
                && $request['data'][0]['user']['ttclid'] === 'tt_click_id_123';
        });
    }

    public function test_maps_event_names_to_tiktok_standard(): void
    {
        Http::fake([
            'business-api.tiktok.com/*' => Http::response(['code' => 0, 'message' => 'OK'], 200),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site, ['event_name' => 'add_to_cart']);
        $connector = $this->createConnector($site);

        $driver = new TikTokConnector($connector);
        $driver->send($event);

        Http::assertSent(function ($request) {
            return $request['data'][0]['event'] === 'AddToCart';
        });
    }

    public function test_returns_failure_on_http_error(): void
    {
        Http::fake([
            'business-api.tiktok.com/*' => Http::response(['code' => 40001, 'message' => 'Invalid access token'], 401),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new TikTokConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(401, $result->statusCode);
    }

    public function test_detects_api_error_code_in_success_response(): void
    {
        Http::fake([
            'business-api.tiktok.com/*' => Http::response([
                'code' => 40002,
                'message' => 'Invalid pixel code',
            ], 200),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new TikTokConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(200, $result->statusCode);
    }

    public function test_sends_items_as_contents(): void
    {
        Http::fake([
            'business-api.tiktok.com/*' => Http::response(['code' => 0, 'message' => 'OK'], 200),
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
                    'value' => 59.90,
                    'currency' => 'EUR',
                    'items' => [
                        ['item_id' => 'SKU-1', 'item_name' => 'Widget', 'price' => 29.95, 'quantity' => 2],
                    ],
                ],
                'user_data' => [
                    'email' => hash('sha256', 'buyer@example.com'),
                ],
            ],
            'received_at' => now(),
        ]);

        $driver = new TikTokConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);

        Http::assertSent(function ($request) {
            $props = $request['data'][0]['properties'];
            return $props['contents'][0]['content_id'] === 'SKU-1'
                && $props['contents'][0]['quantity'] === 2
                && $props['content_type'] === 'product'
                && $props['num_items'] === 2;
        });
    }
}
