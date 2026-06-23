<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Asignación multi-tenant de roles a usuarios por negocio.
 *
 * Un usuario puede tener diferentes roles en diferentes negocios:
 * - Juan es STAFF en Negocio A
 * - Juan es ADMIN en Negocio B
 *
 * @property int $id
 * @property int $user_id
 * @property int $business_id
 * @property int $role_id
 * @property int|null $assigned_by
 * @property \Illuminate\Support\Carbon $asignado_el
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 */
class BusinessUserRole extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'business_id',
        'role_id',
        'location_id',
        'assigned_by',
        'asignado_el',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'asignado_el' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     *
     * Aplica Global Scope para filtrar por business_id del usuario actual.
     *
     * A diferencia de Service/Employee/Appointment/BusinessLocation, este modelo
     * NO usa TenantScope (que vacía el resultado si current_business_id es null):
     * business_user_roles es la tabla que se consulta para DESCUBRIR el negocio
     * del usuario antes de que current_business_id esté seteado (login, redirect
     * de /dashboard). Endurecerla rompería ese bootstrapping.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('business', function (Builder $builder) {
            if (auth()->check() && auth()->user()->current_business_id) {
                $builder->where('business_id', auth()->user()->current_business_id);
            }
        });

        static::creating(function ($model) {
            if (! $model->asignado_el) {
                $model->asignado_el = now();
            }

            if ($model->role && $model->role->nombre === 'NEGOCIO_MANAGER' && $model->location_id === null) {
                \Illuminate\Support\Facades\Log::warning('NEGOCIO_MANAGER created without location_id', [
                    'user_id' => $model->user_id,
                    'business_id' => $model->business_id,
                    'role_id' => $model->role_id,
                ]);
            }
        });
    }

    /**
     * Usuario al que se le asigna el rol.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Negocio en el que se asigna el rol.
     */
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Rol asignado.
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function location()
    {
        return $this->belongsTo(BusinessLocation::class);
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
