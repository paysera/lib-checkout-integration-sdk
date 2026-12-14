<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity;

class RefundListRequest
{
    public const ORDER_DIRECTION_ASC = 'asc';
    public const ORDER_DIRECTION_DESC = 'desc';

    private string $paymentId;
    private ?int $size;
    private ?string $after;
    private ?string $before;
    private ?string $orderBy;
    private ?string $orderDirection;
    private ?bool $includeTotalCount;

    public function __construct(string $paymentId)
    {
        $this->paymentId = $paymentId;
        $this->size = null;
        $this->after = null;
        $this->before = null;
        $this->orderBy = null;
        $this->orderDirection = null;
        $this->includeTotalCount = null;
    }

    public function setSize(?int $size): self
    {
        $this->size = $size;

        return $this;
    }

    public function setAfter(?string $after): self
    {
        $this->after = $this->valueOrNull($after);

        if ($this->after !== null) {
            $this->before = null;
        }

        return $this;
    }

    public function setBefore(?string $before): self
    {
        $this->before = $this->valueOrNull($before);

        if ($this->before !== null) {
            $this->after = null;
        }

        return $this;
    }

    public function setOrderBy(?string $orderBy): self
    {
        $this->orderBy = $this->valueOrNull($orderBy);

        return $this;
    }

    public function setOrderDirection(?string $orderDirection): self
    {
        $this->orderDirection = $this->valueOrNull($orderDirection);

        return $this;
    }

    public function setIncludeTotalCount(?bool $includeTotalCount): self
    {
        $this->includeTotalCount = $includeTotalCount;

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

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function getAfter(): ?string
    {
        return $this->after;
    }

    public function getBefore(): ?string
    {
        return $this->before;
    }

    public function getOrderBy(): ?string
    {
        return $this->orderBy;
    }

    public function getOrderDirection(): ?string
    {
        return $this->orderDirection;
    }

    public function getIncludeTotalCount(): ?bool
    {
        return $this->includeTotalCount;
    }

    /**
     * @return array<string, mixed>
     */
    public function getLoggerData(): array
    {
        return [
            'payment_id' => $this->getPaymentId(),
            'size' => $this->getSize(),
            'after' => $this->getAfter(),
            'before' => $this->getBefore(),
            'order_by' => $this->getOrderBy(),
            'order_direction' => $this->getOrderDirection(),
            'include_total_count' => $this->getIncludeTotalCount(),
        ];
    }
}
