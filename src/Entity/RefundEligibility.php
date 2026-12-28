<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity;

class RefundEligibility
{
    private bool $eligible;
    private string $currency;
    private int $refundedAmount;
    private int $pendingRefunds;
    private int $remainingRefundable;
    private int $minRefundAmount;
    private int $maxRefundAmount;
    private bool $requiresManualPayerData;
    private ?string $reason;
    private ?int $estimatedFeeAmount;
    private ?string $estimatedFeeCurrency;
    private ?string $feeType;

    public function __construct(
        bool $eligible,
        string $currency,
        int $refundedAmount,
        int $pendingRefunds,
        int $remainingRefundable,
        int $minRefundAmount,
        int $maxRefundAmount,
        bool $requiresManualPayerData = false,
        ?string $reason = null,
        ?int $estimatedFeeAmount = null,
        ?string $estimatedFeeCurrency = null,
        ?string $feeType = null
    ) {
        $this->eligible = $eligible;
        $this->currency = $currency;
        $this->refundedAmount = $refundedAmount;
        $this->pendingRefunds = $pendingRefunds;
        $this->remainingRefundable = $remainingRefundable;
        $this->minRefundAmount = $minRefundAmount;
        $this->maxRefundAmount = $maxRefundAmount;
        $this->requiresManualPayerData = $requiresManualPayerData;
        $this->reason = $reason;
        $this->estimatedFeeAmount = $estimatedFeeAmount;
        $this->estimatedFeeCurrency = $estimatedFeeCurrency;
        $this->feeType = $feeType;
    }

    public function isEligible(): bool
    {
        return $this->eligible;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getRefundedAmount(): int
    {
        return $this->refundedAmount;
    }

    public function getPendingRefunds(): int
    {
        return $this->pendingRefunds;
    }

    public function getRemainingRefundable(): int
    {
        return $this->remainingRefundable;
    }

    public function getMinRefundAmount(): int
    {
        return $this->minRefundAmount;
    }

    public function getMaxRefundAmount(): int
    {
        return $this->maxRefundAmount;
    }

    public function hasRefundableAmount(): bool
    {
        return $this->isEligible() && $this->getMinRefundAmount() <= $this->getMaxRefundAmount();
    }

    public function requiresManualPayerData(): bool
    {
        return $this->requiresManualPayerData;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function getEstimatedFeeAmount(): ?int
    {
        return $this->estimatedFeeAmount;
    }

    public function getEstimatedFeeCurrency(): ?string
    {
        return $this->estimatedFeeCurrency;
    }

    public function getFeeType(): ?string
    {
        return $this->feeType;
    }

    /**
     * @return array<string, mixed>
     */
    public function getLoggerData(): array
    {
        return [
            'eligible' => $this->isEligible(),
            'has_refundable_amount' => $this->hasRefundableAmount(),
            'currency' => $this->getCurrency(),
            'refunded_amount' => $this->getRefundedAmount(),
            'pending_refunds' => $this->getPendingRefunds(),
            'remaining_refundable' => $this->getRemainingRefundable(),
            'min_refund_amount' => $this->getMinRefundAmount(),
            'max_refund_amount' => $this->getMaxRefundAmount(),
            'requires_manual_payer_data' => $this->requiresManualPayerData(),
            'reason' => $this->getReason(),
            'estimated_fee_amount' => $this->getEstimatedFeeAmount(),
            'estimated_fee_currency' => $this->getEstimatedFeeCurrency(),
            'fee_type' => $this->getFeeType(),
        ];
    }
}
