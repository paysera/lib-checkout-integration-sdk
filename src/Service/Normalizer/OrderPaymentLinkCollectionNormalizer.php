<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use DateTimeImmutable;
use Paysera\CheckoutSdk\Entity\Collection\OrderPaymentLinkCollection;
use Paysera\CheckoutSdk\Entity\OrderPaymentLink;
use Paysera\CheckoutSdk\Exception\NormalizationException;

class OrderPaymentLinkCollectionNormalizer
{
    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    public function denormalize(array $data): OrderPaymentLinkCollection
    {
        if (!isset($data['items']) || !is_array($data['items'])) {
            throw new NormalizationException('Payment link list payload missing or non-array "items" key');
        }

        $links = new OrderPaymentLinkCollection();

        foreach ($data['items'] as $index => $item) {
            $payloadAssertions = new PayloadAssertions(sprintf('Payment link list items[%s]', $index));

            if (!is_array($item)) {
                throw new NormalizationException(sprintf('%s is not an object', $payloadAssertions->payloadName()));
            }

            $links->append($this->denormalizeItem($item, $payloadAssertions));
        }

        return $links;
    }

    /**
     * @param array<string, mixed> $item
     *
     * @throws NormalizationException
     */
    private function denormalizeItem(array $item, PayloadAssertions $payloadAssertions): OrderPaymentLink
    {
        $payloadAssertions->assertInteger($item, 'amount');

        return new OrderPaymentLink(
            $this->readRequiredString($item, 'id', $payloadAssertions),
            $this->readRequiredString($item, 'order_id', $payloadAssertions),
            $this->readPaymentUrl($item, $payloadAssertions),
            $this->readRequiredString($item, 'status', $payloadAssertions),
            isset($item['amount']) ? (int) $item['amount'] : null,
            $this->readRequiredString($item, 'currency', $payloadAssertions),
            $this->readRequiredString($item, 'name', $payloadAssertions),
            $this->readExpiredAt($item, $payloadAssertions)
        );
    }

    /**
     * @param array<string, mixed> $item
     *
     * @throws NormalizationException
     */
    private function readExpiredAt(array $item, PayloadAssertions $payloadAssertions): ?DateTimeImmutable
    {
        $payloadAssertions->assertInteger($item, 'expired_at');

        if (!isset($item['expired_at'])) {
            return null;
        }

        $expiredAt = DateTimeImmutable::createFromFormat('U', (string) $item['expired_at']);

        if ($expiredAt === false) {
            throw $payloadAssertions->invalidType('expired_at', 'a unix timestamp');
        }

        return $expiredAt;
    }

    /**
     * @param array<string, mixed> $item
     *
     * @throws NormalizationException
     */
    private function readPaymentUrl(array $item, PayloadAssertions $payloadAssertions): string
    {
        $payloadAssertions->assertPresent($item, 'link');

        if (!is_array($item['link'])) {
            throw $payloadAssertions->invalidType('link', 'an object');
        }

        return $this->readRequiredString(
            ['link.url' => $item['link']['url'] ?? null],
            'link.url',
            $payloadAssertions
        );
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    private function readRequiredString(array $data, string $key, PayloadAssertions $payloadAssertions): string
    {
        $payloadAssertions->assertPresent($data, $key);
        $payloadAssertions->assertString($data, $key);

        return $data[$key];
    }
}
