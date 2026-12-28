<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Provider;

use Paysera\CheckoutSdk\Service\Translator;

class PaymentCollectionNotActivatedMessageProvider
{
    public const KEY = 'payment_error_collection_not_activated';
    public const DEFAULT_MESSAGE = "This e-shop cannot accept Paysera payments yet. Choose another payment method.";

    public function getMessage(Translator $translator, ?string $locale = null): string
    {
        $value = $translator->translate(self::KEY, $locale);

        return $value === null || $value === '' ? self::DEFAULT_MESSAGE : $value;
    }
}
