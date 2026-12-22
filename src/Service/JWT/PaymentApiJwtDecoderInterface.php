<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\JWT;

use Firebase\JWT\ExpiredException;
use Paysera\CheckoutSdk\Exception\JwtExpiredException;
use Paysera\CheckoutSdk\Exception\JwtValidationException;
use Paysera\CheckoutSdk\Util\SensitiveValue;

interface PaymentApiJwtDecoderInterface
{
    /**
     * @throws ExpiredException
     * @throws JwtExpiredException
     * @throws JwtValidationException
     */
    public function decode(string $jwt): SensitiveValue;
}
