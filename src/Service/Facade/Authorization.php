<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Facade;

use Paysera\CheckoutSdk\Entity\PaymentApiCredentials;
use Paysera\CheckoutSdk\Entity\PaymentApiAuthToken;
use Paysera\CheckoutSdk\Entity\PaymentApiJwtDecoded;
use Paysera\CheckoutSdk\Exception\ApiClientException;
use Paysera\CheckoutSdk\Exception\ExpiredPaymentApiTokenException;
use Paysera\CheckoutSdk\Exception\JwtExpiredException;
use Paysera\CheckoutSdk\Exception\JwtValidationException;
use Paysera\CheckoutSdk\Exception\PaymentApiAuthTokenException;
use Paysera\CheckoutSdk\Exception\IntegrationException;
use Paysera\CheckoutSdk\Exception\PaymentApiCredentialsException;
use Paysera\CheckoutSdk\Service\Manager\PaymentApiAuthTokenManager;
use Paysera\CheckoutSdk\Service\Manager\PaymentApiCredentialsManager;
use Paysera\CheckoutSdk\Service\Provider\PaymentApiAuthTokenProvider;
use Psr\Log\LoggerInterface;
use Throwable;

class Authorization
{
    private const HTTP_CLIENT_ERROR_MIN = 400;
    private const HTTP_CLIENT_ERROR_MAX = 499;
    private const HTTP_REQUEST_TIMEOUT = 408;
    private const HTTP_NOT_FOUND = 404;
    private const HTTP_METHOD_NOT_ALLOWED = 405;
    private const HTTP_TOO_MANY_REQUESTS = 429;

    private LoggerInterface $logger;
    private PaymentApiAuthTokenProvider $paymentApiAuthTokenProvider;
    private PaymentApiCredentialsManager $paymentApiCredentialsManager;
    private PaymentApiAuthTokenManager $paymentApiAuthTokenManager;

    public function __construct(
        LoggerInterface $logger,
        PaymentApiAuthTokenProvider $paymentApiAuthTokenProvider,
        PaymentApiCredentialsManager $paymentApiCredentialsManager,
        PaymentApiAuthTokenManager $paymentApiAuthTokenManager
    ) {
        $this->logger = $logger;
        $this->paymentApiAuthTokenProvider = $paymentApiAuthTokenProvider;
        $this->paymentApiCredentialsManager = $paymentApiCredentialsManager;
        $this->paymentApiAuthTokenManager = $paymentApiAuthTokenManager;
    }

