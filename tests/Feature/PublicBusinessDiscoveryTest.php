<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBusinessDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private Business $approvedPeluqueria;
    private Business $approvedClinica;
    private Business $pendingBusiness;

    protected function setUp(): void
    {
        parent::setUp();

        $this->approvedPeluqueria = Business::factory()->approved()->create([
            'nombre' => 'Estilos Modernos',
            'categoria' => 'peluqueria',
            'calificacion_promedio' => 4.5,
            'total_resenas' => 120,
        ]);

        BusinessLocation::factory()->active()->create([
            'business_id' => $this->approvedPeluqueria->id,
            'nombre' => 'Matriz Polanco',
            'ciudad' => 'Ciudad de México',
            'estado' => 'CDMX',
        ]);

        $this->approvedClinica = Business::factory()->approved()->create([
            'nombre' => 'Clínica San Rafael',
            'categoria' => 'clinica',
            'calificacion_promedio' => 4.8,
            'total_resenas' => 80,
        ]);

        BusinessLocation::factory()->active()->create([
            'business_id' => $this->approvedClinica->id,
            'nombre' => 'Sucursal Centro',
            'ciudad' => 'Guadalajara',
            'estado' => 'Jalisco',
        ]);

        $this->pendingBusiness = Business::factory()->pending()->create([
            'nombre' => 'Negocio Pendiente',
        ]);
    }

    public function test_index_only_returns_approved_businesses(): void
    {
        $response = $this->getJson('/api/v1/businesses');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $response->assertJsonMissing(['nombre' => 'Negocio Pendiente']);
    }

    public function test_index_filters_by_category(): void
    {
        $response = $this->getJson('/api/v1/businesses?category=peluqueria');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $this->assertEquals('Estilos Modernos', $response->json('data.0.nombre'));
    }

    public function test_index_searches_by_name(): void
    {
        $response = $this->getJson('/api/v1/businesses?search=Rafael');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $this->assertEquals('Clínica San Rafael', $response->json('data.0.nombre'));
    }

    public function test_index_filters_by_location_city(): void
    {
        $response = $this->getJson('/api/v1/businesses?location=Guadalajara');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $this->assertEquals('Clínica San Rafael', $response->json('data.0.nombre'));
    }

    public function test_index_sort_by_rating(): void
    {
        $response = $this->getJson('/api/v1/businesses?sort=rating');

        $response->assertOk();
        $this->assertEquals('Clínica San Rafael', $response->json('data.0.nombre'));
        $this->assertEquals(4.8, $response->json('data.0.calificacion_promedio'));
    }

    public function test_index_sort_by_name(): void
    {
        $response = $this->getJson('/api/v1/businesses?sort=name');

        $response->assertOk();
        $this->assertEquals('Clínica San Rafael', $response->json('data.0.nombre'));
    }

    public function test_list_includes_slug_and_urls(): void
    {
        $response = $this->getJson('/api/v1/businesses');

        $response->assertOk();
        $business = collect($response->json('data'))->firstWhere('nombre', 'Estilos Modernos');

        $this->assertNotNull($business['slug']);
        $this->assertArrayHasKey('urls', $business);
        $this->assertStringContainsString('/n/' . $business['slug'], $business['urls']['detalle']);
        $this->assertStringContainsString('/booking/' . $business['slug'], $business['urls']['reservar']);
        $this->assertEquals('Peluquería', $business['categoria_label']);
    }

    public function test_show_by_slug_returns_business_detail(): void
    {
        Service::factory()->create([
            'business_id' => $this->approvedPeluqueria->id,
            'activo' => true,
            'nombre' => 'Corte caballero',
            'precio' => 150,
        ]);

        $response = $this->getJson('/api/v1/businesses/by-slug/' . $this->approvedPeluqueria->slug);

        $response->assertOk();
        $response->assertJsonPath('data.slug', $this->approvedPeluqueria->slug);
        $response->assertJsonPath('data.nombre', 'Estilos Modernos');
        $response->assertJsonCount(1, 'data.servicios');
        $this->assertEquals('Corte caballero', $response->json('data.servicios.0.nombre'));
        $this->assertEquals('$150.00', $response->json('data.servicios.0.precio_formato'));
        $response->assertJsonCount(1, 'data.sucursales');
    }

    public function test_show_by_slug_returns_404_for_pending_business(): void
    {
        $response = $this->getJson('/api/v1/businesses/by-slug/' . $this->pendingBusiness->slug);

        $response->assertStatus(404);
    }

    public function test_show_by_slug_returns_404_for_nonexistent(): void
    {
        $response = $this->getJson('/api/v1/businesses/by-slug/no-existe');

        $response->assertStatus(404);
    }

    public function test_categories_endpoint_returns_unique_categories(): void
    {
        $response = $this->getJson('/api/v1/businesses/filters/categories');

        $response->assertOk();
        $categories = collect($response->json('data'))->pluck('value')->all();
        $this->assertContains('peluqueria', $categories);
        $this->assertContains('clinica', $categories);
        $this->assertNotContains('pending_business_category', $categories);
    }

    public function test_cities_endpoint_returns_unique_cities(): void
    {
        $response = $this->getJson('/api/v1/businesses/filters/cities');

        $response->assertOk();
        $cities = $response->json('data');
        $this->assertContains('Ciudad de México', $cities);
        $this->assertContains('Guadalajara', $cities);
        $this->assertCount(2, $cities);
    }

    public function test_index_supports_pagination(): void
    {
        Business::factory()->approved()->count(20)->create();

        $response = $this->getJson('/api/v1/businesses?per_page=5');

        $response->assertOk();
        $this->assertEquals(5, $response->json('meta.per_page'));
        $this->assertGreaterThanOrEqual(5, $response->json('meta.last_page'));
    }

    public function test_business_detail_includes_total_sucursales(): void
    {
        BusinessLocation::factory()->active()->count(2)->create([
            'business_id' => $this->approvedPeluqueria->id,
        ]);

        $response = $this->getJson('/api/v1/businesses/by-slug/' . $this->approvedPeluqueria->slug);

        $response->assertOk();
        $this->assertGreaterThanOrEqual(3, $response->json('data.total_sucursales'));
    }
}
