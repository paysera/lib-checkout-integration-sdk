<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity\Collection;

use Paysera\CheckoutSdk\Entity\OrderPaymentLink;

/**
 * @extends Collection<OrderPaymentLink>
 *
 * @method OrderPaymentLinkCollection filter(callable $filterFunction)
 * @method void append(OrderPaymentLink $value)
 * @method OrderPaymentLink|null get(int $index = null)
 */
class OrderPaymentLinkCollection extends Collection
{
    public function isCompatible(object $item): bool
    {
        return $item instanceof OrderPaymentLink;
    }

    public function current(): OrderPaymentLink
    {
        /** @var OrderPaymentLink $link */
        $link = parent::current();

        return $link;
    }

    public function getItemType(): string
    {
        return OrderPaymentLink::class;
    }
}
