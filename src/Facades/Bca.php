<?php

namespace ESolution\BCAPayment\Facades;

use ESolution\BCAPayment\Contracts\BcaClientInterface;
use Illuminate\Support\Facades\Facade;

/**
 * @method static string token()
 * @method static array inquiry(array $payload, array $headersOverride = [])
 * @method static array payment(array $payload, array $headersOverride = [])
 * @method static array paymentStatus(array $payload, array $headersOverride = [])
 * @method static BcaClientInterface withConfig(array $config)
 * @method static BcaClientInterface withBaseUrl(string $baseUrl)
 * @method static BcaClientInterface setDebug(bool $debug)
 * @method static BcaClientInterface config(array $config)
 * @method static BcaClientInterface setDefaultConfig(array $config)
 */
class Bca extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'bca';
    }
}
