<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use Paysera\CheckoutSdk\Entity\RefundCreateRequest;

class RefundCreateRequestNormalizer
{
    /**
     * @return array<string, mixed>
     */
    public function normalize(RefundCreateRequest $request): array
    {
        $data = [
            'amount' => $request->getAmount(),
            'currency' => $request->getCurrency(),
        ];

        $optionalFields = [
            'reference' => $request->getReference(),
            'payer_iban' => $request->getPayerIban(),
            'payer_name' => $request->getPayerName(),
        ];

        foreach ($optionalFields as $field => $value) {
            if ($value !== null) {
                $data[$field] = $value;
            }
        }

        return $data;
    }
}
