<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity;

class RefundCreateRequest
{
    private string $paymentId;
    private string $idempotencyKey;
    private int $amount;
    private string $currency;
    private ?string $reference;
    private ?string $payerIban;
    private ?string $payerName;

    public function __construct(
        string $paymentId,
        string $idempotencyKey,
        int $amount,
        string $currency
    ) {
        $this->paymentId = $paymentId;
        $this->idempotencyKey = $idempotencyKey;
        $this->amount = $amount;
        $this->currency = $currency;
        $this->reference = null;
        $this->payerIban = null;
        $this->payerName = null;
    }

    public function setReference(?string $reference): self
    {
        $this->reference = $this->valueOrNull($reference);

        return $this;
    }

    public function setPayerIban(?string $payerIban): self
    {
        $this->payerIban = $this->valueOrNull($payerIban);

        return $this;
    }

    public function setPayerName(?string $payerName): self
    {
        $this->payerName = $this->valueOrNull($payerName);

        return $this;
    }

    private function valueOrNull(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return $value;
    }

    public function getPaymentId(): string
    {
        return $this->paymentId;
    }

    public function getIdempotencyKey(): string
    {
        return $this->idempotencyKey;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function getPayerIban(): ?string
    {
        return $this->payerIban;
    }

    public function getPayerName(): ?string
    {
        return $this->payerName;
    }

    public function hasPayerIban(): bool
    {
        return $this->payerIban !== null;
    }

    public function hasPayerName(): bool
    {
        return $this->payerName !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getLoggerData(): array
    {
        return [
            'payment_id' => $this->getPaymentId(),
            'idempotency_key' => $this->getIdempotencyKey(),
            'amount' => $this->getAmount(),
            'currency' => $this->getCurrency(),
            'reference' => $this->getReference(),
            'payer_iban_given' => $this->hasPayerIban(),
            'payer_name_given' => $this->hasPayerName(),
        ];
    }
}
