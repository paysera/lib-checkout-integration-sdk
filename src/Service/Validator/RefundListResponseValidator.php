<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Validator;

use Paysera\CheckoutSdk\Entity\RefundListResponse;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Validator\Common\ErrorBag;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorExceptionHandler;

class RefundListResponseValidator
{
    private RefundValidator $refundValidator;
    private ValidatorExceptionHandler $exceptionHandler;

    public function __construct(RefundValidator $refundValidator, ValidatorExceptionHandler $exceptionHandler)
    {
        $this->refundValidator = $refundValidator;
        $this->exceptionHandler = $exceptionHandler;
    }

    /**
     * @throws ValidationException
     */
    public function validate(RefundListResponse $response): void
    {
        $errors = [];
        $index = 0;

        $refunds = $response->getRefunds();

        foreach ($refunds as $refund) {
            foreach ($this->refundValidator->collectErrors($refund) as $field => $message) {
                $errors[sprintf('items[%d].%s', $index, $field)] = $message;
            }

            $index++;
        }

        $refunds->rewind();

        $this->exceptionHandler->handle(new ErrorBag($errors));
    }
}
