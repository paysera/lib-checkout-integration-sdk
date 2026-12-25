<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use Paysera\CheckoutSdk\Entity\Payment;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Util\TypeConverter;

class PaymentNormalizer
{
    private const REQUIRED_FIELDS = [
        'id',
        'status',
        'amount',
        'currency',
    ];

    private TypeConverter $typeConverter;
    private ?PayloadAssertions $payloadAssertions;

    public function __construct(TypeConverter $typeConverter, ?PayloadAssertions $payloadAssertions = null)
    {
        $this->typeConverter = $typeConverter;
        $this->payloadAssertions = $payloadAssertions;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    public function denormalize(array $data): Payment
    {
        foreach (self::REQUIRED_FIELDS as $field) {
            $this->payloadAssertions()->assertPresent($data, $field);
        }

        foreach (['id', 'status', 'currency'] as $field) {
            $this->payloadAssertions()->assertString($data, $field);
        }

        $this->payloadAssertions()->assertInteger($data, 'amount');

        return new Payment(
            $this->typeConverter->convert($data['id'], TypeConverter::STRING),
            $this->typeConverter->convert($data['status'], TypeConverter::STRING),
            $this->typeConverter->convert($data['amount'], TypeConverter::INT),
            $this->typeConverter->convert($data['currency'], TypeConverter::STRING)
        );
    }

    private function payloadName(): string
    {
        return 'Payment payload';
    }

    private function payloadAssertions(): PayloadAssertions
    {
        return $this->payloadAssertions ??= new PayloadAssertions($this->payloadName());
    }
}
