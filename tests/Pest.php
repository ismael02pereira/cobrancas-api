<?php

use App\Models\Charge;
use App\Models\Customer;
use App\Services\CreateCharge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/** @param array<string, mixed> $overrides */
function createCharge(?Customer $customer = null, array $overrides = []): Charge
{
    return app(CreateCharge::class)->handle($customer ?? Customer::factory()->create(), [
        'description' => 'Mensalidade',
        'total_cents' => 10_000,
        'installments' => 1,
        'first_due_date' => '2026-03-10',
        ...$overrides,
    ]);
}
