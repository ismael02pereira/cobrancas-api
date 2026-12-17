<?php

namespace App\Http\Resources;

use App\Enums\InstallmentStatus;
use App\Models\Installment;
use App\Services\LateFeeCalculator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Installment */
class InstallmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'charge_id' => $this->charge_id,
            'number' => $this->number,
            'due_date' => $this->due_date->toDateString(),
            'status' => $this->status,
            'amount_cents' => $this->amount_cents,
            'amount_due_cents' => $this->amountDue(),
            'paid_cents' => $this->paid_cents,
            'paid_at' => $this->paid_at,
        ];
    }

    /** Valor a pagar hoje, já com multa e juros. Zero quando a parcela está paga. */
    private function amountDue(): int
    {
        return $this->status === InstallmentStatus::Paid
            ? 0
            : app(LateFeeCalculator::class)->amountDue($this->resource, now());
    }
}