    /**
     * @throws IntegrationException
     */
    public function authorize(PaymentApiCredentials $apiCredentials): PaymentApiAuthToken
    {
        try {
            return $this->paymentApiAuthTokenProvider->issueNewAuthToken($apiCredentials);
        } catch (PaymentApiAuthTokenException $exception) {
            $this->logger->error(
                'Authorization failed: unable to issue new payment API token',
                [
                    'exception' => $exception,
                ]
            );
            throw new IntegrationException(
                'Authorization failed: unable to issue new payment API token',
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @throws IntegrationException
     */
    public function reauthorize(): PaymentApiAuthToken
    {
        $message = 'Authorization failed: unable to refresh stored payment API token';

        try {
            return $this->paymentApiAuthTokenProvider->refreshStoredAuthToken();
        } catch (PaymentApiAuthTokenException $exception) {
            $cause = $exception->getPrevious();

            if ($cause !== null && ($this->isPaymentApiRefusal($cause) || $cause instanceof JwtExpiredException)) {
                $this->logger->warning(
                    $message,
                    [
                        'exception_class' => get_class($exception),
                        'exception_message' => $exception->getMessage(),
                        'exception_code' => $exception->getCode(),
                        'cause_class' => get_class($cause),
                        'cause_message' => $cause->getMessage(),
                    ]
                );
            } else {
                $this->logger->error(
                    $message,
                    [
                        'exception' => $exception,
                    ]
                );
            }

            throw new IntegrationException(
                $message,
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @throws IntegrationException
     */
    public function getStoredPaymentApiCredentials(): ?PaymentApiCredentials
    {
        try {
            if (!$this->paymentApiCredentialsManager->hasStoredCredentials()) {
                return null;
            }

            return $this->paymentApiCredentialsManager->getStoredCredentials();
        } catch (PaymentApiCredentialsException $exception) {
            $this->logger->error(
                'Unable to provide stored payment API credentials',
                [
                    'exception' => $exception,
                ]
            );
            throw new IntegrationException(
                'Unable to provide stored payment API credentials',
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @throws IntegrationException
     */
    public function getStoredPaymentApiAuthToken(): ?PaymentApiAuthToken
    {
        try {
            if (!$this->paymentApiAuthTokenManager->hasStoredToken()) {
                return null;
            }

            return $this->paymentApiAuthTokenManager->getStoredToken();
        } catch (PaymentApiAuthTokenException $exception) {
            $this->logger->error(
                'Unable to provide stored payment API authorization token',
                [
                    'exception' => $exception,
                ]
            );
            throw new IntegrationException(
                'Unable to provide stored payment API authorization token',
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * @throws ExpiredPaymentApiTokenException
     * @throws IntegrationException
     */
    public function getDecodedToken(): ?PaymentApiJwtDecoded
    {
        try {
            if (!$this->paymentApiAuthTokenManager->hasStoredToken()) {
                return null;
            }

            $authToken = $this->paymentApiAuthTokenManager->getStoredToken();

            return $this->paymentApiAuthTokenManager->getJwtDecoded($authToken);
        } catch (JwtExpiredException $exception) {
            throw new ExpiredPaymentApiTokenException(
                'Stored payment API token is expired',
                $exception->getCode(),
                $exception
            );
        } catch (JwtValidationException $exception) {
            $this->logger->error(
                'Unable to decode stored payment API token',
                [
                    'exception' => $exception,
                ]
            );
            throw new IntegrationException(
                'Unable to decode stored payment API token',
                $exception->getCode(),
                $exception
            );
        } catch (PaymentApiAuthTokenException $exception) {
            $this->logger->error(
                'Unable to decode stored payment API token',
                [
                    'exception' => $exception,
                ]
            );
            throw new IntegrationException(
                'Unable to decode stored payment API token',
                $exception->getCode(),
                $exception
            );
        }
    }

    /**
     * Whether the Payment API answered the refresh with a refusal of the stored credentials,
     * rather than the refresh failing before or instead of an answer.
     *
     * ResponseValidator puts the status of a non-2xx answer in the code of the ApiClientException
     * it throws, so a client error status is an answer the API chose to give. A transport failure -
     * connection refused, DNS, TLS, timeout - is wrapped by ApiClient in that same class with no
     * status and the default E_API_CLIENT code, and 5xx, 408 and 429 are the API being unavailable;
     * HttpRetryExecutor reads every one of those as transient. None of them is a refusal, so each
     * keeps error level, and ExceptionSummaryLogger replaces the exception object with the class,
     * message and code of it and of the earlier ones.
     *
     * 408 and 429 aside, 404 and 405 are not refusals either: the token endpoint is the Keycloak
     * one, which answers 401 invalid_client to a wrong secret and 400 to a bad grant, so neither
     * status can carry a credential decision. Both mean the route itself is gone - a wrong base
     * URL, a moved realm, a proxy that drops POST - and ResponseValidator passes the status through
     * whatever the body is, HTML included, so they would otherwise quieten an outage to a warning.
     */
    private function isPaymentApiRefusal(Throwable $cause): bool
    {
        if (!$cause instanceof ApiClientException) {
            return false;
        }

        $status = $cause->getCode();

        return $status >= self::HTTP_CLIENT_ERROR_MIN
            && $status <= self::HTTP_CLIENT_ERROR_MAX
            && $status !== self::HTTP_REQUEST_TIMEOUT
            && $status !== self::HTTP_NOT_FOUND
            && $status !== self::HTTP_METHOD_NOT_ALLOWED
            && $status !== self::HTTP_TOO_MANY_REQUESTS;
    }
}
