<?php

use App\Enums\InstallmentStatus;
use App\Models\Customer;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-03-01 12:00:00');
    $this->user = Sanctum::actingAs(User::factory()->create());
    $this->customer = Customer::factory()->for($this->user)->create();
    $this->payload = [
        'customer_id' => $this->customer->id,
        'description' => 'Implantação do sistema',
        'total_cents' => 10_000,
        'installments' => 3,
        'first_due_date' => '2026-03-10',
    ];
});

it('cria a cobrança com as parcelas', function () {
    $this->postJson('/api/charges', $this->payload)
        ->assertCreated()
        ->assertJsonPath('data.customer.id', $this->customer->id)
        ->assertJsonPath('data.installments.*.amount_cents', [3333, 3333, 3334])
        ->assertJsonPath('data.installments.*.due_date', ['2026-03-10', '2026-04-10', '2026-05-10'])
        ->assertJsonPath('data.fine_bps', 200)
        ->assertJsonPath('data.monthly_interest_bps', 100);
});

it('valida os dados da cobrança', function (string $field, mixed $value) {
    $this->postJson('/api/charges', [...$this->payload, $field => $value])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    ['total_cents', 0],
    ['installments', 61],
    ['first_due_date', '2026-02-28'],
    ['first_due_date', '10/03/2026'],
]);

it('não cria cobrança para cliente de outra conta', function () {
    $this->postJson('/api/charges', [...$this->payload, 'customer_id' => Customer::factory()->create()->id])
        ->assertUnprocessable()->assertJsonValidationErrors('customer_id');
});

it('não mostra cobranças de outra conta', function () {
    $own = createCharge($this->customer);
    $other = createCharge();

    $this->getJson('/api/charges')->assertOk()->assertJsonPath('data.*.id', [$own->id]);
    $this->getJson("/api/charges/{$own->id}")->assertOk();
    $this->getJson("/api/charges/{$other->id}")->assertNotFound();
});

it('marca as parcelas vencidas e filtra por status com o valor atualizado', function () {
    createCharge($this->customer, ['installments' => 2]);
    createCharge();
    $this->travelTo('2026-03-11 00:10:00');

    $this->artisan('installments:mark-overdue')->assertSuccessful();

    $this->getJson('/api/installments?status=overdue')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', InstallmentStatus::Overdue->value)
        ->assertJsonPath('data.0.amount_due_cents', 5_102);
    $this->getJson('/api/installments?status=invalido')->assertUnprocessable();
});

it('não marca como vencida a parcela que vence hoje', function () {
    $charge = createCharge($this->customer);
    $this->travelTo('2026-03-10 23:59:00');

    $this->artisan('installments:mark-overdue')->assertSuccessful();

    expect($charge->installments()->first()->status)->toBe(InstallmentStatus::Pending);
});
