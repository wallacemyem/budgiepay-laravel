<?php

declare(strict_types=1);

namespace BudgiePay\Laravel;

use BudgiePay\Client;
use BudgiePay\Laravel\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class BudgiePayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/budgiepay.php', 'budgiepay');

        $this->app->singleton(Client::class, function ($app) {
            $config = $app['config']['budgiepay'];
            if (empty($config['api_key'])) {
                throw new \RuntimeException('Set BUDGIEPAY_API_KEY in your .env to use the BudgiePay client.');
            }
            return new Client($config['api_key'], $config['api_base'], $config['app_base']);
        });
        $this->app->alias(Client::class, 'budgiepay');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__ . '/../config/budgiepay.php' => config_path('budgiepay.php')], 'budgiepay-config');
        }

        $path = config('budgiepay.webhook_path');
        if ($path) {
            // No web middleware: webhooks carry no session or CSRF token; the signature is the check.
            Route::post($path, WebhookController::class)->name('budgiepay.webhook');
        }
    }
}
