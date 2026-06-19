<?php

namespace Tests\Feature\Admin;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Role;
use App\Models\User;
use App\Models\BusinessUserRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class AdminBusinessSettingsTest extends TestCase
{
    use RefreshDatabase, CreatesManagerUser;

    private Business $business;
    private BusinessLocation $location;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->location = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'activo' => true,
        ]);

        $this->admin = $this->createAdminUser($this->business);
    }

    /** @test */
    public function admin_can_view_settings_page(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get(route('business.admin.settings'));

        $response->assertStatus(200);
        $response->assertSee('Configuración del Negocio');
    }

    /** @test */
    public function settings_form_shows_three_tabs(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get(route('business.admin.settings'));

        $response->assertStatus(200);
        $response->assertSee('Reservas');
        $response->assertSee('Cancelaciones');
        $response->assertSee('Marca');
    }

    /** @test */
    public function manager_cannot_access_settings(): void
    {
        $manager = $this->createManagerUser($this->business, $this->location);
        $this->actingAs($manager);

        $this->get(route('business.admin.settings'))->assertStatus(403);
    }

    /** @test */
    public function settings_persist_in_business_meta_json(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(\App\Livewire\Admin\AdminBusinessSettings::class)
            ->set('form.booking.min_notice_minutes', 120)
            ->set('form.booking.max_days_ahead', 60)
            ->set('form.booking.auto_confirm', true)
            ->set('form.cancellation.free_cancellation_minutes', 240)
            ->set('form.cancellation.late_cancel_fee_percent', 30)
            ->set('form.branding.primary_color', '#ff0000')
            ->call('save');

        $this->business->refresh();
        $meta = $this->business->meta;

        $this->assertEquals(120, $meta['booking']['min_notice_minutes']);
        $this->assertEquals(60, $meta['booking']['max_days_ahead']);
        $this->assertTrue($meta['booking']['auto_confirm']);
        $this->assertEquals(240, $meta['cancellation']['free_cancellation_minutes']);
        $this->assertEquals(30, $meta['cancellation']['late_cancel_fee_percent']);
        $this->assertEquals('#ff0000', $meta['branding']['primary_color']);
    }

    /** @test */
    public function settings_have_defaults_when_no_meta(): void
    {
        $business = Business::factory()->create(['estado' => 'approved', 'meta' => null]);
        $adminRole = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_ADMIN'],
            ['display_name' => 'Admin', 'descripcion' => '', 'nivel_jerarquia' => 3]
        );
        $admin = User::factory()->create(['current_business_id' => $business->id]);
        BusinessUserRole::create([
            'user_id' => $admin->id,
            'business_id' => $business->id,
            'role_id' => $adminRole->id,
        ]);

        $this->actingAs($admin);

        Livewire::test(\App\Livewire\Admin\AdminBusinessSettings::class)
            ->assertSet('form.booking.min_notice_minutes', 60)
            ->assertSet('form.booking.max_days_ahead', 30)
            ->assertSet('form.booking.auto_confirm', false)
            ->assertSet('form.cancellation.free_cancellation_minutes', 120)
            ->assertSet('form.cancellation.late_cancel_fee_percent', 50)
            ->assertSet('form.branding.primary_color', '#059669');
    }
}
