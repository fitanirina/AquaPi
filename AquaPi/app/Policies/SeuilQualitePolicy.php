<?php

namespace App\Policies;

use App\Models\SeuilQualite;
use App\Models\User;

class SeuilQualitePolicy
{
    public function create(User $user)
    {
        return $user->exploitation_id !== null && in_array($user->role, ['admin', 'responsable'], true);
    }

    public function view(User $user, SeuilQualite $seuil)
    {
        return (int) $user->exploitation_id === (int) $seuil->exploitation_id;
    }

    public function update(User $user, SeuilQualite $seuil)
    {
        return $this->create($user) && $this->view($user, $seuil);
    }
}
