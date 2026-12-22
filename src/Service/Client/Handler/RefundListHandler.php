<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Client\Handler;

use Paysera\CheckoutSdk\Entity\RefundListRequest;
use Paysera\CheckoutSdk\Entity\RefundListResponse;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Normalizer\RefundListRequestNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\RefundListResponseNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\RefundNormalizer;
use Paysera\CheckoutSdk\Service\Validator\RefundListRequestValidator;
use Paysera\CheckoutSdk\Service\Validator\RefundListResponseValidator;

class RefundListHandler
{
    private RefundListRequestValidator $requestValidator;
    private RefundListRequestNormalizer $requestNormalizer;
    private RefundListResponseNormalizer $responseNormalizer;
    private RefundListResponseValidator $responseValidator;

    public function __construct(
        RefundListRequestValidator $requestValidator,
        RefundListRequestNormalizer $requestNormalizer,
        RefundListResponseNormalizer $responseNormalizer,
        RefundListResponseValidator $responseValidator
    ) {
        $this->requestValidator = $requestValidator;
        $this->requestNormalizer = $requestNormalizer;
        $this->responseNormalizer = $responseNormalizer;
        $this->responseValidator = $responseValidator;
    }

    /**
     * @throws ValidationException
     */
    public function validateRequest(RefundListRequest $request): void
    {
        $this->requestValidator->validate($request);
    }

    /**
     * @return array<string, string>
     */
    public function normalizeRequest(RefundListRequest $request): array
    {
        return $this->requestNormalizer->normalize($request);
    }

    /**
     * @param array<string, mixed> $responseData
     *
     * @throws NormalizationException
     * @throws ValidationException
     */
    public function handleResponse(array $responseData): RefundListResponse
    {
        $response = $this->responseNormalizer->denormalize($responseData);

        try {
            $this->responseValidator->validate($response);
        } catch (ValidationException $exception) {
            $exception->setContext([RefundNormalizer::REFUSED_ANSWER_CONTEXT_KEY => $responseData]);

            throw $exception;
        }

        return $response;
    }
}
