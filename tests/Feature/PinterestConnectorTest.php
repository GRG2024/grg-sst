<?php

namespace Tests\Feature;

use App\Connectors\PinterestConnector;
use App\Models\Connector;
use App\Models\Event;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PinterestConnectorTest extends TestCase
{
    use RefreshDatabase;

    private function createSite(): Site
    {
        return Site::create([
            'name' => 'Test Site',
            'domain' => 'test.example.com',
            'token' => 'test-token-pinterest',
        ]);
    }

    private function createConnector(Site $site): Connector
    {
        return Connector::create([
            'site_id' => $site->id,
            'name' => 'Pinterest',
            'slug' => 'pinterest',
            'driver' => PinterestConnector::class,
            'is_active' => true,
            'connector_settings' => [
                'ad_account_id' => '549764912345',
                'access_token' => 'pint-access-token-xyz',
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
                    'value' => 129.99,
                    'currency' => 'EUR',
                    'page_url' => 'https://example.com/thank-you',
                    'transaction_id' => 'ORDER-PIN-001',
                ],
                'user_data' => [
                    'email' => hash('sha256', 'test@example.com'),
                    'click_id' => 'epik_click_123',
                ],
            ],
            'received_at' => now(),
        ], $overrides));
    }

    public function test_sends_event_to_pinterest_conversions_api(): void
    {
        Http::fake([
            'api.pinterest.com/*' => Http::response([
                'num_events_received' => 1,
                'num_events_processed' => 1,
                'events' => [['status' => 'processed']],
            ], 200),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new PinterestConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);
        $this->assertEquals(200, $result->statusCode);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.pinterest.com/v5/ad_accounts/549764912345/events')
                && $request->hasHeader('Authorization', 'Bearer pint-access-token-xyz')
                && $request['data'][0]['event_name'] === 'checkout'
                && $request['data'][0]['action_source'] === 'web'
                && $request['data'][0]['custom_data']['value'] === '129.99'
                && $request['data'][0]['custom_data']['currency'] === 'EUR'
                && $request['data'][0]['custom_data']['order_id'] === 'ORDER-PIN-001'
                && $request['data'][0]['user_data']['click_id'] === 'epik_click_123';
        });
    }

    public function test_maps_event_names_to_pinterest_standard(): void
    {
        Http::fake([
            'api.pinterest.com/*' => Http::response(['num_events_received' => 1, 'num_events_processed' => 1], 200),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site, ['event_name' => 'page_view']);
        $connector = $this->createConnector($site);

        $driver = new PinterestConnector($connector);
        $driver->send($event);

        Http::assertSent(function ($request) {
            return $request['data'][0]['event_name'] === 'page_visit';
        });
    }

    public function test_returns_failure_on_http_error(): void
    {
        Http::fake([
            'api.pinterest.com/*' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new PinterestConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(401, $result->statusCode);
    }

    public function test_sends_items_as_contents(): void
    {
        Http::fake([
            'api.pinterest.com/*' => Http::response(['num_events_received' => 1, 'num_events_processed' => 1], 200),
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
                        ['item_id' => 'PIR-001', 'item_name' => 'PIR Detector', 'price' => 29.95, 'quantity' => 2],
                    ],
                ],
                'user_data' => ['email' => hash('sha256', 'buyer@example.com')],
            ],
            'received_at' => now(),
        ]);

        $driver = new PinterestConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);

        Http::assertSent(function ($request) {
            $custom = $request['data'][0]['custom_data'];
            return $custom['contents'][0]['id'] === 'PIR-001'
                && $custom['contents'][0]['quantity'] === 2
                && $custom['content_ids'] === ['PIR-001']
                && $custom['num_items'] === 2;
        });
    }
}
