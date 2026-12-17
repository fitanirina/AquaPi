<?php

namespace App\Policies;

use App\Models\LotPoisson;
use App\Models\User;

class LotPoissonPolicy
{
    public function view(User $user, LotPoisson $lot)
    {
        return (int) $user->exploitation_id === (int) optional(optional($lot->campagne)->bassin)->exploitation_id;
    }

    public function create(User $user)
    {
        return $user->exploitation_id !== null && in_array($user->role, ['admin', 'responsable'], true);
    }

    public function update(User $user, LotPoisson $lot)
    {
        return $this->create($user) && $this->view($user, $lot);
    }
}
