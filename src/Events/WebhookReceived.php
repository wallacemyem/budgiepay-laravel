<?php

declare(strict_types=1);

namespace BudgiePay\Laravel\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Fired for every verified webhook. Delivery is at least once: de-duplicate on $event['id']. */
class WebhookReceived
{
    use Dispatchable;

    /** @param array<string, mixed> $event {id, type, created_at, merchant_id, data} */
    public function __construct(public readonly array $event)
    {
    }

    public function type(): string
    {
        return $this->event['type'];
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        return $this->event['data'] ?? [];
    }
}
