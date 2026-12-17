<?php

namespace App\Models;

use App\Enums\InstallmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['number', 'due_date', 'amount_cents', 'status', 'paid_cents', 'paid_at'])]
class Installment extends Model
{
    use HasUuids;

    /** @return BelongsTo<Charge, $this> */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    /**
     * Só a referência enviada ao gateway é UUID; a chave primária é numérica.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['reference'];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'due_date' => 'immutable_date',
            'amount_cents' => 'integer',
            'status' => InstallmentStatus::class,
            'paid_cents' => 'integer',
            'paid_at' => 'immutable_datetime',
        ];
    }
}
