<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity;

class RefundStatusUpdatedCallback implements CallbackInterface
{
    private CallbackEventInterface $event;
    private string $payseraOrderId;
    private string $merchantOrderId;
    private string $refundId;
    private string $paymentId;
    private string $status;
    private int $amount;
    private string $currency;
    private bool $isTest;
    private ?int $timestamp;
    private ?OrderTemplate $orderTemplate;

    public function __construct(
        CallbackEventInterface $event,
        string $payseraOrderId,
        string $merchantOrderId,
        string $refundId,
        string $paymentId,
        string $status,
        int $amount,
        string $currency,
        bool $isTest,
        ?int $timestamp,
        ?OrderTemplate $orderTemplate = null
    ) {
        $this->event = $event;
        $this->payseraOrderId = $payseraOrderId;
        $this->merchantOrderId = $merchantOrderId;
        $this->refundId = $refundId;
        $this->paymentId = $paymentId;
        $this->status = $status;
        $this->amount = $amount;
        $this->currency = $currency;
        $this->isTest = $isTest;
        $this->timestamp = $timestamp;
        $this->orderTemplate = $orderTemplate;
    }

    public function getEvent(): CallbackEventInterface
    {
        return $this->event;
    }

    public function getPayseraOrderId(): string
    {
        return $this->payseraOrderId;
    }

    public function getMerchantOrderId(): string
    {
        return $this->merchantOrderId;
    }

    public function getRefundId(): string
    {
        return $this->refundId;
    }

    public function getPaymentId(): string
    {
        return $this->paymentId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isCompleted(): bool
    {
        return $this->status === RefundStatus::COMPLETED;
    }

    public function isFailed(): bool
    {
        return $this->status === RefundStatus::FAILED;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function isTest(): bool
    {
        return $this->isTest;
    }

    public function getTimestamp(): ?int
    {
        return $this->timestamp;
    }

    public function getOrderTemplate(): ?OrderTemplate
    {
        return $this->orderTemplate;
    }
}
