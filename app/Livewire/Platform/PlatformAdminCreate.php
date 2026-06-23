<?php

namespace App\Livewire\Platform;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class PlatformAdminCreate extends Component
{
    public string $nombre = '';
    public string $email = '';
    public string $password = '';
    public string $passwordConfirmation = '';

    public function boot(): void
    {
        abort_unless(Gate::allows('platform-admin'), 403);
    }

    protected function rules(): array
    {
        return [
            'nombre' => 'required|string|min:3|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|min:8',
            'passwordConfirmation' => 'required|same:password',
        ];
    }

    public function save(): void
    {
        $this->validate();

        try {
            DB::transaction(function () {
                $user = User::create([
                    'nombre' => $this->nombre,
                    'email' => $this->email,
                    'password' => Hash::make($this->password),
                    'email_verified_at' => now(),
                ]);

                DB::table('platform_admins')->insert([
                    'nombre' => $this->nombre,
                    'email' => $this->email,
                    'password' => Hash::make($this->password),
                    'activo' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            session()->flash('message', 'Administrador creado correctamente.');
            $this->redirect(route('admin.platform.admins'));
        } catch (\Exception $e) {
            session()->flash('error', 'Error al crear el administrador: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.platform.platform-admin-create')
            ->layout('layouts.admin', [
                'sectionLabel' => 'Administradores',
                'title' => 'Nuevo Administrador de Plataforma',
                'breadcrumbs' => [
                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                    ['label' => 'Administradores', 'url' => route('admin.platform.admins')],
                    ['label' => 'Nuevo', 'url' => null],
                ],
            ]);
    }
}
