<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('billing.webhook_secret');
        $signature = (string) $request->header('X-Signature');

        // Sem segredo configurado nada passa, em vez de aceitar qualquer assinatura.
        abort_if($secret === '', 503, 'Webhook não configurado.');

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        abort_unless(hash_equals($expected, $signature), 401, 'Assinatura inválida.');

        return $next($request);
    }
}
