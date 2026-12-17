<?php

namespace App\Http\Controllers\Api;

use App\Enums\WebhookEventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentWebhookRequest;
use App\Jobs\ProcessPaymentWebhook;
use App\Models\WebhookEvent;
use Illuminate\Http\JsonResponse;

class PaymentWebhookController extends Controller
{
    /**
     * Recebe a confirmação de pagamento do gateway.
     *
     * O evento é gravado uma única vez (event_id é único no banco) e processado na fila.
     */
    public function __invoke(PaymentWebhookRequest $request): JsonResponse
    {
        $event = WebhookEvent::createOrFirst(
            ['event_id' => $request->validated('event_id')],
            [
                'type' => $request->validated('type'),
                'payload' => $request->validated(),
                'status' => WebhookEventStatus::Received,
            ],
        );

        // Um reenvio de evento ainda não processado volta para a fila: o job é
        // idempotente, e isso recupera o caso em que o primeiro envio se perdeu.
        if ($event->status === WebhookEventStatus::Received) {
            ProcessPaymentWebhook::dispatch($event->id);
        }

        return response()->json(['received' => true], 202);
    }
}
