<?php

namespace Tests\Feature\Api;

use App\Models\Business;
use App\Models\BusinessUserRole;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UploadApiTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder']);

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->admin = User::factory()->create(['current_business_id' => $this->business->id]);
        BusinessUserRole::create([
            'user_id' => $this->admin->id,
            'business_id' => $this->business->id,
            'role_id' => Role::where('nombre', 'NEGOCIO_ADMIN')->first()->id,
        ]);
        $this->admin->refresh();
    }

    /** @test */
    public function admin_can_upload_business_logo()
    {
        Storage::fake('public');
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/v1/uploads/business-logo', [
            'imagen' => UploadedFile::fake()->image('logo.png', 200, 200),
        ]);

        $response->assertOk()->assertJsonStructure(['url', 'data']);

        $this->assertNotNull($this->business->fresh()->logo_url);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    /** @test */
    public function admin_can_upload_employee_avatar()
    {
        Storage::fake('public');
        $employee = Employee::factory()->create(['business_id' => $this->business->id]);
        Sanctum::actingAs($this->admin);

        $response = $this->postJson("/api/v1/uploads/employee-avatar/{$employee->id}", [
            'imagen' => UploadedFile::fake()->image('avatar.jpg'),
        ]);

        $response->assertOk();
        $this->assertNotNull($employee->fresh()->avatar_url);
    }

    /** @test */
    public function it_rejects_non_image_files()
    {
        Storage::fake('public');
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/v1/uploads/business-logo', [
            'imagen' => UploadedFile::fake()->create('malware.pdf', 100, 'application/pdf'),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('imagen');
    }

    /** @test */
    public function non_admin_cannot_upload_logo()
    {
        Storage::fake('public');
        $staff = User::factory()->create(['current_business_id' => $this->business->id]);
        BusinessUserRole::create([
            'user_id' => $staff->id,
            'business_id' => $this->business->id,
            'role_id' => Role::where('nombre', 'NEGOCIO_STAFF')->first()->id,
        ]);
        Sanctum::actingAs($staff->fresh());

        $this->postJson('/api/v1/uploads/business-logo', [
            'imagen' => UploadedFile::fake()->image('logo.png'),
        ])->assertForbidden();
    }
}
