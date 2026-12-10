<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Validator;

use Paysera\CheckoutSdk\Entity\RefundStatusUpdatedCallback;
use Paysera\CheckoutSdk\Exception\ValidationException;

class RefundStatusUpdatedCallbackValidator
{
    /**
     * @throws ValidationException
     */
    public function validate(RefundStatusUpdatedCallback $callback): void
    {
        $errors = [];

        if ($callback->getRefundId() === '') {
            $errors['refund_id'] = 'Refund ID is required.';
        }
        if ($callback->getPaymentId() === '') {
            $errors['payment_id'] = 'Payment ID is required.';
        }
        if ($callback->getStatus() === '') {
            $errors['status'] = 'Status is required.';
        }

        if (count($errors) > 0) {
            throw (new ValidationException())
                ->setContext($errors)
            ;
        }
    }
}
