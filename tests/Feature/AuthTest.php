<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_loads(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_admin_redirects_to_login(): void
    {
        $response = $this->get('/admin/sites');
        $response->assertRedirect('/login');
    }

    public function test_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.sites.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_invalid_credentials(): void
    {
        $user = User::factory()->create([
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_super_admin_can_access_users_page(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $response = $this->actingAs($user)->get(route('admin.users.index'));
        $response->assertStatus(200);
    }

    public function test_reseller_cannot_access_users_page(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_RESELLER]);

        $response = $this->actingAs($user)->get(route('admin.users.index'));
        $response->assertStatus(403);
    }

    public function test_viewer_cannot_create_site(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_VIEWER]);

        $response = $this->actingAs($user)->get(route('admin.sites.create'));
        $response->assertStatus(403);
    }

    public function test_reseller_sees_only_assigned_sites(): void
    {
        $reseller = User::factory()->create(['role' => User::ROLE_RESELLER]);

        $siteA = Site::create(['name' => 'Site A', 'domain' => 'a.com']);
        $siteB = Site::create(['name' => 'Site B', 'domain' => 'b.com']);

        $reseller->sites()->attach($siteA);

        $response = $this->actingAs($reseller)->get(route('admin.sites.index'));
        $response->assertStatus(200);
        $response->assertSeeText('Site A');
        $response->assertDontSeeText('Site B');
    }

    public function test_super_admin_sees_all_sites(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        Site::create(['name' => 'Site X', 'domain' => 'x.com']);
        Site::create(['name' => 'Site Y', 'domain' => 'y.com']);

        $response = $this->actingAs($admin)->get(route('admin.sites.index'));
        $response->assertSeeText('Site X');
        $response->assertSeeText('Site Y');
    }

    public function test_reseller_cannot_select_unassigned_site(): void
    {
        $reseller = User::factory()->create(['role' => User::ROLE_RESELLER]);
        $site = Site::create(['name' => 'Forbidden', 'domain' => 'forbidden.com']);

        $response = $this->actingAs($reseller)->post(route('admin.sites.select', $site));
        $response->assertRedirect(route('admin.sites.index'));
        $response->assertSessionHas('error');
    }

    public function test_viewer_cannot_toggle_connector(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $site = Site::create(['name' => 'Test', 'domain' => 'test.com']);
        $viewer->sites()->attach($site);

        $connector = $site->connectors()->create([
            'name' => 'GA4',
            'slug' => 'ga4',
            'driver' => \App\Connectors\GA4Connector::class,
            'connector_settings' => ['measurement_id' => 'G-X', 'api_secret' => 's'],
            'is_active' => true,
        ]);

        $response = $this->actingAs($viewer)->patch(route('admin.connectors.toggle', $connector));
        $response->assertStatus(403);
    }
}
