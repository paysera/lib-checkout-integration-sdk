<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Client;

use Paysera\CheckoutSdk\Entity\Collection\OrderPaymentLinkCollection;
use Paysera\CheckoutSdk\Entity\Collection\ProjectWebsiteCollection;
use Paysera\CheckoutSdk\Entity\Payment;
use Paysera\CheckoutSdk\Entity\ProjectInfo;
use Paysera\CheckoutSdk\Entity\Refund;
use Paysera\CheckoutSdk\Entity\RefundCreateRequest;
use Paysera\CheckoutSdk\Entity\RefundCreateResponse;
use Paysera\CheckoutSdk\Entity\RefundEligibility;
use Paysera\CheckoutSdk\Entity\RefundListRequest;
use Paysera\CheckoutSdk\Entity\RefundListResponse;
use Paysera\CheckoutSdk\Entity\RefundOrderRequest;
use Paysera\CheckoutSdk\Entity\RefundOrderResponse;
use Paysera\CheckoutSdk\Entity\PaymentMethodFilter;
use Paysera\CheckoutSdk\Entity\PaymentMethodRequestOptions;
use Paysera\CheckoutSdk\Entity\PaymentOrderCreateRequest;
use Paysera\CheckoutSdk\Entity\PaymentOrderCreateResponse;
use Paysera\CheckoutSdk\Entity\PaymentLinkCreateRequest;
use Paysera\CheckoutSdk\Entity\PaymentLinkCreateResponse;
use Paysera\CheckoutSdk\Exception\PaymentApiCredentialsException;
use Paysera\CheckoutSdk\Exception\RequestFactoryException;
use Paysera\CheckoutSdk\Exception\RuntimeException;
use Paysera\CheckoutSdk\Exception\SerializerException;
use Paysera\CheckoutSdk\Exception\ApiClientException;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Client\Factory\ApiClientFactory;
use Paysera\CheckoutSdk\Service\Client\Handler\PaymentApiHandlerRegistry;
use Paysera\CheckoutSdk\Service\Client\Handler\RefundCreateHandler;
use Paysera\CheckoutSdk\Service\Provider\PaymentApiUrlProvider;
use Paysera\CheckoutSdk\Service\Serializer\JsonSerializer;
use Paysera\CheckoutSdk\Entity\Collection\PaymentMethodCollection;
use Paysera\CheckoutSdk\Exception\PaymentApiAuthTokenException;
use Paysera\CheckoutSdk\Service\Provider\PaymentApiAuthTokenProvider;
use Paysera\CheckoutSdk\Util\LanguageCodeNormalizer;
use Paysera\CheckoutSdk\Util\MessagePayloadExtractor;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;

class PaymentApiClient
{
    public const IDEMPOTENCY_KEY_HEADER = 'Idempotency-Key';

    private const HTTP_UNAUTHORIZED = 401;
    private const ORDER_PAYMENT_LINKS_SIZE = '1000';

    private ApiClientFactory $apiClientFactory;
    private PaymentApiUrlProvider $paymentApiUrlProvider;
    private JsonSerializer $jsonSerializer;
    private MessagePayloadExtractor $messagePayloadExtractor;
    private PaymentApiAuthTokenProvider $authTokenProvider;
    private LoggerInterface $logger;
    private PaymentApiHandlerRegistry $handlerRegistry;
    private HttpRetryExecutor $httpRetryExecutor;

    public function __construct(
        ApiClientFactory $apiClientFactory,
        PaymentApiUrlProvider $paymentApiUrlProvider,
        JsonSerializer $jsonSerializer,
        MessagePayloadExtractor $messagePayloadExtractor,
        PaymentApiAuthTokenProvider $authTokenProvider,
        LoggerInterface $logger,
        PaymentApiHandlerRegistry $handlerRegistry,
        HttpRetryExecutor $httpRetryExecutor
    ) {
        $this->apiClientFactory = $apiClientFactory;
        $this->paymentApiUrlProvider = $paymentApiUrlProvider;
        $this->jsonSerializer = $jsonSerializer;
        $this->messagePayloadExtractor = $messagePayloadExtractor;
        $this->authTokenProvider = $authTokenProvider;
        $this->logger = $logger;
        $this->handlerRegistry = $handlerRegistry;
        $this->httpRetryExecutor = $httpRetryExecutor;
    }

