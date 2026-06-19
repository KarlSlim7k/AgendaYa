<?php

namespace Tests\Feature\Platform;

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PlatformSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['email_verified_at' => now()]);

        DB::table('platform_admins')->insert([
            'email' => $this->admin->email,
            'nombre' => $this->admin->nombre,
            'password' => bcrypt('password'),
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @test */
    public function platform_admin_can_view_settings_page(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get(route('admin.platform.settings'));

        $response->assertStatus(200);
        $response->assertSee('Configuración rápida de plataforma');
    }

    /** @test */
    public function settings_page_requires_auth(): void
    {
        $response = $this->get(route('admin.platform.settings'));
        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function toggle_email_notifications(): void
    {
        $this->actingAs($this->admin);

        PlatformSetting::updateOrCreate(
            ['clave' => 'email_notifications_enabled'],
            ['valor' => '0', 'tipo' => 'boolean']
        );

        Livewire::test(\App\Livewire\Platform\PlatformSettings::class)
            ->assertSet('settings.email_notifications_enabled', false)
            ->call('toggle', 'email_notifications_enabled')
            ->assertSet('settings.email_notifications_enabled', true);

        $this->assertEquals('1', PlatformSetting::getByClave('email_notifications_enabled'));
    }

    /** @test */
    public function toggle_whatsapp_notifications(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(\App\Livewire\Platform\PlatformSettings::class)
            ->call('toggle', 'whatsapp_notifications_enabled')
            ->assertSet('settings.whatsapp_notifications_enabled', false);

        $this->assertEquals('0', PlatformSetting::getByClave('whatsapp_notifications_enabled'));
    }

    /** @test */
    public function save_persists_all_settings(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(\App\Livewire\Platform\PlatformSettings::class)
            ->set('settings.email_notifications_enabled', true)
            ->set('settings.whatsapp_notifications_enabled', false)
            ->set('settings.require_email_verification', true)
            ->set('settings.appointment_reminder_24h', false)
            ->set('settings.appointment_reminder_1h', true)
            ->call('save');

        $this->assertEquals('1', PlatformSetting::getByClave('email_notifications_enabled'));
        $this->assertEquals('0', PlatformSetting::getByClave('whatsapp_notifications_enabled'));
        $this->assertEquals('1', PlatformSetting::getByClave('require_email_verification'));
        $this->assertEquals('0', PlatformSetting::getByClave('appointment_reminder_24h'));
        $this->assertEquals('1', PlatformSetting::getByClave('appointment_reminder_1h'));
    }

    /** @test */
    public function non_admin_cannot_access_settings(): void
    {
        $regularUser = User::factory()->create();
        $this->actingAs($regularUser);

        $this->get(route('admin.platform.settings'))->assertStatus(403);
    }
}
