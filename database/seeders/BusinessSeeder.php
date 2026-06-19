<?php

namespace Database\Seeders;

use App\Models\Business;
use Illuminate\Database\Seeder;

class BusinessSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $businesses = [
            [
                'nombre' => 'Estilos Modernos',
                'slug' => 'estilos-modernos',
                'razon_social' => 'Estilos Modernos S.A. de C.V.',
                'rfc' => 'EMO010101ABC',
                'telefono' => '+525512345678',
                'email' => 'contacto@estilosmodernos.com',
                'categoria' => 'peluqueria',
                'descripcion' => 'Peluquería moderna con servicios de corte, peinado y coloración profesional.',
                'estado' => 'approved',
                'meta' => [
                    'horario_general' => '09:00-19:00',
                    'dias_laborales' => ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'],
                    'requiere_deposito' => false,
                ],
            ],
            [
                'nombre' => 'Clínica San Rafael',
                'slug' => 'clinica-san-rafael',
                'razon_social' => 'Clínica San Rafael S.C.',
                'rfc' => 'CSR020202DEF',
                'telefono' => '+525587654321',
                'email' => 'citas@clinicasanrafael.com',
                'categoria' => 'clinica',
                'descripcion' => 'Clínica médica familiar con múltiples especialidades y médicos certificados.',
                'estado' => 'approved',
                'meta' => [
                    'horario_general' => '08:00-20:00',
                    'dias_laborales' => ['lunes', 'martes', 'miércoles', 'jueves', 'viernes'],
                    'requiere_deposito' => true,
                ],
            ],
            [
                'nombre' => 'Taller Mecánico Rodríguez',
                'slug' => 'taller-mecanico-rodriguez',
                'razon_social' => 'Taller Mecánico Rodríguez S.A. de C.V.',
                'rfc' => 'TMR030303GHI',
                'telefono' => '+525598765432',
                'email' => 'servicio@tallerrodriguez.com',
                'categoria' => 'taller_mecanico',
                'descripcion' => 'Taller mecánico automotriz especializado con servicio express y garantía.',
                'estado' => 'approved',
                'meta' => [
                    'horario_general' => '08:00-18:00',
                    'dias_laborales' => ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'],
                    'requiere_deposito' => false,
                ],
            ],
            [
                'nombre' => 'Spa Relax Total',
                'slug' => 'spa-relax-total',
                'razon_social' => 'Spa Relax Total S.A. de C.V.',
                'rfc' => 'SRT040404JKL',
                'telefono' => '+525523456789',
                'email' => 'reservas@sparelax.com',
                'categoria' => 'spa',
                'descripcion' => 'Spa de lujo con tratamientos de relajación, masajes y belleza premium.',
                'estado' => 'approved',
                'meta' => [
                    'horario_general' => '10:00-21:00',
                    'dias_laborales' => ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'],
                    'requiere_deposito' => true,
                ],
            ],
            [
                'nombre' => 'Consultorio Dr. Pérez',
                'slug' => 'consultorio-dr-perez',
                'razon_social' => 'Consultorio Dr. Pérez S.C.',
                'rfc' => 'CDP050505MNO',
                'telefono' => '+525534567890',
                'email' => 'citas@drperez.com',
                'categoria' => 'consultorio',
                'descripcion' => 'Consultorio médico general y medicina preventiva con equipo moderno.',
                'estado' => 'approved',
                'meta' => [
                    'horario_general' => '09:00-17:00',
                    'dias_laborales' => ['lunes', 'martes', 'jueves', 'viernes'],
                    'requiere_deposito' => false,
                ],
            ],
            [
                'nombre' => 'Studio Fitness Pro',
                'slug' => 'studio-fitness-pro',
                'razon_social' => 'Studio Fitness Pro S.A. de C.V.',
                'rfc' => 'SFP060606PQR',
                'telefono' => '+525545678901',
                'email' => 'entrenamientos@studiofitness.com',
                'categoria' => 'gimnasio',
                'descripcion' => 'Gimnasio moderno con clases grupales, entrenadores personales y equipamiento de punta.',
                'estado' => 'approved',
                'meta' => [
                    'horario_general' => '06:00-22:00',
                    'dias_laborales' => ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'],
                    'requiere_deposito' => false,
                ],
            ],
            [
                'nombre' => 'Dental Smile',
                'slug' => 'dental-smile',
                'razon_social' => 'Dental Smile S.C.',
                'rfc' => 'DEN070707STU',
                'telefono' => '+525556789012',
                'email' => 'citas@dentalsmile.com',
                'categoria' => 'consultorio',
                'descripcion' => 'Clínica dental con servicios de ortodoncia, implantes y limpieza profesional.',
                'estado' => 'approved',
                'meta' => [
                    'horario_general' => '09:00-19:00',
                    'dias_laborales' => ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'],
                    'requiere_deposito' => true,
                ],
            ],
            [
                'nombre' => 'Salón de Belleza Luna',
                'slug' => 'salon-belleza-luna',
                'razon_social' => 'Salón de Belleza Luna S.A. de C.V.',
                'rfc' => 'SBL080808VWX',
                'telefono' => '+525567890123',
                'email' => 'reservas@salonluna.com',
                'categoria' => 'peluqueria',
                'descripcion' => 'Salón de belleza integral con manicure, pedicure, faciales y tratamientos capilares.',
                'estado' => 'approved',
                'meta' => [
                    'horario_general' => '10:00-20:00',
                    'dias_laborales' => ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'],
                    'requiere_deposito' => false,
                ],
            ],
            [
                'nombre' => 'Veterinaria Mascotas Felices',
                'slug' => 'veterinaria-mascotas-felices',
                'razon_social' => 'Veterinaria Mascotas Felices S.A. de C.V.',
                'rfc' => 'VMF090909YZA',
                'telefono' => '+525578901234',
                'email' => 'citas@vetfelices.com',
                'categoria' => 'veterinaria',
                'descripcion' => 'Clínica veterinaria con servicios de consulta, cirugía y cuidados preventivos.',
                'estado' => 'approved',
                'meta' => [
                    'horario_general' => '09:00-18:00',
                    'dias_laborales' => ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'],
                    'requiere_deposito' => false,
                ],
            ],
            [
                'nombre' => 'Academia de Baile Ritmo',
                'slug' => 'academia-baile-ritmo',
                'razon_social' => 'Academia de Baile Ritmo S.A. de C.V.',
                'rfc' => 'ABR101010BCD',
                'telefono' => '+525589012345',
                'email' => 'clases@academiritmo.com',
                'categoria' => 'educacion',
                'descripcion' => 'Academia de baile con clases de salsa, bachata, reggaeton y danza moderna.',
                'estado' => 'pending',
                'meta' => [
                    'horario_general' => '16:00-21:00',
                    'dias_laborales' => ['lunes', 'martes', 'miércoles', 'jueves', 'viernes'],
                    'requiere_deposito' => false,
                ],
            ],
        ];

        foreach ($businesses as $businessData) {
            Business::create($businessData);
        }

        $this->command->info('✅ 10 negocios creados (9 aprobados, 1 pendiente)');
    }
}