    /**
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     */
    public function getPaymentCollection(
        ?PaymentMethodFilter $filter = null,
        ?PaymentMethodRequestOptions $requestOptions = null
    ): PaymentMethodCollection {
        $queryData = null;
        if ($filter !== null) {
            $queryData = [
                'amount' => (string) $filter->getAmount(),
                'currency' => $filter->getCurrency(),
            ];
        }

        $response = $this->executeGetRequest(
            $this->paymentApiUrlProvider->getPaymentMethodsUrl(),
            $queryData,
            $this->buildLanguageHeaders($requestOptions)
        );

        return $this->handlerRegistry
            ->getPaymentMethodHandler()
            ->handleResponse(
                $this->deserializeResponse($response)
            )
        ;
    }

    /**
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     */
    public function initiateRefundOrder(RefundOrderRequest $paymentRequest): RefundOrderResponse
    {
        $this->handlerRegistry
            ->getRefundOrderHandler()
            ->validateRequest($paymentRequest)
        ;

        $normalizedRequest = $this->handlerRegistry
            ->getRefundOrderHandler()
            ->normalizeRequest($paymentRequest)
        ;

        $response = $this->executeWithTokenRetry(
            function (ApiClient $apiClient) use ($normalizedRequest): ResponseInterface {
                return $apiClient->sendPostRequest(
                    $this->paymentApiUrlProvider->getInitiateRefundOrderUrl(),
                    $this->jsonSerializer->serialize($normalizedRequest)
                );
            }
        );

        return $this->handlerRegistry
            ->getRefundOrderHandler()
            ->handleResponse(
                $this->deserializeResponse($response)
            )
        ;
    }

    /**
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     */
    public function createPaymentOrder(PaymentOrderCreateRequest $request): PaymentOrderCreateResponse
    {
        $this->handlerRegistry
            ->getPaymentOrderHandler()
            ->validateRequest($request)
        ;

        $normalizedRequest = $this->handlerRegistry
            ->getPaymentOrderHandler()
            ->normalizeRequest($request)
        ;

        $response = $this->executeWithTokenRetry(
            function (ApiClient $apiClient) use ($normalizedRequest): ResponseInterface {
                return $apiClient->sendPostRequest(
                    $this->paymentApiUrlProvider->getCreatePaymentOrderUrl(),
                    $this->jsonSerializer->serialize($normalizedRequest)
                );
            }
        );

        return $this->handlerRegistry
            ->getPaymentOrderHandler()
            ->handleResponse(
                $this->deserializeResponse($response),
                $request
            )
        ;
    }

    /**
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     */
    public function createPaymentLink(PaymentLinkCreateRequest $request): PaymentLinkCreateResponse
    {
        $this->handlerRegistry
            ->getPaymentLinkHandler()
            ->validateRequest($request)
        ;

        $normalizedRequest = $this->handlerRegistry
            ->getPaymentLinkHandler()
            ->normalizeRequest($request)
        ;

        $response = $this->executeWithTokenRetry(
            function (ApiClient $apiClient) use ($normalizedRequest): ResponseInterface {
                return $apiClient->sendPostRequest(
                    $this->paymentApiUrlProvider->getCreatePaymentLinkUrl(),
                    $this->jsonSerializer->serialize($normalizedRequest)
                );
            }
        );

        return $this->handlerRegistry
            ->getPaymentLinkHandler()
            ->handleResponse(
                $this->deserializeResponse($response)
            )
        ;
    }

    /**
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     */
    public function getProjectInfo(): ProjectInfo
    {
        $response = $this->executeGetRequest(
            $this->paymentApiUrlProvider->getProjectInfoUrl()
        );

        return $this->handlerRegistry
            ->getProjectInfoHandler()
            ->handleResponse(
                $this->deserializeResponse($response)
            )
        ;
    }

