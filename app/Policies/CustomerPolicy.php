<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CustomerPolicy
{
    /** Responde 404 para não revelar que o registro existe em outra conta. */
    public function view(User $user, Customer $customer): Response
    {
        return $user->id === $customer->user_id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, Customer $customer): Response
    {
        return $this->view($user, $customer);
    }
}
