<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use Paysera\CheckoutSdk\Entity\RefundEligibility;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Util\TypeConverter;

class RefundEligibilityNormalizer
{
    private const REQUIRED_AMOUNT_FIELDS = [
        'refunded_amount',
        'pending_refunds',
        'remaining_refundable',
        'min_refund_amount',
        'max_refund_amount',
    ];

    private TypeConverter $typeConverter;
    private ?PayloadAssertions $payloadAssertions;

    public function __construct(TypeConverter $typeConverter, ?PayloadAssertions $payloadAssertions = null)
    {
        $this->typeConverter = $typeConverter;
        $this->payloadAssertions = $payloadAssertions;
    }

    protected function payloadName(): string
    {
        return 'Refund eligibility payload';
    }

    private function payloadAssertions(): PayloadAssertions
    {
        return $this->payloadAssertions ??= new PayloadAssertions($this->payloadName());
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    public function denormalize(array $data): RefundEligibility
    {
        try {
            return $this->denormalizeChecked($data);
        } catch (NormalizationException $exception) {
            $exception->setContext($data);

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    private function denormalizeChecked(array $data): RefundEligibility
    {
        $this->payloadAssertions()->assertPresent($data, 'eligible');
        $this->payloadAssertions()->assertPresent($data, 'currency');

        foreach (self::REQUIRED_AMOUNT_FIELDS as $field) {
            $this->payloadAssertions()->assertPresent($data, $field);
        }

        $this->payloadAssertions()->assertBoolean($data, 'eligible');
        $this->payloadAssertions()->assertString($data, 'currency');

        foreach (self::REQUIRED_AMOUNT_FIELDS as $field) {
            $this->payloadAssertions()->assertInteger($data, $field);
        }

        $this->payloadAssertions()->assertBoolean($data, 'requires_manual_payer_data');
        $this->payloadAssertions()->assertString($data, 'reason');
        $this->payloadAssertions()->assertString($data, 'estimated_fee_currency');
        $this->payloadAssertions()->assertString($data, 'fee_type');
        $this->payloadAssertions()->assertInteger($data, 'estimated_fee_amount');

        return new RefundEligibility(
            $this->typeConverter->convert($data['eligible'], TypeConverter::BOOL),
            $this->typeConverter->convert($data['currency'], TypeConverter::STRING),
            $this->typeConverter->convert($data['refunded_amount'], TypeConverter::INT),
            $this->typeConverter->convert($data['pending_refunds'], TypeConverter::INT),
            $this->typeConverter->convert($data['remaining_refundable'], TypeConverter::INT),
            $this->typeConverter->convert($data['min_refund_amount'], TypeConverter::INT),
            $this->typeConverter->convert($data['max_refund_amount'], TypeConverter::INT),
            $this->typeConverter->convert($data['requires_manual_payer_data'] ?? false, TypeConverter::BOOL),
            $this->denormalizeNullableString($data, 'reason'),
            $this->denormalizeNullableInt($data, 'estimated_fee_amount'),
            $this->denormalizeNullableString($data, 'estimated_fee_currency'),
            $this->denormalizeNullableString($data, 'fee_type')
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function denormalizeNullableInt(array $data, string $key): ?int
    {
        return isset($data[$key]) ? $this->typeConverter->convert($data[$key], TypeConverter::INT) : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function denormalizeNullableString(array $data, string $key): ?string
    {
        return isset($data[$key]) ? $this->typeConverter->convert($data[$key], TypeConverter::STRING) : null;
    }
}
