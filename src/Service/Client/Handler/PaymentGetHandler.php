<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Client\Handler;

use Paysera\CheckoutSdk\Entity\Payment;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Normalizer\PaymentNormalizer;
use Paysera\CheckoutSdk\Service\Validator\Common\StringValidator;

class PaymentGetHandler
{
    private StringValidator $stringValidator;
    private PaymentNormalizer $normalizer;

    public function __construct(StringValidator $stringValidator, PaymentNormalizer $normalizer)
    {
        $this->stringValidator = $stringValidator;
        $this->normalizer = $normalizer;
    }

    /**
     * @throws ValidationException
     */
    public function validatePaymentId(string $paymentId): void
    {
        $this->stringValidator->validateUuid($paymentId, 'payment_id');
    }

    /**
     * @param array<string, mixed> $responseData
     *
     * @throws NormalizationException
     */
    public function handleResponse(array $responseData): Payment
    {
        return $this->normalizer->denormalize($responseData);
    }
}
