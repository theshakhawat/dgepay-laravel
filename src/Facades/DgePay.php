<?php

namespace Shakhawat\DgePay\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string payUrl(int|float|string $amount, ?string $txnId = null, array $extra = [])
 * @method static array|null pullPayment(string $token)
 * @method static string initiate(array $data)
 * @method static array status(string $txnId)
 * @method static array|null decrypt(string $data)
 */
class DgePay extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Shakhawat\DgePay\DgePay::class;
    }
}
