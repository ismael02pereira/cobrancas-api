<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['description', 'total_cents', 'fine_bps', 'monthly_interest_bps'])]
class Charge extends Model
{
    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<Installment, $this> */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('number');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'total_cents' => 'integer',
            'fine_bps' => 'integer',
            'monthly_interest_bps' => 'integer',
        ];
    }
}
