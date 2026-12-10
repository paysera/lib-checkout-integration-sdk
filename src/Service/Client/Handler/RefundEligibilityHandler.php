<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Client\Handler;

use Paysera\CheckoutSdk\Entity\RefundEligibility;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Normalizer\RefundEligibilityNormalizer;
use Paysera\CheckoutSdk\Service\Validator\RefundEligibilityValidator;

class RefundEligibilityHandler
{
    private RefundEligibilityNormalizer $normalizer;
    private RefundEligibilityValidator $validator;

    public function __construct(RefundEligibilityNormalizer $normalizer, RefundEligibilityValidator $validator)
    {
        $this->normalizer = $normalizer;
        $this->validator = $validator;
    }

    /**
     * @param array<string, mixed> $responseData
     *
     * @throws NormalizationException
     * @throws ValidationException
     */
    public function handleResponse(array $responseData): RefundEligibility
    {
        $refundEligibility = $this->normalizer->denormalize($responseData);
        $this->validator->validate($refundEligibility);

        return $refundEligibility;
    }
}
