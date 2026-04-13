<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public function log(string $action, ?Model $model = null, ?array $oldValues = null, ?array $newValues = null): AuditLog
    {
        $user = auth()->user();

        return AuditLog::create([
            'user_id' => $user?->id,
            'business_id' => $user?->current_business_id,
            'location_id' => $this->resolveLocationId($user),
            'action' => $action,
            'model_type' => $model ? get_class($model) : null,
            'model_id' => $model?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'created_at' => now(),
        ]);
    }

    private function resolveLocationId(?User $user): ?int
    {
        if (!$user) {
            return null;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            return $user->current_location_id;
        }

        return null;
    }
}