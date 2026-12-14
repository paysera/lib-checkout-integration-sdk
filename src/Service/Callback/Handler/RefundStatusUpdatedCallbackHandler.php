<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Callback\Handler;

use Paysera\CheckoutSdk\Entity\CallbackEvent;
use Paysera\CheckoutSdk\Entity\CallbackEventInterface;
use Paysera\CheckoutSdk\Entity\CallbackInterface;
use Paysera\CheckoutSdk\Service\Normalizer\RefundStatusUpdatedCallbackNormalizer;
use Paysera\CheckoutSdk\Service\Validator\RefundStatusUpdatedCallbackValidator;

class RefundStatusUpdatedCallbackHandler implements CallbackHandlerInterface
{
    private RefundStatusUpdatedCallbackNormalizer $refundStatusUpdatedCallbackNormalizer;
    private RefundStatusUpdatedCallbackValidator $refundStatusUpdatedCallbackValidator;

    public function __construct(
        RefundStatusUpdatedCallbackNormalizer $refundStatusUpdatedCallbackNormalizer,
        RefundStatusUpdatedCallbackValidator $refundStatusUpdatedCallbackValidator
    ) {
        $this->refundStatusUpdatedCallbackNormalizer = $refundStatusUpdatedCallbackNormalizer;
        $this->refundStatusUpdatedCallbackValidator = $refundStatusUpdatedCallbackValidator;
    }

    public function supports(CallbackEventInterface $event): bool
    {
        return $event->getType() === CallbackEvent::TYPE_REFUND
            && $event->getName() === CallbackEvent::NAME_STATUS_UPDATED;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function handle(array $payload, CallbackEventInterface $event): CallbackInterface
    {
        $refundStatusUpdatedCallback = $this->refundStatusUpdatedCallbackNormalizer->denormalize($payload, $event);

        $this->refundStatusUpdatedCallbackValidator->validate($refundStatusUpdatedCallback);

        return $refundStatusUpdatedCallback;
    }
}
