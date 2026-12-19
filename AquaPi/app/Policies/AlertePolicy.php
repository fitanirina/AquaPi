<?php

namespace App\Policies;

use App\Models\Alerte;
use App\Models\User;

class AlertePolicy
{
    public function view(User $user, Alerte $alerte)
    {
        return (int) $user->exploitation_id === (int) $alerte->exploitation_id;
    }

    public function update(User $user, Alerte $alerte)
    {
        return $this->view($user, $alerte)
            && in_array($user->role, ['admin', 'responsable', 'technicien'], true);
    }
}
