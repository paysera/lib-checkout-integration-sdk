<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Validator;

use Paysera\CheckoutSdk\Entity\RefundCreateResponse;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Validator\Common\ErrorBag;
use Paysera\CheckoutSdk\Service\Validator\Common\StringValidator;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorErrorBagAppendHandler;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorExceptionHandler;

class RefundCreateResponseValidator
{
    private const MINIMUM_AMOUNT = 1;

    private StringValidator $stringValidator;
    private ValidatorErrorBagAppendHandler $errorHandler;
    private ValidatorExceptionHandler $exceptionHandler;

    public function __construct(
        StringValidator $stringValidator,
        ValidatorErrorBagAppendHandler $errorHandler,
        ValidatorExceptionHandler $exceptionHandler
    ) {
        $this->stringValidator = $stringValidator;
        $this->errorHandler = $errorHandler;
        $this->exceptionHandler = $exceptionHandler;
    }

    /**
     * @throws ValidationException
     */
    public function validate(RefundCreateResponse $response): void
    {
        $errorBag = new ErrorBag();
        $this->errorHandler->setMainErrorBag($errorBag);

        $this->stringValidator->validateUuid($response->getRefundId(), 'refund_id', $this->errorHandler);
        $this->stringValidator->validateUuid($response->getPaymentId(), 'payment_id', $this->errorHandler);
        $this->stringValidator->validateEmpty($response->getCurrency(), 'currency', $this->errorHandler);
        $this->stringValidator->validateEmpty($response->getStatus(), 'status', $this->errorHandler);

        if ($response->getAmount() < self::MINIMUM_AMOUNT) {
            $errorBag->addError('amount', 'amount must be at least 1 minor currency unit.');
        }

        $this->exceptionHandler->handle($errorBag);
    }
}
