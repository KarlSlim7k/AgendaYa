<?php

namespace App\Livewire\Platform;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class PlatformAdminList extends Component
{
    public string $search = '';

    public function boot(): void
    {
        abort_unless(Gate::allows('platform-admin'), 403);
    }

    public function removeAdmin(int $userId): void
    {
        $currentUser = auth()->id();

        // Find the platform admin by user_id (or email lookup)
        $admin = DB::table('platform_admins')
            ->join('users', 'platform_admins.email', '=', 'users.email')
            ->where('users.id', $userId)
            ->whereNull('platform_admins.deleted_at')
            ->select('platform_admins.*')
            ->first();

        if (! $admin) {
            session()->flash('error', 'Administrador no encontrado.');
            return;
        }

        if ($userId === $currentUser) {
            session()->flash('error', 'No puedes removerte a ti mismo.');
            return;
        }

        DB::table('platform_admins')->where('id', $admin->id)->update([
            'deleted_at' => now(),
        ]);

        session()->flash('message', 'Admin removido correctamente.');
    }

    public function render()
    {
        $query = DB::table('platform_admins')
            ->join('users', 'platform_admins.email', '=', 'users.email')
            ->whereNull('platform_admins.deleted_at')
            ->select(
                'platform_admins.id as admin_id',
                'users.id as user_id',
                'users.nombre',
                'users.apellidos',
                'users.email',
                'platform_admins.created_at'
            );

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('users.nombre', 'like', "%{$this->search}%")
                  ->orWhere('users.email', 'like', "%{$this->search}%");
            });
        }

        $admins = $query->orderBy('platform_admins.created_at', 'desc')->get();

        return view('livewire.platform.platform-admin-list', compact('admins'))
            ->layout('layouts.admin', [
                'sectionLabel' => 'Administradores',
                'title' => 'Administradores de Plataforma',
                'breadcrumbs' => [
                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                    ['label' => 'Administradores', 'url' => null],
                ],
            ]);
    }
}
