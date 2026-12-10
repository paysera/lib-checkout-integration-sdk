<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Exception;

use Throwable;

/**
 * Paysera Delivery refused the shipment for an order sent with a delivery recipient, so no order
 * and no payment were created. The reason says what to do: a 422 sends the buyer back to the
 * delivery choice, except `phone_unusable`, where the buyer corrects the field named, and
 * `merchant_no_settlement_account` and `project_not_ready`, which the buyer cannot clear; a 409
 * `order_already_paid` stops the checkout, as the order is already paid.
 */
class DeliveryDraftRefusedException extends IntegrationException
{
    public const REASON_OPTION_NOT_OFFERED = 'option_not_offered';
    public const REASON_LOCKER_UNAVAILABLE = 'locker_unavailable';
    public const REASON_NO_SELECTION = 'no_selection';
    public const REASON_NO_PRICE_IN_FORCE = 'no_price_in_force';
    public const REASON_PHONE_UNUSABLE = 'phone_unusable';
    public const REASON_MERCHANT_NOT_ENROLLED = 'merchant_not_enrolled';
    public const REASON_ACCOUNT_NOT_VERIFIED = 'account_not_verified';
    public const REASON_MERCHANT_NO_SETTLEMENT_ACCOUNT = 'merchant_no_settlement_account';
    public const REASON_PROJECT_NOT_READY = 'project_not_ready';
    public const REASON_ORDER_ALREADY_PAID = 'order_already_paid';

    public const REASONS = [
        self::REASON_OPTION_NOT_OFFERED,
        self::REASON_LOCKER_UNAVAILABLE,
        self::REASON_NO_SELECTION,
        self::REASON_NO_PRICE_IN_FORCE,
        self::REASON_PHONE_UNUSABLE,
        self::REASON_MERCHANT_NOT_ENROLLED,
        self::REASON_ACCOUNT_NOT_VERIFIED,
        self::REASON_MERCHANT_NO_SETTLEMENT_ACCOUNT,
        self::REASON_PROJECT_NOT_READY,
        self::REASON_ORDER_ALREADY_PAID,
    ];

    public const STATUSES = [409, 422];

    private string $reason;
    private ?string $field;

    public function __construct(string $reason, ?string $field, string $message, int $code, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);

        $this->reason = $reason;
        $this->field = $field;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    /**
     * The request field to correct, as the order request names it (`delivery.recipient.phone`);
     * null unless the reason is `phone_unusable`.
     */
    public function getField(): ?string
    {
        return $this->field;
    }
}
