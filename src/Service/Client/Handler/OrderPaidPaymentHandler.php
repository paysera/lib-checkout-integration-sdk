<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Client\Handler;

use Paysera\CheckoutSdk\Entity\Payment;
use Paysera\CheckoutSdk\Entity\PaymentStatus;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Service\Normalizer\PaymentListNormalizer;

class OrderPaidPaymentHandler
{
    private const PAID_STATUSES = [PaymentStatus::SETTLED, PaymentStatus::REFUNDED];
    private const PAGE_SIZE = 100;

    private PaymentListNormalizer $normalizer;

    public function __construct(PaymentListNormalizer $normalizer)
    {
        $this->normalizer = $normalizer;
    }

    /**
     * @return array<string, string>
     */
    public function buildQuery(string $orderId): array
    {
        return [
            'order_id' => $orderId,
            'status' => implode(',', self::PAID_STATUSES),
            'size' => (string) self::PAGE_SIZE,
            'order_direction' => 'desc',
        ];
    }

    /**
     * @param array<string, mixed> $responseData
     *
     * @throws NormalizationException
     */
    public function handleResponse(array $responseData): ?Payment
    {
        $payments = $this->normalizer->denormalize($responseData);

        return $this->findFirstWithStatus($payments, PaymentStatus::SETTLED)
            ?? $this->findFirstWithStatus($payments, PaymentStatus::REFUNDED);
    }

    /**
     * @param list<Payment> $payments
     */
    private function findFirstWithStatus(array $payments, string $status): ?Payment
    {
        foreach ($payments as $payment) {
            if ($payment->getStatus() === $status) {
                return $payment;
            }
        }

        return null;
    }
}