    /**
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     * @throws ValidationException
     */
    public function createRefund(
        RefundCreateRequest $request,
        ?RefundEligibility $eligibility = null
    ): RefundCreateResponse {
        $this->handlerRegistry
            ->getRefundCreateHandler()
            ->validateRequest($request, $eligibility)
        ;

        $normalizedRequest = $this->handlerRegistry
            ->getRefundCreateHandler()
            ->normalizeRequest($request)
        ;

        $response = $this->executeWithTokenRetry(
            function (ApiClient $apiClient) use ($request, $normalizedRequest): ResponseInterface {
                return $apiClient->sendPostRequest(
                    $this->paymentApiUrlProvider->getCreateRefundUrl($request->getPaymentId()),
                    $this->jsonSerializer->serialize($normalizedRequest),
                    [self::IDEMPOTENCY_KEY_HEADER => $request->getIdempotencyKey()]
                );
            }
        );

        return $this->handlerRegistry
            ->getRefundCreateHandler()
            ->handleResponse(
                $this->deserializeRefundResponse($response)
            )
        ;
    }

    /**
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     */
    public function getRefund(string $paymentId, string $refundId): Refund
    {
        $response = $this->executeGetRequest(
            $this->paymentApiUrlProvider->getRefundUrl($paymentId, $refundId)
        );

        return $this->handlerRegistry
            ->getRefundGetHandler()
            ->handleResponse(
                $this->deserializeResponse($response)
            )
        ;
    }

    /**
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     * @throws ValidationException
     */
    public function getRefunds(RefundListRequest $request): RefundListResponse
    {
        $this->handlerRegistry
            ->getRefundListHandler()
            ->validateRequest($request)
        ;

        $queryData = $this->handlerRegistry
            ->getRefundListHandler()
            ->normalizeRequest($request)
        ;

        $response = $this->executeGetRequest(
            $this->paymentApiUrlProvider->getRefundListUrl($request->getPaymentId()),
            $queryData === [] ? null : $queryData
        );

        return $this->handlerRegistry
            ->getRefundListHandler()
            ->handleResponse(
                $this->deserializeResponse($response)
            )
        ;
    }

    /**
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     */
    public function getOrderPaidPayment(string $orderId): ?Payment
    {
        $handler = $this->handlerRegistry->getOrderPaidPaymentHandler();

        $response = $this->executeGetRequest(
            $this->paymentApiUrlProvider->getPaymentListUrl(),
            $handler->buildQuery($orderId)
        );

        return $handler->handleResponse($this->deserializeResponse($response));
    }

    /**
     * @throws ValidationException
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     */
    public function getPayment(string $paymentId): Payment
    {
        $handler = $this->handlerRegistry->getPaymentGetHandler();

        $handler->validatePaymentId($paymentId);

        $response = $this->executeGetRequest(
            $this->paymentApiUrlProvider->getPaymentUrl($paymentId)
        );

        return $handler->handleResponse($this->deserializeResponse($response));
    }

    /**
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     */
    public function getRefundEligibility(string $paymentId): RefundEligibility
    {
        $response = $this->executeGetRequest(
            $this->paymentApiUrlProvider->getRefundEligibilityUrl($paymentId)
        );

        return $this->handlerRegistry
            ->getRefundEligibilityHandler()
            ->handleResponse(
                $this->deserializeResponse($response)
            )
        ;
    }

    /**
     * @param string $referrer Origin URL of the storefront (e.g. "https://shop.paysera.test").
     *                         Passed verbatim as the `referrer` query parameter; URL-encoding
     *                         is owned by RequestFactory downstream.
     *
     * @throws ValidationException When $referrer is blank (empty or whitespace only).
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     */
    public function getProjectWebsites(string $referrer): ProjectWebsiteCollection
    {
        if (trim($referrer) === '') {
            throw new ValidationException('Referrer must not be blank');
        }

        $response = $this->executeGetRequest(
            $this->paymentApiUrlProvider->getProjectWebsitesUrl(),
            ['referrer' => $referrer]
        );

        return $this->handlerRegistry
            ->getProjectWebsitesHandler()
            ->handleResponse(
                $this->deserializeResponse($response)
            )
        ;
    }

