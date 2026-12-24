<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity;

use DateTimeImmutable;
use Paysera\CheckoutSdk\Entity\Collection\ItemInterface;

class OrderPaymentLink implements ItemInterface
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELED = 'canceled';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_COMPLETED = 'completed';

    private string $linkId;
    private string $orderId;
    private string $paymentUrl;
    private string $status;
    private ?int $amount;
    private string $currency;
    private string $name;
    private ?DateTimeImmutable $expiredAt;

    public function __construct(
        string $linkId,
        string $orderId,
        string $paymentUrl,
        string $status,
        ?int $amount,
        string $currency,
        string $name,
        ?DateTimeImmutable $expiredAt
    ) {
        $this->linkId = $linkId;
        $this->orderId = $orderId;
        $this->paymentUrl = $paymentUrl;
        $this->status = $status;
        $this->amount = $amount;
        $this->currency = $currency;
        $this->name = $name;
        $this->expiredAt = $expiredAt;
    }

    public function getLinkId(): string
    {
        return $this->linkId;
    }

    public function getOrderId(): string
    {
        return $this->orderId;
    }

    public function getPaymentUrl(): string
    {
        return $this->paymentUrl;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getAmount(): ?int
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getExpiredAt(): ?DateTimeImmutable
    {
        return $this->expiredAt;
    }
}
