<?php

namespace App\Jobs;

use App\Enums\InstallmentStatus;
use App\Enums\WebhookEventStatus;
use App\Models\Installment;
use App\Models\WebhookEvent;
use App\Services\LateFeeCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class ProcessPaymentWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(public readonly int $webhookEventId) {}

    public function handle(LateFeeCalculator $calculator): void
    {
        DB::transaction(function () use ($calculator): void {
            $event = WebhookEvent::query()->lockForUpdate()->findOrFail($this->webhookEventId);

            if ($event->status !== WebhookEventStatus::Received) {
                return;
            }

            $ignoredReason = $this->settle($event, $calculator);

            $event->update([
                'status' => $ignoredReason === null ? WebhookEventStatus::Processed : WebhookEventStatus::Ignored,
                'ignored_reason' => $ignoredReason,
                'processed_at' => now(),
            ]);
        });
    }

    /** Dá baixa na parcela ou devolve o motivo de o evento ter sido ignorado. */
    private function settle(WebhookEvent $event, LateFeeCalculator $calculator): ?string
    {
        if ($event->type !== 'payment.confirmed') {
            return 'unsupported_type';
        }

        $data = $event->payload['data'];

        $installment = Installment::query()
            ->where('reference', $data['reference'])
            ->lockForUpdate()
            ->first();

        if ($installment === null) {
            return 'unknown_reference';
        }

        if ($installment->status === InstallmentStatus::Paid) {
            return 'already_paid';
        }

        // Vale a data do pagamento, não a do processamento: a fila pode atrasar.
        $paidAt = CarbonImmutable::parse($data['paid_at'])->setTimezone(config('app.timezone'));

        if ($data['paid_cents'] < $calculator->amountDue($installment, $paidAt)) {
            return 'insufficient_amount';
        }

        $installment->update([
            'status' => InstallmentStatus::Paid,
            'paid_cents' => $data['paid_cents'],
            'paid_at' => $paidAt,
        ]);

        return null;
    }
}
