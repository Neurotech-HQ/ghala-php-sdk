<?php

declare(strict_types=1);

namespace Ghala\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Ghala\Resources\Messages messages()
 * @method static \Ghala\Resources\Otp otp()
 * @method static \Ghala\Resources\Contacts contacts()
 * @method static \Ghala\Resources\Wallet wallet()
 * @method static bool isTestKey()
 *
 * @see \Ghala\Ghala
 */
class Ghala extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'ghala';
    }
}
