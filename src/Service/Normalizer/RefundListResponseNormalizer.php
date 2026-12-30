<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use Paysera\CheckoutSdk\Entity\Collection\RefundCollection;
use Paysera\CheckoutSdk\Entity\RefundListResponse;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Util\TypeConverter;

class RefundListResponseNormalizer
{
    private const METADATA_KEY = '_metadata';

    private RefundNormalizer $refundNormalizer;
    private TypeConverter $typeConverter;
    private ?PayloadAssertions $payloadAssertions;

    public function __construct(
        RefundNormalizer $refundNormalizer,
        TypeConverter $typeConverter,
        ?PayloadAssertions $payloadAssertions = null
    ) {
        $this->refundNormalizer = $refundNormalizer;
        $this->typeConverter = $typeConverter;
        $this->payloadAssertions = $payloadAssertions;
    }

    protected function payloadName(): string
    {
        return 'Refund list payload';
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
    public function denormalize(array $data): RefundListResponse
    {
        if (!isset($data['items']) || !is_array($data['items'])) {
            throw (new NormalizationException(sprintf(
                '%s missing or non-array "items" key',
                $this->payloadAssertions()->payloadName()
            )))
                ->setContext([RefundNormalizer::REFUSED_ANSWER_CONTEXT_KEY => $data])
            ;
        }

        $refunds = new RefundCollection();

        $index = 0;

        foreach ($data['items'] as $item) {
            if (!is_array($item)) {
                throw (new NormalizationException(sprintf(
                    '%s contains a non-array item at items[%d]',
                    $this->payloadAssertions()->payloadName(),
                    $index
                )))->setContext([RefundNormalizer::REFUSED_ANSWER_CONTEXT_KEY => $data]);
            }

            try {
                $refunds->append($this->refundNormalizer->denormalize($item));
            } catch (NormalizationException $exception) {
                throw (new NormalizationException(sprintf(
                    '%s cannot be read at items[%d]: %s',
                    $this->payloadAssertions()->payloadName(),
                    $index,
                    $exception->getMessage()
                ), $exception->getCode(), $exception))
                    ->setContext([RefundNormalizer::REFUSED_ANSWER_CONTEXT_KEY => $item])
                ;
            }

            $index++;
        }

        try {
            return $this->denormalizeMetadata($data, $refunds);
        } catch (NormalizationException $exception) {
            $exception->setContext([RefundNormalizer::REFUSED_ANSWER_CONTEXT_KEY => $data]);

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    private function denormalizeMetadata(array $data, RefundCollection $refunds): RefundListResponse
    {
        $this->payloadAssertions()->assertPresent($data, self::METADATA_KEY);

        $metadata = $data[self::METADATA_KEY];

        if (!is_array($metadata)) {
            throw $this->payloadAssertions()->invalidType(self::METADATA_KEY, 'an object');
        }

        $this->payloadAssertions()->assertPresent($metadata, 'has_next');
        $this->payloadAssertions()->assertPresent($metadata, 'has_previous');
        $this->payloadAssertions()->assertBoolean($metadata, 'has_next');
        $this->payloadAssertions()->assertBoolean($metadata, 'has_previous');
        $this->payloadAssertions()->assertInteger($metadata, 'total');

        $cursors = $metadata['cursors'] ?? [];

        if (!is_array($cursors)) {
            throw $this->payloadAssertions()->invalidType('cursors', 'an object');
        }

        $this->payloadAssertions()->assertString($cursors, 'after');
        $this->payloadAssertions()->assertString($cursors, 'before');

        $hasNext = $this->typeConverter->convert($metadata['has_next'], TypeConverter::BOOL);
        $hasPrevious = $this->typeConverter->convert($metadata['has_previous'], TypeConverter::BOOL);
        $total = isset($metadata['total'])
            ? $this->typeConverter->convert($metadata['total'], TypeConverter::INT)
            : null;
        $after = $this->denormalizeCursor($cursors, 'after');
        $before = $this->denormalizeCursor($cursors, 'before');

        if (count($refunds) === 0) {
            return new RefundListResponse($refunds, false, false, null, null, $total);
        }

        if ($hasNext && $after === null) {
            throw $this->cursorMissing('has_next', 'after');
        }

        if ($hasPrevious && $before === null) {
            throw $this->cursorMissing('has_previous', 'before');
        }

        return new RefundListResponse($refunds, $hasNext, $hasPrevious, $after, $before, $total);
    }

    /**
     * @param array<string, mixed> $cursors
     */
    private function denormalizeCursor(array $cursors, string $key): ?string
    {
        if (!isset($cursors[$key])) {
            return null;
        }

        $cursor = $this->typeConverter->convert($cursors[$key], TypeConverter::STRING);

        return trim($cursor) !== '' ? $cursor : null;
    }

    private function cursorMissing(string $flag, string $cursor): NormalizationException
    {
        return new NormalizationException(sprintf(
            '%s says %s but carries no "%s" cursor',
            $this->payloadAssertions()->payloadName(),
            $flag,
            $cursor
        ));
    }
}
