<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use DateTimeImmutable;
use Paysera\CheckoutSdk\Entity\Refund;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Util\TypeConverter;

class RefundNormalizer
{
    public const REFUSED_ANSWER_CONTEXT_KEY = 'refund_answer';

    private const REQUIRED_FIELDS = [
        'id',
        'payment_id',
        'amount',
        'currency',
        'status',
        'type',
        'method',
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
        return 'Refund payload';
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
    public function denormalize(array $data): Refund
    {
        foreach (self::REQUIRED_FIELDS as $field) {
            $this->payloadAssertions()->assertPresent($data, $field);
        }

        foreach (['id', 'payment_id', 'currency', 'status', 'type', 'method'] as $field) {
            $this->payloadAssertions()->assertString($data, $field);
        }

        $this->payloadAssertions()->assertString($data, 'reason');
        $this->payloadAssertions()->assertString($data, 'external_reference');
        $this->payloadAssertions()->assertString($data, 'fee_currency');
        $this->payloadAssertions()->assertBoolean($data, 'is_test');
        $this->payloadAssertions()->assertInteger($data, 'amount');
        $this->payloadAssertions()->assertInteger($data, 'fee_amount');
        $this->payloadAssertions()->assertInteger($data, 'created_at');
        $this->payloadAssertions()->assertInteger($data, 'updated_at');

        return new Refund(
            $this->typeConverter->convert($data['id'], TypeConverter::STRING),
            $this->typeConverter->convert($data['payment_id'], TypeConverter::STRING),
            $this->typeConverter->convert($data['amount'], TypeConverter::INT),
            $this->typeConverter->convert($data['currency'], TypeConverter::STRING),
            $this->typeConverter->convert($data['status'], TypeConverter::STRING),
            $this->typeConverter->convert($data['type'], TypeConverter::STRING),
            $this->typeConverter->convert($data['method'], TypeConverter::STRING),
            $this->typeConverter->convert($data['is_test'] ?? false, TypeConverter::BOOL),
            $this->denormalizeNullableString($data, 'reason'),
            $this->denormalizeNullableString($data, 'external_reference'),
            $this->denormalizeNullableInt($data, 'fee_amount'),
            $this->denormalizeNullableString($data, 'fee_currency'),
            $this->denormalizeTimestamp($data, 'created_at'),
            $this->denormalizeTimestamp($data, 'updated_at')
        );
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    private function denormalizeTimestamp(array $data, string $key): ?DateTimeImmutable
    {
        if (!isset($data[$key])) {
            return null;
        }

        $timestamp = DateTimeImmutable::createFromFormat('U', (string) $data[$key]);

        if ($timestamp === false) {
            throw $this->payloadAssertions()->invalidType($key, 'a unix timestamp');
        }

        return $timestamp;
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
