<?php

namespace App\Policies;

use App\Models\Charge;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ChargePolicy
{
    /** Responde 404 para não revelar que o registro existe em outra conta. */
    public function view(User $user, Charge $charge): Response
    {
        return $user->id === $charge->customer->user_id ? Response::allow() : Response::denyAsNotFound();
    }
}
