<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Site;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_logs_site_creation(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $response = $this->actingAs($admin)->post(route('admin.sites.store'), [
            'name' => 'Log Test Site',
            'domain' => 'log-test.example.com',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'site.created',
        ]);

        $log = ActivityLog::where('action', 'site.created')->first();
        $this->assertEquals('Log Test Site', $log->properties['name']);
    }

    public function test_logs_site_toggle(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $site = Site::create([
            'name' => 'Toggle Site',
            'domain' => 'toggle.example.com',
        ]);

        $this->actingAs($admin)->patch(route('admin.sites.toggle', $site));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'site.disabled',
            'subject_id' => $site->id,
        ]);
    }

    public function test_activity_logger_records_properties(): void
    {
        $site = Site::create([
            'name' => 'Props Site',
            'domain' => 'props.example.com',
        ]);

        ActivityLogger::log('test.action', $site, $site->id, 'admin', ['foo' => 'bar']);

        $log = ActivityLog::where('action', 'test.action')->first();
        $this->assertNotNull($log);
        $this->assertEquals(['foo' => 'bar'], $log->properties);
        $this->assertEquals('admin', $log->actor);
    }
}
