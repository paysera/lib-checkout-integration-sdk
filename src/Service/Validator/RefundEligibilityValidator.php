<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Validator;

use Paysera\CheckoutSdk\Entity\RefundEligibility;
use Paysera\CheckoutSdk\Exception\ValidationException;

class RefundEligibilityValidator
{
    /**
     * @throws ValidationException
     */
    public function validate(RefundEligibility $refundEligibility): void
    {
        $errors = [];

        if (trim($refundEligibility->getCurrency()) === '') {
            $errors['currency'] = 'currency is required.';
        }

        $amounts = [
            'refunded_amount' => $refundEligibility->getRefundedAmount(),
            'pending_refunds' => $refundEligibility->getPendingRefunds(),
            'remaining_refundable' => $refundEligibility->getRemainingRefundable(),
            'min_refund_amount' => $refundEligibility->getMinRefundAmount(),
            'max_refund_amount' => $refundEligibility->getMaxRefundAmount(),
        ];

        $estimatedFeeAmount = $refundEligibility->getEstimatedFeeAmount();

        if ($estimatedFeeAmount !== null) {
            $amounts['estimated_fee_amount'] = $estimatedFeeAmount;

            if ($refundEligibility->getEstimatedFeeCurrency() === null) {
                $errors['estimated_fee_currency'] = 'estimated_fee_currency is required with an estimated fee.';
            }
        }

        foreach ($amounts as $field => $amount) {
            if ($amount < 0) {
                $errors[$field] = sprintf('%s must not be negative.', $field);
            }
        }

        if ($errors !== []) {
            throw (new ValidationException())
                ->setContext($errors)
            ;
        }
    }
}
