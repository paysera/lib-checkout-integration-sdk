<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity\Collection;

use Paysera\CheckoutSdk\Entity\Refund;

/**
 * @template Refund
 * @extends Collection<Refund>
 *
 * @method RefundCollection<Refund> filter(callable $filterFunction)
 * @method void append(Refund $value)
 * @method Refund|null get(int $index = null)
 */
class RefundCollection extends Collection
{
    public function isCompatible(object $item): bool
    {
        return $item instanceof Refund;
    }

    public function current(): Refund
    {
        return parent::current();
    }

    public function getItemType(): string
    {
        return Refund::class;
    }
}
