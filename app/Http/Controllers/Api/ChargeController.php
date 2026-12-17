<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChargeRequest;
use App\Http\Resources\ChargeResource;
use App\Models\Charge;
use App\Services\CreateCharge;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ChargeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return ChargeResource::collection(
            $request->user()->charges()->with('customer')->latest('charges.id')->paginate()
        );
    }

    public function store(StoreChargeRequest $request, CreateCharge $createCharge): ChargeResource
    {
        $customer = $request->user()->customers()->findOrFail($request->validated('customer_id'));
        $charge = $createCharge->handle($customer, $request->validated());

        return new ChargeResource($this->loadDetails($charge));
    }

    public function show(Charge $charge): ChargeResource
    {
        Gate::authorize('view', $charge);

        return new ChargeResource($this->loadDetails($charge));
    }

    private function loadDetails(Charge $charge): Charge
    {
        return $charge->load(['customer', 'installments.charge']);
    }
}
