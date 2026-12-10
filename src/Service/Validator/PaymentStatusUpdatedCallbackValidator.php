<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Validator;

use Paysera\CheckoutSdk\Entity\PaymentStatusUpdatedCallback;
use Paysera\CheckoutSdk\Exception\ValidationException;

class PaymentStatusUpdatedCallbackValidator
{
    /**
     * @throws ValidationException
     */
    public function validate(PaymentStatusUpdatedCallback $callback): void
    {
        $errors = [];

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
