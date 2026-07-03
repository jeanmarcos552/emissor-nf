<?php

namespace App\Policies;

use App\Models\Empresa;
use App\Models\User;

class EmpresaPolicy
{
    /**
     * Só o dono acessa/gerencia a empresa (e, por extensão, suas notas).
     */
    public function view(User $user, Empresa $empresa): bool
    {
        return $user->id === $empresa->user_id;
    }

    public function update(User $user, Empresa $empresa): bool
    {
        return $user->id === $empresa->user_id;
    }

    public function delete(User $user, Empresa $empresa): bool
    {
        return $user->id === $empresa->user_id;
    }
}