    /**
     * @throws ValidationException
     * @throws RequestFactoryException
     * @throws RuntimeException
     * @throws ApiClientException
     */
    public function getOrderPaymentLinks(string $orderId): OrderPaymentLinkCollection
    {
        $this->handlerRegistry
            ->getOrderPaymentLinksHandler()
            ->validateOrderId($orderId)
        ;

        $response = $this->executeGetRequest(
            $this->paymentApiUrlProvider->getPaymentLinkListUrl(),
            ['order_id' => $orderId, 'size' => self::ORDER_PAYMENT_LINKS_SIZE]
        );

        return $this->handlerRegistry
            ->getOrderPaymentLinksHandler()
            ->handleResponse(
                $this->deserializeResponse($response),
                $orderId
            )
        ;
    }

    /**
     * @throws ApiClientException
     */
    public function getApiClient(): ApiClient
    {
        try {
            $authToken = $this->authTokenProvider->getAuthToken();

            return $this->apiClientFactory->createApiClient($authToken);
        } catch (PaymentApiAuthTokenException|PaymentApiCredentialsException $exception) {
            throw new ApiClientException(
                sprintf('Failed to create API client: %s', $exception->getMessage()),
                null,
                $exception
            );
        }
    }

    /**
     * @return array<string, string>|null
     */
    private function buildLanguageHeaders(?PaymentMethodRequestOptions $requestOptions): ?array
    {
        $locale = $requestOptions !== null ? $requestOptions->getLocale() : null;
        $languageCode = LanguageCodeNormalizer::normalize($locale);

        return $languageCode !== null ? ['Accept-Language' => $languageCode] : null;
    }

    /**
     * @param array<string, string>|null $queryData
     * @param array<string, string>|null $headers
     *
     * @throws ApiClientException
     * @throws RequestFactoryException
     */
    private function executeGetRequest(string $url, ?array $queryData = null, ?array $headers = null): ResponseInterface
    {
        return $this->executeWithTokenRetry(
            fn (ApiClient $apiClient): ResponseInterface => $this->httpRetryExecutor->execute(
                fn (): ResponseInterface => $apiClient->sendGetRequest($url, $queryData, $headers)
            )
        );
    }

    /**
     * @throws ApiClientException
     * @throws RequestFactoryException
     */
    private function executeWithTokenRetry(callable $operation): ResponseInterface
    {
        $apiClient = $this->getApiClient();

        try {
            return $operation($apiClient);
        } catch (ApiClientException $exception) {
            if ($exception->getCode() !== self::HTTP_UNAUTHORIZED) {
                throw $exception;
            }
        }

        $this->logger->warning('API returned 401, refreshing auth token and retrying request');

        try {
            $this->authTokenProvider->refreshStoredAuthToken();
        } catch (PaymentApiAuthTokenException $refreshException) {
            throw new ApiClientException(
                sprintf('Failed to refresh auth token after 401 response: %s', $refreshException->getMessage()),
                self::HTTP_UNAUTHORIZED,
                $refreshException
            );
        }

        $apiClient = $this->getApiClient();

        return $operation($apiClient);
    }

    private function deserializeResponse(ResponseInterface $response): array
    {
        return $this->jsonSerializer->deserialize(
            $this->messagePayloadExtractor->getPayload($response)
        );
    }

    /**
     * @return array<string, mixed>
     *
     * @throws SerializerException
     */
    private function deserializeRefundResponse(ResponseInterface $response): array
    {
        $payload = $this->messagePayloadExtractor->getPayload($response);

        try {
            return $this->jsonSerializer->deserialize($payload);
        } catch (SerializerException $exception) {
            $exception->setContext(
                [RefundCreateHandler::REFUSED_ANSWER_CONTEXT_KEY => $payload]
            );

            throw $exception;
        }
    }
}
