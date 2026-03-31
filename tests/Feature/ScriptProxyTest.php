<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ScriptProxyTest extends TestCase
{
    use RefreshDatabase;

    public function test_proxies_known_script(): void
    {
        Http::fake([
            'www.googletagmanager.com/*' => Http::response('(function(){console.log("gtm");})()', 200),
        ]);

        $response = $this->get('/p/gtm.js?id=GTM-XXXXX');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/javascript; charset=utf-8');
        $this->assertStringContainsString('gtm', $response->getContent());
    }

    public function test_returns_404_for_unknown_script(): void
    {
        $response = $this->get('/p/unknown.js');

        $response->assertNotFound();
    }

    public function test_caches_proxied_script(): void
    {
        Cache::flush();

        Http::fake([
            'www.googletagmanager.com/*' => Http::response('var gtm = true;', 200),
        ]);

        // First request
        $response1 = $this->get('/p/gtm.js?id=GTM-TEST');
        $response1->assertOk();
        $response1->assertHeader('X-Proxy-Cache', 'MISS');

        // Second request — should be cached
        $response2 = $this->get('/p/gtm.js?id=GTM-TEST');
        $response2->assertOk();
        $response2->assertHeader('X-Proxy-Cache', 'HIT');

        // Verify only one HTTP request was made
        Http::assertSentCount(1);
    }

    public function test_returns_502_when_upstream_fails(): void
    {
        Cache::flush();

        Http::fake([
            'www.googletagmanager.com/*' => Http::response('', 500),
        ]);

        $response = $this->get('/p/gtm.js?id=GTM-FAIL');

        $response->assertStatus(502);
    }

    public function test_proxies_meta_pixel(): void
    {
        Http::fake([
            'connect.facebook.net/*' => Http::response('!function(f,b,e,v){/* fbevents */}', 200),
        ]);

        $response = $this->get('/p/fbevents.js');

        $response->assertOk();
        $this->assertStringContainsString('fbevents', $response->getContent());
    }

    public function test_proxies_tiktok_pixel(): void
    {
        Http::fake([
            'analytics.tiktok.com/*' => Http::response('!function(w){/* ttq */}', 200),
        ]);

        $response = $this->get('/p/ttq.js');

        $response->assertOk();
        $this->assertStringContainsString('ttq', $response->getContent());
    }
}
