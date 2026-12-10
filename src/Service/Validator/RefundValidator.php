<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Validator;

use Paysera\CheckoutSdk\Entity\Refund;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Validator\Common\ErrorBag;
use Paysera\CheckoutSdk\Service\Validator\Common\StringValidator;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorErrorBagAppendHandler;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorExceptionHandler;

class RefundValidator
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
    public function validate(Refund $refund): void
    {
        $this->exceptionHandler->handle(new ErrorBag($this->collectErrors($refund)));
    }

    /**
     * @return array<string, string>
     */
    public function collectErrors(Refund $refund): array
    {
        $errorBag = new ErrorBag();
        $this->errorHandler->setMainErrorBag($errorBag);

        $this->stringValidator->validateUuid($refund->getId(), 'id', $this->errorHandler);
        $this->stringValidator->validateUuid($refund->getPaymentId(), 'payment_id', $this->errorHandler);
        $this->stringValidator->validateEmpty($refund->getCurrency(), 'currency', $this->errorHandler);
        $this->stringValidator->validateEmpty($refund->getStatus(), 'status', $this->errorHandler);
        $this->stringValidator->validateEmpty($refund->getType(), 'type', $this->errorHandler);
        $this->stringValidator->validateEmpty($refund->getMethod(), 'method', $this->errorHandler);

        if ($refund->getAmount() < self::MINIMUM_AMOUNT) {
            $errorBag->addError('amount', 'amount must be at least 1 minor currency unit.');
        }

        return $errorBag->getErrors();
    }
}
