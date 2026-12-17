<?php

use App\Models\User;

it('cadastra e usa o token recebido', function () {
    $token = $this->postJson('/api/register', [
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'password' => 'senha-segura',
    ])->assertCreated()->json('token');

    $this->withToken($token)->getJson('/api/customers')->assertOk();
});

it('faz login com a senha certa e recusa a errada', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()->assertJsonStructure(['token']);

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'errada'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('invalida o token no logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api')->plainTextToken;

    $this->withToken($token)->postJson('/api/logout')->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});

it('limita as tentativas de login', function () {
    foreach (range(1, 10) as $ignored) {
        $this->postJson('/api/login', ['email' => 'x@example.com', 'password' => 'x'])->assertUnprocessable();
    }

    $this->postJson('/api/login', ['email' => 'x@example.com', 'password' => 'x'])->assertTooManyRequests();
});

it('exige autenticação', function (string $uri) {
    $this->getJson($uri)->assertUnauthorized();
})->with(['/api/customers', '/api/charges', '/api/installments']);
