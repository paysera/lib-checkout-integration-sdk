<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use DateTimeImmutable;
use Paysera\CheckoutSdk\Entity\PaymentLinkCreateResponse;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Service\Normalizer\PaymentLink\ExperienceNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\PaymentLink\PayerInformationNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\PaymentLink\PaymentDetailsNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\PaymentLink\PurchaseNormalizer;

class PaymentLinkCreateResponseNormalizer
{
    private PayerInformationNormalizer $payerInformationNormalizer;
    private ExperienceNormalizer $experienceNormalizer;
    private PaymentDetailsNormalizer $paymentDetailsNormalizer;
    private PurchaseNormalizer $purchaseNormalizer;
    private MetadataNormalizer $metadataNormalizer;
    private ?PayloadAssertions $payloadAssertions;

    public function __construct(
        PayerInformationNormalizer $payerInformationNormalizer,
        ExperienceNormalizer $experienceNormalizer,
        PaymentDetailsNormalizer $paymentDetailsNormalizer,
        PurchaseNormalizer $purchaseNormalizer,
        MetadataNormalizer $metadataNormalizer,
        ?PayloadAssertions $payloadAssertions = null
    ) {
        $this->payerInformationNormalizer = $payerInformationNormalizer;
        $this->experienceNormalizer = $experienceNormalizer;
        $this->paymentDetailsNormalizer = $paymentDetailsNormalizer;
        $this->purchaseNormalizer = $purchaseNormalizer;
        $this->metadataNormalizer = $metadataNormalizer;
        $this->payloadAssertions = $payloadAssertions;
    }

    /**
     * @throws NormalizationException
     */
    public function denormalize(array $data): PaymentLinkCreateResponse
    {
        $experience = $this->experienceNormalizer->denormalize($data['experience'] ?? []);
        $purchase = $this->purchaseNormalizer->denormalize($data['purchase'] ?? []);
        $metadata = $this->metadataNormalizer->denormalize($data['metadata'] ?? []);

        $paymentDetails = null;
        if (isset($data['payment_details'])) {
            $paymentDetails = $this->paymentDetailsNormalizer->denormalize($data['payment_details']);
        }

        $payerInformation = null;
        if (isset($data['payer_information'])) {
            $payerInformation = $this->payerInformationNormalizer->denormalize($data['payer_information']);
        }

        $createdAt = $this->denormalizeTimestamp($data, 'created_at') ?? new DateTimeImmutable();
        $expiredAt = $this->denormalizeTimestamp($data, 'expired_at');

        return new PaymentLinkCreateResponse(
            $data['link_id'] ?? '',
            $data['order_id'] ?? '',
            $data['payment_URL'] ?? $data['payment_url'] ?? '',
            $experience,
            $purchase,
            $createdAt,
            $metadata,
            $paymentDetails,
            $payerInformation,
            $expiredAt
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

    protected function payloadName(): string
    {
        return 'Payment link payload';
    }

    private function payloadAssertions(): PayloadAssertions
    {
        return $this->payloadAssertions ??= new PayloadAssertions($this->payloadName());
    }
}
