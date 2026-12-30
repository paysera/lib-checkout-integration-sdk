## API Authorization
The payment API access requires the API token, which is unique for provided credentials.
The SDK automatically validates JWT tokens and extracts project information from them.

## Basic usage

```php
<?php

use Paysera\CheckoutSdk\SdkFacade;
use Paysera\CheckoutSdk\SdkFacadeBuilder;
use Paysera\CheckoutSdk\Entity\PaymentApiCredentials;

...

$sdkFacade = (new SdkFacadeBuilder())
    ->setPaymentApiAuthTokenRepository($paymentApiAuthTokenRepository)
    ->setPaymentApiCredentialsRepository($paymentApiCredentialsRepository)
    ->build()
;

...

$apiCredentials = new PaymentApiCredentials(
    (string) $clientId,
    (string) $clientSecret
);

/**
 * @var SdkFacade $sdkFacade
 */
$authToken = $sdkFacade
    ->getAuthorizationFacade()
    ->authorize($apiCredentials)
;

...

// Get all available payment methods
$allPaymentMethods = $sdkFacade
    ->getPaymentsFacade()
    ->getPaymentMethods()
;

// Get payment methods filtered by transaction amount and currency
// Amount is in cents (e.g., 1500 = 15.00 EUR)
// Only payment methods whose limits encompass the specified amount will be returned
use Paysera\CheckoutSdk\Entity\PaymentMethodFilter;

$filter = new PaymentMethodFilter(1500, 'EUR');
$filteredPaymentMethods = $sdkFacade
    ->getPaymentsFacade()
    ->getPaymentMethods($filter)
;

// Names, titles and descriptions in the buyer's language ("lt", "lt_LT" and "lt-LT" all send "lt")
use Paysera\CheckoutSdk\Entity\PaymentMethodRequestOptions;

$localizedPaymentMethods = $sdkFacade
    ->getPaymentsFacade()
    ->getPaymentMethods($filter, null, new PaymentMethodRequestOptions('lt_LT'))
;

```

Method `authorize()` returns fresh auth token and automatically stores this token with credentials if repositories were provided.
Usage of `setPaymentApiAuthTokenRepository()` is optional.
If not set, `InMemoryPaymentApiAuthTokenRepository` will be used by default, but in this case the token will not be permanently saved and will be lost after the script execution.
Usage of `setPaymentApiCredentialsRepository()` is optional.
If not set, `InMemoryPaymentApiCredentialsRepository` will be used by default, but in this case the credentials will not be permanently saved and will be lost after the script execution.

## Retrieving Decoded Token

The SDK can decode the stored JWT token to extract project ID, client ID, and expiration info:

```php
<?php

use Paysera\CheckoutSdk\SdkFacade;

/**
 * @var SdkFacade $sdkFacade
 */
$decodedToken = $sdkFacade
    ->getAuthorizationFacade()
    ->getDecodedToken()
;

if ($decodedToken !== null) {
    $projectId = $decodedToken->getProjectId();
    $clientId = $decodedToken->getClientId();
    $expiresAt = $decodedToken->getExpiresAt();
}
```

Returns `null` if no token is stored. Throws `IntegrationException` if the stored token cannot be decoded. An expired stored token throws `ExpiredPaymentApiTokenException`, which extends `IntegrationException`, so an integration can tell a token that only needs refreshing from one that is broken.

## Re-authorization

If the token has expired, you can refresh it using stored credentials:

```php
<?php

use Paysera\CheckoutSdk\SdkFacade;

/**
 * @var SdkFacade $sdkFacade
 */
$freshToken = $sdkFacade
    ->getAuthorizationFacade()
    ->reauthorize()
;
```

This uses the credentials stored during the initial `authorize()` call. Requires `setPaymentApiCredentialsRepository()` to be configured with a persistent repository. A refresh the Payment API refuses - it answered with a 4xx other than 404, 405, 408 and 429, which is what an expired or revoked credential gets - is logged at warning level, with the failure and its cause in the log context and no stack trace. A refresh answered with a token that is already expired is logged at warning level too, and the decoder has logged its own warning for it, so that failure appears twice. Every other failure the SDK reports as its own exception is logged at error level with the class, message and code of the exception and of the earlier exceptions behind it in the log context, without the exception object or a stack trace: a transport failure, a 5xx, a 408, a 429, a 404 or 405 from the token route, a body that is not valid JSON, and a token or credentials store that threw, so alerting that watches error-level logs still fires when the Payment API is unreachable or down. All of those throw `IntegrationException`. A failure outside that hierarchy is neither logged nor wrapped: a `200` whose body cannot be rewound leaves a native `RuntimeException`, and an `access_token` that is an array a `TypeError`.

## Retrieving Stored Credentials and Token

You can check if credentials or a token are already stored:

```php
<?php

use Paysera\CheckoutSdk\SdkFacade;

/**
 * @var SdkFacade $sdkFacade
 */
$credentials = $sdkFacade
    ->getAuthorizationFacade()
    ->getStoredPaymentApiCredentials()
;

$authToken = $sdkFacade
    ->getAuthorizationFacade()
    ->getStoredPaymentApiAuthToken()
;
```

Both methods return `null` if nothing is stored.
