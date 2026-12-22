<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use Paysera\CheckoutSdk\Entity\CallbackEventInterface;
use Paysera\CheckoutSdk\Entity\PaymentStatusUpdatedCallback;
use Paysera\CheckoutSdk\Util\TypeConverter;

class PaymentStatusUpdatedCallbackNormalizer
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
    public function denormalize(array $rawData, CallbackEventInterface $event): PaymentStatusUpdatedCallback
    {
        $orderData = is_array($rawData['order'] ?? null) ? $rawData['order'] : [];
        $paymentData = is_array($rawData['payment'] ?? null) ? $rawData['payment'] : [];

        return new PaymentStatusUpdatedCallback(
            $event,
            $this->typeConverter->convert($orderData['paysera_order_id'] ?? '', TypeConverter::STRING),
            $this->typeConverter->convert($orderData['merchant_order_id'] ?? '', TypeConverter::STRING),
            $this->typeConverter->convert($paymentData['id'] ?? '', TypeConverter::STRING),
            $this->typeConverter->convert($paymentData['status'] ?? '', TypeConverter::STRING),
            $this->typeConverter->convert($paymentData['amount'] ?? 0, TypeConverter::INT),
            $this->typeConverter->convert($paymentData['currency'] ?? '', TypeConverter::STRING),
            $this->denormalizeOptionalString($paymentData, 'method'),
            $this->denormalizeOptionalString($paymentData, 'card_summary'),
            $this->denormalizeOptionalString($paymentData, 'card_brand'),
            $this->typeConverter->convert($paymentData['is_test'] ?? false, TypeConverter::BOOL),
            isset($rawData['timestamp'])
                ? $this->typeConverter->convert($rawData['timestamp'], TypeConverter::INT)
                : null,
            $this->orderTemplateNormalizer->denormalize($orderData['order_template'] ?? null)
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function denormalizeOptionalString(array $data, string $key): ?string
    {
        if (!isset($data[$key])) {
            return null;
        }

        $value = $this->typeConverter->convert($data[$key], TypeConverter::STRING);

        return $value !== '' ? $value : null;
    }
}
