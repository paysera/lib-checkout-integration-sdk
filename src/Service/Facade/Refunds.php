<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Facade;

use Paysera\CheckoutSdk\Entity\Collection\RefundStatusCollection;
use Paysera\CheckoutSdk\Entity\Payment;
use Paysera\CheckoutSdk\Entity\Refund;
use Paysera\CheckoutSdk\Entity\RefundCreateRequest;
use Paysera\CheckoutSdk\Entity\RefundCreateResponse;
use Paysera\CheckoutSdk\Entity\RefundEligibility;
use Paysera\CheckoutSdk\Entity\RefundListRequest;
use Paysera\CheckoutSdk\Entity\RefundListResponse;
use Paysera\CheckoutSdk\Entity\RefundOrderRequest;
use Paysera\CheckoutSdk\Entity\RefundOrderResponse;
use Paysera\CheckoutSdk\Exception\BaseException;
use Paysera\CheckoutSdk\Exception\IntegrationException;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Client\PaymentApiClient;
use Paysera\CheckoutSdk\Service\Normalizer\RefundOrderRequestNormalizer;
use Paysera\CheckoutSdk\Service\Validator\Common\StringValidator;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorExceptionHandler;
use Paysera\CheckoutSdk\Service\Provider\RefundStatusProvider;
use Paysera\CheckoutSdk\Service\Validator\RefundStatusValidator;
use Psr\Log\LoggerInterface;

class Refunds
{
    private LoggerInterface $logger;
    private PaymentApiClient $paymentApiClient;
    private RefundOrderRequestNormalizer $refundOrderRequestNormalizer;
    private RefundStatusValidator $refundStatusValidator;
    private RefundStatusProvider $refundStatusProvider;
    private StringValidator $stringValidator;

    public function __construct(
        LoggerInterface $logger,
        PaymentApiClient $paymentApiClient,
        RefundOrderRequestNormalizer $refundOrderRequestNormalizer,
        RefundStatusValidator $refundStatusValidator,
        RefundStatusProvider $refundStatusProvider,
        ?StringValidator $stringValidator = null
    ) {
        $this->logger = $logger;
        $this->paymentApiClient = $paymentApiClient;
        $this->refundOrderRequestNormalizer = $refundOrderRequestNormalizer;
        $this->refundStatusValidator = $refundStatusValidator;
        $this->refundStatusProvider = $refundStatusProvider;
        $this->stringValidator = $stringValidator ?? new StringValidator(new ValidatorExceptionHandler());
    }

    public function buildRefundOrderRequest(array $refundOrderData): RefundOrderRequest
    {
        return $this->refundOrderRequestNormalizer->denormalize($refundOrderData);
    }

