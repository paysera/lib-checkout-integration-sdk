<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Validator;

use Paysera\CheckoutSdk\Entity\RefundCreateRequest;
use Paysera\CheckoutSdk\Entity\RefundEligibility;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Validator\Common\ErrorBag;
use Paysera\CheckoutSdk\Service\Validator\Common\StringValidator;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorErrorBagAppendHandler;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorExceptionHandler;

class RefundCreateRequestValidator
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
    public function validate(RefundCreateRequest $request, ?RefundEligibility $eligibility = null): void
    {
        $errorBag = new ErrorBag();
        $this->errorHandler->setMainErrorBag($errorBag);

        $this->stringValidator->validateUuid($request->getPaymentId(), 'payment_id', $this->errorHandler);
        $this->stringValidator->validateEmpty($request->getIdempotencyKey(), 'idempotency_key', $this->errorHandler);
        $this->stringValidator->validateEmpty($request->getCurrency(), 'currency', $this->errorHandler);

        if ($request->getAmount() < self::MINIMUM_AMOUNT) {
            $errorBag->addError('amount', 'amount must be at least 1 minor currency unit.');
        }

        if ($eligibility !== null && $eligibility->requiresManualPayerData()) {
            $this->stringValidator->validateEmpty(
                (string) $request->getPayerIban(),
                'payer_iban',
                $this->errorHandler
            );
            $this->stringValidator->validateEmpty(
                (string) $request->getPayerName(),
                'payer_name',
                $this->errorHandler
            );
        }

        $this->exceptionHandler->handle($errorBag);
    }
}
