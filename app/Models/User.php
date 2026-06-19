<?php

namespace App\Models;

use App\Support\ColumnResolver;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Usuario final de la plataforma (tabla global sin business_id).
 * 
 * Los usuarios pueden:
 * - Reservar citas en múltiples negocios (como clientes)
 * - Tener roles de staff/admin en negocios específicos vía business_user_roles
 * 
 * @property int $id
 * @property string $nombre
 * @property string|null $apellidos
 * @property string $email
 * @property string|null $telefono
 * @property string $password
 * @property string|null $foto_perfil_url
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, SoftDeletes, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nombre',
        'apellidos',
        'email',
        'telefono',
        'password',
        'foto_perfil_url',
        'current_business_id',
        'current_location_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_preferences' => 'array',
        ];
    }

    /**
     * Default preferences when user has none set.
     */
    public const DEFAULT_NOTIFICATION_PREFERENCES = [
        'email_confirmacion' => true,
        'email_recordatorio_24h' => true,
        'email_recordatorio_1h' => true,
        'email_cancelacion' => true,
        'email_reprogramacion' => true,
        'web_push' => false,
    ];

    /**
     * Obtener preferencias con defaults aplicados.
     */
    public function notificationPreferences(): array
    {
        return array_merge(self::DEFAULT_NOTIFICATION_PREFERENCES, $this->notification_preferences ?? []);
    }

    /**
     * Verifica si el usuario acepta un tipo de notificaci\u00f3n.
     */
    public function acceptsNotification(string $type): bool
    {
        return (bool) ($this->notificationPreferences()[$type] ?? false);
    }

    /**
     * Notificaciones del usuario (bandeja).
     */
    public function notificationLogs()
    {
        return $this->hasMany(NotificationLog::class);
    }

    /**
     * Roles del usuario en diferentes negocios (multi-tenant).
     */
    public function businessRoles()
    {
        return $this->hasMany(BusinessUserRole::class);
    }

    /**
     * Negocios donde el usuario tiene roles asignados.
     */
    public function businesses()
    {
        return $this->belongsToMany(Business::class, 'business_user_roles')
            ->withPivot('role_id')
            ->withTimestamps();
    }

    /**
     * Citas del usuario como cliente.
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Obtener el negocio activo actual del usuario.
     */
    public function currentBusiness()
    {
        return $this->belongsTo(Business::class, 'current_business_id');
    }

    /**
     * Obtener la sucursal activa actual del usuario.
     */
    public function currentLocation()
    {
        return $this->belongsTo(BusinessLocation::class, 'current_location_id');
    }

    public function getManagerLocationId(): ?int
    {
        if ($this->hasRoleInBusiness('NEGOCIO_MANAGER', $this->current_business_id)) {
            return $this->current_location_id;
        }

        return null;
    }

    public function hasRoleInBusiness(string $roleName, int $businessId, ?int $locationId = null): bool
    {
        $roleCol = ColumnResolver::roleNameColumn();

        $query = $this->businessRoles()
            ->whereHas('role', fn($q) => $q->where($roleCol, $roleName))
            ->where('business_id', $businessId);

        if ($locationId !== null) {
            $query->where('location_id', $locationId);
        }

        return $query->exists();
    }

    public function hasPermissionInBusiness(string $permissionName, int $businessId, ?int $locationId = null): bool
    {
        $permCol = ColumnResolver::permissionNameColumn();

        $query = $this->businessRoles()
            ->where('business_id', $businessId)
            ->whereHas('role.permissions', fn($q) => $q->where($permCol, $permissionName));

        if ($locationId !== null) {
            $query->where('location_id', $locationId);
        }

        return $query->exists();
    }
}
