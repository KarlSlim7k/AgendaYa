<?php

namespace Tests\Feature\Platform;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PlatformAdminManagementTest extends TestCase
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
    public function platform_admin_can_view_admin_list(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get(route('admin.platform.admins'));

        $response->assertStatus(200);
        $response->assertSee('Administradores de Plataforma');
    }

    /** @test */
    public function admin_list_shows_current_admin(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get(route('admin.platform.admins'));

        $response->assertStatus(200);
        $response->assertSee($this->admin->nombre);
    }

    /** @test */
    public function admin_list_requires_auth(): void
    {
        $response = $this->get(route('admin.platform.admins'));
        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function non_admin_cannot_access_admin_list(): void
    {
        $regularUser = User::factory()->create();
        $this->actingAs($regularUser);

        $this->get(route('admin.platform.admins'))->assertStatus(403);
    }

    /** @test */
    public function platform_admin_can_view_create_page(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get(route('admin.platform.admins.create'));

        $response->assertStatus(200);
        $response->assertSee('Nuevo Administrador');
    }

    /** @test */
    public function platform_admin_can_create_new_admin(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(\App\Livewire\Platform\PlatformAdminCreate::class)
            ->set('nombre', 'Nuevo Admin')
            ->set('email', 'nuevo@admin.com')
            ->set('password', 'password123')
            ->set('passwordConfirmation', 'password123')
            ->call('save');

        $this->assertDatabaseHas('users', ['email' => 'nuevo@admin.com']);
        $this->assertDatabaseHas('platform_admins', [
            'email' => 'nuevo@admin.com',
        ]);
    }

    /** @test */
    public function create_admin_validates_required_fields(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(\App\Livewire\Platform\PlatformAdminCreate::class)
            ->set('nombre', '')
            ->set('email', '')
            ->set('password', '')
            ->set('passwordConfirmation', '')
            ->call('save')
            ->assertHasErrors(['nombre', 'email', 'password', 'passwordConfirmation']);
    }

    /** @test */
    public function create_admin_validates_password_confirmation(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(\App\Livewire\Platform\PlatformAdminCreate::class)
            ->set('nombre', 'Test Admin')
            ->set('email', 'test@admin.com')
            ->set('password', 'password123')
            ->set('passwordConfirmation', 'different')
            ->call('save')
            ->assertHasErrors(['passwordConfirmation']);
    }

    /** @test */
    public function create_admin_validates_unique_email(): void
    {
        User::factory()->create(['email' => 'exists@admin.com']);

        $this->actingAs($this->admin);

        Livewire::test(\App\Livewire\Platform\PlatformAdminCreate::class)
            ->set('nombre', 'Exists Admin')
            ->set('email', 'exists@admin.com')
            ->set('password', 'password123')
            ->set('passwordConfirmation', 'password123')
            ->call('save')
            ->assertHasErrors(['email']);
    }
}
