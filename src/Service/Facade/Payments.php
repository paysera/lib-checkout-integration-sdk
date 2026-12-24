<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Facade;

use Paysera\CheckoutSdk\Entity\Collection\OrderPaymentLinkCollection;
use Paysera\CheckoutSdk\Entity\Collection\PaymentMethodCollection;
use Paysera\CheckoutSdk\Entity\Collection\PaymentStatusCollection;
use Paysera\CheckoutSdk\Entity\PaymentApiEnvironment;
use Paysera\CheckoutSdk\Entity\PaymentLinkCreateRequest;
use Paysera\CheckoutSdk\Entity\PaymentLinkCreateResponse;
use Paysera\CheckoutSdk\Entity\PaymentMethodDisplayOptions;
use Paysera\CheckoutSdk\Entity\PaymentMethodFilter;
use Paysera\CheckoutSdk\Entity\PaymentMethodRequestOptions;
use Paysera\CheckoutSdk\Entity\Metadata;
use Paysera\CheckoutSdk\Entity\PaymentOrder\Purchase;
use Paysera\CheckoutSdk\Entity\PaymentOrder\RedirectUrls;
use Paysera\CheckoutSdk\Entity\PaymentOrderCreateRequest;
use Paysera\CheckoutSdk\Entity\PaymentOrderCreateResponse;
use Paysera\CheckoutSdk\Entity\Payment;
use Paysera\CheckoutSdk\Exception\ApiClientException;
use Paysera\CheckoutSdk\Exception\BaseException;
use Paysera\CheckoutSdk\Exception\DeliveryDraftRefusedException;
use Paysera\CheckoutSdk\Exception\DeliveryUnavailableException;
use Paysera\CheckoutSdk\Exception\IntegrationException;
use Paysera\CheckoutSdk\Exception\PaymentCollectionNotActivatedException;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Builder\PaymentOrderCreateRequestBuilder;
use Paysera\CheckoutSdk\Service\Client\PaymentApiClient;
use Paysera\CheckoutSdk\Service\Normalizer\PaymentLinkCreateRequestNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\PaymentOrderCreateRequestNormalizer;
use Paysera\CheckoutSdk\Service\PaymentApiConfiguration;
use Paysera\CheckoutSdk\Service\Provider\PaymentStatusProvider;
use Paysera\CheckoutSdk\Service\Validator\PaymentStatusValidator;
use Psr\Log\LoggerInterface;

class Payments
{
    private LoggerInterface $logger;
    private PaymentStatusValidator $paymentStatusValidator;
    private PaymentStatusProvider $paymentStatusProvider;
    private PaymentApiClient $paymentApiClient;
    private PaymentApiConfiguration $paymentApiConfiguration;
    private PaymentOrderCreateRequestNormalizer $paymentOrderCreateRequestNormalizer;
    private PaymentLinkCreateRequestNormalizer $paymentLinkCreateRequestNormalizer;

    public function __construct(
        LoggerInterface $logger,
        PaymentStatusValidator $paymentStatusValidator,
        PaymentStatusProvider $paymentStatusProvider,
        PaymentApiClient $paymentApiClient,
        PaymentApiConfiguration $paymentApiConfiguration,
        PaymentOrderCreateRequestNormalizer $paymentOrderCreateRequestNormalizer,
        PaymentLinkCreateRequestNormalizer $paymentLinkCreateRequestNormalizer
    ) {
        $this->logger = $logger;
        $this->paymentStatusValidator = $paymentStatusValidator;
        $this->paymentStatusProvider = $paymentStatusProvider;
        $this->paymentApiClient = $paymentApiClient;
        $this->paymentApiConfiguration = $paymentApiConfiguration;
        $this->paymentOrderCreateRequestNormalizer = $paymentOrderCreateRequestNormalizer;
        $this->paymentLinkCreateRequestNormalizer = $paymentLinkCreateRequestNormalizer;
    }

    public function getPaymentApiEnvironment(): PaymentApiEnvironment
    {
        return $this->paymentApiConfiguration->getPaymentApiEnvironment();
    }

    public function isPaymentStatusValid(string $paymentStatus): bool
    {
        try {
            $this->paymentStatusValidator->validate($paymentStatus);

            return true;
        } catch (ValidationException $exception) {
            $this->logger->warning(
                'Payment status is invalid',
                [
                    'exception' => $exception,
                ]
            );

            return false;
        }
    }

    public function getPaymentStatuses(): PaymentStatusCollection
    {
        return $this->paymentStatusProvider->getPaymentStatusCollection();
    }

