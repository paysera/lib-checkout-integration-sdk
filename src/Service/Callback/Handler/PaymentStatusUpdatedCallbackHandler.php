<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Callback\Handler;

use Paysera\CheckoutSdk\Entity\CallbackEvent;
use Paysera\CheckoutSdk\Entity\CallbackEventInterface;
use Paysera\CheckoutSdk\Entity\CallbackInterface;
use Paysera\CheckoutSdk\Service\Normalizer\PaymentStatusUpdatedCallbackNormalizer;
use Paysera\CheckoutSdk\Service\Validator\PaymentStatusUpdatedCallbackValidator;

class PaymentStatusUpdatedCallbackHandler implements CallbackHandlerInterface
{
    private PaymentStatusUpdatedCallbackNormalizer $paymentStatusUpdatedCallbackNormalizer;
    private PaymentStatusUpdatedCallbackValidator $paymentStatusUpdatedCallbackValidator;

    public function __construct(
        PaymentStatusUpdatedCallbackNormalizer $paymentStatusUpdatedCallbackNormalizer,
        PaymentStatusUpdatedCallbackValidator $paymentStatusUpdatedCallbackValidator
    ) {
        $this->paymentStatusUpdatedCallbackNormalizer = $paymentStatusUpdatedCallbackNormalizer;
        $this->paymentStatusUpdatedCallbackValidator = $paymentStatusUpdatedCallbackValidator;
    }

    public function supports(CallbackEventInterface $event): bool
    {
        return $event->getType() === CallbackEvent::TYPE_PAYMENT
            && $event->getName() === CallbackEvent::NAME_STATUS_UPDATED;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function handle(array $payload, CallbackEventInterface $event): CallbackInterface
    {
        $paymentStatusUpdatedCallback = $this->paymentStatusUpdatedCallbackNormalizer->denormalize($payload, $event);

        $this->paymentStatusUpdatedCallbackValidator->validate($paymentStatusUpdatedCallback);

        return $paymentStatusUpdatedCallback;
    }
}
