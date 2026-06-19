<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Negocio/Tenant del sistema.
 * 
 * Cada negocio es un tenant independiente con sus propias:
 * - Sucursales (business_locations)
 * - Servicios (services)
 * - Empleados (employees)
 * - Citas (appointments)
 * 
 * @property int $id
 * @property string $nombre
 * @property string|null $razon_social
 * @property string|null $rfc
 * @property string $telefono
 * @property string $email
 * @property string $categoria
 * @property string|null $descripcion
 * @property string|null $logo_url
 * @property string $estado pending|approved|suspended|inactive
 * @property array|null $meta
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 */
class Business extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nombre',
        'razon_social',
        'rfc',
        'telefono',
        'email',
        'categoria',
        'descripcion',
        'logo_url',
        'estado',
        'meta',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'meta' => 'array',
        'calificacion_promedio' => 'decimal:1',
        'total_resenas' => 'integer',
    ];

    /**
     * Sucursales del negocio.
     */
    public function locations()
    {
        return $this->hasMany(BusinessLocation::class);
    }

    /**
     * Sucursales activas del negocio.
     */
    public function activeLocations()
    {
        return $this->hasMany(BusinessLocation::class)->where('activo', true);
    }

    /**
     * Usuarios con roles en este negocio.
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'business_user_roles')
            ->withPivot('role_id', 'asignado_el')
            ->withTimestamps();
    }

    /**
     * Roles asignados en este negocio.
     */
    public function userRoles()
    {
        return $this->hasMany(BusinessUserRole::class);
    }

    /**
     * Servicios del negocio.
     */
    public function services()
    {
        return $this->hasMany(Service::class);
    }

    /**
     * Empleados del negocio.
     */
    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Citas del negocio.
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Scope para negocios activos/aprobados.
     */
    public function scopeActive($query)
    {
        return $query->where('estado', 'approved');
    }

    /**
     * Scope para negocios pendientes de aprobación.
     */
    public function scopePending($query)
    {
        return $query->where('estado', 'pending');
    }

    /**
     * Buscar negocio aprobado por slug.
     */
    public function scopeApprovedBySlug($query, string $slug)
    {
        return $query->where('slug', $slug)->where('estado', 'approved');
    }

    /**
     * Categorías legibles para mostrar al usuario.
     */
    public function getCategoriaLabelAttribute(): string
    {
        $labels = [
            'peluqueria' => 'Peluquería',
            'clinica' => 'Clínica',
            'taller_mecanico' => 'Taller Mecánico',
            'spa' => 'Spa',
            'consultorio' => 'Consultorio',
            'gimnasio' => 'Gimnasio',
            'restaurante' => 'Restaurante',
            'estetica' => 'Estética',
            'veterinaria' => 'Veterinaria',
            'dental' => 'Dental',
        ];

        return $labels[$this->categoria] ?? ucfirst($this->categoria);
    }

    /**
     * URL pública del negocio.
     */
    public function getPublicUrlAttribute(): string
    {
        return url('/n/' . $this->slug);
    }

    /**
     * URL pública de reservar.
     */
    public function getBookingUrlAttribute(): string
    {
        return url('/booking/' . $this->slug);
    }
}
