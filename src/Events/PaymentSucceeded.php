<?php

declare(strict_types=1);

namespace BudgiePay\Laravel\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired for payment.paid and payment.overpaid, the only final states.
 * $payment['reference'] is the order id you sent when creating it.
 */
class PaymentSucceeded
{
    use Dispatchable;

    /**
     * @param array<string, mixed> $payment
     * @param array<string, mixed> $event
     */
    public function __construct(public readonly array $payment, public readonly array $event)
    {
    }
}
