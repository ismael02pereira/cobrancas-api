<?php

use App\Models\Customer;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = Sanctum::actingAs(User::factory()->create());
});

it('cadastra um cliente e guarda o documento sem máscara', function () {
    $this->postJson('/api/customers', [
        'name' => 'Maria',
        'email' => 'maria@example.com',
        'document' => '529.982.247-25',
    ])->assertCreated()->assertJsonPath('data.document', '52998224725');
});

it('recusa documento inválido', function () {
    $this->postJson('/api/customers', [
        'name' => 'Maria', 'email' => 'maria@example.com', 'document' => '123',
    ])->assertUnprocessable()->assertJsonValidationErrors('document');
});

it('recusa documento repetido só dentro da mesma conta', function () {
    Customer::factory()->create(['document' => '52998224725']);
    $data = ['name' => 'Maria', 'email' => 'maria@example.com', 'document' => '52998224725'];

    $this->postJson('/api/customers', $data)->assertCreated();
    $this->postJson('/api/customers', $data)->assertUnprocessable();
});

it('atualiza mantendo o próprio documento', function () {
    $customer = Customer::factory()->for($this->user)->create();

    $this->putJson("/api/customers/{$customer->id}", [
        'name' => 'Novo nome', 'email' => $customer->email, 'document' => $customer->document,
    ])->assertOk()->assertJsonPath('data.name', 'Novo nome');
});

it('não mostra nem altera clientes de outra conta', function () {
    $other = Customer::factory()->create();

    $this->getJson('/api/customers')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/customers/{$other->id}")->assertNotFound();
    $this->putJson("/api/customers/{$other->id}", [
        'name' => 'X', 'email' => 'x@example.com', 'document' => '52998224725',
    ])->assertNotFound();
});