    /**
     * Retrieves available payment methods.
     *
     * When filter is provided, returns only payment methods whose limits encompass
     * the specified amount. Otherwise, returns all available payment methods.
     *
     * @param PaymentMethodFilter|null $filter Optional filter by amount and currency
     * @param PaymentMethodDisplayOptions|null $displayOptions Optional display mode and country logo switch
     * @param PaymentMethodRequestOptions|null $requestOptions Optional request options; its locale ("lt", "lt_LT", "lt-LT") is sent as Accept-Language, ignored when unusable
     *
     * @return PaymentMethodCollection Collection of available payment methods
     *
     * @throws IntegrationException If the API request fails
     */
    public function getPaymentMethods(
        ?PaymentMethodFilter $filter = null,
        ?PaymentMethodDisplayOptions $displayOptions = null,
        ?PaymentMethodRequestOptions $requestOptions = null
    ): PaymentMethodCollection {
        try {
            $this->logger->info('Getting payment methods.', [
                'filter' => $filter !== null ? [
                    'amount' => $filter->getAmount(),
                    'currency' => $filter->getCurrency(),
                ] : null,
                'display_options' => $displayOptions !== null ? [
                    'mode' => $displayOptions->getMode(),
                    'country_logos_enabled' => $displayOptions->isCountryLogosEnabled(),
                ] : null,
                'locale' => $requestOptions !== null ? $requestOptions->getLocale() : null,
            ]);

            $paymentMethodCollection = $this->paymentApiClient->getPaymentCollection($filter, $requestOptions);

            $this->logger->info('Payment methods received.');

            if ($displayOptions === null) {
                return $paymentMethodCollection;
            }

            return $this->applyDisplayOptions($paymentMethodCollection, $displayOptions);
        } catch (BaseException $exception) {
            $this->logger->error(
                'Could not get payment methods',
                [
                    'exception' => $exception,
                ]
            );

            throw new IntegrationException(
                'Could not get payment methods',
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @param array<string,mixed> $orderData
     *
     * @deprecated since 2.2.0; use buildPaymentOrderCreateRequestFromValues() instead — the raw-array
     *     path does not validate the source allow-list and silently forwards misspelled metadata keys.
     */
    public function buildPaymentOrderCreateRequest(array $orderData): PaymentOrderCreateRequest
    {
        return $this->paymentOrderCreateRequestNormalizer->denormalize($orderData);
    }

    /**
     * Builds a payment order create request from typed values.
     *
     * Prefer this over buildPaymentOrderCreateRequest(): the source value is validated against the
     * PaymentOrderSource allow-list and the typed Metadata prevents misspelled keys from leaking to
     * the wire as custom metadata.
     *
     * @throws ValidationException When the source value is not one of PaymentOrderSource::SOURCES.
     */
    public function buildPaymentOrderCreateRequestFromValues(
        Purchase $purchase,
        Metadata $metadata,
        ?RedirectUrls $redirectUrls = null,
        ?string $source = null
    ): PaymentOrderCreateRequest {
        $builder = (new PaymentOrderCreateRequestBuilder())
            ->setPurchase($purchase)
            ->setMetadata($metadata)
            ->setRedirectUrls($redirectUrls)
        ;

        if ($source !== null) {
            $builder->setSource($source);
        }

        return $builder->build();
    }

    /**
     * @throws DeliveryDraftRefusedException When Paysera Delivery refused the order's delivery recipient.
     * @throws DeliveryUnavailableException When the order carried a delivery recipient and Delivery could not take it.
     * @throws PaymentCollectionNotActivatedException When the merchant's project cannot take payments yet.
     * @throws IntegrationException
     */
    public function createPaymentOrder(PaymentOrderCreateRequest $request): PaymentOrderCreateResponse
    {
        try {
            $this->logger->info(
                'Starting payment order creation.',
                $request->getLoggerData()
            );

            $response = $this->paymentApiClient->createPaymentOrder($request);

            $this->logger->info(
                'Payment order created successfully.',
                $response->getLoggerData()
            );

            return $response;
        } catch (BaseException $exception) {
            $this->logger->error(
                'Payment order creation failed',
                [
                    'exception' => $exception,
                    'requestData' => $request->getLoggerData(),
                ]
            );

            throw $this->buildDeliveryException($exception, $request)
                ?? $this->buildCollectionNotActivatedException($exception, 'Payment order creation failed')
                ?? new IntegrationException(
                    $this->extractUserFacingMessage($exception, 'Payment order creation failed'),
                    $exception->getCode(),
                    $exception
                );
        }
    }

    /**
     * @param array<string,mixed> $linkData
     */
    public function buildPaymentLinkCreateRequest(array $linkData): PaymentLinkCreateRequest
    {
        return $this->paymentLinkCreateRequestNormalizer->denormalize($linkData);
    }

    /**
     * @throws PaymentCollectionNotActivatedException When the merchant's project cannot take payments yet.
     * @throws IntegrationException
     */
    public function createPaymentLink(PaymentLinkCreateRequest $request): PaymentLinkCreateResponse
    {
        try {
            $this->logger->info(
                'Starting payment link creation.',
                $request->getLoggerData()
            );

            $response = $this->paymentApiClient->createPaymentLink($request);

            $this->logger->info(
                'Payment link created successfully.',
                $response->getLoggerData()
            );

            return $response;
        } catch (BaseException $exception) {
            $this->logger->error(
                'Payment link creation failed',
                [
                    'exception' => $exception,
                    'requestData' => $request->getLoggerData(),
                ]
            );

            throw $this->buildCollectionNotActivatedException($exception, 'Payment link creation failed')
                ?? new IntegrationException(
                    $this->extractUserFacingMessage($exception, 'Payment link creation failed'),
                    $exception->getCode(),
                    $exception
                );
        }
    }

    /**
     * @throws IntegrationException
     */
    public function getOrderPaymentLinks(string $orderId): OrderPaymentLinkCollection
    {
        try {
            $this->logger->info('Listing payment links.', ['order_id' => $orderId]);

            $links = $this->paymentApiClient->getOrderPaymentLinks($orderId);

            $this->logger->info(
                'Payment links listed successfully.',
                [
                    'order_id' => $orderId,
                    'count' => count($links),
                ]
            );

            return $links;
        } catch (BaseException $exception) {
            $this->logger->error(
                'Listing payment links failed',
                [
                    'exception' => $exception,
                    'order_id' => $orderId,
                ]
            );

            throw new IntegrationException(
                $this->extractUserFacingMessage($exception, 'Listing payment links failed'),
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @throws IntegrationException
     */
    public function getPayment(string $paymentId): Payment
    {
        try {
            $this->logger->info('Reading payment.', ['payment_id' => $paymentId]);

            $payment = $this->paymentApiClient->getPayment($paymentId);

            $this->logger->info('Payment read successfully.', $payment->getLoggerData());

            return $payment;
        } catch (BaseException $exception) {
            $this->logger->error(
                'Reading payment failed',
                [
                    'exception' => $exception,
                    'payment_id' => $paymentId,
                ]
            );

            throw new IntegrationException(
                $this->extractUserFacingMessage($exception, 'Reading payment failed'),
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @throws PaymentCollectionNotActivatedException When the merchant's project cannot take payments yet.
     * @throws IntegrationException
     */
    public function initiatePayment(
        PaymentOrderCreateRequest $orderCreateRequest,
        PaymentLinkCreateRequest $paymentLinkCreateRequest
    ): PaymentLinkCreateResponse {
        $paymentOrderCreateResponse = $this->createPaymentOrder($orderCreateRequest);

        $paymentLinkCreateRequest
            ->setOrderId($paymentOrderCreateResponse->getOrderId())
            ->getPurchase()->setAmount($paymentOrderCreateResponse->getPurchase()->getAmount())
        ;

        return $this->createPaymentLink($paymentLinkCreateRequest);
    }

    private function applyDisplayOptions(
        PaymentMethodCollection $paymentMethodCollection,
        PaymentMethodDisplayOptions $displayOptions
    ): PaymentMethodCollection {
        $configuredCollection = new PaymentMethodCollection();

        foreach ($paymentMethodCollection as $paymentMethod) {
            $configuredCollection->append($paymentMethod->withDisplayOptions($displayOptions));
        }

        return $configuredCollection;
    }

    private function buildDeliveryException(
        BaseException $exception,
        PaymentOrderCreateRequest $request
    ): ?IntegrationException {
        if (!$exception instanceof ApiClientException || $request->getDeliveryRecipient() === null) {
            return null;
        }

        $body = json_decode($exception->getContext(), true);
        $error = is_array($body) ? ($body['error'] ?? null) : null;
        if (!is_string($error)) {
            return null;
        }

        $message = $this->extractUserFacingMessage($exception, 'Payment order creation failed');

        if ((DeliveryUnavailableException::STATUSES[$error] ?? null) === $exception->getCode()) {
            return new DeliveryUnavailableException($error, $message, $exception->getCode(), $exception);
        }

        if (
            !in_array($exception->getCode(), DeliveryDraftRefusedException::STATUSES, true)
            || !in_array($error, DeliveryDraftRefusedException::REASONS, true)
        ) {
            return null;
        }

        $field = null;
        if ($error === DeliveryDraftRefusedException::REASON_PHONE_UNUSABLE && is_array($body['error_properties'] ?? null)) {
            $field = array_key_first($body['error_properties']);
        }

        return new DeliveryDraftRefusedException(
            $error,
            is_string($field) ? $field : null,
            $message,
            $exception->getCode(),
            $exception
        );
    }

    private function buildCollectionNotActivatedException(
        BaseException $exception,
        string $fallback
    ): ?PaymentCollectionNotActivatedException {
        if (
            !$exception instanceof ApiClientException
            || $exception->getCode() !== PaymentCollectionNotActivatedException::STATUS
        ) {
            return null;
        }

        $body = json_decode($exception->getContext(), true);
        if (!is_array($body) || ($body['error'] ?? null) !== PaymentCollectionNotActivatedException::ERROR) {
            return null;
        }

        return new PaymentCollectionNotActivatedException(
            $this->extractUserFacingMessage($exception, $fallback),
            $exception->getCode(),
            $exception
        );
    }

    private function extractUserFacingMessage(BaseException $exception, string $fallback): string
    {
        if (!$exception instanceof ApiClientException) {
            return $fallback;
        }

        if ($exception->getCode() >= 500) {
            return $fallback;
        }

        $context = $exception->getContext();

        if ($context === '') {
            return $fallback;
        }

        $decoded = json_decode($context, true);

        if (!is_array($decoded)) {
            return $fallback;
        }

        $description = $decoded['error_description'] ?? null;

        return is_string($description) && $description !== '' ? $description : $fallback;
    }
}
