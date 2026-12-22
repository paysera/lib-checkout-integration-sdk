<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity;

class Payment
{
    private string $id;
    private string $status;
    private int $amount;
    private string $currency;

    public function __construct(
        string $id,
        string $status,
        int $amount,
        string $currency
    ) {
        $this->id = $id;
        $this->status = $status;
        $this->amount = $amount;
        $this->currency = $currency;
    }

    public function getId(): string
    {
        return $this->id;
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

    /**
     * @return array<string, mixed>
     */
    public function getLoggerData(): array
    {
        return [
            'payment_id' => $this->getId(),
            'status' => $this->getStatus(),
            'amount' => $this->getAmount(),
            'currency' => $this->getCurrency(),
        ];
    }
}
