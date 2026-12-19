<?php

declare(strict_types=1);

namespace BudgiePay\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array createPayment(array $params, ?string $idempotencyKey = null)
 * @method static array createPaymentForAmount(string $amount, string $symbol, string $network, array $extra = [], ?string $idempotencyKey = null)
 * @method static array getPayment(string $id)
 * @method static array listPayments(array $query = [])
 * @method static array cancelPayment(string $id)
 * @method static array simulatePayment(string $id, string $outcome)
 * @method static bool isDemo()
 * @method static string checkoutUrl(array $payment)
 * @method static array createPaymentLink(array $params)
 * @method static array listPaymentLinks()
 * @method static string paymentLinkUrl(array $link)
 * @method static array listBalances()
 * @method static array listWithdrawals()
 * @method static array getWithdrawal(string $id)
 * @method static array listAssets()
 * @method static array findAsset(string $symbol, string $network)
 * @method static array sendTestWebhook()
 *
 * @see \BudgiePay\Client
 */
class BudgiePay extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'budgiepay';
    }
}
