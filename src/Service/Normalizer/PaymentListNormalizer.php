<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use Paysera\CheckoutSdk\Entity\Payment;
use Paysera\CheckoutSdk\Exception\NormalizationException;

class PaymentListNormalizer
{
    /**
     * @param array<string, mixed> $data
     *
     * @return list<Payment>
     *
     * @throws NormalizationException
     */
    public function denormalize(array $data): array
    {
        if (!isset($data['items']) || !is_array($data['items'])) {
            throw new NormalizationException('Payment list payload missing or non-array "items" key');
        }

        $payments = [];

        foreach ($data['items'] as $index => $item) {
            $payloadAssertions = new PayloadAssertions(sprintf('Payment list items[%s]', $index));

            if (!is_array($item)) {
                throw new NormalizationException(sprintf('%s is not an object', $payloadAssertions->payloadName()));
            }

            $payments[] = $this->denormalizeItem($item, $payloadAssertions);
        }

        return $payments;
    }

    /**
     * @param array<string, mixed> $item
     *
     * @throws NormalizationException
     */
    private function denormalizeItem(array $item, PayloadAssertions $payloadAssertions): Payment
    {
        return new Payment(
            $this->readString($item, 'id', $payloadAssertions),
            $this->readString($item, 'status', $payloadAssertions),
            $this->readInteger($item, 'amount', $payloadAssertions),
            $this->readString($item, 'currency', $payloadAssertions)
        );
    }

    /**
     * @param array<string, mixed> $item
     *
     * @throws NormalizationException
     */
    private function readString(array $item, string $key, PayloadAssertions $payloadAssertions): string
    {
        $payloadAssertions->assertPresent($item, $key);
        $payloadAssertions->assertString($item, $key);

        return $item[$key];
    }

    /**
     * @param array<string, mixed> $item
     *
     * @throws NormalizationException
     */
    private function readInteger(array $item, string $key, PayloadAssertions $payloadAssertions): int
    {
        $payloadAssertions->assertPresent($item, $key);
        $payloadAssertions->assertInteger($item, $key);

        return (int) $item[$key];
    }
}
