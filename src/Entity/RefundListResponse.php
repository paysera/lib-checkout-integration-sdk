<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity;

use Paysera\CheckoutSdk\Entity\Collection\RefundCollection;

class RefundListResponse
{
    private RefundCollection $refunds;
    private bool $hasNext;
    private bool $hasPrevious;
    private ?string $nextCursor;
    private ?string $previousCursor;
    private ?int $total;

    public function __construct(
        RefundCollection $refunds,
        bool $hasNext = false,
        bool $hasPrevious = false,
        ?string $nextCursor = null,
        ?string $previousCursor = null,
        ?int $total = null
    ) {
        $this->refunds = $refunds;
        $this->hasNext = $hasNext;
        $this->hasPrevious = $hasPrevious;
        $this->nextCursor = $nextCursor;
        $this->previousCursor = $previousCursor;
        $this->total = $total;
    }

    public function getRefunds(): RefundCollection
    {
        return $this->refunds;
    }

    public function hasNext(): bool
    {
        return $this->hasNext;
    }

    public function hasPrevious(): bool
    {
        return $this->hasPrevious;
    }

    public function getNextCursor(): ?string
    {
        return $this->nextCursor;
    }

    public function getPreviousCursor(): ?string
    {
        return $this->previousCursor;
    }

    public function getTotal(): ?int
    {
        return $this->total;
    }

    /**
     * @return array<string, mixed>
     */
    public function getLoggerData(): array
    {
        return [
            'refund_count' => count($this->getRefunds()),
            'has_next' => $this->hasNext(),
            'has_previous' => $this->hasPrevious(),
            'next_cursor' => $this->getNextCursor(),
            'previous_cursor' => $this->getPreviousCursor(),
            'total' => $this->getTotal(),
        ];
    }
}
