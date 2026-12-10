<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Client\Handler;

use Paysera\CheckoutSdk\Entity\Refund;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Normalizer\RefundNormalizer;
use Paysera\CheckoutSdk\Service\Validator\RefundValidator;

class RefundGetHandler
{
    private RefundNormalizer $normalizer;
    private RefundValidator $validator;

    public function __construct(RefundNormalizer $normalizer, RefundValidator $validator)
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
    public function handleResponse(array $responseData): Refund
    {
        try {
            $refund = $this->normalizer->denormalize($responseData);
            $this->validator->validate($refund);
        } catch (NormalizationException | ValidationException $exception) {
            $exception->setContext([RefundNormalizer::REFUSED_ANSWER_CONTEXT_KEY => $responseData]);

            throw $exception;
        }

        return $refund;
    }
}
