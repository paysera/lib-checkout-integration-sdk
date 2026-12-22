<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use Paysera\CheckoutSdk\Entity\CallbackEventInterface;
use Paysera\CheckoutSdk\Entity\RefundStatusUpdatedCallback;
use Paysera\CheckoutSdk\Util\TypeConverter;

class RefundStatusUpdatedCallbackNormalizer
{
    private TypeConverter $typeConverter;
    private OrderTemplateNormalizer $orderTemplateNormalizer;

    public function __construct(
        TypeConverter $typeConverter,
        ?OrderTemplateNormalizer $orderTemplateNormalizer = null
    ) {
        $this->typeConverter = $typeConverter;
        $this->orderTemplateNormalizer = $orderTemplateNormalizer ?? new OrderTemplateNormalizer();
    }

    /**
     * @param array<string, mixed> $rawData
     */
    public function denormalize(array $rawData, CallbackEventInterface $event): RefundStatusUpdatedCallback
    {
        $orderData = is_array($rawData['order'] ?? null) ? $rawData['order'] : [];
        $refundData = is_array($rawData['refund'] ?? null) ? $rawData['refund'] : [];

        return new RefundStatusUpdatedCallback(
            $event,
            $this->typeConverter->convert($orderData['paysera_order_id'] ?? '', TypeConverter::STRING),
            $this->typeConverter->convert($orderData['merchant_order_id'] ?? '', TypeConverter::STRING),
            $this->typeConverter->convert($refundData['id'] ?? '', TypeConverter::STRING),
            $this->typeConverter->convert($refundData['payment_id'] ?? '', TypeConverter::STRING),
            $this->typeConverter->convert($refundData['status'] ?? '', TypeConverter::STRING),
            $this->typeConverter->convert($refundData['amount'] ?? 0, TypeConverter::INT),
            $this->typeConverter->convert($refundData['currency'] ?? '', TypeConverter::STRING),
            $this->typeConverter->convert($refundData['is_test'] ?? false, TypeConverter::BOOL),
            isset($rawData['timestamp'])
                ? $this->typeConverter->convert($rawData['timestamp'], TypeConverter::INT)
                : null,
            $this->orderTemplateNormalizer->denormalize($orderData['order_template'] ?? null)
        );
    }
}
