<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Exception;

use Throwable;

/**
 * The order was sent with a delivery recipient and Paysera Delivery could not take it, for a reason
 * that is not about the buyer's choice: `delivery_unavailable` when Delivery did not answer in time,
 * `delivery_not_available` when Delivery is switched off for the project.
 */
class DeliveryUnavailableException extends IntegrationException
{
    public const REASON_DELIVERY_UNAVAILABLE = 'delivery_unavailable';
    public const REASON_DELIVERY_NOT_AVAILABLE = 'delivery_not_available';

    public const REASONS = [
        self::REASON_DELIVERY_UNAVAILABLE,
        self::REASON_DELIVERY_NOT_AVAILABLE,
    ];

    public const STATUSES = [
        self::REASON_DELIVERY_UNAVAILABLE => 503,
        self::REASON_DELIVERY_NOT_AVAILABLE => 422,
    ];

    private string $reason;

    public function __construct(string $reason, string $message, int $code, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);

        $this->reason = $reason;
    }

    public function getReason(): string
    {
        return $this->reason;
    }
}
