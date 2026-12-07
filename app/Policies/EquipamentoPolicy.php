<?php

namespace App\Policies;

use App\Models\Equipamento;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Equipamentos: o admin faz tudo; quem foi colocado como administrador de uma rede
 * cadastra, vê, altera e remove só os equipamentos dessa(s) rede(s).
 */
class EquipamentoPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->admin($user) || $user->idsRedesAdministradas() !== [];
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Equipamento $equipamento): bool
    {
        return $this->podeNaRede($user, $equipamento);
    }

    public function update(User $user, Equipamento $equipamento): bool
    {
        return $this->podeNaRede($user, $equipamento);
    }

    public function delete(User $user, Equipamento $equipamento): bool
    {
        return $this->podeNaRede($user, $equipamento);
    }

    /**
     * Desativar (ou deixar sem rede/IP) é só do admin: o administrador de rede
     * perderia o acesso ao equipamento, que sai da rede.
     */
    public function desativar(User $user, Equipamento $equipamento): bool
    {
        return $this->admin($user);
    }

    /** Admin, ou administrador da rede em que o equipamento está */
    private function podeNaRede(User $user, Equipamento $equipamento): bool
    {
        return $this->admin($user)
            || ($equipamento->rede_id && in_array((int) $equipamento->rede_id, $user->idsRedesAdministradas(), true));
    }

    private function admin(User $user): bool
    {
        return Gate::forUser($user)->allows('admin');
    }
}
