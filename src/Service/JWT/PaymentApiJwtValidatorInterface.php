<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\JWT;

use Paysera\CheckoutSdk\Exception\JwtExpiredException;
use Paysera\CheckoutSdk\Exception\JwtValidationException;

interface PaymentApiJwtValidatorInterface
{
    /**
     * @throws JwtExpiredException
     * @throws JwtValidationException
     */
    public function validate(string $jwt): void;
}
