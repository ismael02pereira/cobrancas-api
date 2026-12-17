<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use App\Services\CreateCharge;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Dados fictícios para testar a API localmente. */
    public function run(CreateCharge $createCharge): void
    {
        $user = User::factory()->create(['name' => 'Usuário Demo', 'email' => 'demo@example.com']);

        Customer::factory(3)->for($user)->create()->each(
            fn (Customer $customer) => $createCharge->handle($customer, [
                'description' => 'Mensalidade do sistema',
                'total_cents' => 100_000,
                'installments' => 3,
                'first_due_date' => today()->subDays(10)->toDateString(),
            ]),
        );
    }
}
