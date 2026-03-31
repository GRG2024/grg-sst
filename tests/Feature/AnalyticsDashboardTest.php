<?php

namespace Tests\Feature;

use App\Connectors\GA4Connector;
use App\Models\Connector;
use App\Models\Event;
use App\Models\EventDispatch;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnalyticsDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createTestData(): array
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
        ]);

        $site = Site::create([
            'name' => 'Analytics Test',
            'domain' => 'analytics.test',
            'token' => 'test-analytics-token',
        ]);

        $site->users()->attach($user);

        $connector = Connector::create([
            'site_id' => $site->id,
            'name' => 'GA4',
            'slug' => 'ga4',
            'driver' => GA4Connector::class,
            'connector_settings' => ['measurement_id' => 'G-TEST', 'api_secret' => 's'],
            'is_active' => true,
        ]);

        $this->actingAs($user);
        session(['admin_site_id' => $site->id]);

        return [$user, $site, $connector];
    }

    private function createEvents(Site $site, int $count, string $eventName = 'page_view', ?string $date = null): void
    {
        for ($i = 0; $i < $count; $i++) {
            Event::create([
                'uuid' => Str::uuid()->toString(),
                'site_id' => $site->id,
                'event_name' => $eventName,
                'client_id' => 'grg.' . rand(1000, 9999) . '.' . time(),
                'source' => 'pixel',
                'payload' => [
                    'properties' => ['page_url' => 'https://analytics.test/page-' . $i],
                    'user_data' => [],
                    'attribution' => ['last_touch' => ['utm_source' => 'google']],
                ],
                'received_at' => $date ? $date : now()->subHours(rand(1, 48)),
            ]);
        }
    }

    public function test_analytics_page_loads(): void
    {
        [$user, $site] = $this->createTestData();

        $response = $this->get(route('admin.analytics.index'));

        $response->assertOk();
        $response->assertSee('Analytics');
    }

    public function test_analytics_data_returns_json(): void
    {
        [$user, $site, $connector] = $this->createTestData();
        $this->createEvents($site, 5);

        $response = $this->getJson(route('admin.analytics.data', ['period' => '7d']));

        $response->assertOk();
        $response->assertJsonStructure([
            'kpi' => ['total_events', 'unique_visitors', 'events_today', 'success_rate'],
            'event_volume' => ['labels', 'datasets'],
            'delivery' => ['labels', 'datasets'],
            'sources' => ['labels', 'data'],
            'pages',
            'event_types' => ['labels', 'data'],
        ]);
    }

    public function test_kpi_counts_events_correctly(): void
    {
        [$user, $site] = $this->createTestData();
        $this->createEvents($site, 10, 'page_view', now()->format('Y-m-d H:i:s'));

        $response = $this->getJson(route('admin.analytics.data', ['period' => '7d']));

        $data = $response->json('kpi');
        $this->assertEquals(10, $data['total_events']);
        $this->assertEquals(10, $data['events_today']);
    }

    public function test_event_types_returns_correct_distribution(): void
    {
        [$user, $site] = $this->createTestData();
        $this->createEvents($site, 5, 'page_view');
        $this->createEvents($site, 3, 'purchase');

        $response = $this->getJson(route('admin.analytics.data', ['period' => '7d']));

        $types = $response->json('event_types');
        $this->assertContains('page_view', $types['labels']);
        $this->assertContains('purchase', $types['labels']);
    }

    public function test_redirects_without_site(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin2@test.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
        ]);

        $this->actingAs($user);

        $response = $this->get(route('admin.analytics.index'));
        $response->assertRedirect(route('admin.sites.index'));
    }
}
