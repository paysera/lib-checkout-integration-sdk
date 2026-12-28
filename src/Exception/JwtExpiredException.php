<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Exception;

class JwtExpiredException extends JwtValidationException
{
    protected function getDefaultMessage(): string
    {
        return 'JWT token is expired';
    }
}
