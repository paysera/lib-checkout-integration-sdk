<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity;

use DateTimeImmutable;
use Paysera\CheckoutSdk\Entity\Collection\ItemInterface;

class Refund implements ItemInterface
{
    private string $id;
    private string $paymentId;
    private int $amount;
    private string $currency;
    private string $status;
    private string $type;
    private string $method;
    private bool $test;
    private ?string $reason;
    private ?string $externalReference;
    private ?int $feeAmount;
    private ?string $feeCurrency;
    private ?DateTimeImmutable $createdAt;
    private ?DateTimeImmutable $updatedAt;

    public function __construct(
        string $id,
        string $paymentId,
        int $amount,
        string $currency,
        string $status,
        string $type,
        string $method,
        bool $test = false,
        ?string $reason = null,
        ?string $externalReference = null,
        ?int $feeAmount = null,
        ?string $feeCurrency = null,
        ?DateTimeImmutable $createdAt = null,
        ?DateTimeImmutable $updatedAt = null
    ) {
        $this->id = $id;
        $this->paymentId = $paymentId;
        $this->amount = $amount;
        $this->currency = $currency;
        $this->status = $status;
        $this->type = $type;
        $this->method = $method;
        $this->test = $test;
        $this->reason = $reason;
        $this->externalReference = $externalReference;
        $this->feeAmount = $feeAmount;
        $this->feeCurrency = $feeCurrency;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getPaymentId(): string
    {
        return $this->paymentId;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function isTest(): bool
    {
        return $this->test;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function getExternalReference(): ?string
    {
        return $this->externalReference;
    }

    public function getFeeAmount(): ?int
    {
        return $this->feeAmount;
    }

    public function getFeeCurrency(): ?string
    {
        return $this->feeCurrency;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return array<string, mixed>
     */
    public function getLoggerData(): array
    {
        return [
            'id' => $this->getId(),
            'payment_id' => $this->getPaymentId(),
            'amount' => $this->getAmount(),
            'currency' => $this->getCurrency(),
            'status' => $this->getStatus(),
            'type' => $this->getType(),
            'method' => $this->getMethod(),
            'is_test' => $this->isTest(),
            'reason' => $this->getReason(),
            'external_reference' => $this->getExternalReference(),
            'fee_amount' => $this->getFeeAmount(),
            'fee_currency' => $this->getFeeCurrency(),
            'created_at' => $this->getCreatedAt() !== null ? $this->getCreatedAt()->getTimestamp() : null,
            'updated_at' => $this->getUpdatedAt() !== null ? $this->getUpdatedAt()->getTimestamp() : null,
        ];
    }
}
