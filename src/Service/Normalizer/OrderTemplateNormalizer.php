<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use Paysera\CheckoutSdk\Entity\OrderTemplate;

class OrderTemplateNormalizer
{
    /**
     * Never fails: a missing or malformed template reads as null, a malformed name or type as an unknown one.
     * The type is not checked against a list, so a value this release does not know is passed through as is.
     *
     * @param mixed $data the order_template value of a callback order
     */
    public function denormalize($data): ?OrderTemplate
    {
        if (!is_array($data) || !is_string($data['id'] ?? null) || $data['id'] === '') {
            return null;
        }

        return new OrderTemplate(
            $data['id'],
            $this->readOptionalString($data, 'name'),
            $this->readOptionalString($data, 'type')
        );
    }

    /**
     * @param array<mixed> $data
     */
    private function readOptionalString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
