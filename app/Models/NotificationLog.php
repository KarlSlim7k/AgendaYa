<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationLog extends Model
{
    use HasFactory;

    protected $table = 'notification_logs';

    protected $fillable = [
        'user_id',
        'business_id',
        'appointment_id',
        'tipo',
        'evento',
        'estado',
        'intentos',
        'ultimo_intento',
        'metadata',
        'leida_en',
    ];

    protected $casts = [
        'metadata' => 'array',
        'ultimo_intento' => 'datetime',
        'leida_en' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Tipos de canal.
     */
    const TIPO_EMAIL = 'email';
    const TIPO_WHATSAPP = 'whatsapp';
    const TIPO_SMS = 'sms';
    const TIPO_WEB_PUSH = 'web_push';

    /**
     * Estados de env\u00edo.
     */
    const ESTADO_ENVIADO = 'enviado';
    const ESTADO_FALLIDO = 'fallido';
    const ESTADO_REINTENTADO = 'reintentado';

    /**
     * Tipos de evento.
     */
    const EVENTO_CONFIRMACION = 'confirmacion';
    const EVENTO_RECORDATORIO_24H = 'recordatorio_24h';
    const EVENTO_RECORDATORIO_1H = 'recordatorio_1h';
    const EVENTO_CANCELACION = 'cancelacion';
    const EVENTO_REPROGRAMACION = 'reprogramacion';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('leida_en');
    }

    public function scopeRead(Builder $query): Builder
    {
        return $query->whereNotNull('leida_en');
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeRecent(Builder $query): Builder
    {
        return $query->orderByDesc('created_at');
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('tipo', $type);
    }

    public function scopeOfEvent(Builder $query, string $event): Builder
    {
        return $query->where('evento', $event);
    }

    public function isUnread(): bool
    {
        return $this->leida_en === null;
    }

    public function markAsRead(): bool
    {
        if ($this->leida_en !== null) {
            return true;
        }
        $this->leida_en = now();
        return $this->save();
    }

    public function getIconAttribute(): string
    {
        return match ($this->evento) {
            self::EVENTO_CONFIRMACION => 'check-circle',
            self::EVENTO_CANCELACION => 'x-circle',
            self::EVENTO_REPROGRAMACION => 'calendar',
            self::EVENTO_RECORDATORIO_24H, self::EVENTO_RECORDATORIO_1H => 'bell',
            default => 'information-circle',
        };
    }

    public function getColorAttribute(): string
    {
        return match ($this->evento) {
            self::EVENTO_CONFIRMACION => 'emerald',
            self::EVENTO_CANCELACION => 'rose',
            self::EVENTO_REPROGRAMACION => 'violet',
            self::EVENTO_RECORDATORIO_24H, self::EVENTO_RECORDATORIO_1H => 'amber',
            default => 'slate',
        };
    }
}
