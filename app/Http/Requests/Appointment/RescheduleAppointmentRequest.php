<?php

namespace App\Http\Requests\Appointment;

use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;

class RescheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'fecha_hora_inicio' => ['required', 'date', 'after:now'],
            'notas_cliente' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (! $this->employee_id) {
                return;
            }

            /** @var Appointment|null $appointment */
            $appointment = Appointment::withoutGlobalScopes()
                ->where('user_id', $this->user()->id)
                ->find($this->route('id'));

            if (! $appointment) {
                return;
            }

            $employee = Employee::find($this->employee_id);
            if ($employee && $employee->business_id !== $appointment->business_id) {
                $validator->errors()->add('employee_id', 'El empleado no pertenece al negocio de la cita.');
                return;
            }

            $service = Service::find($appointment->service_id);
            if ($employee && $service) {
                $canPerform = $employee->services()
                    ->where('services.id', $service->id)
                    ->exists();
                if (! $canPerform) {
                    $validator->errors()->add('employee_id', 'El empleado no est\u00e1 capacitado para este servicio.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'employee_id.required' => 'Selecciona un empleado.',
            'employee_id.exists' => 'El empleado seleccionado no existe.',
            'fecha_hora_inicio.required' => 'Selecciona fecha y hora.',
            'fecha_hora_inicio.after' => 'La nueva fecha debe ser futura.',
        ];
    }
}
