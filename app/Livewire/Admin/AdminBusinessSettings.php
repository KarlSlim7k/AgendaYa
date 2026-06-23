<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesBusinessRole;
use App\Livewire\Concerns\UsesBusinessLayout;
use Livewire\Component;

class AdminBusinessSettings extends Component
{
    use AuthorizesBusinessRole, UsesBusinessLayout;

    public function boot(): void
    {
        $this->authorizeRoles('NEGOCIO_ADMIN');
    }

    public array $form = [
        'booking' => [
            'min_notice_minutes' => 60,
            'max_days_ahead' => 30,
            'auto_confirm' => false,
            'allow_booking_outside_hours' => false,
            'max_slots_per_day' => 8,
        ],
        'cancellation' => [
            'free_cancellation_minutes' => 120,
            'late_cancel_fee_percent' => 50,
            'no_show_fee_percent' => 100,
            'require_reason' => true,
        ],
        'branding' => [
            'primary_color' => '#059669',
            'accent_color' => '#10b981',
            'custom_logo_url' => '',
            'booking_page_title' => '',
        ],
    ];

    public string $activeTab = 'booking';

    protected $sectionLabel = 'Configuración';
    protected $pageTitle = 'Configuración del Negocio';

    protected function rules(): array
    {
        return [
            'form.booking.min_notice_minutes' => 'required|integer|min:0|max:1440',
            'form.booking.max_days_ahead' => 'required|integer|min:1|max:365',
            'form.booking.auto_confirm' => 'boolean',
            'form.booking.allow_booking_outside_hours' => 'boolean',
            'form.booking.max_slots_per_day' => 'integer|min:1|max:50',
            'form.cancellation.free_cancellation_minutes' => 'required|integer|min:0|max:10080',
            'form.cancellation.late_cancel_fee_percent' => 'required|integer|min:0|max:100',
            'form.cancellation.no_show_fee_percent' => 'required|integer|min:0|max:100',
            'form.cancellation.require_reason' => 'boolean',
            'form.branding.primary_color' => 'nullable|string|max:7',
            'form.branding.accent_color' => 'nullable|string|max:7',
            'form.branding.custom_logo_url' => 'nullable|url|max:500',
            'form.branding.booking_page_title' => 'nullable|string|max:100',
        ];
    }

    public function mount(): void
    {
        $business = auth()->user()->currentBusiness;
        if (! $business) return;

        $meta = $business->meta ?? [];

        $this->form['booking'] = array_merge(
            $this->form['booking'],
            $meta['booking'] ?? []
        );
        $this->form['cancellation'] = array_merge(
            $this->form['cancellation'],
            $meta['cancellation'] ?? []
        );
        $this->form['branding'] = array_merge(
            $this->form['branding'],
            $meta['branding'] ?? []
        );
    }

    public function save(): void
    {
        $this->validate();

        $business = auth()->user()->currentBusiness;
        if (! $business) {
            session()->flash('error', 'No se pudo encontrar el negocio.');
            return;
        }

        $currentMeta = $business->meta ?? [];

        $business->update([
            'meta' => array_merge($currentMeta, [
                'booking' => $this->form['booking'],
                'cancellation' => $this->form['cancellation'],
                'branding' => $this->form['branding'],
            ]),
        ]);

        session()->flash('message', 'Configuración guardada correctamente.');
    }

    public function render()
    {
        return $this->renderInBusinessLayout(
            'livewire.admin.admin-business-settings',
            [],
            'Configuración',
            'Configuración'
        );
    }
}
