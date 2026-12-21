<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Client\Handler;

use Paysera\CheckoutSdk\Entity\RefundCreateRequest;
use Paysera\CheckoutSdk\Entity\RefundCreateResponse;
use Paysera\CheckoutSdk\Entity\RefundEligibility;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Normalizer\RefundCreateRequestNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\RefundCreateResponseNormalizer;
use Paysera\CheckoutSdk\Service\Validator\RefundCreateRequestValidator;
use Paysera\CheckoutSdk\Service\Validator\RefundCreateResponseValidator;

class RefundCreateHandler
{
    public const REFUSED_ANSWER_CONTEXT_KEY = 'created_refund';

    private RefundCreateRequestValidator $requestValidator;
    private RefundCreateRequestNormalizer $requestNormalizer;
    private RefundCreateResponseNormalizer $responseNormalizer;
    private RefundCreateResponseValidator $responseValidator;

    public function __construct(
        RefundCreateRequestValidator $requestValidator,
        RefundCreateRequestNormalizer $requestNormalizer,
        RefundCreateResponseNormalizer $responseNormalizer,
        RefundCreateResponseValidator $responseValidator
    ) {
        $this->requestValidator = $requestValidator;
        $this->requestNormalizer = $requestNormalizer;
        $this->responseNormalizer = $responseNormalizer;
        $this->responseValidator = $responseValidator;
    }

    /**
     * @throws ValidationException
     */
    public function validateRequest(RefundCreateRequest $request, ?RefundEligibility $eligibility = null): void
    {
        $this->requestValidator->validate($request, $eligibility);
    }

    /**
     * @return array<string, mixed>
     */
    public function normalizeRequest(RefundCreateRequest $request): array
    {
        return $this->requestNormalizer->normalize($request);
    }

    /**
     * @param array<string, mixed> $responseData
     *
     * @throws NormalizationException
     * @throws ValidationException
     */
    public function handleResponse(array $responseData): RefundCreateResponse
    {
        try {
            $response = $this->responseNormalizer->denormalize($responseData);
            $this->responseValidator->validate($response);
        } catch (NormalizationException | ValidationException $exception) {
            $exception->setContext([self::REFUSED_ANSWER_CONTEXT_KEY => $responseData]);

            throw $exception;
        }

        return $response;
    }
}
