<?php

namespace App\Http\Controllers\Api;

use App\Enums\InstallmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\InstallmentResource;
use App\Models\Installment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class InstallmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['sometimes', Rule::enum(InstallmentStatus::class)],
        ]);

        $installments = Installment::query()
            ->with('charge')
            ->whereHas('charge.customer', fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate()
            ->withQueryString();

        return InstallmentResource::collection($installments);
    }
}
