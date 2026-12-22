<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Exception;

/**
 * Paysera refused to create the order or the payment link because the merchant's project cannot take
 * payments yet. Shoppers are shown `Translations::getPaymentCollectionNotActivatedMessage()`.
 */
class PaymentCollectionNotActivatedException extends IntegrationException
{
    public const ERROR = 'payment_collection_not_activated';
    public const STATUS = 400;
}
