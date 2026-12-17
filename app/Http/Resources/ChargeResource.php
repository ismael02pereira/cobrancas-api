<?php

namespace App\Http\Resources;

use App\Models\Charge;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Charge */
class ChargeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'total_cents' => $this->total_cents,
            'fine_bps' => $this->fine_bps,
            'monthly_interest_bps' => $this->monthly_interest_bps,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'installments' => InstallmentResource::collection($this->whenLoaded('installments')),
            'created_at' => $this->created_at,
        ];
    }
}
