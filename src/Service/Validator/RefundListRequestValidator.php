<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Validator;

use Paysera\CheckoutSdk\Entity\RefundListRequest;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Validator\Common\ErrorBag;
use Paysera\CheckoutSdk\Service\Validator\Common\StringValidator;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorErrorBagAppendHandler;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorExceptionHandler;

class RefundListRequestValidator
{
    private const MINIMUM_SIZE = 1;
    private const MAXIMUM_SIZE = 1000;
    private const ORDER_DIRECTIONS = [
        RefundListRequest::ORDER_DIRECTION_ASC,
        RefundListRequest::ORDER_DIRECTION_DESC,
    ];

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
    public function validate(RefundListRequest $request): void
    {
        $errorBag = new ErrorBag();
        $this->errorHandler->setMainErrorBag($errorBag);

        $this->stringValidator->validateUuid($request->getPaymentId(), 'payment_id', $this->errorHandler);

        $this->validateSize($request, $errorBag);
        $this->validateOrderDirection($request, $errorBag);

        $this->exceptionHandler->handle($errorBag);
    }

    private function validateSize(RefundListRequest $request, ErrorBag $errorBag): void
    {
        $size = $request->getSize();

        if ($size === null || ($size >= self::MINIMUM_SIZE && $size <= self::MAXIMUM_SIZE)) {
            return;
        }

        $errorBag->addError('size', sprintf(
            'size must be between %d and %d.',
            self::MINIMUM_SIZE,
            self::MAXIMUM_SIZE
        ));
    }

    private function validateOrderDirection(RefundListRequest $request, ErrorBag $errorBag): void
    {
        $orderDirection = $request->getOrderDirection();

        if ($orderDirection === null || in_array($orderDirection, self::ORDER_DIRECTIONS, true)) {
            return;
        }

        $errorBag->addError('order_direction', sprintf(
            'order_direction must be one of: %s.',
            implode(', ', self::ORDER_DIRECTIONS)
        ));
    }
}
