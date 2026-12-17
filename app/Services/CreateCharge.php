<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CreateCharge
{
    public function __construct(private readonly InstallmentPlanner $planner) {}

    /**
     * @param  array{description: string, total_cents: int, installments: int, first_due_date: string, fine_bps?: int, monthly_interest_bps?: int}  $data
     */
    public function handle(Customer $customer, array $data): Charge
    {
        $plan = $this->planner->plan(
            (int) $data['total_cents'],
            (int) $data['installments'],
            CarbonImmutable::parse($data['first_due_date']),
        );

        return DB::transaction(function () use ($customer, $data, $plan): Charge {
            $charge = $customer->charges()->create([
                'description' => $data['description'],
                'total_cents' => $data['total_cents'],
                'fine_bps' => $data['fine_bps'] ?? config('billing.default_fine_bps'),
                'monthly_interest_bps' => $data['monthly_interest_bps'] ?? config('billing.default_monthly_interest_bps'),
            ]);

            $charge->installments()->createMany($plan);

            return $charge;
        });
    }
}
