<?php

namespace App\Policies;

use App\Models\Bassin;
use App\Models\User;

class BassinPolicy
{
    public function viewAny(User $user)
    {
        return $user->exploitation_id !== null;
    }

    public function view(User $user, Bassin $bassin)
    {
        return (int) $user->exploitation_id === (int) $bassin->exploitation_id;
    }

    public function create(User $user)
    {
        return $user->exploitation_id !== null && in_array($user->role, ['admin', 'responsable'], true);
    }

    public function update(User $user, Bassin $bassin)
    {
        return $this->create($user) && $this->view($user, $bassin);
    }

    public function delete(User $user, Bassin $bassin)
    {
        return $this->update($user, $bassin)
            && ! $bassin->campagnes()->exists()
            && ! $bassin->capteurs()->exists()
            && ! $bassin->activites()->exists()
            && ! $bassin->alertes()->exists();
    }
}
