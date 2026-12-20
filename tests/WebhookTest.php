<?php

declare(strict_types=1);

namespace BudgiePay\Laravel\Tests;

use BudgiePay\Client;
use BudgiePay\Laravel\BudgiePayServiceProvider;
use BudgiePay\Laravel\Events\PaymentSucceeded;
use BudgiePay\Laravel\Events\WebhookReceived;
use BudgiePay\Laravel\Facades\BudgiePay;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;

final class WebhookTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [BudgiePayServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('budgiepay.api_key', 'bk_test_x');
        $app['config']->set('budgiepay.webhook_secret', 'whsec_test');
    }

    private function deliver(string $body, int $t, string $secret = 'whsec_test')
    {
        $sig = 't=' . $t . ',v1=' . hash_hmac('sha256', "{$t}.{$body}", $secret);
        return $this->call('POST', '/budgiepay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_BUDGIE_SIGNATURE' => $sig,
        ], $body);
    }

    public function testRotationAcceptsEitherSecret(): void
    {
        $this->app['config']->set('budgiepay.webhook_secret', 'whsec_new, whsec_test');
        $body = json_encode(['id' => 'evt_9', 'type' => 'payment.confirming', 'data' => ['status' => 'confirming']]);
        $this->deliver($body, time())->assertOk();
        $this->deliver($body, time(), 'whsec_new')->assertOk();
        $this->deliver($body, time(), 'whsec_other')->assertStatus(400);
    }

    public function testPaidPaymentFiresEvents(): void
    {
        Event::fake();
        $body = json_encode(['id' => 'evt_1', 'type' => 'payment.paid', 'data' => ['status' => 'paid', 'reference' => 'order-1']]);
        $this->deliver($body, time())->assertOk()->assertExactJson(['received' => true]);
        Event::assertDispatched(WebhookReceived::class, fn ($e) => $e->type() === 'payment.paid');
        Event::assertDispatched(PaymentSucceeded::class, fn ($e) => $e->payment['reference'] === 'order-1');
    }

    public function testConfirmingIsNotSuccess(): void
    {
        Event::fake();
        $body = json_encode(['id' => 'evt_2', 'type' => 'payment.confirming', 'data' => ['status' => 'confirming']]);
        $this->deliver($body, time())->assertOk();
        Event::assertDispatched(WebhookReceived::class);
        Event::assertNotDispatched(PaymentSucceeded::class);
    }

    public function testBadSignaturesAreRejected(): void
    {
        Event::fake([WebhookReceived::class, PaymentSucceeded::class]);
        $body = json_encode(['id' => 'evt_3', 'type' => 'payment.paid', 'data' => ['status' => 'paid']]);
        $this->deliver($body, time(), 'wrong')->assertStatus(400);
        $this->deliver($body, time() - 3600)->assertStatus(400);
        Event::assertNotDispatched(WebhookReceived::class);
        Event::assertNotDispatched(PaymentSucceeded::class);
    }

    public function testClientIsBound(): void
    {
        $this->assertInstanceOf(Client::class, $this->app->make(Client::class));
        $this->assertSame('https://budgiepay.online/pay/tok', BudgiePay::checkoutUrl(['checkout_token' => 'tok']));
    }
}
