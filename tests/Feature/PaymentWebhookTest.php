<?php

use App\Enums\InstallmentStatus;
use App\Enums\WebhookEventStatus;
use App\Jobs\ProcessPaymentWebhook;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->installment = createCharge()->installments()->first();

    $this->payload = fn (array $data = [], array $root = []) => [
        'event_id' => 'evt_1',
        'type' => 'payment.confirmed',
        ...$root,
        'data' => [
            'reference' => $this->installment->reference,
            'paid_cents' => 10_000,
            'paid_at' => '2026-03-10T15:00:00-03:00',
            ...$data,
        ],
    ];

    $this->send = fn (array $payload, ?string $signature = null) => $this->postJson(
        '/api/webhooks/payments',
        $payload,
        ['X-Signature' => $signature ?? hash_hmac('sha256', json_encode($payload), 'segredo-de-teste')],
    );
});

it('dá baixa na parcela', function () {
    ($this->send)(($this->payload)())->assertAccepted();

    expect($this->installment->refresh())
        ->status->toBe(InstallmentStatus::Paid)
        ->paid_cents->toBe(10_000)
        ->and($this->installment->paid_at->toIso8601String())->toBe('2026-03-10T15:00:00-03:00')
        ->and(WebhookEvent::sole()->status)->toBe(WebhookEventStatus::Processed);
});

it('processa o mesmo evento uma única vez', function () {
    ($this->send)(($this->payload)())->assertAccepted();
    ($this->send)(($this->payload)(['paid_cents' => 99_999]))->assertAccepted();

    expect(WebhookEvent::count())->toBe(1)
        ->and($this->installment->refresh()->paid_cents)->toBe(10_000);
});

it('recoloca na fila um evento reenviado que ainda não foi processado', function () {
    Queue::fake();

    ($this->send)(($this->payload)())->assertAccepted();
    ($this->send)(($this->payload)())->assertAccepted();

    Queue::assertPushed(ProcessPaymentWebhook::class, 2);
    expect(WebhookEvent::count())->toBe(1);
});

it('recusa assinatura inválida', function () {
    ($this->send)(($this->payload)(), 'assinatura-errada')->assertUnauthorized();

    expect(WebhookEvent::count())->toBe(0);
});

it('não aceita nada sem segredo configurado', function () {
    config(['billing.webhook_secret' => null]);
    $payload = ($this->payload)();

    ($this->send)($payload, hash_hmac('sha256', json_encode($payload), ''))->assertServiceUnavailable();
});

it('ignora o evento e registra o motivo', function (array $data, array $root, string $reason) {
    ($this->send)(($this->payload)($data, $root))->assertAccepted();

    expect(WebhookEvent::sole())
        ->status->toBe(WebhookEventStatus::Ignored)
        ->ignored_reason->toBe($reason)
        ->and($this->installment->refresh()->status)->toBe(InstallmentStatus::Pending);
})->with([
    'referência desconhecida' => [['reference' => '00000000-0000-4000-8000-000000000000'], [], 'unknown_reference'],
    'valor menor que o devido' => [['paid_cents' => 9_999], [], 'insufficient_amount'],
    'atraso sem multa e juros' => [['paid_at' => '2026-03-11T15:00:00-03:00'], [], 'insufficient_amount'],
    'tipo não suportado' => [[], ['type' => 'payment.refunded'], 'unsupported_type'],
]);

it('não altera uma parcela já paga quando chega outro evento', function () {
    ($this->send)(($this->payload)())->assertAccepted();
    ($this->send)(($this->payload)(['paid_cents' => 20_000], ['event_id' => 'evt_2']))->assertAccepted();

    expect($this->installment->refresh()->paid_cents)->toBe(10_000)
        ->and(WebhookEvent::firstWhere('event_id', 'evt_2')->ignored_reason)->toBe('already_paid');
});
