<?php

namespace Tests\Feature;

use App\Connectors\LinkedInConnector;
use App\Models\Connector;
use App\Models\Event;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class LinkedInConnectorTest extends TestCase
{
    use RefreshDatabase;

    private function createSite(): Site
    {
        return Site::create([
            'name' => 'Test Site',
            'domain' => 'test.example.com',
            'token' => 'test-token-linkedin',
        ]);
    }

    private function createConnector(Site $site): Connector
    {
        return Connector::create([
            'site_id' => $site->id,
            'name' => 'LinkedIn',
            'slug' => 'linkedin',
            'driver' => LinkedInConnector::class,
            'is_active' => true,
            'connector_settings' => [
                'conversion_rule_id' => '12345678',
                'access_token' => 'li-access-token-abc',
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
                    'value' => 299.00,
                    'currency' => 'EUR',
                ],
                'user_data' => [
                    'email' => hash('sha256', 'lead@example.com'),
                    'li_fat_id' => 'linkedin-uuid-123',
                ],
            ],
            'received_at' => now(),
        ], $overrides));
    }

    public function test_sends_conversion_to_linkedin(): void
    {
        Http::fake([
            'api.linkedin.com/*' => Http::response(null, 201),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new LinkedInConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);
        $this->assertEquals(201, $result->statusCode);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.linkedin.com/rest/conversionEvents')
                && $request->hasHeader('Authorization', 'Bearer li-access-token-abc')
                && $request->hasHeader('LinkedIn-Version', '202603')
                && $request['conversion'] === 'urn:lla:llaPartnerConversion:12345678'
                && $request['conversionValue']['currencyCode'] === 'EUR'
                && $request['conversionValue']['amount'] === '299'
                && $request['user']['userIds'][0]['idType'] === 'SHA256_EMAIL'
                && $request['user']['userIds'][1]['idType'] === 'LINKEDIN_FIRST_PARTY_ADS_TRACKING_UUID';
        });
    }

    public function test_fails_without_user_identifier(): void
    {
        $site = $this->createSite();
        $event = $this->createEvent($site, [
            'payload' => [
                'user_data' => [],
                'properties' => ['value' => 50],
            ],
        ]);
        $connector = $this->createConnector($site);

        $driver = new LinkedInConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertStringContainsString('No user identifier', $result->body);
    }

    public function test_returns_failure_on_http_error(): void
    {
        Http::fake([
            'api.linkedin.com/*' => Http::response([
                'message' => 'com.linkedin.common.rest.exception.ForbiddenException',
            ], 403),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new LinkedInConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(403, $result->statusCode);
    }

    public function test_works_with_email_only(): void
    {
        Http::fake([
            'api.linkedin.com/*' => Http::response(null, 201),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site, [
            'payload' => [
                'user_data' => [
                    'email' => hash('sha256', 'lead@example.com'),
                ],
                'properties' => ['value' => 100, 'currency' => 'USD'],
            ],
        ]);
        $connector = $this->createConnector($site);

        $driver = new LinkedInConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);

        Http::assertSent(function ($request) {
            return count($request['user']['userIds']) === 1
                && $request['user']['userIds'][0]['idType'] === 'SHA256_EMAIL';
        });
    }
}