    /**
     * @deprecated since 3.15.0, use createRefund() instead
     * @see Refunds::createRefund()
     *
     * @throws IntegrationException
     */
    public function initiateRefundOrder(RefundOrderRequest $refundOrderRequest): RefundOrderResponse
    {
        try {
            $this->logger->info(
                'Starting refund order.',
                $refundOrderRequest->getLoggerData()
            );

            $paymentOrderResponse = $this->paymentApiClient->initiateRefundOrder($refundOrderRequest);

            $this->logger->info(
                'Refund order completed successfully.',
                $paymentOrderResponse->getLoggerData()
            );

            return $paymentOrderResponse;
        } catch (BaseException $exception) {
            $this->logger->error(
                'Refund order failed',
                [
                    'exception' => $exception,
                    'refundOrderRequestData' => $refundOrderRequest->getLoggerData(),
                ]
            );

            throw new IntegrationException(
                'Refund order failed',
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @throws IntegrationException
     */
    public function createRefund(
        RefundCreateRequest $request,
        ?RefundEligibility $eligibility = null
    ): RefundCreateResponse {
        try {
            $this->logger->info('Creating refund.', $request->getLoggerData());

            $refundCreateResponse = $this->paymentApiClient->createRefund($request, $eligibility);

            $this->logger->info('Refund created successfully.', $refundCreateResponse->getLoggerData());

            return $refundCreateResponse;
        } catch (BaseException $exception) {
            $this->logger->error(
                'Refund creation failed',
                [
                    'exception' => $exception,
                    'refundCreateRequestData' => $request->getLoggerData(),
                ]
            );

            throw new IntegrationException(
                'Refund creation failed',
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @throws IntegrationException
     */
    public function getRefundEligibility(string $paymentId): RefundEligibility
    {
        try {
            $this->stringValidator->validateUuid($paymentId, 'payment_id');

            $this->logger->info('Checking refund eligibility.', ['payment_id' => $paymentId]);

            $refundEligibility = $this->paymentApiClient->getRefundEligibility($paymentId);

            $this->logger->info('Refund eligibility checked successfully.', $refundEligibility->getLoggerData());

            return $refundEligibility;
        } catch (BaseException $exception) {
            $this->logger->error(
                'Refund eligibility check failed',
                [
                    'exception' => $exception,
                    'payment_id' => $paymentId,
                ]
            );

            throw new IntegrationException(
                'Refund eligibility check failed',
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @throws IntegrationException
     */
    public function getRefund(string $paymentId, string $refundId): Refund
    {
        try {
            $this->stringValidator->validateUuid($paymentId, 'payment_id');
            $this->stringValidator->validateUuid($refundId, 'refund_id');

            $this->logger->info(
                'Reading refund.',
                [
                    'payment_id' => $paymentId,
                    'refund_id' => $refundId,
                ]
            );

            $refund = $this->paymentApiClient->getRefund($paymentId, $refundId);

            $this->logger->info('Refund read successfully.', $refund->getLoggerData());

            return $refund;
        } catch (BaseException $exception) {
            $this->logger->error(
                'Reading refund failed',
                [
                    'exception' => $exception,
                    'payment_id' => $paymentId,
                    'refund_id' => $refundId,
                ]
            );

            throw new IntegrationException(
                'Reading refund failed',
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @throws IntegrationException
     */
    public function getRefunds(RefundListRequest $request): RefundListResponse
    {
        try {
            $this->logger->info('Listing refunds.', $request->getLoggerData());

            $refundListResponse = $this->paymentApiClient->getRefunds($request);

            $this->logger->info('Refunds listed successfully.', $refundListResponse->getLoggerData());

            return $refundListResponse;
        } catch (BaseException $exception) {
            $this->logger->error(
                'Listing refunds failed',
                [
                    'exception' => $exception,
                    'refundListRequestData' => $request->getLoggerData(),
                ]
            );

            throw new IntegrationException(
                'Listing refunds failed',
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @throws IntegrationException
     */
    public function getOrderPaidPayment(string $orderId): ?Payment
    {
        try {
            $this->stringValidator->validateUuid($orderId, 'order_id');

            $this->logger->info('Finding paid payment.', ['order_id' => $orderId]);

            $payment = $this->paymentApiClient->getOrderPaidPayment($orderId);

            $this->logPaidPaymentLookupResult($orderId, $payment);

            return $payment;
        } catch (BaseException $exception) {
            $this->logger->error(
                'Paid payment lookup failed',
                [
                    'exception' => $exception,
                    'order_id' => $orderId,
                ]
            );

            throw new IntegrationException(
                'Paid payment lookup failed',
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @codeCoverageIgnore
     */
    public function isRefundStatusValid(string $refundStatus): bool
    {
        try {
            $this->refundStatusValidator->validate($refundStatus);

            return true;
        } catch (ValidationException $exception) {
            $this->logger->warning(
                'Refund status is invalid',
                [
                    'exception' => $exception,
                ]
            );

            return false;
        }
    }

    public function getRefundStatuses(): RefundStatusCollection
    {
        return $this->refundStatusProvider->getRefundStatusCollection();
    }

    private function logPaidPaymentLookupResult(string $orderId, ?Payment $payment): void
    {
        if ($payment === null) {
            $this->logger->info('No paid payment found.', ['order_id' => $orderId]);

            return;
        }

        $this->logger->info('Paid payment found.', ['order_id' => $orderId] + $payment->getLoggerData());
    }
}
