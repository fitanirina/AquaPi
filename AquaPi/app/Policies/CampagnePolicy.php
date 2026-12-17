<?php

namespace App\Policies;

use App\Models\Campagne;
use App\Models\User;

class CampagnePolicy
{
    public function viewAny(User $user)
    {
        return $user->exploitation_id !== null;
    }

    public function view(User $user, Campagne $campagne)
    {
        return (int) $user->exploitation_id === (int) optional($campagne->bassin)->exploitation_id;
    }

    public function create(User $user)
    {
        return $user->exploitation_id !== null && in_array($user->role, ['admin', 'responsable'], true);
    }

    public function update(User $user, Campagne $campagne)
    {
        return $this->create($user) && $this->view($user, $campagne);
    }

    public function delete(User $user, Campagne $campagne)
    {
        return $this->update($user, $campagne)
            && $campagne->statut !== 'en_cours'
            && ! $campagne->lotPoisson()->exists();
    }
}
