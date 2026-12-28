<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity;

class PaymentStatusUpdatedCallback implements CallbackInterface
{
    private CallbackEventInterface $event;
    private string $payseraOrderId;
    private string $merchantOrderId;
    private string $paymentId;
    private string $status;
    private int $amount;
    private string $currency;
    private ?string $method;
    private ?string $cardSummary;
    private ?string $cardBrand;
    private bool $isTest;
    private ?int $timestamp;
    private ?OrderTemplate $orderTemplate;

    public function __construct(
        CallbackEventInterface $event,
        string $payseraOrderId,
        string $merchantOrderId,
        string $paymentId,
        string $status,
        int $amount,
        string $currency,
        ?string $method,
        ?string $cardSummary,
        ?string $cardBrand,
        bool $isTest,
        ?int $timestamp,
        ?OrderTemplate $orderTemplate = null
    ) {
        $this->event = $event;
        $this->payseraOrderId = $payseraOrderId;
        $this->merchantOrderId = $merchantOrderId;
        $this->paymentId = $paymentId;
        $this->status = $status;
        $this->amount = $amount;
        $this->currency = $currency;
        $this->method = $method;
        $this->cardSummary = $cardSummary;
        $this->cardBrand = $cardBrand;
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

    public function getPaymentId(): string
    {
        return $this->paymentId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getMethod(): ?string
    {
        return $this->method;
    }

    public function getCardSummary(): ?string
    {
        return $this->cardSummary;
    }

    public function getCardBrand(): ?string
    {
        return $this->cardBrand;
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
