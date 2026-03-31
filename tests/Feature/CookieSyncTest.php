<?php

namespace Tests\Feature;

use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CookieSyncTest extends TestCase
{
    use RefreshDatabase;

    private function createSite(): Site
    {
        return Site::create([
            'name' => 'Cookie Test',
            'domain' => 'cookie.test',
            'tracking_domain' => 't.cookie.test',
            'token' => 'cookie-test-token',
        ]);
    }

    public function test_sync_sets_cookies_with_valid_token(): void
    {
        $site = $this->createSite();

        $response = $this->withCookies([
            '_grg_cid' => 'grg.123.456',
            '_grg_attr' => '{"ft":{"utm_source":"google"}}',
        ])->get('/c/sync?t=' . $site->token);

        $response->assertNoContent();

        // Check cookies are set in response
        $cookies = collect($response->headers->getCookies());
        $cidCookie = $cookies->first(fn ($c) => $c->getName() === '_grg_cid');
        $attrCookie = $cookies->first(fn ($c) => $c->getName() === '_grg_attr');
        $flagCookie = $cookies->first(fn ($c) => $c->getName() === '__grg_ss');

        $this->assertNotNull($cidCookie);
        $this->assertNotNull($attrCookie);
        $this->assertNotNull($flagCookie);

        // _grg_cid must be HttpOnly
        $this->assertTrue($cidCookie->isHttpOnly());
        // _grg_attr must NOT be HttpOnly (JS needs to read it)
        $this->assertFalse($attrCookie->isHttpOnly());
    }

    public function test_sync_returns_204_for_invalid_token(): void
    {
        $response = $this->get('/c/sync?t=invalid-token');

        $response->assertNoContent();

        // Our cookies should NOT be set
        $cookies = collect($response->headers->getCookies());
        $this->assertNull($cookies->first(fn ($c) => $c->getName() === '_grg_cid'));
        $this->assertNull($cookies->first(fn ($c) => $c->getName() === '__grg_ss'));
    }

    public function test_sync_returns_204_without_token(): void
    {
        $response = $this->get('/c/sync');

        $response->assertNoContent();
    }

    public function test_sync_ignores_inactive_site(): void
    {
        $site = $this->createSite();
        $site->update(['is_active' => false]);

        $response = $this->withCookies([
            '_grg_cid' => 'grg.123.456',
        ])->get('/c/sync?t=' . $site->token);

        $response->assertNoContent();

        // Our cookies should NOT be set
        $cookies = collect($response->headers->getCookies());
        $this->assertNull($cookies->first(fn ($c) => $c->getName() === '_grg_cid'));
        $this->assertNull($cookies->first(fn ($c) => $c->getName() === '__grg_ss'));
    }
}
