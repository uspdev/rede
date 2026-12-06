<?php

namespace App\Policies;

use App\Models\Equipamento;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Equipamentos: só administradores (listar, cadastrar, ver, editar e excluir).
 */
class EquipamentoPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->admin($user);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function view(User $user, Equipamento $equipamento): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Equipamento $equipamento): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Equipamento $equipamento): bool
    {
        return $this->admin($user);
    }

    private function admin(User $user): bool
    {
        return Gate::forUser($user)->allows('admin');
    }
}
