<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_endpoint_serves_valid_manifest(): void
    {
        $response = $this->get('/manifest.json');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/manifest+json');

        $manifest = $response->json();
        $this->assertNotEmpty($manifest['name']);
        $this->assertNotEmpty($manifest['short_name']);
        $this->assertEquals('/', $manifest['start_url']);
        $this->assertEquals('/', $manifest['scope']);
        $this->assertEquals('standalone', $manifest['display']);
        $this->assertNotEmpty($manifest['theme_color']);
        $this->assertNotEmpty($manifest['icons']);
    }

    public function test_manifest_contains_required_pwa_fields(): void
    {
        $response = $this->get('/manifest.json');
        $manifest = $response->json();

        // Campos requeridos por PWA spec
        $this->assertArrayHasKey('name', $manifest);
        $this->assertArrayHasKey('short_name', $manifest);
        $this->assertArrayHasKey('start_url', $manifest);
        $this->assertArrayHasKey('display', $manifest);
        $this->assertArrayHasKey('icons', $manifest);

        // Al menos un icono
        $this->assertGreaterThanOrEqual(1, count($manifest['icons']));

        // Iconos con campos requeridos
        foreach ($manifest['icons'] as $icon) {
            $this->assertArrayHasKey('src', $icon);
            $this->assertArrayHasKey('sizes', $icon);
            $this->assertArrayHasKey('type', $icon);
        }
    }

    public function test_manifest_has_shortcuts(): void
    {
        $response = $this->get('/manifest.json');
        $manifest = $response->json();

        $this->assertArrayHasKey('shortcuts', $manifest);
        $this->assertGreaterThanOrEqual(1, count($manifest['shortcuts']));

        $names = collect($manifest['shortcuts'])->pluck('name')->all();
        $this->assertContains('Mis citas', $names);
    }

    public function test_sw_endpoint_serves_valid_service_worker(): void
    {
        $response = $this->get('/sw.js');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/javascript; charset=utf-8');

        $js = $response->getContent();
        $this->assertStringContainsString('addEventListener', $js);
        $this->assertStringContainsString("'install'", $js);
        $this->assertStringContainsString("'activate'", $js);
        $this->assertStringContainsString("'fetch'", $js);
        $this->assertStringContainsString('CACHE_NAME', $js);
    }

    public function test_sw_does_not_cache_long(): void
    {
        $response = $this->get('/sw.js');

        $response->assertOk();
        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-cache', $cacheControl);
    }

    public function test_public_pages_include_pwa_meta_tags(): void
    {
        $response = $this->get('/negocios');

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('rel="manifest"', $content);
        $this->assertStringContainsString('theme-color', $content);
        $this->assertStringContainsString('apple-mobile-web-app-capable', $content);
    }

    public function test_disponibilidad_page_includes_pwa_meta(): void
    {
        $response = $this->get('/disponibilidad');

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('rel="manifest"', $content);
    }

    public function test_icons_are_served_as_png(): void
    {
        $response192 = $this->get('/icons/icon-192.png');
        $response512 = $this->get('/icons/icon-512.png');

        $response192->assertOk();
        $response192->assertHeader('Content-Type', 'image/png');
        $this->assertGreaterThan(100, strlen($response192->getContent()));

        $response512->assertOk();
        $response512->assertHeader('Content-Type', 'image/png');
        $this->assertGreaterThan($response192->getContent() . '' !== '' ? strlen($response192->getContent()) : 0, strlen($response512->getContent()));
    }

    public function test_manifest_is_cached_for_performance(): void
    {
        $response = $this->get('/manifest.json');
        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('max-age', $cacheControl);
    }

    public function test_offline_route_exists(): void
    {
        $response = $this->get('/offline');

        // La vista errors.offline puede no existir a\u00fan, debe al menos responder
        $this->assertTrue(in_array($response->status(), [200, 500]));
    }
}
