<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use DateTimeImmutable;
use Paysera\CheckoutSdk\Entity\RefundCreateResponse;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Util\TypeConverter;

class RefundCreateResponseNormalizer
{
    private const REQUIRED_FIELDS = [
        'refund_id',
        'payment_id',
        'amount',
        'currency',
        'status',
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
    public function denormalize(array $data): RefundCreateResponse
    {
        foreach (self::REQUIRED_FIELDS as $field) {
            $this->payloadAssertions()->assertPresent($data, $field);
        }

        $this->payloadAssertions()->assertString($data, 'refund_id');
        $this->payloadAssertions()->assertString($data, 'payment_id');
        $this->payloadAssertions()->assertString($data, 'currency');
        $this->payloadAssertions()->assertString($data, 'status');
        $this->payloadAssertions()->assertString($data, 'idempotency_key');
        $this->payloadAssertions()->assertString($data, 'workflow_id');
        $this->payloadAssertions()->assertInteger($data, 'amount');
        $this->payloadAssertions()->assertInteger($data, 'created_at');

        return new RefundCreateResponse(
            $this->typeConverter->convert($data['refund_id'], TypeConverter::STRING),
            $this->typeConverter->convert($data['payment_id'], TypeConverter::STRING),
            $this->typeConverter->convert($data['amount'], TypeConverter::INT),
            $this->typeConverter->convert($data['currency'], TypeConverter::STRING),
            $this->typeConverter->convert($data['status'], TypeConverter::STRING),
            $this->denormalizeNullableString($data, 'idempotency_key'),
            $this->denormalizeNullableString($data, 'workflow_id'),
            $this->denormalizeCreatedAt($data)
        );
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    private function denormalizeCreatedAt(array $data): ?DateTimeImmutable
    {
        if (!isset($data['created_at'])) {
            return null;
        }

        $createdAt = DateTimeImmutable::createFromFormat('U', (string) $data['created_at']);

        if ($createdAt === false) {
            throw $this->payloadAssertions()->invalidType('created_at', 'a unix timestamp');
        }

        return $createdAt;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function denormalizeNullableString(array $data, string $key): ?string
    {
        return isset($data[$key]) ? $this->typeConverter->convert($data[$key], TypeConverter::STRING) : null;
    }
}
