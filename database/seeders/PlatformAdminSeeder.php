<?php

namespace Database\Seeders;

use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PlatformAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = 'admin@citasempresariales.com';

        // Crear superadmin principal
        PlatformAdmin::create([
            'nombre' => 'Administrador Principal',
            'email' => $email,
            'password' => 'password', // Se hasheará automáticamente
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        // El login web autentica contra la tabla `users` (guard web).
        // El Gate `platform-admin` (AppServiceProvider) concede acceso comparando
        // el email del User autenticado contra `platform_admins`, por lo que
        // necesita un User homónimo para poder iniciar sesión.
        User::firstOrCreate(
            ['email' => $email],
            [
                'nombre' => 'Administrador Principal',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('✅ 1 Platform Admin creado (platform_admins + users)');
    }
}
