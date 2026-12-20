<?php

declare(strict_types=1);

namespace BudgiePay\Laravel\Http\Controllers;

use BudgiePay\Client;
use BudgiePay\Laravel\Events\PaymentSucceeded;
use BudgiePay\Laravel\Events\WebhookReceived;
use BudgiePay\Webhook;
use BudgiePay\WebhookSignatureException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WebhookController
{
    public function __invoke(Request $request): Response
    {
        // Several secrets, comma-separated, while rotating: "new,old".
        $secrets = array_values(array_filter(array_map('trim', explode(',', (string) config('budgiepay.webhook_secret')))));
        if ($secrets === []) {
            return new Response('Webhook secret not configured', 500);
        }
        try {
            $event = Webhook::verify(
                $request->getContent(),
                $request->header('Budgie-Signature'),
                $secrets,
                (int) config('budgiepay.webhook_tolerance', 300),
            );
        } catch (WebhookSignatureException $e) {
            return new Response($e->getMessage(), 400);
        }

        event(new WebhookReceived($event));
        if (str_starts_with((string) ($event['type'] ?? ''), 'payment.') && Client::isFinal($event['data'] ?? [])) {
            event(new PaymentSucceeded($event['data'], $event));
        }
        // BudgiePay counts a delivery only with a JSON reply.
        return new Response('{"received":true}', 200, ['Content-Type' => 'application/json']);
    }
}
