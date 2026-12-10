<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity;

use DateTimeImmutable;

class RefundCreateResponse
{
    private string $refundId;
    private string $paymentId;
    private int $amount;
    private string $currency;
    private string $status;
    private ?string $idempotencyKey;
    private ?string $workflowId;
    private ?DateTimeImmutable $createdAt;

    public function __construct(
        string $refundId,
        string $paymentId,
        int $amount,
        string $currency,
        string $status,
        ?string $idempotencyKey = null,
        ?string $workflowId = null,
        ?DateTimeImmutable $createdAt = null
    ) {
        $this->refundId = $refundId;
        $this->paymentId = $paymentId;
        $this->amount = $amount;
        $this->currency = $currency;
        $this->status = $status;
        $this->idempotencyKey = $idempotencyKey;
        $this->workflowId = $workflowId;
        $this->createdAt = $createdAt;
    }

    public function getRefundId(): string
    {
        return $this->refundId;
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

    public function getIdempotencyKey(): ?string
    {
        return $this->idempotencyKey;
    }

    public function getWorkflowId(): ?string
    {
        return $this->workflowId;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return array<string, mixed>
     */
    public function getLoggerData(): array
    {
        return [
            'refund_id' => $this->getRefundId(),
            'payment_id' => $this->getPaymentId(),
            'amount' => $this->getAmount(),
            'currency' => $this->getCurrency(),
            'status' => $this->getStatus(),
            'idempotency_key' => $this->getIdempotencyKey(),
            'workflow_id' => $this->getWorkflowId(),
            'created_at' => $this->getCreatedAt() !== null ? $this->getCreatedAt()->getTimestamp() : null,
        ];
    }
}
