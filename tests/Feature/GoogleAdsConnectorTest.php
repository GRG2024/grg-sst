<?php

namespace Tests\Feature;

use App\Connectors\GoogleAdsConnector;
use App\Models\Connector;
use App\Models\Event;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAdsConnectorTest extends TestCase
{
    use RefreshDatabase;

    private function makeSiteAndConnector(): array
    {
        $site = Site::create([
            'name' => 'Test Site',
            'domain' => 'test.com',
            'token' => 'test-token-gads',
            'is_active' => true,
        ]);

        $connector = Connector::create([
            'site_id' => $site->id,
            'name' => 'Google Ads',
            'slug' => 'google-ads',
            'driver' => GoogleAdsConnector::class,
            'is_active' => true,
            'connector_settings' => [
                'customer_id' => '123-456-7890',
                'conversion_action_id' => '987654321',
                'developer_token' => 'dev-token-abc',
                'oauth_client_id' => 'client-id.apps.googleusercontent.com',
                'oauth_client_secret' => 'client-secret',
                'oauth_refresh_token' => 'refresh-token-xyz',
                'login_customer_id' => '',
            ],
        ]);

        return [$site, $connector];
    }

    private function makeEvent(Site $site, array $overrides = []): Event
    {
        return Event::create(array_merge([
            'site_id' => $site->id,
            'uuid' => fake()->uuid(),
            'event_name' => 'purchase',
            'source' => 'web',
            'client_id' => 'GA1.1.12345.67890',
            'payload' => [
                'user_data' => [
                    'gclid' => 'EAIaIQobChMI_test_gclid',
                ],
                'properties' => [
                    'value' => 149.99,
                    'currency' => 'EUR',
                    'transaction_id' => 'ORDER-001',
                ],
            ],
            'received_at' => now(),
        ], $overrides));
    }

    public function test_sends_click_conversion_to_google_ads(): void
    {
        [$site, $connector] = $this->makeSiteAndConnector();
        $event = $this->makeEvent($site);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fresh-access-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ]),
            'googleads.googleapis.com/*' => Http::response([
                'results' => [[]],
            ], 200),
        ]);

        Cache::flush();

        $driver = new GoogleAdsConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);
        $this->assertEquals(200, $result->statusCode);

        Http::assertSent(function ($request) {
            if (str_contains($request->url(), 'googleads.googleapis.com')) {
                $body = $request->data();
                return $body['conversions'][0]['gclid'] === 'EAIaIQobChMI_test_gclid'
                    && $body['conversions'][0]['conversionValue'] === 149.99
                    && $body['conversions'][0]['currencyCode'] === 'EUR'
                    && $body['conversions'][0]['orderId'] === 'ORDER-001'
                    && $body['partialFailure'] === true
                    && $request->hasHeader('developer-token', 'dev-token-abc')
                    && str_contains($request->url(), 'customers/1234567890');
            }
            return true;
        });
    }

    public function test_fails_without_click_identifier(): void
    {
        [$site, $connector] = $this->makeSiteAndConnector();
        $event = $this->makeEvent($site, [
            'payload' => [
                'user_data' => [],
                'properties' => ['value' => 50],
            ],
        ]);

        $driver = new GoogleAdsConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertStringContainsString('No gclid', $result->body);
    }

    public function test_returns_failure_on_http_error(): void
    {
        [$site, $connector] = $this->makeSiteAndConnector();
        $event = $this->makeEvent($site);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fresh-access-token',
                'expires_in' => 3600,
            ]),
            'googleads.googleapis.com/*' => Http::response([
                'error' => ['message' => 'PERMISSION_DENIED', 'code' => 403],
            ], 403),
        ]);

        Cache::flush();

        $driver = new GoogleAdsConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(403, $result->statusCode);
    }

    public function test_fails_when_oauth_token_refresh_fails(): void
    {
        [$site, $connector] = $this->makeSiteAndConnector();
        $event = $this->makeEvent($site);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'error' => 'invalid_grant',
            ], 400),
        ]);

        Cache::flush();

        $driver = new GoogleAdsConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertStringContainsString('OAuth2', $result->body);
    }

    public function test_uses_gbraid_when_no_gclid(): void
    {
        [$site, $connector] = $this->makeSiteAndConnector();
        $event = $this->makeEvent($site, [
            'payload' => [
                'user_data' => [
                    'gbraid' => 'gbraid_test_value',
                ],
                'properties' => [
                    'value' => 29.99,
                    'currency' => 'USD',
                ],
            ],
        ]);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fresh-access-token',
                'expires_in' => 3600,
            ]),
            'googleads.googleapis.com/*' => Http::response(['results' => [[]]], 200),
        ]);

        Cache::flush();

        $driver = new GoogleAdsConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);

        Http::assertSent(function ($request) {
            if (str_contains($request->url(), 'googleads.googleapis.com')) {
                $body = $request->data();
                return $body['conversions'][0]['gbraid'] === 'gbraid_test_value'
                    && !isset($body['conversions'][0]['gclid']);
            }
            return true;
        });
    }

    public function test_detects_partial_failure_in_response(): void
    {
        [$site, $connector] = $this->makeSiteAndConnector();
        $event = $this->makeEvent($site);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fresh-access-token',
                'expires_in' => 3600,
            ]),
            'googleads.googleapis.com/*' => Http::response([
                'partialFailureError' => [
                    'code' => 3,
                    'message' => 'CONVERSION_ACTION_NOT_FOUND',
                ],
                'results' => [[]],
            ], 200),
        ]);

        Cache::flush();

        $driver = new GoogleAdsConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(200, $result->statusCode);
    }
}
