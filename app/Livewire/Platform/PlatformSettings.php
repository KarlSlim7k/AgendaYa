<?php

namespace App\Livewire\Platform;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class PlatformSettings extends Component
{
    public array $settings = [];
    public bool $saved = false;

    public function boot(): void
    {
        abort_unless(Gate::allows('platform-admin'), 403);
    }

    private const SETTING_KEYS = [
        'email_notifications_enabled',
        'whatsapp_notifications_enabled',
        'require_email_verification',
        'appointment_reminder_24h',
        'appointment_reminder_1h',
    ];

    private const SETTING_LABELS = [
        'email_notifications_enabled' => 'Notificaciones por Email',
        'whatsapp_notifications_enabled' => 'Notificaciones por WhatsApp',
        'require_email_verification' => 'Verificación de Email',
        'appointment_reminder_24h' => 'Recordatorio 24h',
        'appointment_reminder_1h' => 'Recordatorio 1h',
    ];

    private const SETTING_DESCRIPTIONS = [
        'email_notifications_enabled' => 'Enviar notificaciones por correo electrónico',
        'whatsapp_notifications_enabled' => 'Enviar notificaciones por WhatsApp',
        'require_email_verification' => 'Exigir verificación de email al registrarse',
        'appointment_reminder_24h' => 'Enviar recordatorio 24 horas antes de la cita',
        'appointment_reminder_1h' => 'Enviar recordatorio 1 hora antes de la cita',
    ];

    public function mount(): void
    {
        foreach (self::SETTING_KEYS as $key) {
            $this->settings[$key] = PlatformSetting::getByClave($key, true);
        }
    }

    public function toggle(string $key): void
    {
        if (! in_array($key, self::SETTING_KEYS)) return;

        $this->settings[$key] = ! $this->settings[$key];
        $this->save();
    }

    public function save(): void
    {
        foreach (self::SETTING_KEYS as $key) {
            PlatformSetting::updateOrCreate(
                ['clave' => $key],
                [
                    'valor' => $this->settings[$key] ? '1' : '0',
                    'tipo' => 'boolean',
                    'descripcion' => self::SETTING_DESCRIPTIONS[$key] ?? '',
                ]
            );
        }

        $this->saved = true;
    }

    public function render()
    {
        return view('livewire.platform.platform-settings', [
            'settingCards' => collect(self::SETTING_KEYS)->map(fn($key) => [
                'key' => $key,
                'label' => self::SETTING_LABELS[$key],
                'description' => self::SETTING_DESCRIPTIONS[$key],
                'enabled' => (bool) ($this->settings[$key] ?? false),
            ]),
        ])->layout('layouts.admin', [
            'sectionLabel' => 'Configuración',
            'title' => 'Configuración de Plataforma',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                ['label' => 'Configuración', 'url' => null],
            ],
        ]);
    }
}
