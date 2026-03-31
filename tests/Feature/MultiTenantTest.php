<?php

namespace Tests\Feature;

use App\Connectors\GA4Connector;
use App\Jobs\ProcessEventJob;
use App\Models\Connector;
use App\Models\Event;
use App\Models\EventDispatch;
use App\Models\Site;
use App\Services\AlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_are_scoped_to_site(): void
    {
        Queue::fake();

        $siteA = Site::create(['name' => 'Site A', 'domain' => 'a.example.com', 'token' => 'token-a']);
        $siteB = Site::create(['name' => 'Site B', 'domain' => 'b.example.com', 'token' => 'token-b']);

        // Send event to site A
        $this->postJson('/api/events?site_token=token-a', [
            'event_name' => 'page_view',
            'client_id' => 'client-a',
        ])->assertStatus(202);

        // Send event to site B
        $this->postJson('/api/events?site_token=token-b', [
            'event_name' => 'page_view',
            'client_id' => 'client-b',
        ])->assertStatus(202);

        $this->assertEquals(1, Event::where('site_id', $siteA->id)->count());
        $this->assertEquals(1, Event::where('site_id', $siteB->id)->count());
    }

    public function test_process_event_only_uses_same_site_connectors(): void
    {
        Http::fake([
            'www.google-analytics.com/*' => Http::response('', 204),
        ]);

        $siteA = Site::create(['name' => 'Site A', 'domain' => 'a.example.com', 'token' => 'token-a']);
        $siteB = Site::create(['name' => 'Site B', 'domain' => 'b.example.com', 'token' => 'token-b']);

        // Connector for site A
        Connector::create([
            'site_id' => $siteA->id,
            'name' => 'GA4 A',
            'slug' => 'ga4',
            'driver' => GA4Connector::class,
            'connector_settings' => ['measurement_id' => 'G-AAA', 'api_secret' => 'secret-a'],
            'is_active' => true,
        ]);

        // Connector for site B (should NOT be used for site A events)
        Connector::create([
            'site_id' => $siteB->id,
            'name' => 'GA4 B',
            'slug' => 'ga4',
            'driver' => GA4Connector::class,
            'connector_settings' => ['measurement_id' => 'G-BBB', 'api_secret' => 'secret-b'],
            'is_active' => true,
        ]);

        // Create event for site A
        $event = Event::create([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $siteA->id,
            'event_name' => 'page_view',
            'client_id' => 'client-a',
            'source' => 'pixel',
            'payload' => ['properties' => [], 'user_data' => []],
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'ua_hash' => hash('sha256', 'TestAgent'),
            'received_at' => now(),
        ]);

        // Process event
        (new ProcessEventJob($event))->handle(new AlertService());

        // Only 1 dispatch (site A's connector), not 2
        $this->assertEquals(1, EventDispatch::count());

        // Verify it used site A's measurement ID
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'measurement_id=G-AAA');
        });
    }

    public function test_inactive_site_rejects_events(): void
    {
        $site = Site::create([
            'name' => 'Inactive Site',
            'domain' => 'inactive.example.com',
            'token' => 'token-inactive',
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/events?site_token=token-inactive', [
            'event_name' => 'page_view',
            'client_id' => 'client-1',
        ]);

        $response->assertStatus(401)
            ->assertJson(['error' => 'Invalid or inactive site token.']);
    }

    public function test_site_token_via_header(): void
    {
        Queue::fake();

        $site = Site::create(['name' => 'Header Site', 'domain' => 'header.example.com', 'token' => 'token-header']);

        $response = $this->postJson('/api/events', [
            'event_name' => 'page_view',
            'client_id' => 'client-header',
        ], ['X-Site-Token' => 'token-header']);

        $response->assertStatus(202);
        $this->assertEquals($site->id, Event::first()->site_id);
    }
}
