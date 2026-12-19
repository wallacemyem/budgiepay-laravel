# BudgiePay for Laravel

[BudgiePay](https://budgiepay.online) for Laravel 12 and every newer version: a configured client, a `BudgiePay` facade, and a webhook route that verifies signatures and fires Laravel events.

## Install

Add both repositories to your app's `composer.json` (Composer only reads repositories from the root project):

```json
"repositories": [
  { "type": "vcs", "url": "https://github.com/wallacemyem/budgiepay-php" },
  { "type": "vcs", "url": "https://github.com/wallacemyem/budgiepay-laravel" }
]
```

```bash
composer require budgiepay/budgiepay-laravel:^0.3
```

The service provider and facade register themselves. Add to `.env`:

```dotenv
BUDGIEPAY_API_KEY=bk_live_...
BUDGIEPAY_WEBHOOK_SECRET=...
```

The package has no upper limit on the Laravel version, so it installs on a new Laravel release the day it comes out. CI installs the newest Laravel every week and runs the tests against it.

Optionally publish the config: `php artisan vendor:publish --tag=budgiepay-config`.

## Take a payment

```php
use BudgiePay\Laravel\Facades\BudgiePay;

$payment = BudgiePay::createPaymentForAmount('25.50', 'USDT', 'tron', [
    'reference'   => (string) $order->id,
    'description' => "Order #{$order->id}",
], idempotencyKey: "order-{$order->id}");

$order->update(['budgiepay_id' => $payment['id']]);

return redirect()->away(BudgiePay::checkoutUrl($payment));
```

## Demo mode

Build and test without real money: put a **Demo** key (it starts with `bk_test_`) in `BUDGIEPAY_API_KEY`. Demo payments get no address and never move funds; you finish them yourself, and your webhook route gets the same events as for a real payment:

```php
BudgiePay::simulatePayment($payment['id'], 'paid'); // or 'overpaid', 'expired'
```

The hosted payment page of a demo payment has the same buttons. Payments carry `livemode => false`. When you are ready, swap in a **Live** key (`bk_live_`); nothing else changes.

## Webhooks

In the dashboard add an endpoint pointing at `https://your-app.com/budgiepay/webhook` and paste its signing secret into `BUDGIEPAY_WEBHOOK_SECRET`. The route is registered for you without CSRF or session middleware; the signature is the check. Change the path with `BUDGIEPAY_WEBHOOK_PATH`, or set it to an empty value to register your own.

**Rotating the webhook secret:** set `BUDGIEPAY_WEBHOOK_SECRET=whsec_new,whsec_old` while the old secret may still sign deliveries, then remove the old one.

**Handling webhooks safely:**
- Treat a webhook as a sign that the payment changed: fetch it with `BudgiePay::getPayment($id)` (in a queued listener) and act on its current state. Retries mean an older event can arrive after a newer one.
- Only move an order forward. A paid order never goes back to unpaid because a late event says so.
- Record the event `id` with a unique constraint *before* side effects, and treat a conflict as already handled.
- Answer 200 quickly and do slow work (emails, fulfilment) in a queue, so a slow handler does not time out and get the event delivered again.

Listen for the events:

```php
use BudgiePay\Laravel\Events\PaymentSucceeded;
use BudgiePay\Laravel\Events\WebhookReceived;

Event::listen(function (PaymentSucceeded $e) {
    // Only payment.paid and payment.overpaid: the final states.
    Order::where('budgiepay_id', $e->payment['id'])->update(['paid_at' => now()]);
});

Event::listen(function (WebhookReceived $e) {
    // Every verified event, e.g. payment.underpaid or payment.expired.
    logger()->info('BudgiePay', ['type' => $e->type()]);
});
```

Deliveries are at least once, so make your listeners idempotent (de-duplicate on `$e->event['id']`).

## License

MIT
