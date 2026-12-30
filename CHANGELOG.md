# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/en/1.0.0/)
and this project adheres to [Semantic Versioning](http://semver.org/spec/v2.0.0.html).

## 3.28.4
### Changed
- The English source texts in `translations/messages.en.json` are now the same as the approved British English copy on the translation proxy (54 texts, for example "e-shop", "Authorisation", "Help Centre", "Payment settings"). The keys and placeholders are unchanged. The texts reach a shop through the translation proxy, so an integration has nothing to change.

## 3.28.3
### Security
- **The HTTP log no longer hands the request to your logger in the log context.** When the HTTP client threw an HTTPlug exception, the context of the entry held that exception, and with it the sent request and its bearer token or, for a token request, the `client_secret`; with `php-http/logger-plugin` 1.3.0 the request was in the context of successful calls too, and 1.5.0 adds the full request URI. A logger that writes out the context could store them. The context now holds only `uid`, `milliseconds` and, when the HTTP client throws an HTTPlug exception, `exception_class` and `exception_code`. The messages are unchanged.

**What plugins should retest after upgrading:**
- **A log handler that reads `exception` from HTTP log entries, such as Sentry's, no longer finds it there.** A failure that reaches an SDK facade is logged by the facade again, since 3.28.2 with `exception_class`, `exception_message` and `exception_code` instead of the exception object. The exception the SDK throws is unchanged and can still hold the request. See [HTTP logging and redaction](README.md#http-logging-and-redaction).

## 3.28.2
### Security
- **A failed call no longer hands the exception object to your logger.** The entries the SDK facades and the request factory write about a failure held the exception under `exception`. Its earlier exceptions and its trace arguments can hold the sent request with the bearer token or, for a token request, the `client_secret`, so a logger that writes out the context could store them. These entries now carry `exception_class`, `exception_message` and `exception_code` instead and, when there are earlier exceptions, `exception_previous`: a list of `class`, `message` and `code` from the nearest to the oldest. The level, the message and the rest of the context are unchanged.

**What plugins should retest after upgrading:**
- **A log handler or formatter that reads `exception` no longer finds a `Throwable` there.** Sentry's handler and the Monolog formatters that render an exception get an entry without the exception and its stack trace. Read the class, message and code from the keys above.
- **A log normalizer that calls `getContextData()` on the logged exception no longer gets that data from these entries.** The callback entries still carry it under `exception_context`. For the others, read it from the exception the SDK throws, through `getPrevious()`. `checkProjectEligibility()`, `getTranslator()`, `isPaymentStatusValid()`, `isRefundStatusValid()` and the Merchant Area URL getters answer instead of throwing, so for them only the summary in the log remains.
- **The exception the SDK throws is unchanged and can still hold the request.** An integration that passes that object to its own logger, also to the one `getInfrastructureFacade()->getLogger()` returns, still hands the request over.
- **`getInfrastructureFacade()->getContainer()->get(LoggerInterface::class)` returns the SDK's wrapper, not your logger object.** It writes to your logger, but it has only the PSR-3 methods. `getInfrastructureFacade()->getLogger()` still returns the object you passed to `setLogger()`.
- **Exception messages are logged as they are.** If your own token or credentials store, or your HTTP client, puts a secret into the message of an exception it throws, such as the parameters of a failed SQL query, that text still reaches the log.

## 3.28.0
Paysera Delivery is no longer reached through this SDK: a shop talks to Delivery on its own, so everything 3.19.0 and 3.20.0 added for it is removed. It ships as a minor version because no integration sends a recipient or reads the Delivery flag.

### Removed
- `DeliveryRecipient`, the last constructor argument of `PaymentOrderCreateRequest` with `getDeliveryRecipient()`, and `PaymentOrderCreateRequestBuilder::setDeliveryRecipient()`. An order is sent without a `delivery` block, as before 3.20.0, and its logger data no longer carries `delivery`.
- `DeliveryDraftRefusedException` and `DeliveryUnavailableException`. `createPaymentOrder()` reports a refused order as `PaymentCollectionNotActivatedException` or a plain `IntegrationException`.
- The checks `PaymentOrderCreateRequestValidator` ran when a recipient was sent: the recipient's name, phone and e-mail, a reference of up to 64 characters and the refusal of `payer_sets_amount`.
- `ProjectInfo::isDeliveryEnabled()` and `ProjectEligibilityResponse::getDeliveryEnabled()`, with the last optional argument of both constructors and `delivery_enabled` in the eligibility answer's logger data.

### Unchanged
- `recipient` stays among the body fields `SecureApiClientFormatter` redacts by default, wherever it appears in a logged request or answer.

## 3.27.0
### Added
- **A payment read.** `getPaymentsFacade()->getPayment(string $paymentId)` returns the payment's current state as a `Paysera\CheckoutSdk\Entity\Payment` with `getId()`, `getStatus()`, `getAmount()` in minor units and `getCurrency()`, so a status callback can be answered with what is true now instead of with the status the callback carries. The payment id is validated as a UUID before the request; a payment id that does not exist, or one of another project, throws `IntegrationException` with the API's status code. The status is passed through as Paysera sent it and is never checked against `PaymentStatus`, so it is the payment API's own spelling: a cancelled payment reads as `canceled` where the callback carries `cancelled`, and a split payment the payer paid in full reads as `partially_distributed` where the callback carries `settled`. See [PROCESS_PAYMENT_CALLBACK.md](docs/PROCESS_PAYMENT_CALLBACK.md#reading-the-current-status).
- **The payer's bank account stays out of the HTTP log.** The payment read can answer a `payer_account` block carrying the payer's `iban` and `account_holder_name`, full when the project and the payment allow it, so `payer_account` joins the fields `SecureApiClientFormatter` redacts by default; the block is replaced whole, so neither key reaches the log. A field of that name in any other logged body, or in a logged query string, is redacted the same way. The payment list answers no such field.
- `PaymentApiClient::getPayment()`, `Paysera\CheckoutSdk\Service\Client\Handler\PaymentGetHandler`, `Paysera\CheckoutSdk\Service\Normalizer\PaymentNormalizer`, and `PaymentApiUrlProvider::PAYMENT_GET_PATH` with `getPaymentUrl()`.

### Changed
- `PaymentApiHandlerRegistry` takes `PaymentGetHandler` as an optional last constructor argument; left out, it builds its own, so code that builds the registry by hand keeps working.
- **The callback guide no longer sends a payment-status money move to a manual check.** It now tells an integration to read the current payment or refund status when a status callback arrives and to act on the read, where it previously said that no payment read exists and that a move depending on a payment status belongs behind a human check in the merchant portal or with Paysera support. Refunding again after a `failed` refund is unchanged: a read cannot tell a retried refund from a paid one, so that one still waits for Paysera support.

### Unchanged
- **Both status callbacks.** `payment:status_updated` and `refund:status_updated` carry the same fields, are validated the same way and are refused on the same grounds as before.
- **`getRefundsFacade()->getOrderPaidPayment()`** and the `Payment` entity it answers with: the same getters, read from the same required fields.

## 3.26.0
### Added
- **The payment links of an order.** `getPaymentsFacade()->getOrderPaymentLinks(string $orderId)` returns an `OrderPaymentLinkCollection` of `Paysera\CheckoutSdk\Entity\OrderPaymentLink`, each with `getLinkId()`, `getOrderId()`, `getPaymentUrl()`, `getStatus()`, `getAmount()`, `getCurrency()`, `getName()` and `getExpiredAt()`: the name tells which link names of the order are already taken, and the expiry tells an `active` link that can no longer be paid. When `createPaymentLink()` fails without an answer, a plugin can send the buyer to the link that was already created instead of starting a new order. An order without links gives an empty collection, and an answer that holds a link of another order fails the read instead of returning it. See [INITIATE_PAYMENT.md](docs/INITIATE_PAYMENT.md#recovering-a-lost-payment-link).
- **The receiver of a listed link stays out of the HTTP log.** A listed link carries the project owner's name and contact e-mail as `receiver`, next to the payer's name and e-mail that `payer` has kept out of the log since 3.24.1, so `receiver` joins the fields `SecureApiClientFormatter` redacts by default. A field of that name in any other logged body, or in a logged query string, is redacted the same way.

## 3.25.0
### Fixed
- **An expired stored token no longer leaves the SDK as a third-party exception.** `getMerchantAreaFacade()`'s `getRootUrl()`, `getCredentialsUrl()` and `getWebsitesValidationUrl()` return `null` for an expired stored Payment API token, as they already did for every other token they cannot decode, instead of throwing `Firebase\JWT\ExpiredException` at the caller. An integration that catches that class around these getters can drop the catch; `null` still means "deeplink not available". For one that used that catch to trigger a refresh this is a break: the catch no longer fires and the getter answers `null`. It ships as a minor so that every integration on `^3` gets the fix. See [MERCHANT_AREA.md](docs/MERCHANT_AREA.md).
- **The same leak out of `authorize()` and `reauthorize()`.** Both validate the token they receive, and an expired one escaped their `IntegrationException` contract the same way - reachable when the integrating server's clock runs ahead of Paysera's, which is what makes a token issued seconds ago read as expired. A clock that runs behind produces the opposite failure, an issue time in the future, which was already a `JwtValidationException`. Both now report the expired token as `IntegrationException`.
- **A stored token read as expired is reported once, at warning level.** The decoder logs it with its time claims and the offset against the local clock, as before; the facade layer no longer repeats it at error level with the exception attached, so a shop whose stored token expired stops writing a stack trace on every page load that builds a Merchant Area link. A freshly issued token that is already expired is still reported twice: the decoder warns, and then `authorize()` logs an error with the exception or `reauthorize()` warns again.

### Added
- **The expired token has its own exception types.** `Paysera\CheckoutSdk\Exception\JwtExpiredException` (extends `JwtValidationException`) is what the JWT decoder throws, and `Paysera\CheckoutSdk\Exception\ExpiredPaymentApiTokenException` (extends `IntegrationException`) is what `getAuthorizationFacade()->getDecodedToken()` throws, so an integration can tell a token that only needs refreshing from one that is broken. Code that catches `JwtValidationException` or `IntegrationException` catches both as before. See [AUTHORIZE.md](docs/AUTHORIZE.md#re-authorization).

### Changed
- `reauthorize()` reports a refresh the Payment API refused, and a freshly issued token that is already expired, at warning level instead of error, with the failure's class, message and code and its cause's class and message in the log context instead of the exception object. A refusal is an answer carrying a 4xx status other than 404, 405, 408 and 429, which is what an expired or revoked credential gets. Every other refresh failure the SDK reports as its own exception - a transport failure that never reached the API, a 5xx, a 408, a 429, a 404 or 405 from the token route, a token or credentials store that threw, no credentials in storage, a body that is not valid JSON - keeps error level and the exception object with it, so alerting that watches error-level logs still fires when the Payment API is unreachable or down. `IntegrationException` is thrown for each of those, as before, so the integration decides how loud the failure is. A failure outside that hierarchy is neither logged nor wrapped and leaves `reauthorize()` as it was raised: a `200` whose body cannot be rewound raises a native `RuntimeException` from `MessagePayloadExtractor`, and an `access_token` that is an array raises a `TypeError` on the validator call.
- **A decoder of your own reports an expired token as `JwtExpiredException`.** `PaymentApiJwtDecoderInterface::decode()` and `PaymentApiJwtValidatorInterface::validate()` declared `Firebase\JWT\ExpiredException` for that case and now declare `JwtExpiredException`. The decoder interface declares the Firebase class as well, because `PaymentApiAuthTokenManager::isTokenFresh()` keeps reading it as a stale token on the `3.x` line, so a decoder written against 3.24 is refreshed exactly as before and nothing escapes `getAuthToken()`. Nothing in the SDK reads that class out of a validator, so `validate()` no longer declares it. The SDK's own decoder converts every failure into a `JwtValidationException` subtype, so an integration that does not supply a decoder of its own is unaffected.

### Unchanged
- **Every other JWT failure.** A wrong signature, a missing or malformed claim and a token that is not valid yet are logged at error level and reported as `JwtValidationException`, or as `IntegrationException` through a facade, exactly as before.
- **The decoder's log context.** The keys it carries for an expired token, its time claims among them, are the same.

## 3.24.2
### Changed
- The English text of the payment-collection-not-activated message follows the approved translation copy: `getPaymentCollectionNotActivatedMessage()` and `PaymentCollectionNotActivatedMessageProvider::DEFAULT_MESSAGE` now read "This e-shop cannot accept Paysera payments yet. Choose another payment method." instead of "This shop can't accept Paysera payments yet. Choose another payment method.". The key `payment_error_collection_not_activated` is unchanged.

## 3.24.1
### Security
- **The buyer's personal data and the checkout token no longer reach the HTTP log.** `SecureApiClientFormatter` now redacts `payer_information` (the name and e-mail on a payment link), `payer` (the name and e-mail on a refund order), `redirect_urls` (the success, failure, callback and cancel URLs of a payment order), `refund_urls` (the URLs of a refund order) and `purpose` (the free-text `payment_details.purpose` of a payment link, which integrations fill with the order number and the buyer's name) in every logged request and response body, replacing each block as a whole. The payment link's own `name`, `payment_details.key` and `country_code` are still logged. The new keys are added to the defaults, which are always applied on top of a custom list, so an integration that passes its own list gets them too.
- **A listed key is redacted at any depth in form-urlencoded bodies and query strings too.** Only a top-level field was redacted there, so a nested one such as `refund_details[payer][email]` reached the log. JSON bodies were already redacted at any depth.
- **An unreadable timestamp in a payment link or payment order answer no longer copies the answer into the exception context.** The `NormalizationException` used to carry the whole answer, the buyer's name and e-mail and the redirect URLs included, as its context, which an integration that logs the context (see the README) wrote to its log. It now carries no context and names the field in its message, for example `Payment link payload field "created_at" is not a unix timestamp`, instead of `Normalization failed`. Both normalizers take `PayloadAssertions` as an optional last constructor argument and expose `payloadName()` to a subclass, as the refund normalizers do.
- **The refund order log line no longer carries the buyer's e-mail.** `RefundOrderRequest::getLoggerData()` reports the reference and the amount only.

**What plugins should retest after upgrading:**
- **Nothing changes in what is sent to Paysera.** The log output changes: the five keys above read `[REDACTED]`. An integration that matches the message of a `NormalizationException` from a payment link or payment order answer sees the new message.

## 3.24.0
### Added
- **A project that cannot take payments yet surfaces as its own exception.** When Paysera refuses the order or the payment link with HTTP 400 `payment_collection_not_activated`, `createPaymentOrder()`, `createPaymentLink()` and `initiatePayment()` throw `Paysera\CheckoutSdk\Exception\PaymentCollectionNotActivatedException`, with the API's `error_description` as message, `400` as code and the `ApiClientException` as previous exception. It extends `IntegrationException`. See [INITIATE_PAYMENT.md](docs/INITIATE_PAYMENT.md#project-cannot-take-payments-yet).
- **The text for the shopper.** `getTranslationsFacade()->getPaymentCollectionNotActivatedMessage(?string $locale = null, ?string $pluginNamespace = null)` returns "This shop can't accept Paysera payments yet. Choose another payment method.", localized, under the key `payment_error_collection_not_activated`, and falls back to that English text when the translations carry no value or the request fails. `PaymentCollectionNotActivatedMessageProvider::KEY` and `::DEFAULT_MESSAGE` expose both. See [TRANSLATIONS.md](docs/TRANSLATIONS.md#project-cannot-take-payments-yet).

### Changed
- `Translations` takes `PaymentCollectionNotActivatedMessageProvider` as an optional last constructor argument; left out, it builds its own, so code that builds `Translations` by hand keeps working.

### Unchanged
- Every other API error, including `payment_collection_not_activated` under any status other than 400, stays a plain `IntegrationException` with the same message and code as before.

**What plugins should retest after upgrading:**
- **Nothing changes for an integration that catches `IntegrationException`.** To show the shopper the new text, catch `PaymentCollectionNotActivatedException` before it.

## 3.23.0
### Added
- **The paid payment of an order.** `getRefundsFacade()->getOrderPaidPayment(string $orderId)` returns the order's `settled` payment, or its `refunded` one when none is settled, as a `Paysera\CheckoutSdk\Entity\Payment` with id, status, amount and currency, so a plugin that never stored the payment id, or stored the id of a failed attempt, can still refund. It returns `null` when the order has no paid payment, and throws `IntegrationException` like the other refund calls. See [REFUNDS.md](docs/REFUNDS.md#finding-the-paid-payment-of-an-order).

## 3.22.0
### Added
- **The kind of template an order was opened from.** `OrderTemplate::getType(): ?string` reads the callback's `order.order_template.type`: `reusable_link` for a reusable payment link, `donation` for a donation form. `OrderTemplate::TYPE_REUSABLE_LINK` and `OrderTemplate::TYPE_DONATION` name both values, and `isDonation()` tells a donation apart. The type is `null` when the callback does not carry it, and a value this release does not know is passed through as is, since types are not checked against a list. The constructor's new last argument is optional. See [PROCESS_PAYMENT_CALLBACK.md](docs/PROCESS_PAYMENT_CALLBACK.md#reusable-payment-links).

### Unchanged
- `processCallback()`, the signature check, the supported events and the validation of every callback: no field became required and no value is rejected that was accepted before. A type that is missing, empty or not a string reads as `null`, and the template is still read.
- The order source (`OrderInfo::getSource()`) stays a plain string, so an order from a donation form already arrives with its source as sent.

**What plugins should retest after upgrading:**
- **Nothing changes for an integration that ignores the new field**; a paid and a cancelled order are processed as before.
- **A paid order opened from a donation form**: `getOrder()->getOrderTemplate()->getType()` returns `donation` and `isDonation()` is `true`; an order from a reusable payment link returns `reusable_link`.

## 3.21.0
This is a security release. It ships as a minor version, so that every integration on `^3` gets it, although the two refusals below can break an integration that relied on the old behaviour.

### Security
- **A replayed callback is refused once it is old.** The callback signature covers the body only, so a captured body stayed valid for ever. For every event it has a handler for, `processCallback()` now reads the body's signed `timestamp` and throws `CallbackVerificationIntegrationException`, for a `401`, when the body has none or it is older than 14 days (`CallbackFreshnessValidator::DEFAULT_MAX_AGE_SECONDS`). Paysera has put the `timestamp` on every such event for months, and its own delivery resends a body for up to about 9 days after an outage on its side, so live callbacks pass. An event without a handler is checked for age only when its body carries a `timestamp`. An integration that stores callbacks and processes them later widens the age with `SdkFacadeBuilder::setCallbackMaxAge()`, which throws `IntegrationException` for an age below one second. The age is measured with the builder's clock. See [PROCESS_PAYMENT_CALLBACK.md](docs/PROCESS_PAYMENT_CALLBACK.md#security).
- **Test fixtures need a current `timestamp`.** A test that feeds `processCallback()` a handled event without a `timestamp`, or with a fixed old one, now gets `CallbackVerificationIntegrationException`: give the body a current `timestamp`, or pin the time with `SdkFacadeBuilder::setClock()`.
- **The legacy refund URLs must be `https`.** `initiateRefundOrder()` refuses a success, failure or callback URL that is not `https`, with the same message as an invalid URL, as the payment order's redirect URLs already did. Paysera sends the signed refund callback to that URL.

### Changed
- `Callbacks` takes an optional `CallbackFreshnessValidator` as its new last constructor argument; left out, it checks with the system clock and the default age.

## 3.20.0
### Added
- **The delivery recipient on the order.** `PaymentOrderCreateRequest` takes an optional `DeliveryRecipient` (name, phone, email) as its new last constructor argument, and `PaymentOrderCreateRequestBuilder::setDeliveryRecipient()` sets it; it is sent as `delivery.recipient`, checked before the call against Paysera Delivery's limits. An order without it is sent exactly as before, so nothing changes until a plugin sends it.
- **Delivery's refusal surfaces as its own exception.** For an order sent with a recipient, `createPaymentOrder()` throws `DeliveryDraftRefusedException` carrying Delivery's `getReason()`, `getField()` and message when Delivery refuses the shipment, and `DeliveryUnavailableException` with `delivery_unavailable` or `delivery_not_available` when Delivery cannot take it. Both extend `IntegrationException`. See `docs/INITIATE_PAYMENT.md`.
- **The recipient stays out of the HTTP log.** `recipient` joins the body fields `SecureApiClientFormatter` redacts by default, so a logger passed to `setLogger()` gets `"delivery":{"recipient":"[REDACTED]"}` instead of the recipient's name, phone and e-mail. A body field named `recipient` anywhere else in a logged request or answer is redacted the same way.

## 3.19.0
### Added
- **Whether Delivery is switched on for the project.** `ProjectInfo::isDeliveryEnabled()` reads the project answer's `delivery_enabled`, and `ProjectEligibilityResponse::getDeliveryEnabled()` carries it into the eligibility answer and its logger data, so a plugin can switch Paysera Delivery on together with payments. An answer without the field reads as `false`, so the SDK keeps working against a backend that does not send it yet. A check that ends in `failed_to_check` carries `null`. Both constructors take it as a new optional last argument.

## 3.18.0
### Added
- `Paysera\CheckoutSdk\Service\Normalizer\PayloadAssertions` holds the payload checks the refund normalizers run on an API answer, and exposes the payload name it was built with. Each of those normalizers takes it as an optional last constructor argument; left out, it is built on first use from the normalizer's own `payloadName()`, so a subclass that overrides that method still names the payload in every message, and a passed instance brings its own name to all of them.

### Changed
- The refund normalizers read the payload checks from that collaborator instead of a trait. The checks, their messages and the `payloadName()` each normalizer exposes to a subclass are unchanged.

### Deprecated
- `PayloadAssertionsTrait`, replaced by `PayloadAssertions`. Nothing in the SDK uses it any more; it will be removed in 4.0.0.

## 3.17.0
### Added
- **A payment status update arrives typed.** `payment:status_updated` now returns `Paysera\CheckoutSdk\Entity\PaymentStatusUpdatedCallback` from `processCallback()`, with `getPaymentId()`, `getStatus()`, `getAmount()`, `getCurrency()`, `getMethod()`, `getCardSummary()`, `getCardBrand()`, `isTest()`, `getTimestamp()` and the order the event belongs to (`getPayseraOrderId()`, `getMerchantOrderId()`, `getOrderTemplate()`). See [PROCESS_PAYMENT_CALLBACK.md](docs/PROCESS_PAYMENT_CALLBACK.md#payment-and-refund-status-updates).
- **A refund status update arrives typed.** `refund:status_updated` now returns `Paysera\CheckoutSdk\Entity\RefundStatusUpdatedCallback`, with `getRefundId()`, `getPaymentId()`, `getStatus()`, `getAmount()`, `getCurrency()`, `isTest()`, `getTimestamp()` and the same order getters. `isCompleted()` and `isFailed()` name the two statuses this event carries; a payment has several, so its callback names none and leaves that decision to the integration. `completed` is the last status a refund reaches, while a refund reported as `failed` can still be paid - and no read tells that apart - so a `failed` status is never on its own a reason to refund again.
- **The event types are named.** `CallbackEvent::TYPE_PAYMENT` and `CallbackEvent::TYPE_REFUND` join `TYPE_ORDER`, so an integration can match an event without writing the string itself.
- **What Paysera leaves out is read as not given.** A live payment or refund carries no test flag and a payment that is not a card one carries no card fields, because the sender omits a field rather than sending it empty. An absent flag reads as `false` and an absent optional field as `null`.

### Changed
- **Two events that were `UnsupportedCallback` are now typed objects.** Until 3.16.0 the SDK had no handler for `payment:status_updated` or `refund:status_updated`, so `processCallback()` returned `UnsupportedCallback` for both. An integration that branches on `instanceof UnsupportedCallback` to decide "not an event I handle" takes a different branch for them from this release on. The signature check, the HTTP responses and every other event are unchanged.

### Unchanged
- **The order callbacks.** `order:amount_paid_updated` and `order:status_updated` keep their handlers, their objects and their behaviour, and an event with no handler is still answered with `UnsupportedCallback` rather than an exception.
- **What the SDK refuses.** A callback is refused only when it cannot be acted on at all - a refund update with no refund id, payment id or status, a payment update with no payment id or status - and surfaces as `CallbackBuildIntegrationException` for a `400`. The status itself is never checked against a list, because Paysera adds statuses independently of SDK releases.

**What plugins should retest after upgrading:**
- **An integration that acknowledges unsupported callbacks** should check the branch it takes for a payment or refund status update: both now arrive typed, so a branch keyed on `instanceof UnsupportedCallback` no longer covers them.
- **An integration that acts on `UnsupportedCallback::getPayload()`** - which the callback guide suggested for an event the SDK had no handler for - should move that code to the typed getters before upgrading: `refund.id` is `getRefundId()`, `payment.status` is `getStatus()`, and so on. Left as it is, the branch stops running, the callback is acknowledged with the generic `200` and the update is never processed, with no error to show for it.
- **An integration waiting for an in-flight status through a callback** should read the refund instead: the refund callback carries only `completed` and `failed`, and a payment that is still on its way produces none.
- **An integration that refunds again after a failure** should stop doing so on the status alone: a refund can read `failed` while Paysera still pays it, and nothing in the answer tells the two apart. Refund again only once Paysera support confirms that no money moved.
- **An integration that watches refunds** should check that it reacts to `isCompleted()` and `isFailed()` rather than to a status string it spells itself.

## 3.16.0
### Added
- **Reading a refund back.** `getRefundsFacade()->getRefund(string $paymentId, string $refundId): Refund` reads one refund through `GET payment-executor/integration/v1/payments/{paymentId}/refunds/{refundId}`. Both identifiers are required, because a refund is addressed under its payment and a refund id alone cannot be read back. `Paysera\CheckoutSdk\Entity\Refund` exposes `getId()`, `getPaymentId()`, `getAmount()`, `getCurrency()`, `getStatus()`, `getType()`, `getMethod()`, `getReason()`, `getExternalReference()`, `getFeeAmount()`, `getFeeCurrency()`, `getCreatedAt()`, `getUpdatedAt()` and `isTest()`, which is more than creating a refund answers. Both timestamps are in UTC, and a refund that has not changed since it was created reports its creation time as its update time rather than no update time at all, so call `setTimezone()` before formatting them for a merchant. See [REFUNDS.md](docs/REFUNDS.md#reading-a-refund-back).
- **Listing the refunds of a payment.** `getRefundsFacade()->getRefunds(RefundListRequest $request): RefundListResponse` reads a page through `GET payment-executor/integration/v1/payments/{paymentId}/refunds`. `RefundListRequest` takes the payment id; the page size, the two cursors, the ordering field, the ordering direction and the total-count flag are set by name through `setSize()`, `setAfter()`, `setBefore()`, `setOrderBy()`, `setOrderDirection()` and `setIncludeTotalCount()`, each returning the request, so one request can be carried from page to page without losing its size and ordering. `RefundListRequest::ORDER_DIRECTION_ASC` and `ORDER_DIRECTION_DESC` name the two directions. Anything left unset, or set to a blank string, is not sent, so the API applies its own default.
- **Cursor paging, not page numbers.** `RefundListResponse` carries `getRefunds()` as a `Collection\RefundCollection`, plus `hasNext()`, `hasPrevious()`, `getNextCursor()`, `getPreviousCursor()` and `getTotal()`. The total is `null` unless it was asked for. Walk forward by feeding `getNextCursor()` into the next request while `hasNext()` is true.
- **Two more handlers on the payment API handler registry.** `PaymentApiHandlerRegistry` takes `RefundGetHandler` and `RefundListHandler` as its new last constructor arguments and exposes them through `getRefundGetHandler()` and `getRefundListHandler()`. Both are optional and default to working handlers, so a registry built by hand with the earlier arguments keeps working.
- **A refund read back is validated the same way a created one is.** `RefundValidator` checks the refund id and the payment id as UUIDs, requires a currency, a status, a type and a method, and requires the amount to be at least one minor unit - the bounds the provider pins in its own types and in the published guide. A page of refunds is validated item by item, and a failure names the position it came from, so one unreadable refund does not pass as a shorter list.
- **The request checks the paging limits the published contract pins.** `RefundListRequestValidator` rejects a page size outside 1 to 1000 and an ordering direction that is neither `asc` nor `desc`, both published in Paysera's own cursor-pagination reference, which also states that out-of-range values come back as a bad request. The third published rule - that the two cursors are mutually exclusive - is kept by the request itself: `setAfter()` and `setBefore()` each clear the other, so a request carrying both cannot be built, and switching direction mid-walk is one call. The ordering field is passed through untouched.
- **A page is read as strictly as the refunds in it.** `_metadata` is required as `items` already was, both flags have to be present and boolean (`0` and `1` are accepted), the total has to be an integer and a cursor a string, and a blank cursor counts as no cursor. A page that carries refunds and claims another page without giving its cursor is refused, in either direction, because the documented walk would otherwise re-read the same page for as long as the API answered that way. An empty page is handed back as the end of the walk: Paysera sets `has_previous` on any page fetched with a forward cursor and `has_next` on any fetched with a backward one, while the cursors come from the items, so an empty page carries a flag that points nowhere. The SDK reports such a page with both flags `false` and both cursors `null`, so a loop driven by `hasNext()` stops rather than asking for it again.
- **The README lists the refund surface.** Its feature list carried no refund entry at all and its documentation line described the eligibility check alone, so neither the creation added in 3.15.0 nor the reads added here were visible to someone reading the entry point. Both now name the whole surface.
- **An unreadable read carries the answer it could not read.** `RefundGetHandler`, `RefundListHandler` and `RefundListResponseNormalizer` attach the answer as it arrived to the failure, under `refund_answer` (`RefundNormalizer::REFUSED_ANSWER_CONTEXT_KEY`) in the previous exception's context data - the refund for a single read, the item named by its position for one bad item in a page, and the whole page whenever the page itself is the problem - its shape, its paging metadata, or a refund in it that fails validation. Unlike the created refund on the create path, this is diagnostic only: nothing was created, so there is nothing to recover.
- **A refund list leaves its collection where an integration expects it.** `RefundListResponseValidator` walks the collection to validate it item by item and rewinds it afterwards, so `getRefunds()->get()` returns the first refund of the page rather than `null`.

### Changed
- **A blank value given to a refund request is dropped where it is set.** `RefundCreateRequest::setReference()`, `setPayerIban()` and `setPayerName()` now store `null` for an empty or whitespace-only value, so the matching getters and `getLoggerData()['reference']` report `null` rather than the blank string that was passed. 3.15.0 already kept such a value out of the request body and out of the payer flags; this moves the rule to the one place that receives the value, which is where `RefundListRequest` keeps it too. An integration that passed a blank string and read it back from the request sees `null` now.

### Unchanged
- **Refund eligibility and the deprecated legacy method.** No existing behaviour, field or validation changed, and nothing changes for an integration that does not call the new methods, apart from the create request's blank handling under Changed.
- **What the SDK leaves to the API.** The ordering field is passed through as given. Paysera's API guide for refunds publishes the values this endpoint accepts - `created_at` (the default), `updated_at` and `id` - and warns that it sorts on stored column names, so the SDK's own names for the amount and the status are refused with a bad request. The SDK keeps no list of its own, which would go stale the next time the API adds a value, and surfaces a refusal as an `IntegrationException` whose previous exception carries the API's wording. Statuses, types, methods and reasons stay plain strings.
- **What a refund read back puts in the log.** `Refund::getLoggerData()` logs the refund's reason and the provider's external reference as they are. That is deliberate: the reason is the reference the integration itself sent when creating the refund, and the external reference is the provider's identifier that a support request needs. Neither is payer data, which the create step keeps out of its log data and out of the HTTP log.

**What plugins should retest after upgrading:**
- **An integration that lists refunds** should check that it walks pages with the returned cursor rather than by building one, that it asks for the total only when it displays one, and that it keeps one request across pages so the size and the ordering survive.
- **An integration that orders the list** should order by `created_at`, `updated_at` or `id`, or leave the field out; the SDK's names for the amount and the status are refused by the API.
- **An integration that passes a blank string to a refund request** and reads it back should expect `null` from the getter and from the log data; what reaches the API is unchanged, since a blank value was already left out of the body.
- **An integration that watches for new refunds** should check which cursor it walks with: under the default ordering, newest first, the forward cursor moves towards older refunds, so re-asking with the last page's `getNextCursor()` never returns a refund created since - stepping back with `setBefore()` and the first page's `getPreviousCursor()`, or ordering ascending and keeping `setAfter()`, is what finds them. An empty page carries no cursors, so the integration keeps the one it last used.

## 3.15.0
### Added
- **Creating a refund.** `getRefundsFacade()->createRefund(RefundCreateRequest $request, ?RefundEligibility $eligibility = null): RefundCreateResponse` submits a refund through `POST payment-executor/integration/v1/payments/{paymentId}/refunds`. `Paysera\CheckoutSdk\Entity\RefundCreateRequest` takes the payment id, the idempotency key, the amount in minor units and the currency; the reference and the payer data are set by name through `setReference()`, `setPayerIban()` and `setPayerName()`, each returning the request, and are sent only when given. The payment id and the idempotency key never appear in the body. The optional fields are setters rather than constructor arguments because a payer IBAN and a payer name are two adjacent strings: in an argument list a swapped pair compiles, passes validation and reaches the API, while the setter names say which value is which. `Paysera\CheckoutSdk\Entity\RefundCreateResponse` exposes `getRefundId()`, `getPaymentId()`, `getAmount()`, `getCurrency()`, `getStatus()`, `getIdempotencyKey()`, `getWorkflowId()` and `getCreatedAt()`. See [REFUNDS.md](docs/REFUNDS.md#creating-a-refund).
- **The idempotency key is supplied by the integration, never by the SDK.** It is a required constructor argument of the request and is sent as the `Idempotency-Key` header. A key generated inside the SDK would differ on every call, so the retry after a timeout or a crashed process would create a second refund - which is what the key exists to prevent. Only the integration knows that a retry is a retry. A replayed request returns the refund that already exists, and the SDK treats that answer as success exactly like the first call. A replay counts as one only while the amount and the currency stay the same: the same key with a different amount or currency is refused as a conflict, which reaches the caller as an `IntegrationException` and is not worth retrying.
- **A freshly created refund is a pending refund.** Paysera starts the refund before it replies, so the status of a first creation is `processing` and the money has not moved yet. A replay answers with the refund as it stands at that moment, which may already be `completed` or `failed`, so the status of a retried call is not necessarily a pending one. `RefundStatus::INITIATED` (`initiated`) names the status a refund is first stored with, before Paysera starts it, and was added to `RefundStatus::STATUSES`, so `getRefundStatuses()` and `isRefundStatusValid()` now report it as known. The status in the response is carried through as a plain string and is never checked against that list, because Paysera adds statuses independently of SDK releases.
- **An opt-in check against the eligibility answer.** `createRefund()` takes `RefundEligibility` as an optional second argument. When it is given and `requiresManualPayerData()` is true, a request without a payer IBAN or without a payer name is rejected before any request leaves the process, with `payer_iban` and `payer_name` named in the validation errors. Without the argument the request goes out as before - and it is not necessarily refused: for some payment methods Paysera falls back to the payer data captured when the payment was made, so a refund with no payer data can be accepted and paid out on it although the eligibility answer asked for manual payer data. That is why the flag is an instruction to collect both values rather than a warning, and why this check exists. The rule stays Paysera's: the SDK only applies the flag from the answer it was handed, never fetches that answer on its own and never decides when payer data is needed. An eligibility answer carries no payment id, so the SDK cannot tell whose answer it was given - fetch it next to the refund rather than reusing a stored one.
- **A refused answer to a creation keeps the refund findable.** The answer is read strictly - an amount with a decimal part, a `created_at` that is not a unix timestamp or a status that is not a string is a failure rather than a value quietly cast, and an unreadable timestamp never becomes a 1970 date. Because Paysera has already created the refund by then, the raw answer is attached to the failure: the previous exception of the `IntegrationException` carries it in its context data under `created_refund` (`RefundCreateHandler::REFUSED_ANSWER_CONTEXT_KEY`), so an integration can recover the refund id and retry with the same idempotency key instead of refunding twice. An answer that does not even decode - a truncated body, or one that decodes to a scalar - is attached the same way, except that the value is then the raw string rather than the decoded answer, so read it as text and recover the refund by retrying with the same key.
- **What the SDK validates on a refund, and what it leaves to the API.** It checks what it needs to build the request at all - the payment id as a UUID, because it goes into the path, and a non-empty idempotency key and currency - plus the two bounds the producer pins: an amount of at least one minor unit, which the published guide documents and the service schema enforces, rejected in the request and in the answer alike, and the refund id and the payment id in the answer as UUIDs, which the producer fixes in its own type system. The API's own limits - the business minimum refund amount, the field lengths, whether a payer IBAN needs a payer name - are left to the API, so a limit it relaxes does not need an SDK release.
- **A blank value is not sent.** An empty or whitespace-only payer IBAN, payer name or reference is left out of the request body instead of going out as an empty field. For the two payer fields the same rule holds everywhere it matters: `RefundCreateRequest::getLoggerData()` reports them as not supplied, the opt-in eligibility check rejects a request that carries only a blank one, and `hasPayerIban()` / `hasPayerName()` answer the question for a caller. The reference has no such flag - the log data carries the reference itself - and the eligibility check never looks at it. A value that is not blank is sent exactly as given, surrounding spaces included, because trimming it would be the SDK editing a value the API owns.
- **Payer data stays out of the logs, including the HTTP log.** `RefundCreateRequest::getLoggerData()` reports `payer_iban_given` and `payer_name_given` as booleans and never the values themselves. The payer's IBAN and name travel in the request body, which the SDK's HTTP log writes in full, so `payer_iban` and `payer_name` were added to the fields `Service\Http\Plugin\SecureApiClientFormatter` redacts by default. They are now replaced in every logged body and query string that carries them, not only in a refund request, and an integrator passing a custom list of sensitive parameters cannot drop them, because the defaults are always applied on top.

### Deprecated
- **`initiateRefundOrder()`.** Use `createRefund()` instead. The deprecated method calls the refund endpoint that predates the public Refund API: it takes an order id rather than a payment id, sends no idempotency key, and cannot tell whether a payment is refundable. It still works exactly as before and is not removed in this major version. `buildRefundOrderRequest()`, `RefundOrderRequest` and `RefundOrderResponse` are untouched and keep serving it.

### Unchanged
- **The refund eligibility check** and every other facade, entity and callback, apart from the three items under Changed. No existing field became required and no public signature changed.

### Changed
- **The refund handlers are wired by the SDK's container.** `SdkFacadeBuilder` now registers `PaymentApiHandlerRegistry` with the eligibility and create handlers the container builds, instead of letting the registry build them itself. The registry's constructor is unchanged and still accepts them, so a registry built by hand keeps working.
- **A response body that decodes to a scalar is a failure on every endpoint, not a `TypeError`.** `Service\Serializer\JsonSerializer::deserialize()` declares an array return type and returned whatever `json_decode` produced, so a body such as `"ok"`, `201` or `null` left the SDK as a `TypeError` that no facade catches - in the payment, translation, authorization and callback paths alike. It now raises `SerializerException` internally, which the facades wrap, so a caller sees the same `IntegrationException` it sees for every other failure. A body that decodes to a JSON list still passes this step and fails the field checks that follow.
- **`getRefundStatuses()` and `isRefundStatusValid()` report one more status.** `RefundStatus::INITIATED` joined `RefundStatus::STATUSES`, so the provided status collection gained a row and `initiated` is now reported as known. An integration that builds a status-mapping screen or settings from that list gets a new unmapped entry until it maps it.

**What plugins should retest after upgrading:**
- **Nothing changes in the calls an integration already makes**, apart from three behaviour changes that need no new call: the refund status list gained `initiated`, the SDK's HTTP log redacts `payer_iban` and `payer_name` in any body or query string that carries them, and a response body that decodes to a scalar now fails as an `IntegrationException` wrapping a `SerializerException`, instead of escaping as a `TypeError`.
- **An integration that refunds** should check that the same idempotency key is reused on a retry and that the second answer is accepted as success rather than treated as an error, and that a pending status is not rendered to the merchant as a completed refund.
- **An integration still calling `initiateRefundOrder()`** keeps working; the only visible change is the deprecation notice in static analysis and in the IDE.
- **An integration that maps refund statuses** should check the screen or the settings it builds from `getRefundStatuses()`, which now lists `initiated` as well.
- **An integration that logs HTTP traffic** should check that a refund request body shows `payer_iban` and `payer_name` as `[REDACTED]`, and adjust any log test that asserted the previous output.
- **An integration that catches `TypeError` around any facade call** to survive a malformed response body can drop that catch: such a body is an `IntegrationException` now, like every other failure.

## 3.14.0
### Added
- **Refund eligibility.** `getRefundsFacade()->getRefundEligibility(string $paymentId): RefundEligibility` answers whether a payment can be refunded and on what terms, from `GET payment-executor/integration/v1/payments/{paymentId}/refunds/eligibility`. Until now the SDK had no way to ask: the only refund method it carried was the legacy one, which takes an order id and cannot check anything, so a plugin had to offer a refund button with no idea whether the refund would be accepted. The new `Paysera\CheckoutSdk\Entity\RefundEligibility` exposes `isEligible()`, `getReason()`, `getCurrency()`, `getRefundedAmount()`, `getPendingRefunds()`, `getRemainingRefundable()`, `getMinRefundAmount()`, `getMaxRefundAmount()`, `getEstimatedFeeAmount()`, `getEstimatedFeeCurrency()`, `getFeeType()` and `requiresManualPayerData()`. Every amount is in minor units of `getCurrency()`, except `getEstimatedFeeAmount()`, which is in `getEstimatedFeeCurrency()` and need not be the payment's currency. The SDK carries Paysera's answer through and never re-decides the rules. See [REFUNDS.md](docs/REFUNDS.md).
- **One call for "is there an amount I can submit".** `RefundEligibility::hasRefundableAmount()` is `true` only when the answer is eligible and the minimum refund amount is no higher than the maximum. An eligible answer can leave no usable amount - the minimum is the floor Paysera applies to the payment while the maximum is what is left of it - so a form gated on `isEligible()` alone can offer an input that no amount satisfies. The flag also appears in the entity's logger data.
- **A signal for when the merchant must supply payer data.** `requiresManualPayerData()` is `true` when Paysera cannot refund over the original payment route and needs the payer's IBAN and name from the merchant. The eligibility answer deliberately carries no payer data of its own, masked or otherwise, so this flag is the only signal about it.
- **A response the SDK cannot read is a failure, not a refusal.** `RefundEligibilityNormalizer` rejects a payload whose field carries a type the API does not send: `eligible` and `requires_manual_payer_data` must be booleans (`0` and `1` are accepted), the amounts must be integers or their exact numeric strings, and `currency`, `reason`, `estimated_fee_currency` and `fee_type` must be strings. Before this, an unreadable `eligible` was coerced to `false`, so a garbled answer reached the integration as a refusal with no reason - exactly the confusion between "not answered" and "refused" that the guide warns about.
- **An estimated fee always carries its currency.** `RefundEligibilityValidator` rejects a response that sets `estimated_fee_amount` without `estimated_fee_currency`, because the fee need not be in the payment's currency and an integration cannot format it without one. The provider sends the amount, the currency and the fee type together.
- **Reason codes and fee types stay strings.** `getReason()` and `getFeeType()` are passed through as Paysera sends them and are never checked against a list, because Paysera adds codes independently of SDK releases. A code the SDK has never seen is a valid answer, not a failure. `getReason()` is `null` whenever the payment is eligible.
- **A refund-eligibility handler on the payment API handler registry.** `PaymentApiHandlerRegistry` takes `RefundEligibilityHandler` as a new last constructor argument and exposes it through `getRefundEligibilityHandler()`. The argument is optional and defaults to a working handler, so a registry built by hand with the previous six arguments keeps working.
- **An optional string validator on the refunds facade.** `Refunds` takes `Service\Validator\Common\StringValidator` as a new last constructor argument, used to reject a payment id that is not a UUID before any request leaves the process. It defaults to a working validator, so a facade built by hand with the previous five arguments keeps working.

### Fixed
- **A UUID with a newline around it is no longer accepted.** `Service\Validator\Common\StringValidator::validateUuid()` anchored its pattern with `$`, which in PCRE also matches just before a trailing newline, so `"<uuid>\n"` passed and reached the wire percent-encoded. The pattern is now anchored with `/D`. This affects every caller of that method, not only refunds: a payment order or payment link request whose identifier carried a stray newline was accepted before and is reported as an invalid UUID now.

### Unchanged
- **The legacy refund method.** `initiateRefundOrder()`, `buildRefundOrderRequest()`, `isRefundStatusValid()` and `getRefundStatuses()` behave exactly as before, against the same endpoint. Nothing about them was changed or marked in this release.
- **Every other facade, entity and callback.** No existing field became required, and no value is rejected that was accepted before.

**What plugins should retest after upgrading:**
- **Nothing changes for an integration that does not call the new method**; this release only adds surface.
- **Any integration that passes identifiers through the SDK** should check that none of them carries a stray newline, for example from a trimmed-by-hand configuration value or a copied id. Such a value was accepted before and is now reported as an invalid UUID.
- **A refund-capable integration** should check the three answers it has to tell apart: an eligible payment (`isEligible()` true, amounts inside `getMinRefundAmount()` and `getMaxRefundAmount()`), a refusal (`isEligible()` false with a reason code, which is a successful answer), and a failed check (`IntegrationException`, which is not a refusal and may be worth retrying). Rendering the last two the same way hides a transient failure from the merchant.

## 3.13.1
### Fixed
- **A project status the SDK does not know no longer reads as "we could not check".** `ProjectInfoValidator` rejected every status outside `ProjectStatus::STATUSES`, so a status the project API adds later turned the whole eligibility response into `failed_to_check` with no project status, the same way `frozen` once did — plugins showed a "try again" message that never resolved, even for a project that can accept payments. The validator now only requires a non-empty status. An unknown status takes the documented fallback: `ineligible` with `payment_collection_disabled` when payment collection is off, `eligible` when it is on and the store URL qualifies, and `getProjectStatus()` returns the raw value. An empty or missing status still yields `failed_to_check`: `ProjectInfoNormalizer` rejects it before the validator runs. The same validator guards `PaymentApiClient::getProjectInfo()`, which now returns a project with an unknown status instead of throwing. See [PROJECT_ELIGIBILITY.md](docs/PROJECT_ELIGIBILITY.md#state-map).

### Unchanged
- **The statuses `ProjectStatus::STATUSES` lists** (`draft`, `in_review`, `needs_correction`, `activated`, `frozen`, `blocked`, `suspended`, `deleted`) get the same verdict and reasons as before.

**What plugins should retest after upgrading:**
- **A project status outside that list** (replace the project response in a test): with payment collection off, `getStatus()` is `ineligible`, `getReasons()` holds `payment_collection_disabled` and `getProjectStatus()->getValue()` is the raw status, so the banner renders the generic row described in [Unknown project status](docs/PROJECT_ELIGIBILITY.md#state-map); with collection on and a qualifying store URL, `getStatus()` is `eligible` and there is no banner. Before, both returned `failed_to_check` and showed the plugin's "try again" state.

## 3.13.0
### Added
- **The reusable payment link on the amount-paid callback.** `OrderAmountPaidCallback\Order::getOrderTemplate(): ?OrderTemplate` tells whether the order was opened from a reusable payment link, read from the callback's `order.order_template` (its API name). The new `Paysera\CheckoutSdk\Entity\OrderTemplate` exposes `getId(): string`, stable, to group the orders a link produced, and `getName(): ?string`, for display only and `null` when Paysera could not resolve it. `getOrderTemplate()` is `null` for any other order. The field is optional and never rejected: a callback without it, or with an `order_template` that has no non-empty string `id`, reads as `null` and still validates. The constructor's new last argument is optional. See [PROCESS_PAYMENT_CALLBACK.md](docs/PROCESS_PAYMENT_CALLBACK.md#reusable-payment-links).
- **The reusable payment link on the order cancellation callback.** `OrderStatusUpdatedCallback::getOrderTemplate(): ?OrderTemplate` carries the same object, read the same way from `order.order_template`. The constructor's new last argument is optional.
- **An optional `OrderTemplateNormalizer` on the callback normalizers.** `OrderAmountPaidCallbackNormalizer` and `OrderStatusUpdatedCallbackNormalizer` take it as their new last constructor argument. It defaults to a new `OrderTemplateNormalizer`, so a normalizer built by hand with only a `TypeConverter` keeps working and still reads the order template.
- **Reusable payment link deactivated reason.** `OrderStatusUpdatedCallback::REASON_ORDER_TEMPLATE_DEACTIVATED` (`order_template_deactivated`) is the reason Paysera sends for an order it cancels because the merchant deactivated the reusable payment link the order was opened from, or switched the feature off. Only an unpaid order with no payment in progress is cancelled this way; an order whose payment is still in progress is left open and may still be paid or be cancelled later with its regular reason, such as `expired_ttl`. The reason was already delivered as a string before this release, since reasons are not checked against a list; the constant only names it. See [PROCESS_PAYMENT_CALLBACK.md](docs/PROCESS_PAYMENT_CALLBACK.md#order-cancellation).

### Unchanged
- `processCallback()`, the signature check, the supported events and the validation of both callbacks: no field became required and no value is rejected that was accepted before.
- Every other reason, status and getter of both callbacks.

**What plugins should retest after upgrading:**
- **Nothing changes for an integration that ignores the new field**; a paid and a cancelled order are processed as before.
- **A paid order opened from a reusable payment link**: `getOrder()->getOrderTemplate()` returns its id and name; an order created over the API returns `null`.
- **Deactivating a reusable payment link that has unpaid orders**: each unpaid order with no payment in progress arrives as an `OrderStatusUpdatedCallback` with `isCancelled()` and the reason `order_template_deactivated`, and is cancelled in the shop like any other cancellation. An order whose payment attempt is still in progress is left open: it may still be paid, or it expires as usual and is cancelled with its regular reason, such as `expired_ttl`.

## 3.12.1
### Changed
- **The README points external integrators to Test Mode instead of sandbox onboarding.** "Obtaining sandbox credentials" sent developers to self-service sandbox onboarding on developers.paysera.com, which the portal does not document: it describes only production plus a per-project Test Mode. The section is now "Testing your integration" and lists the actual route — a free Paysera account, a Checkout project, Test Mode on `https://api.paysera.com` and the store URL added to the project's websites (required in Test Mode since 3.12.0) — with links to the portal's credentials and Test Mode pages. The "Multiple Environments" feature line is removed for the same reason. No library code changed.

## 3.12.0
### Added
- **Store URL not added reason.** `ProjectEligibilityReason::STORE_URL_NOT_ADDED` (`store_url_not_added`) is reported when no project website matches the store URL's host and port, in test mode and live. It is the last element of `ProjectEligibilityReason::REASONS`, so the existing indexes do not move. The match is made by the API for the store URL passed in `ProjectEligibilityCheckRequest`, so a verified website on another domain never makes the store verified; the SDK does no URL matching of its own. A response still carries at most one URL reason: `store_url_not_added` or `store_url_not_confirmed`, never both. See [PROJECT_ELIGIBILITY.md](docs/PROJECT_ELIGIBILITY.md#blocker-reasons).
- **Banner copy for the store URL not added.** `translations/messages.en.json` gains `eligibility_banner_store_url_not_added_title`, `eligibility_banner_store_url_not_added_description` (with the `%store_url%` placeholder, which the plugin replaces with the checked store URL), the button label `eligibility_action_add_website_address` and the generic `eligibility_banner_reason_store_url_not_added`. The state map gives the row a button that opens `MerchantArea::getWebsitesValidationUrl()`, the page where the merchant adds and verifies the store URLs. See [PROJECT_ELIGIBILITY.md](docs/PROJECT_ELIGIBILITY.md#post-authorization-banner).

### Changed
- **Test mode needs the store URL added.** A test-mode project whose store URL is not on the project now returns `ineligible` with `urlVerified: false`, `paymentCollectionEnabled: true`, `testMode: true` and the single reason `store_url_not_added`. It used to return `eligible` while the API rejected every test order from that store. Collection reasons are still not reported in test mode, and website verification is still not required: a test-mode project with an added but unverified website stays `eligible`. See [PROJECT_ELIGIBILITY.md](docs/PROJECT_ELIGIBILITY.md#response-shapes).
- **Live, store URL not added, reports `store_url_not_added`** instead of `store_url_not_confirmed`. A website that is added but not verified still reports `store_url_not_confirmed`.

### Unchanged
- The signatures of `ProjectEligibilityEvaluator::evaluate()` and `ProjectEligibility::checkProjectEligibility()`, the eligibility statuses, the collection reasons, the response fields and the one automatic retry.
- Every existing translation key and its wording.

**What plugins should retest after upgrading:**
- **Test mode with the store URL not added**: the banner now shows the store URL not added row where it used to show nothing, and a plugin that hides the payment method on `ineligible` now hides it there.
- **Test mode with an added but unverified website**: still `eligible`, no banner.
- **Live with the store URL not added**: the new reason is handled as a known value, not an unknown one.
- **A plugin that maps reasons through a lookup table** must add `store_url_not_added`, or fall back to `eligibility_banner_reason_store_url_not_added`, so the row does not disappear.

## 3.11.0
### Added
- **Merchant Area project list link.** `MerchantArea::getProjectListUrl(): string` and `MerchantAreaUrlProvider::getProjectListUrl()` return the Merchant Area project list (`[base]/shell/checkout`, built from the new `MerchantAreaUrlProvider::PROJECT_LIST_PATH`). It needs no project id and reads no authorization token, so it never returns `null` and works before the merchant has authorized: a plugin can link it next to the credentials form, and the merchant opens their project and goes to Integrations > API credentials from there. It follows the sandbox and production base URL like the other deeplinks. See [MERCHANT_AREA.md](docs/MERCHANT_AREA.md#before-authorization).
- **Post-authorization banner copy.** `translations/messages.en.json` gains 25 English keys for the banner a plugin shows after the merchant has connected: a title and a description per project state (`eligibility_banner_{draft,needs_correction,in_review,collection_disabled,restricted,frozen,deleted,store_url_not_verified}_{title,description}`), the button labels `eligibility_action_submit_for_review`, `eligibility_action_view_corrections`, `eligibility_action_complete_verification`, `eligibility_action_verify_website_address` and `eligibility_action_contact_support`, the pre-authorization hint `credentials_location_merchant_area` with its button `credentials_location_action`, and `support_hours` / `support_hours_label` for the support block. `eligibility_banner_store_url_not_verified_description` carries a `%store_url%` placeholder that the plugin replaces with the store URL it checked; `Translator::translate()` does not substitute it.
- **Post-authorization banner state map.** The docs map each eligibility response to its banner row: which reason and `ProjectStatus` select the state, its title, description and button keys, and the deeplink the button opens (`getRootUrl()` for draft, corrections and identity verification or the service agreement, `getWebsitesValidationUrl()` for the store URL, the support block for restricted, frozen and deleted projects, no button for a project in review). `eligible` and test mode show no banner, and `failed_to_check` keeps the plugin's own Retry state. See [PROJECT_ELIGIBILITY.md](docs/PROJECT_ELIGIBILITY.md#post-authorization-banner).

### Unchanged
- The eligibility check: its statuses, blocker reasons, response fields, the one automatic retry and the test-mode bypass.
- `getRootUrl()`, `getCredentialsUrl()` and `getWebsitesValidationUrl()`, which still return `null` when the project id cannot be resolved.
- Every existing translation key and its wording. The generic per-reason keys (`eligibility_banner_reason_*`, `eligibility_action_fix_it`) and `credentials_location_text` stay available for plugins that have not adopted the state map.

**What plugins should retest after upgrading:**
- **Nothing changes until a plugin adopts the new keys**; the upgrade itself adds a method and translation keys only.
- **When adopting the state map**: each banner state's button target, including the states without a button and the button hidden when its deeplink is `null`.
- **The store URL row**: `%store_url%` is replaced with the checked store URL and never shown raw.
- **The credentials form before authorization**: the project list link opens the Merchant Area for the selected environment.

## 3.10.0
### Added
- **Order cancellation callback.** `processCallback()` returns an `OrderStatusUpdatedCallback` for the `order:status_updated` event, which Paysera sends when an order is cancelled. It exposes `getPayseraOrderId()`, `getMerchantOrderId()`, `getStatus()`, `isCancelled()`, `getReason()` (`null` when Paysera sent none), `isTest()` and `getTimestamp()`, with constants for the status `cancelled` and the reasons `expired_ttl`, `canceled_by_merchant`, `canceled_by_admin` and the reserved `project_deleted`. Only the two order ids and a non-empty status are required; the status and the reason are not checked against a list, so a value Paysera adds later is delivered instead of being answered with `400` and retried. See [PROCESS_PAYMENT_CALLBACK.md](docs/PROCESS_PAYMENT_CALLBACK.md#order-cancellation).
- **`OrderAmountPaidCallback::getTimestamp()`.** The amount-paid callback carries the top-level `timestamp` the other callbacks already had. It is `null` for a callback sent without it, and the callback still validates. The constructor's new third argument is optional.

### Unchanged
- The amount-paid handler, its validation and the signature check. Every other event, including `payment:status_updated` and `refund:status_updated`, still returns `UnsupportedCallback`.

**What plugins should retest after upgrading:**
- **An order cancelled in Paysera** (let it expire, or cancel it in the merchant portal): the callback used to arrive as `UnsupportedCallback` and now arrives as `OrderStatusUpdatedCallback`. An integration that only checks `instanceof OrderAmountPaidCallback` still acknowledges it with `200`; one that read this event through `UnsupportedCallback::getPayload()` must move to the new type.
- **A paid order**: the amount-paid callback is processed as before.
- **An `order:status_updated` delivery without the order ids** is now rejected as invalid instead of being acknowledged as unsupported.

## 3.9.0
### Added
- **Tips on order creation.** `PaymentOrderCreateRequest` takes an optional fifth constructor argument `tipsEnabled` (default `false`), read back through `isTipsEnabled()`, and `PaymentOrderCreateRequestBuilder::setTipsEnabled()` sets it. It is sent as the top-level `tips_enabled` only when `true`: a request without it serialises byte-for-byte as before. The raw-array path reads `tips_enabled` with `TypeConverter::BOOL`. The payer is then offered a tip on top of the fixed amount, outside Split Payments. See [INITIATE_PAYMENT.md](docs/INITIATE_PAYMENT.md#tips).
- **The tips conflict is checked before the call.** `PaymentOrderCreateRequestValidator` rejects `tipsEnabled` together with `payerSetsAmount` (`tips_and_payer_set_amount_conflict`). Whether the project has tips switched on (`tips_not_enabled`) depends on project state and stays server-side.
- **The order create response reads `tips_enabled` back** through `PaymentOrderCreateResponse::isTipsEnabled()`, `false` when absent, with the same string handling (`TypeConverter::BOOL`). The order request and response logger data carry `tips_enabled`.
- **A dropped tip is reported.** When the request has `tipsEnabled` but the response does not, `createPaymentOrder()` fails validation on `tips_enabled`: an API without tips support ignores the field and creates the order without a tip.
- **Tips in the amount-paid callback.** `OrderAmountPaidCallback\Order` exposes `isTipsEnabled()` and `getTipAmount()` (the tip total in minor units of the order currency, included in the amount paid, never in the amount), and `OrderAmountPaidCallback\Payment` exposes `getTipAmount()` (in the payment currency, included in the payment amount), read from the callback's `tips_enabled` and `tip_amount`. The fields are optional: a callback without them still validates and reads as `false` and `null`. The new constructor arguments of both entities are optional. See [PROCESS_PAYMENT_CALLBACK.md](docs/PROCESS_PAYMENT_CALLBACK.md#tipped-orders).
- **`OrderAmountPaidCallback\Order::getBasePaid()` and `isFullyPaid()`.** The amount paid includes the tip, so comparing it with the order amount can report a partly paid tipped order as paid. `getBasePaid()` is the amount paid without the order tip and `isFullyPaid()` compares it with the order amount, the same rule Paysera uses to mark the order paid.

### Changed
- **`is_test` on the order create response is read with `TypeConverter::BOOL`**, like `tips_enabled`, so a string `"false"` now reads as `false`.
- **`PaymentOrderCreateRequestNormalizer` and `PaymentOrderCreateResponseNormalizer` take a required `TypeConverter`**, injected by the SDK container like in the other normalizers.

## 3.8.0
### Added
- **Buyer language for payment-method names.** `Payments::getPaymentMethods()` takes an optional third argument `?PaymentMethodRequestOptions $requestOptions` (`getPaymentMethods($filter, $displayOptions, new PaymentMethodRequestOptions('lt_LT'))`), and `PaymentApiClient::getPaymentCollection()` the same as its optional second one. The options object carries the buyer locale, which is sent as `Accept-Language`, so the API returns method names, titles and descriptions in the buyer's language. `lt`, `LT`, `lt_LT` and `lt-LT` all send `lt`. A `null` or unusable locale (not two letters, or carrying anything beyond a region suffix) sends no header and does not throw; the API then falls back to the integration user's language. `ApiClient::sendGetRequest()` takes an optional third `?array $headers` argument. Callers that pass no locale behave as before. See [PAYMENT_METHOD_ICONS.md](docs/PAYMENT_METHOD_ICONS.md#buyer-language).

## 3.7.1
### Changed
- **`SECURITY.md` states the supported versions as rules, not version numbers.** The table listed only `1.x`, written for the first public release, so it contradicted the policy sentence above it and left 2.x and 3.x out. It now says the latest minor release is supported, the previous minor release for 90 days after the latest minor is published, and older releases are not. It names no version, so it stays correct after every minor release. No library code changed.

### Fixed
- **The GitHub issue chooser showed "Report a security vulnerability" twice.** GitHub adds its own entry because `SECURITY.md` exists and private vulnerability reporting is enabled, and `.github/ISSUE_TEMPLATE/config.yml` added a second one with the same name. The custom contact link is removed. The chooser now shows the bug report form, GitHub's built-in security entry and the developer documentation link; blank issues stay off.

## 3.7.0
### Added
- **Payer-set amount on order creation.** `PaymentOrder\Purchase` takes three optional constructor arguments after `currency`: `payerSetsAmount` (default `false`), `minimumAmount` and `maximumAmount` (minor units, default `null`), read back through `isPayerSetsAmount()`, `getMinimumAmount()` and `getMaximumAmount()`. They are sent as `purchase.payer_sets_amount`, `purchase.minimum_amount` and `purchase.maximum_amount`, and only when set: a request that leaves the flag out serialises byte-for-byte as in 3.5.0, which a test pins against the 3.5.0 output. The order create response reads the three fields back; a limit that was omitted reads as `null`, and the API then applies 1 and its platform maximum. `payer_sets_amount` is read with the same string handling as the rest of the SDK (`TypeConverter::BOOL`), so `"false"`, `"no"`, `"off"` and `"0"` from the raw-array path read as `false`. See [INITIATE_PAYMENT.md](docs/INITIATE_PAYMENT.md#payer-set-amount).
- **The payer-set rules are checked before the call.** `PaymentOrderCreateRequestValidator` mirrors the API. With the flag, `amount` must be `null` (`payer_set_amount_with_amount`). Without it, `amount` is required exactly as before and a limit is rejected (`payer_set_amount_limits_without_flag`). When both limits are sent, the minimum must be below the maximum (`minimum_amount_not_below_maximum`). Every message ends with the API's error code in parentheses, so a local failure and the server's can be matched on the same string. The floor (`minimum_amount_below_floor`) and the platform maximum (`maximum_amount_above_platform_maximum`) are platform policy that can change, so they stay server-side: a change of the maximum then needs no SDK release. Two rules depend on project state and stay server-side too: the feature gate (`payer_set_amount_not_enabled`) and the conflict with split payments (`payer_set_amount_with_split_payments`).
- **Suggested amount for payer-set orders.** `PaymentOrder\Purchase` takes an optional seventh constructor argument `suggestedAmount` (minor units, default `null`), read back through `getSuggestedAmount()` and sent as `purchase.suggested_amount` only when set. The payment page prefills it for the payer. The order create response reads `suggested_amount` back, `null` when the order has none. See [INITIATE_PAYMENT.md](docs/INITIATE_PAYMENT.md#suggested-amount).
- **Per-link suggested amount override.** `PaymentLink\Purchase` takes an optional second constructor argument `suggestedAmount`, with `getSuggestedAmount()` / `setSuggestedAmount()`, sent as `purchase.suggested_amount` only when set. A link without it serialises as before. `initiatePayment()` leaves it untouched.
- **The suggested-amount rules are checked before the call.** `PaymentOrderCreateRequestValidator` rejects a suggested amount without `payerSetsAmount` (`suggested_amount_without_payer_set`) and one outside the limits sent with it, both inclusive (`suggested_amount_out_of_limits`). A limit that was omitted is left to the API, like the floor and the platform maximum. It is compared only once the limits themselves are valid. `PaymentLinkCreateRequestValidator` rejects a suggested amount together with a link `amount` (`suggested_amount_without_payer_set`); the range is checked by the API only, since the link does not carry the order's limits.
- **The order request and response logger data, and the link request logger data, carry `suggested_amount`**, and so does the link response logger data.
- **Amount buttons for payer-set orders.** `PaymentOrder\Purchase` takes an optional eighth constructor argument `amountButtons` (a list of three or four ascending amounts in minor units, default `[]`), read back through `getAmountButtons()` and sent as `purchase.amount_buttons` only when not empty. The payment page shows them as preset amounts the payer can pick. The order create response reads `amount_buttons` back, `[]` when the order has none. See [INITIATE_PAYMENT.md](docs/INITIATE_PAYMENT.md#amount-buttons).
- **Per-link amount buttons override.** `PaymentLink\Purchase` takes an optional third constructor argument `amountButtons`, with `getAmountButtons()` / `setAmountButtons()`, sent as `purchase.amount_buttons` only when not empty; an empty list keeps the order's buttons. A link without it serialises as before. The link create response reads the link's buttons back.
- **The amount-button rules are checked before the call**, in the API's order, through the new `Common\AmountButtonsTrait` both validators share: buttons without `payerSetsAmount`, or on a link together with a link `amount` (`amount_buttons_without_payer_set`); not three or four (`amount_buttons_count`); not strictly ascending, which covers duplicates (`amount_buttons_not_ascending`); outside the limits sent with the order, the same ones the suggested amount is checked against (`amount_buttons_out_of_limits`); omitted limits, the floor and the platform maximum are left to the API. On an order they are compared with the limits only once the limits themselves are valid; on a link the range is left to the API. A value that is not an `int` (a float or a numeric string) is rejected locally instead of being rounded, and both entities store the buttons through `array_values()`, so a list with gaps in its keys, such as the result of `array_filter()`, serialises as a JSON array.
- **The order and link request and response logger data carry `amount_buttons`.**
- **Payer-set fields in the amount-paid callback.** `OrderAmountPaidCallback\Order` exposes `isPayerSetsAmount()`, `getMinimumAmount()` and `getMaximumAmount()`, and each `OrderAmountPaidCallback\PaymentLink` exposes `isPayerSetsAmount()`, read from the callback's `payer_sets_amount`, `minimum_amount` and `maximum_amount` (the link payload carries the flag only). For a payer-set order `OrderInfo::getAmount()` is the amount the payer entered. The fields are optional: a callback without them, as sent before the engine change, still validates and reads as a fixed-amount order. The new constructor arguments of both entities are optional. See [PROCESS_PAYMENT_CALLBACK.md](docs/PROCESS_PAYMENT_CALLBACK.md#payer-set-orders).

### Changed
- **`getAmount()` on `PaymentOrder\Purchase` and `PaymentLink\Purchase` returns `?int`.** It is `null` for a payer-set order and for a link to one. The `PaymentOrder\Purchase` constructor's `amount` is `?int`; `PaymentLink\Purchase` is now `__construct(?int $amount = null)` with `setAmount(?int)`. Fixed-amount orders still always carry an `int`.
- **The link create response reads the payer-set fields back.** `PaymentLink\Purchase` gains `isPayerSetsAmount()`, `getMinimumAmount()` and `getMaximumAmount()`, filled from the response's `purchase` (the link takes them from its order), so a `null` link amount comes with the reason for it. They are never sent on link creation; `setPayerSetAmount()` exists for the normaliser and for tests. The link response logger data carries `payer_sets_amount`.
- **A payment link's amount is optional.** The API takes a link's amount rules from its order and has no payer-set flag or limits on link creation, so the link request gets none either. `PaymentLinkCreateRequestValidator` rejects only an amount that is set and not positive, and a link without an amount is sent as `"purchase":{}`. `initiatePayment()` copies the order's amount as before, which leaves the link empty for a payer-set order.
- **A missing or `null` `amount` is read as `null` instead of `0`** by both `PurchaseNormalizer`s, in responses and in the array builders. For an order nothing changes in practice: `null` is rejected with the same `purchase.amount must be greater than 0` message `0` was. For a link built without an amount, the local rejection is gone: the request now reaches the API, which still rejects it for a fixed-amount order.
- **The order request and response logger data carry `payer_sets_amount`**, so a log line with a `null` amount shows why it has none.

**What plugins should retest after upgrading:**
- **A fixed-amount order through `initiatePayment()`**: the order and link request bodies are unchanged, and the link carries the order amount.
- **Code that reads `getPurchase()->getAmount()`** and passes it on as an `int`: under `strict_types` a payer-set order now yields `null`, which a typed `int` parameter rejects with a `TypeError`.

## 3.6.1
### Added
- **Issue and pull-request templates on the GitHub mirror.** Opening an issue shows a bug report form asking for the SDK version, PHP version, shop platform and plugin version, reproduction steps, expected and actual behaviour, and a log excerpt. Blank issues are turned off, and the issue chooser links to private vulnerability reporting and the developer documentation instead. A pull request is pre-filled with the contribution checklist from `CONTRIBUTING.md`, and it states that pull requests are for discussion only, because the mirror is overwritten on every release.

### Changed
- **`.github/` is no longer excluded from the package archive.** The GitHub mirror is built from the same `git archive` that Composer uses for the dist tarball, so with `.github/` excluded the templates above could not reach the mirror. As a side effect, the Composer dist now contains `.github/`. It holds only these three template files and no code. `.github/workflows/` is still excluded, so no GitHub Actions workflow can reach the mirror or the dist. No library code changed.
- **`CONTRIBUTING.md` states that pull requests are not merged on GitHub.** It used to say merged contributions were mirrored back to GitLab. Every release force-pushes a fresh history to the mirror, so a GitHub pull request cannot be merged there.

## 3.6.0
### Added
- **Payment method display mode.** `Payments::getPaymentMethods()` takes optional `PaymentMethodDisplayOptions` as a second argument, with a mode from `PaymentMethodDisplayMode`: `full_logo` (the rectangular logo, no title needed) or `logo_and_title` (the round logo shown with the title). When the options are passed, every returned method carries them, and `PaymentMethod::getDisplay(?string $countryCode)` returns a `PaymentMethodDisplay` with the logo URL, the title and `shouldShowTitle()`. A method with no rectangular logo falls back to the round logo with the title instead of failing. An unknown mode throws `ValidationException` when the options are created.
- **`logo_wide_url` is mapped.** `PaymentMethod::getLogoWideUrl()` returns the rectangular logo, validated like `logo_url`. Integrations no longer need to append `/wide` to `logo_url` by hand.
- **Per-country name and logo.** The API's `country_display` map is mapped to `PaymentMethodCountryDisplay` entries, read through `PaymentMethod::getCountryDisplays()` / `getCountryDisplay()`. `PaymentMethod::getTitleForCountry(?string $countryCode)` returns the country's own name when the entry exists and its title is not empty, otherwise the catalogue title; an unknown country, a missing entry and a `null` title all fall back, and the country code is case-insensitive. Per-country logos follow the same resolution but are off unless the second argument of `PaymentMethodDisplayOptions` switches them on — one switch for all methods and countries. `country_display` URLs pass the same safe-URL check as `logo_url`.

### Unchanged
- Without display options, `getPaymentMethods()` returns the API collection exactly as before; `getTitle()`, `getLogoUrl()` and the `PaymentMethod` constructor's existing arguments behave as in 3.5.0. The new constructor arguments are optional.

**What plugins should retest after upgrading:**
- **The payment method list with no display options passed**: titles and round logos are identical to 3.5.0.
- **A buyer country with a name override** (LT, LV, EE Inbank products) when the plugin starts using `getTitleForCountry()`: the local name is shown, and other countries keep the catalogue title.

## 3.5.0
### Changed
- **Length limits are counted in characters, not bytes.** `StringValidator::validateMaxLength()` used `strlen()`, while the API applies its limits to characters. A 200-character Cyrillic reference is 400 bytes, so the SDK rejected locally what the server would have accepted — a false positive that never reached the API. It now uses `mb_strlen($string, 'UTF-8')`, with the encoding passed explicitly so a host that changed `mb_internal_encoding()` cannot reintroduce the byte count. This affects all 17 length-limited fields across `PaymentOrderCreateRequestValidator` and `PaymentLinkCreateRequestValidator`; pure-ASCII input behaves exactly as before.
- **`symfony/polyfill-mbstring` is now a dependency.** The validators call `mb_strlen()` on the hot path of every order and link creation. The polyfill `provide`s `ext-mbstring`, so Composer's platform check passes on hosts without the extension and integrations keep working; `ext-mbstring` is listed under `suggest` because it is faster when present.
- **`purchase.reference` validation order.** The rules now run one at a time — required, then length, then character set — because the error bag holds a single message per field and running them all left the integrator with the last one only.

### Added
- **`StringValidator::validateReferenceCharset()`.** `purchase.reference` is validated locally against the SWIFT "X" character set plus underscore, mirroring `Reference.ALLOWED_CHARSET_REGEX` in `app-merchant-order`. Until now an unsupported character surfaced only as an HTTP 400 in production. The allowed set is exposed as `StringValidator::REFERENCE_ALLOWED_CHARACTERS` so the pattern and the error message cannot drift apart. Note this is stricter than the server's error message suggests: `Order #24` and `Max!` are plain Latin and still rejected.

### Fixed
- **A blank `purchase.reference` passed local validation.** The required check compared against `''`, so a whitespace-only value reached the API and failed there with `validation_field_not_blank`. It now goes through `validateEmpty()`, which trims.
- **Success-path validator tests asserted nothing.** `ValidatorErrorBagAppendHandler::__construct()` takes no arguments, so a bag passed to it was silently discarded and the assertions ran against a detached, permanently empty `ErrorBag`. Four inherited tests were affected; without this the new multibyte cases would have passed against the old `strlen()` code.

## 3.4.0
### Added
- **`BaseException::getContextData()` returns the diagnostic context as an array.** Every internal SDK exception carries context that is not in its message — the field-level error bag from a validator, the raw error body from the API — and until now it was reachable only as a JSON string through `getContext()`. A PSR-3 logger normalizer resolves the standard `Throwable` fields (class, message, code, file, line, trace, previous) and calls no other getters, so that context never reached a log at all; a caller that wanted it had to `json_decode()` the string back into the array the SDK had in the first place. `getContextData()` hands over the array directly. `getContext()` is untouched and returns the same string as before, so every existing reader keeps working.

  Two details worth knowing:
  - **Context composes across calls, by one rule.** `setContext()` appends to the string with `.=`, so two calls on the same exception glue two JSON documents together and `json_decode()` on the result returns `null`. `getContextData()` composes instead. An array keyed entirely by strings — the shape every validator in the SDK produces — is merged key by key, and a key set twice resolves to the last value, unlike the string form, which keeps both. Every other shape carries no key of its own and is appended as a list under the reserved key `_raw`: a list, an integer-keyed array, a scalar, a body that is not JSON. Keeping those out of the shared keyspace is what stops a later context from destroying an earlier one, since two list-shaped contexts would both occupy key `0`. A decoded API body carrying `_raw` itself has that value appended to the list rather than replacing it, so the key's documented type holds. An empty string adds nothing, matching the string accessor. The string behaviour is deliberately left as it is.
  - **A string context is decoded when it can be.** `ResponseValidator` is the only caller that passes a raw string — the API error body — and `getContextData()` returns it parsed, which is the array the validator already had next to it. A string that is not a JSON object or array is kept whole under `_raw` rather than dropped. The two accessors are therefore not character-for-character identical: `getContextData()` holds values as they were given, where `getContext()` flattened them to a string at write time — `json_encode()`, falling back to `print_r()` for what it cannot render. An object passed to `setContext()` now reaches a log formatter as an object; a formatter that recurses into it can write more than the string form did.

### Changed
- **The `exception_context` value in the SDK's own callback log is now an array rather than a JSON string.** `Callbacks` logs a failed verification or build with an `exception` key and an `exception_context` key; the second one carried `getContext()` as a workaround for exactly the gap above, and now carries `getContextData()`. The key name is unchanged.

  **What plugins should retest after upgrading:**
  - **A callback with a bad signature, or with a body that cannot be decoded**: the `exception_context` entry in the log line renders as an array. Any code that treats that value as a string — `substr()`, `strpos()`, string concatenation in a log processor — now receives an array and raises a `TypeError` on PHP 8. This is the error path, so it fails exactly when something has already gone wrong. Check log processors and alerting rules before upgrading.
  - **Any integration that reads `getContext()` directly**: unchanged — still the same string.

## 3.3.0
### Security
- **HTTP body logging now fails closed.** `SecureApiClientFormatter` redacted a request or response body only when one of its registered body formatters claimed the `Content-Type`, and returned the body **raw** when none did. Two content types reach that fall-through in normal operation: an RFC 7807 error body (`application/problem+json`, which does not contain the literal string `application/json`) and a response carrying no `Content-Type` header at all — and an error body is exactly what an integrator turns body logging on in order to read. A body no formatter claims is now replaced with the marker `[UNSUPPORTED_CONTENT_TYPE]`, which keeps the diagnostic signal that a body was present without writing its payload to the log.
- **The formatter redacts on its own, without external wiring.** `SecureApiClientFormatter` registered no body formatters of its own; the two that perform the redaction were attached by `SdkFacadeBuilder` after construction. A class named `SecureApiClientFormatter` constructed directly — by an integrator, or in a test — therefore redacted nothing in the body at all. `JsonApiClientBodyFormatter` and `FormUrlencodedApiClientBodyFormatter` are now built in. `addCustomBodyFormatter()` is unchanged and still the extension point; a custom formatter is consulted **before** the built-in ones, so an integrator can still override how a known content type is redacted. The `SdkFacadeBuilder` wiring is removed as redundant, not as a change of behaviour.
- **`client_id` is now redacted so that an exported log does not identify the project.** This is a privacy measure, not a credential one: RFC 6749 §2.2 is explicit that the client identifier is not a secret and cannot authenticate a client on its own. It was nonetheless written out in full on every token request, and a log excerpt pasted into a support ticket, a forum post or a contractor's inbox carried a direct pointer to the merchant's project with it. It is redacted in query strings and bodies alongside the credentials. **If any workflow identifies a project by reading `client_id` out of a log, it needs another source.**
- **Both built-in formatters now match on the parsed media type.** `canFormatBody()` is what decides whether a body can be redacted at all, so a substring test on the raw header is the wrong gate in both directions. `JsonApiClientBodyFormatter` and `FormUrlencodedApiClientBodyFormatter` share `MediaTypeParserTrait`, which takes the first value of a repeated header, drops any `;` parameters and lowercases the result (media types are case-insensitive per RFC 2045). JSON additionally accepts any subtype ending in `+json`.

  This closes a false positive with real consequences: `text/html; profile=application/x-www-form-urlencoded` was claimed by the form formatter, which pushed the body through `parse_str()` and `http_build_query()` — so a JSON payload reached the log URL-encoded rather than redacted, credentials included. No Paysera endpoint is known to send such a header, so this was a latent weakness in the gate rather than an observed leak, but the gate is now the thing the whole redaction path depends on. It also fixes three false negatives that withheld a body the SDK could have redacted: an uppercase media type, surrounding whitespace, and a `Content-Type` header sent twice and joined by PSR-7 into `application/json, application/json`.

  One narrowing to be aware of: `application/jsonp` and `text/html; profile=application/json`, which the old substring test accepted as JSON, no longer match.

  **What plugins should retest after upgrading:**
  - **A 4xx error response with `Content-Type: application/problem+json`**, with body logging enabled: the body is logged with sensitive fields redacted, not withheld and not raw.
  - **A response with no `Content-Type` header**: the log line reads `Body: [UNSUPPORTED_CONTENT_TYPE]` and carries none of the payload.
  - **Log parsers or alerting rules that read bodies out of the SDK's log lines**: a body of an unrecognized content type is no longer present to parse.
  - **A token request**: `client_id` is redacted in both the query string and the body. Any support workflow that identified a project by reading `client_id` out of a log needs another source.

## 3.2.1
### Fixed
- **A paused project no longer reads as "we could not check".** The project API reports a paused project as `frozen`, a status `ProjectStatus` did not list, so `ProjectInfoValidator` rejected the whole response and the eligibility call returned `failed_to_check` — the merchant got a "try again in a few minutes" message that never resolved, instead of being told what blocks payments. `frozen` now takes the same path as the other statuses past submission: `ineligible` with `payment_collection_disabled`, plus `store_url_not_confirmed` when it applies. `ProjectStatus::FROZEN` is a new public constant and `ProjectStatus::STATUSES` grew by one value; nothing else about the response shape changed.

  **What plugins should retest after upgrading:**
  - **A paused project** shows the payments-disabled banner with the reason named, and resuming the project clears it on the next check.

## 3.2.0
### Added
- **`PaymentOrderCreateResponse::isTest()`.** The order-create response now carries the `is_test` flag the payment API already sends, so an integration can tell whether Paysera created the order as a test payment. The flag is decided by the engine when the order is created and describes that order, which makes it the authoritative source for labelling an order in the store; it also appears in `getLoggerData()` under `is_test`. Until now the normalizer dropped the field, leaving plugins to infer the answer from the project's current test-mode setting — a different question, and one that can contradict the payment when the project is switched between the two calls. An engine that does not send the field yields `false`. The constructor argument is optional and last, so existing `new PaymentOrderCreateResponse(...)` calls keep working. See [docs/INITIATE_PAYMENT.md](docs/INITIATE_PAYMENT.md).

  **What plugins should retest after upgrading:**
  - **An order created while the project is in test mode** returns `isTest() === true`, and one created outside test mode returns `false`.
  - **Any store-side "test payment" labelling** (order meta, order notes, admin badges) is driven by that flag rather than by a stored eligibility snapshot.

### Changed
- **A test-mode project now reports `urlVerified: true`.** `ProjectEligibilityEvaluator` returned the real website-verification state on the test-mode path while forcing `status` to `eligible` and `paymentCollectionEnabled` to `true`. The mixed answer said "eligible, but your URL is not verified" — and plugins that render a hint from the flags showed a "verify your store URL" prompt to a merchant for whom nothing was blocked. Eligibility answers what the project can take right now, and in test mode neither payment collection nor URL verification limits it, so all three flags report that. The project's real verification state is unchanged and is reported again as soon as test mode is switched off. The evaluator also no longer inspects the website collection on this path.

  **What plugins should retest after upgrading:**
  - **A test-mode project with no verified website** comes back `eligible` with `paymentCollectionEnabled`, `urlVerified` and `testMode` all `true`, and the plugin shows no URL-verification or payments-disabled prompt.
  - **The same project after test mode is switched off** reports its real `paymentCollectionEnabled` / `urlVerified` values, and any prompt driven by them comes back.

## 3.1.0
### Added
- **Typed eligibility blocker reasons.** `ProjectEligibilityResponse` now reports *why* a project is ineligible, not just that it is. `getReasons(): ProjectEligibilityReasonCollection` returns the blocker categories behind the verdict, and `getProjectStatus(): ?ProjectStatus` exposes the project status the verdict was derived from. Until now plugins received only `getPaymentCollectionEnabled()` and `getUrlVerified()`, which cannot distinguish a project still waiting to be submitted for review from one whose payment collection was switched off after review — so every ineligible state rendered the same generic "go to Merchant Area" link and left the merchant without a next step. The categories are the `ProjectEligibilityReason` constants:
  - `store_url_not_confirmed` — the current store URL is not verified against the project.
  - `project_not_submitted_for_review` — payment collection is off and the project is `draft` or `needs_correction`.
  - `payment_collection_disabled` — payment collection is off for a project that is past submission (`in_review`, `activated`, `blocked`, `suspended`, `deleted`).

  A project can report both a URL reason and one collection reason at the same time; the two collection reasons are mutually exclusive, because "not submitted" is the cause of "collection disabled" rather than a second, separate blocker. `getLoggerData()` gained `reasons` and `project_status` keys. Fully backward compatible: both accessors are new, the existing flags and constructor signature are unchanged, and callers that never pass the new constructor arguments get an empty reason collection and a `null` status. See [docs/PROJECT_ELIGIBILITY.md](docs/PROJECT_ELIGIBILITY.md).

  **What plugins should retest after upgrading:**
  - **Existing eligibility handling** is unchanged — `eligible` / `ineligible` / `failed_to_check` and the two boolean flags resolve exactly as before.
  - **Reason mapping**: a `draft` project with an unverified URL reports both `store_url_not_confirmed` and `project_not_submitted_for_review`; an `activated` project with collection off reports `payment_collection_disabled`.
  - **Eligible and `failed_to_check` responses** carry an empty reason collection, so a banner driven by `getReasons()` renders nothing for them.
  - **Test-mode projects** stay `eligible` with no reasons.

## 3.0.0
### Breaking Changes
- **An unsupported callback event is no longer an exception.** `getCallbacksFacade()->processCallback()` now returns the new `UnsupportedCallback` object for a verified, well-formed callback whose event has no registered handler, and logs it at `info` instead of `warning`. It previously threw `UnsupportedCallbackIntegrationException`. Paysera adds event types independently of SDK releases, so receiving one this SDK version does not handle is a normal, expected outcome — not a failure. Modelling it as an exception forced every integration into a catch block whose only job was to answer `200`, made an ignored event indistinguishable from a real integration error in the logs, and turned a forgotten catch into an HTTP 500 that the sender then retried for hours. Integrations that already guard with `if (!$callback instanceof OrderAmountPaidCallback)` need no change; integrations that relied on the catch must move that branch to an `instanceof` check, because the catch block is now dead code. One break can fail hard: **code that passes the `processCallback()` result into anything typed `OrderAmountPaidCallback`** — a typed parameter, property, or framework argument resolver — now receives an `UnsupportedCallback` and raises a `TypeError` where it previously caught an exception; those call sites must guard with `instanceof` before handing the value on. See [docs/PROCESS_PAYMENT_CALLBACK.md](docs/PROCESS_PAYMENT_CALLBACK.md).

  **What plugins should retest after upgrading:**
  - **A supported `order:amount_paid_updated` callback** still returns `OrderAmountPaidCallback` and updates the order exactly as before.
  - **A callback carrying an event the SDK does not handle** now returns `UnsupportedCallback`, the endpoint answers `200`, no order is touched, and the log line is `info` rather than `warning`.
  - **Every path that types the result as `OrderAmountPaidCallback`** is guarded by `instanceof` before the value is passed on.
  - **Log and alerting rules keyed on `warning` plus "Unsupported callback received"** are re-pointed at `info`, or removed.

- **A malformed callback payload is rejected instead of degrading to "unsupported".** `CallbackEventBuilder::build()` now throws when the payload carries no `event` object, when `event` is not an object, or when `event.name` / `event.type` is missing, is not a string or number, or is empty once trimmed; `processCallback()` surfaces it as `CallbackBuildIntegrationException` (suggested `400`). Previously the builder coerced any of those to an empty event, which matched no handler and was reported back to Paysera as an accepted-and-ignored `200` — a broken or truncated delivery looked exactly like a future event type and was silently dropped. Note the operational consequence: a persistently malformed payload will now be retried by the sender until it gives up, which is the signal that something is actually wrong. The event-build step also moved inside the facade's error handling; it previously sat outside any try/catch, so a builder failure would have escaped as a raw internal exception rather than the documented `CallbackBuildIntegrationException`.

  **What plugins should retest after upgrading:**
  - **A payload with no `event` key, with `event` as a string, or with an empty or whitespace-only `event.type`** returns `400`, and the log carries the per-field validation context under an `exception_context` key alongside the exception.
  - **A well-formed but unknown event** still returns `200` with `UnsupportedCallback` — this is the case that must not become `400`.

### Added
- **`Paysera\CheckoutSdk\Entity\UnsupportedCallback`.** Implements `CallbackInterface`; `getEvent()` returns the parsed event as a `CallbackEventInterface`, so an integration can log or route on `getType()` / `getName()` without the SDK supporting that event. `getPayload(): array` hands back the decoded body, so an integration that already knows what to do with an event can act on it or store it instead of discarding it — the handler list is fixed inside the SDK and support for a new event type ships in a future release. That payload has passed signature verification but has not been normalized or validated by the SDK.
- **`CallbackEventValidator`.** Field validation for the callback event moved out of `CallbackEventBuilder` onto a validator built from the existing `StringValidator` / `ErrorBag` infrastructure, so the callback pipeline follows the same build-then-validate shape as the rest of the SDK. A class of the same name was removed in 1.1.0; that one checked events against an allow-list of supported types, a role the callback handler registry has held since. This one only checks that `event.type` and `event.name` are present.

### Deprecated
- **`UnsupportedCallbackIntegrationException`** — never thrown by the SDK anymore. The class is kept so existing `use` and `catch` statements keep resolving, and will be removed in a future major version. Replace `catch (UnsupportedCallbackIntegrationException $exception)` with an `instanceof` check on the `processCallback()` result.

### Documentation
- **`docs/PROCESS_PAYMENT_CALLBACK.md` rewritten for the new contract.** The supported-events table now lists `UnsupportedCallback` as the fallback return type, the usage snippet branches on `instanceof` instead of catching, the exception table is down to the two exceptions that remain, and a "Migrating from 2.x" section shows the before/after.

## 2.4.0
### Added
- **Typed buyer consent accessor.** `getTranslationsFacade()->getCustomerConsent(?string $locale, ?string $pluginNamespace): CustomerConsent` returns the three strings of the pre-payment consent notice together — the sentence (`getText()`, carrying the single `%s` placeholder where the link belongs), the rules URL (`getLinkUrl()`) and the anchor text (`getLinkText()`) — already localized. Until now every plugin had to know the raw keys `payment_methods_customer_consent`, `payment_methods_customer_consent_link` and `payment_methods_customer_consent_link_content`, call `getTranslator()` itself, and invent its own fallback for each; several instead hardcoded a per-language map of rules URLs that then went stale. Each field falls back to its English source value when the translations carry no value for it, and the whole notice falls back when the translations request fails — on the same terms as `getTranslator()`, which it delegates to. The defaults and keys are public constants on `CustomerConsentProvider` (`DEFAULT_TEXT`, `DEFAULT_LINK_URL`, `DEFAULT_LINK_TEXT`, `TEXT_KEY`, `LINK_URL_KEY`, `LINK_TEXT_KEY`) so a plugin can seed an offline translation bundle without copying the strings. See [docs/TRANSLATIONS.md](docs/TRANSLATIONS.md).

  **What plugins should retest after upgrading:**
  - **Consent notice renders** with the localized rules URL for a store locale that has a localized rules page (`lt`, `lv`, `et`, `pl`, `ru`, `bg`, `ro`, `de`), and with the English page for one that does not (`fr`, `es`, `uk`, `ka`, `sq`).
  - **Translations proxy unreachable with a cold cache** still renders a complete notice pointing at the English rules page, instead of an empty `href`.
  - **Existing `getTranslator()` callers** are unaffected — the facade gained a constructor argument, but it is resolved by the SDK container, so only code that constructs `Translations` by hand needs updating.

### Fixed
- **Stale rules link in the bundled English translations.** `translations/messages.en.json` still carried `payment_methods_customer_consent_link` pointing at the superseded `https://www.paysera.com/v2/en-GB/legal/pis-rules-2020`. It now matches what the translation proxy already serves, `https://www.paysera.com/v2/en/legal/rules-for-the-provision-of-the-payment-initiation-service`. This file is `export-ignore`d and never reaches a Composer install, so this has no runtime effect — it is the seed the translation namespace is populated from.

### Documentation
- **`docs/TRANSLATIONS.md` error handling corrected.** It claimed `getTranslator()` throws `IntegrationException` when the proxy request fails. It does not, and never has on this code path: the facade catches `BaseException`, logs it, and returns an empty `Translator` whose `translate()` yields `null` for every key. The section now describes the actual contract and shows the caller-side default that it implies.

## 2.3.0
### Added
- **Test-mode projects are eligible.** Project eligibility now recognizes the `payment_collection_status = test_mode` state: a test-mode project is reported `eligible` unconditionally — neither payment collection nor URL verification is required — so a merchant can connect and create test payments before URL verification, review and activation are complete. The `ProjectEligibilityResponse` gains a fourth flag exposed via `isTestMode(): ?bool` (`true` on the test-mode path, `false` when observed and not in test mode, `null` on `failed_to_check`, mirroring the existing flags), and `getLoggerData()` now emits a `test_mode` key. `ProjectInfo::isTestMode(): bool` exposes the same state at the project level. Live payment collection remains impossible server-side regardless. Fully backward compatible: non-test-mode eligibility is unchanged. See [docs/PROJECT_ELIGIBILITY.md](docs/PROJECT_ELIGIBILITY.md).

  **What plugins should retest after upgrading:**
  - **Non-test-mode eligibility** still resolves identically (`enabled` + verified URL → eligible; every other combination → ineligible).
  - **Test-mode project** (`payment_collection_status = test_mode`) now resolves to `eligible` with `isTestMode() === true`, even for a draft, unverified, unreviewed project.
  - **`failed_to_check`** still returns all flags as `null`, now including `test_mode`.

## 2.2.0
### Added
- **Merchant Area website-verification deeplink.** `getMerchantAreaFacade()->getWebsitesValidationUrl(): ?string` returns the project-specific Merchant Area page where the merchant adds and verifies the project's store URLs (`[base]/shell/checkout/{project_id}/settings/websites`). It follows the same contract as the existing Merchant Area deeplinks: the project id is read from the stored authorization token, the base host is selected from the configured environment (overridable via `PAYSERA_CHECKOUT_SDK_MERCHANT_AREA_*_BASE_URL`), and it returns `null` when no token is stored, it cannot be decoded, or the decoded project id is empty. See [docs/MERCHANT_AREA.md](docs/MERCHANT_AREA.md).
- **Typed order-request construction with a fixed `source` allow-list.** New `getPaymentsFacade()->buildPaymentOrderCreateRequestFromValues(Purchase, Metadata, ?RedirectUrls, ?string $source)` builds a `PaymentOrderCreateRequest` from typed value objects instead of a raw array. `source` is now a fixed set defined by the new `PaymentOrderSource` constants holder (`PaymentOrderSource::SOURCES` — `checkout_page`, `product_page_express_checkout`); the typed path rejects any value outside it with a `ValidationException`, and its typed `Metadata` argument prevents misspelled metadata keys from silently leaking to the wire. This stays fully backward compatible: the raw-array `buildPaymentOrderCreateRequest(array)` path is unchanged — callers passing no source, or a free-form source string, are unaffected, and unrecognized `metadata.*` keys are still forwarded as custom metadata exactly as before. See [docs/INITIATE_PAYMENT.md](docs/INITIATE_PAYMENT.md).

  **What plugins should retest after upgrading:**
  - **Existing raw-array order creation** still builds and sends identically, with and without `source`.
  - **New typed path**: a valid `PaymentOrderSource` value is accepted end-to-end; an invalid string throws a `ValidationException` before send.
  - **Metadata correctness**: on the raw-array path, confirm `referer` is spelled correctly — unknown keys (e.g. `referrer`) are forwarded as custom metadata by design.

### Deprecated
- **`Payments::buildPaymentOrderCreateRequest(array $orderData)`** — kept for backward compatibility and delegating unchanged, but deprecated in favour of the typed `buildPaymentOrderCreateRequestFromValues()`; it will be removed in a future major version. The raw-array path does not validate the `source` allow-list and silently forwards misspelled `metadata.*` keys as custom metadata.

## 2.1.0
### Added
- **Optional `cancel_url` on order creation.** The payment-order create request now accepts an optional `redirect_urls.cancel_url` — the buyer's "back to shop" return URL — exposed via `RedirectUrls::getCancelUrl(): ?string` and the fourth constructor argument of `RedirectUrls`. It is validated as an HTTPS URL (max 2048 characters) only when provided, and stays fully backward compatible: existing integrations that omit it are unaffected. See [docs/INITIATE_PAYMENT.md](docs/INITIATE_PAYMENT.md).

## 2.0.0
### Breaking Changes
- **Payment-method logos now come exclusively from the API.** The SDK no longer ships bundled SVG icons or resolves them locally. Removed `PaymentMethodIconResolver`, the entire `assets/payment-methods/` icon set, and `SdkFacadeBuilder::setPaymentMethodIconBaseUrl()`.
- **`PaymentMethod` now reads the `logo_url` field** from the API response (previously `icon_url`). When the API does not provide a logo URL, `getLogoUrl()` (and the deprecated `getIconUrl()`) return an empty string — integrations must handle the empty case (e.g. render their own placeholder) instead of relying on a bundled fallback.

### Added
- **`PaymentMethod::getLogoUrl(): string`** — the payment-method logo URL provided by the API.

### Deprecated
- **`PaymentMethod::getIconUrl(): string`** — delegates to `getLogoUrl()`; kept for backward compatibility and will be removed in a future major version.

## 1.4.0
### Added
- **Merchant Area deeplinks.** New `$sdkFacade->getMerchantAreaFacade()` exposes `getRootUrl(): ?string` (`[base]/shell/checkout/{project_id}/overview`) and `getCredentialsUrl(): ?string` (`[base]/shell/checkout/{project_id}/integrations`). The project id is read from the stored authorization token and the base host is selected from the configured environment, so integrations consume a ready URL instead of building it themselves. Both methods return `null` when no token is stored, it cannot be decoded, or the decoded project id is empty. Base hosts are overridable via `PAYSERA_CHECKOUT_SDK_MERCHANT_AREA_PRODUCTION_BASE_URL` / `PAYSERA_CHECKOUT_SDK_MERCHANT_AREA_SANDBOX_BASE_URL`. See [docs/MERCHANT_AREA.md](docs/MERCHANT_AREA.md).

  **What plugins should retest after upgrading:**
  - **"Go to Merchant Area" / settings deeplinks.** If the plugin previously built the Merchant Area URL itself (e.g. with a regex over `client_id` and a hard-coded host), switch it to `getMerchantAreaFacade()->getRootUrl()` / `getCredentialsUrl()` and verify the merchant lands on the correct project — both in **production** and **sandbox** mode.
  - **Logged-out / not-yet-connected state.** Open the plugin's settings page when no authorization token is stored, the token is invalid, or the project id is empty: both methods must return `null` and the page must render without errors (no broken link, no exception). The deeplink must never break the host page.
  - **Sandbox base host.** The sandbox host (`https://sandbox.bank.paysera.com`) is currently an **assumption** — confirm the merchant actually reaches the sandbox Merchant Area, or override it via `PAYSERA_CHECKOUT_SDK_MERCHANT_AREA_SANDBOX_BASE_URL` until the real host is confirmed.
  - **Special characters in the project id.** The `project_id` is `rawurlencode`d into the path, so retest with a project whose id is a non-ASCII / non-UUID value if applicable.

### Changed
- **Internal: shared URL-building base class.** `PaymentApiUrlProvider` was refactored to extend the new `AbstractApiUrlProvider` (the constructor, `buildUrl()`, and `getBaseUrl()` moved into the base class) so it can be shared with `MerchantAreaUrlProvider`. **No behaviour change is expected** for existing Payment API URLs — placeholders are still substituted without URL-encoding and the `PAYSERA_*_BASE_URL` env-override warnings are unchanged. **Retest the existing payment/refund/eligibility flows that build API URLs (payment order & link creation, callbacks, project info/eligibility) in both production and sandbox** to confirm the refactor is transparent.

## 1.3.0
### Added
- **LKU Credit Union and UBB payment method icons.** The SDK now ships `lku.svg` and `ubb.svg` under `assets/payment-methods/`, and `PaymentMethodIconResolver` resolves icon URLs for the `lku` and `ubb` payment method keys. See [docs/PAYMENT_METHOD_ICONS.md](docs/PAYMENT_METHOD_ICONS.md).

### Changed
- **Refreshed Swedbank and card-payment icons.** Both SVGs are replaced with the current design assets; `swedbank.svg` is additionally minified (158 KiB → 86 KiB) with no visual change. `card-payment.svg` intrinsic dimensions changed from 83×18 to 48×48 to match the rest of the icon set — integrations relying on the SVG's natural size may need a layout check.
- **Documented the `wise` icon key.** `docs/PAYMENT_METHOD_ICONS.md` now lists `wise` among the supported payment method keys (the icon itself shipped in an earlier release).

## 1.2.0
### Added
- **Configurable JWT clock-skew leeway.** `SdkFacadeBuilder::setJwtLeeway(int $seconds)` sets the allowance applied when validating JWT time claims (`iat`, `nbf`, `exp`). The SDK default stays `0` (strict — the SDK does not relax validation on its own); the consuming integration opts into a tolerance. A non-zero leeway absorbs clock drift between the integrating server and Paysera, which otherwise fails authorization with `BeforeValidException` ("Cannot handle token with iat prior to ..."). RFC 7519 allows a small leeway for clock skew.
- **Structured diagnostics on JWT validation failures.** `JwtDecoder` now logs a non-sensitive structured context for each failure class (`reason`, `exception_class`, `local_time`, `configured_leeway_seconds`, and the token's `iat`/`exp`/`nbf` with their exact offset from local time, e.g. `iat_minus_local_seconds`). Clock-skew (`BeforeValidException`), expiry, invalid-signature, and invalid-claim failures are distinguished, so the root cause is identifiable from a single log line. The raw token and signature are never logged.

## 1.1.0
### Breaking Changes
- **The Callbacks facade now exposes a single entry point.** Removed `processPaymentCallback()` and `processRefundCallback()`; use `processCallback(RequestInterface $request): CallbackInterface` instead. The SDK resolves the event from the payload and returns the matching typed callback object. Events the SDK does not support raise `UnsupportedCallbackIntegrationException`, which consumers should acknowledge with HTTP 200 so the callback is not retried.
- **Renamed callback entities.** `PaymentCallback` is now `OrderAmountPaidCallback`. The event class `Entity\PaymentCallback\Event` moved up one namespace level and is now `Entity\CallbackEvent`. The `Entity\PaymentCallback\` namespace (`Order`, `Payment`, `PaymentLink`, …) is now `Entity\OrderAmountPaidCallback\`.
- **Renamed callback services.** `PaymentCallbackNormalizer` is now `OrderAmountPaidCallbackNormalizer`; `PaymentCallbackValidator` is now `OrderAmountPaidCallbackValidator`.
- **Removed unused callback APIs.** Deleted `RefundCallback`, `RefundCallbackNormalizer`, `RefundCallbackValidator`, `PaymentApiCallbackBuilder`, and `CallbackEventValidator`.

### Added
- **`CallbackInterface`** — a common return type for callback objects exposing `getEvent(): CallbackEventInterface`, implemented by `OrderAmountPaidCallback`. Consumers distinguish callbacks with `instanceof` (for example `$callback instanceof OrderAmountPaidCallback`).
- **Registry-based callback dispatch** — `CallbackEventBuilder`, `CallbackHandlerRegistry`, `CallbackHandlerInterface`, and `OrderAmountPaidCallbackHandler`. Support for a new callback type is added by registering a handler, without changing the facade.

### Changed
- **Callback support is now checked before denormalization.** The pipeline is verify → decode → build event → resolve handler → handle, so a payload of an unknown or differently-shaped event is rejected by its event type instead of failing deep inside order-structure validation. Verification, build, and unsupported failures now map to distinct exceptions: `CallbackVerificationIntegrationException`, `CallbackBuildIntegrationException`, and `UnsupportedCallbackIntegrationException`.
- Rewrote [docs/PROCESS_PAYMENT_CALLBACK.md](docs/PROCESS_PAYMENT_CALLBACK.md) for the new callback API.

## 1.0.2
### Dependencies
- **`psr/container` constraint widened from `^2.0` to `^1.1 || ^2.0`.** The SDK only consumes `Psr\Container\ContainerInterface`, whose signatures (`get(string $id)`, `has(string $id): bool`) are identical across the 1.1 and 2.0 lines, so the SDK's `Container::get(string $id): object` implementation is a valid covariant fit for both. The previous `^2.0` floor was unnecessarily strict and made the SDK uninstallable alongside frameworks that pin `psr/container ^1` through their service-container stack (for example, applications built on the laminas component suite), since a single PHP process can only load one `ContainerInterface`. Widening the range resolves that conflict with no code or behavioral change; the package still resolves to `psr/container` 2.0.x on PHP 7.4+ in its own environment.

## 1.0.1
### Changed
- **`.gitattributes` tightened so the Composer dist tarball only contains what consumers actually need.** Added `.gitlab-ci.yml`, `CLAUDE.md`, `CODEOWNERS`, `Dockerfile`, `Makefile`, and `translations/` to `export-ignore` — these are either internal repository tooling or unused data files that previously shipped to `vendor/` for no benefit. `CHANGELOG.md` and `docs/` are now included in the dist so installed-package users can read release notes and usage guides without leaving their project tree.

## 1.0.0
### Added
- First public release on [github.com/paysera/lib-checkout-integration-sdk](https://github.com/paysera/lib-checkout-integration-sdk) and Packagist.
- `LICENSE` file with the full LGPL-3.0-or-later text.
- `CONTRIBUTING.md` describing the GitLab-as-source-of-truth workflow, contribution path, and local quality-gate commands.
- `SECURITY.md` with the vulnerability-disclosure policy, supported-versions table, and reporter SLA.
- `composer.json` now exposes a `keywords` array and a `support` block (issues / source / docs URLs) so the package surfaces correctly on Packagist.
- README: Packagist version and downloads badges, a license badge, an explicit Supported PHP versions section, and a pointer to sandbox-credential onboarding on `developers.paysera.com`. Footer links to Contributing, Security, and License files.

### Changed
- **`firebase/php-jwt` constraint extended from `^6.10` to `^6.10 || ^7.0`**. The 6.x range is flagged by a security advisory (CVE-2025-45769) that surfaces on `composer audit` and blocks installation on PHP 8.4 with the default audit policy. The fix is non-exploitable in this SDK (JWT verification uses asymmetric RSA/EC keys from Paysera Keycloak JWKS, never the symmetric path covered by the CVE), but the advisory blocked external consumers from installing on modern PHP without `--no-audit`. Composer resolves to `firebase/php-jwt` v7.x on PHP 8.0+ — which clears the audit warning — and falls back to the 6.x line on PHP 7.4, where v7 is not installable (v7 requires PHP 8.0+). The `^6.10` floor is preserved so that `--prefer-lowest` builds keep `Firebase\JWT\CachedKeySet`, which `JwtDecoder` depends on. The 7.x line preserves the public API used by `JwtBridge::decode()` and the full test suite passes on both v6.10 and v7.0.5. Note: 7.x enforces a stricter minimum key-size check — keys smaller than 2048 bits are rejected; this does not affect Paysera Keycloak which signs with RSA-2048 or larger.

### Removed
- `.github/` workflows (PHPUnit, PHPStan, PHP-CS-Fixer). Continuous integration runs on the internal GitLab pipeline; the public GitHub repository is a read-only mirror updated on each release tag, so a parallel GitHub Actions pipeline added no value.

## 0.9.1
### Fixed
- **Missing Wise payment-method icon**: bundles `assets/payment-methods/wise.svg` and adds `wise` to `PaymentMethodIconResolver::getSupportedKeys()`, so plugins resolve a `wise` icon URL through the same static mapping as every other supported method. Previously `wise` fell through to an empty URL, leaving the Wise row on the checkout page without a logo.

## 0.9.0
### Added
- **Centralized payment-method icons**: the SDK now ships SVG icons for every supported payment method under `assets/payment-methods/`. `PaymentMethod` exposes the icon URL through the new `getIconUrl(): string` getter. `PaymentMethodNormalizer` prefers an `icon_url` value from the API response and falls back to a static `key → URL` mapping built from a configurable base URL. The API value is validated (`http`/`https` schemes only, control characters and CRLF rejected, malformed URLs fall through to the resolver) so downstream `<img src>` rendering is safe even when upstream values are untrusted. See [docs/PAYMENT_METHOD_ICONS.md](docs/PAYMENT_METHOD_ICONS.md).
- **`SdkFacadeBuilder::setPaymentMethodIconBaseUrl(string $baseUrl)`**: configures the public base URL used by `PaymentMethodIconResolver`. Defaults to `''`, in which case `getIconUrl()` returns `''` and plugins keep full control of icon presentation. Base URLs containing control characters are rejected defensively.
- **`PaymentMethodIconResolver::getSupportedKeys(): string[]`**: exposes the whitelist of payment-method keys that ship with a bundled icon. Single source of truth for plugins and tests; iterating the list is the recommended way to discover available icons.
- **`PaymentMethodIconResolver::getSourceDirectory()`**: static helper returning the absolute path to the SDK's icon directory. Plugins use it to publish icons into their web-accessible asset folder without hardcoding the vendor path.

### Changed
- **`PaymentMethod::__construct`**: extended additively with `string $iconUrl = ''` as the seventh argument. Existing instantiations remain valid; tests and fixtures that build `PaymentMethod` directly do not need updating.
- **`PaymentMethodNormalizer::__construct`**: now requires a `PaymentMethodIconResolver` dependency. Resolves transparently via the DI container for consumers building the SDK through `SdkFacadeBuilder`.

## 0.8.0
### Added
- **Project eligibility flow**: new `$sdkFacade->getProjectEligibilityFacade()->checkProjectEligibility(ProjectEligibilityCheckRequest $request)` returns a unified `ProjectEligibilityResponse` with `status`, `paymentCollectionEnabled`, and `urlVerified`. Status is one of `eligible`, `ineligible`, or `failed_to_check`. The facade itself never throws; transport, normalization, and validation failures are surfaced as `failed_to_check` with `null` flags so plugins can render a deterministic Retry UX. See [docs/PROJECT_ELIGIBILITY.md](docs/PROJECT_ELIGIBILITY.md) for the full response matrix.
- **`ProjectEligibilityEvaluator`**: stateless service that encodes the decision rule (`paymentCollectionEnabled === true && urlVerified === true → eligible`; any other combination → `ineligible`).
- **`PaymentApiClient` GET methods**: `getProjectInfo(): ProjectInfo` and `getProjectWebsites(string $referrer): ProjectWebsiteCollection`. Both compose token-refresh retry on 401 with generic transient-failure retry (5xx, 408, 429, transport) via the new `HttpRetryExecutor`. `getProjectWebsites()` throws `ValidationException` on blank or whitespace-only referrers instead of forwarding a meaningless `referrer=` query parameter.
- **`HttpRetryExecutor` + `SleeperInterface` / `UsleepSleeper`**: generic single-retry layer with a configurable delay (default 1 s). Whitelists `5xx`, `408`, `429`, and transport-level errors (`ApiClientException` with `E_API_CLIENT` code). 401 is intentionally excluded — token refresh handles that path.
- **`executeGetRequest()` helper**: private composition point in `PaymentApiClient` that wraps `executeWithTokenRetry` and `HttpRetryExecutor::execute` around `ApiClient::sendGetRequest`. Used by all GET endpoints.
- **`SleeperInterface` container alias**: `SdkFacadeBuilder::build()` now aliases `SleeperInterface` → `UsleepSleeper` so `HttpRetryExecutor` resolves automatically.

### Changed
- **`PaymentApiClient::getPaymentCollection()`**: now retries on transient HTTP failures (5xx, 408, 429, transport errors) via `HttpRetryExecutor`, in addition to the existing 401 token-refresh retry. Behaviour is observable: latency on transient failures roughly doubles before the call surfaces an exception, but the success and final-failure outcomes are unchanged. POST endpoints (`initiateRefundOrder`, `createPaymentOrder`, `createPaymentLink`) intentionally keep the existing non-retry behaviour — they remain non-idempotent and unsafe to retry without backend `Idempotency-Key` support.
- **`PaymentApiClient::__construct`**: extended additively with `HttpRetryExecutor` as the eighth parameter. Existing call sites that resolve `PaymentApiClient` through `SdkFacadeBuilder` need no changes.
- **`SdkFacade::__construct`**: extended additively with `ProjectEligibility` as the seventh sub-facade. New getter: `getProjectEligibilityFacade()`. Existing six getters are unchanged.

## 0.7.2
### Added
- **Translation Caching**: `TranslationApiClient::getTranslations()` now caches the merged proxy response through the existing PSR-6 pool injected via `SdkFacadeBuilder::setCacheItemPool()`. Cache-hit short-circuits the HTTP request entirely. Default TTL is 24 h; configurable through the new constructor parameter `int $cacheTtlSeconds = 86400`. Cache key: `translations_{pluginNamespace}` (or `translations_` for SDK-only calls), so SDK-only and plugin-merged variants are cached independently.
- **`TranslationApiClient::isDataCached(?string $pluginNamespace)`**: Returns whether the SDK has a cached entry for the given namespace (backed by `CacheItemPoolInterface::hasItem()`).
- **`TranslationApiClient::invalidateDataCache(?string $pluginNamespace)`**: Removes the cached entry for the given namespace (backed by `CacheItemPoolInterface::deleteItem()`), encapsulating the SDK's internal cache-key convention so consumers don't have to hardcode it.
- **Translations facade**: Proxies `isDataCached()` and `invalidateDataCache()` so consumers can manage the throttle window without reaching into the client layer.

### Changed
- **`TranslationApiClient` constructor**: Added required `Psr\Cache\CacheItemPoolInterface $cache` parameter and optional `int $cacheTtlSeconds = 86400`. Consumers using `SdkFacadeBuilder::build()` are unaffected — the existing `cacheItemPool` (default `InMemoryCache`) is wired automatically through the DI container. Direct instantiations need to pass the pool explicitly.

## 0.7.1
### Changed
- **JWKS cache**: extended TTL from 1 hour to 30 days and switched to a cold-start + on-demand rotation strategy. The `/certs` endpoint is hit only on the first validation and whenever an incoming JWT carries a `kid` absent from the cached key set (Keycloak rotation fallback). When a persistent PSR-6 pool is configured via `SdkFacadeBuilder::setCacheItemPool()`, steady-state JWT validation performs zero network calls; the default `InMemoryCache` is request-scoped and still fetches `/certs` per request.
- **JWKS rate limit**: `CachedKeySet` is now instantiated with its built-in rate limit enabled (10 `/certs` fetches per minute per cache pool) to protect against unknown-`kid` amplification when forged JWTs arrive with random `kid` values.
- **Documentation**: `README.md` clarifies that `setCacheItemPool()` must be configured with a persistent PSR-6 pool (Redis / APCu / filesystem) in production — the default `InMemoryCache` is request-scoped and defeats the caching strategy in shared-nothing deployments.

### Security
- The TTL increase from 1 hour to 30 days lengthens the window a compromised Keycloak signing key stays honoured. To force a JWKS refresh during incident response, dedicate an isolated PSR-6 pool to the SDK and clear it as a whole — the `jwks*` cache-key prefix inside `Firebase\JWT\CachedKeySet` is SHA-256-hashed away whenever the composite key exceeds 64 characters (true for every real Paysera JWKS URL), so pattern-based purges like `redis-cli --scan --pattern 'jwks*'` match nothing. See the "Forcing a JWKS refresh" section in `README.md` for the dedicated-pool flush procedure.

## 0.7.0
### Breaking Changes
- **Callbacks Facade**: Removed `verifyCallbackRequest()`, `buildPaymentCallback()`, `getCallbackRequestHeaders()` methods — use `processPaymentCallback()` instead
- **Callbacks Facade**: Removed `getCallbackResponseSuccessMessage()`, `getCallbackResponseSuccessCode()`, `getCallbackResponseVerificationFailedCode()` methods and `CALLBACK_RESPONSE_*` constants
- **Callbacks Facade**: Removed `getSuccessResponse()` method
- **Callbacks Facade**: Constructor signature changed — removed `PaymentApiCallbackHeadersBuilder` dependency, added `CallbackEventValidator` dependency

### Added
- **Callback Event Validation**: `processPaymentCallback()` now validates `event_type` and `event_name` against supported events before processing
- **CallbackEventInterface**: New interface for callback event entities with `getName()` and `getType()` methods
- **CallbackEventValidator**: New validator service checking callback events against supported event types
- **Event Entity**: Added `TYPE_ORDER` and `NAME_AMOUNT_PAID_UPDATED` constants, implements `CallbackEventInterface` and `EnumInterface`
- **UnsupportedCallbackIntegrationException**: Thrown when callback contains an unrecognized event type/name — consumers should catch this and return HTTP 200
- **CallbackVerificationIntegrationException**: Thrown when HMAC signature verification fails

### Migration
```php
// Before (two-step flow)
$facade = $sdk->getCallbacksFacade();
$facade->verifyCallbackRequest($request);
$callback = $facade->buildPaymentCallback($request);

// After (single call)
try {
    $callback = $sdk->getCallbacksFacade()->processPaymentCallback($request);
} catch (UnsupportedCallbackIntegrationException $e) {
    // Unknown event — return HTTP 200, do not process
} catch (CallbackVerificationIntegrationException $e) {
    // HMAC verification failed
} catch (IntegrationException $e) {
    // Build/validation error
}
```

## 0.6.5
### Fixed
- Replace `var_dump` with `json_encode` for improved data serialization in BaseException. Fallback to `print_r` when `json_encode` fails in BaseException

## 0.6.4
### Fixed
- **Payments**: `createPaymentOrder()` and `createPaymentLink()` now propagate the API `error_description` for 4xx client errors instead of showing generic messages like "Payment order creation failed"

## 0.6.3
### Added
- **Translator**: `getTranslations()` now accepts optional `$locale` and `$vocabulary` parameters for filtered access — no need to dig into raw translation structure

## 0.6.2
### Fixed
- Translations facade no longer throws `IntegrationException` on API failure (e.g. network timeout) — returns empty `Translator` instead, preventing fatal errors in consumer applications

## 0.6.1
### Fixed
- Token refresh failure after ~1 hour: `isTokenFresh()` now returns `false` on `JwtValidationException` instead of throwing, allowing normal token refresh flow
- Missing 401 retry in `PaymentApiClient`: added `executeWithTokenRetry()` that refreshes the auth token and retries the request once on HTTP 401

### Changed
- Extracted `PaymentApiHandlerRegistry` to group handler dependencies, reducing `PaymentApiClient` constructor parameters from 10 to 7

## 0.6.0
### Breaking Changes
- **Infrastructure Facade**: Removed `getTranslator()` method and `TranslationApiClient` dependency

### Added
- **Translations Facade**: New dedicated facade for translation operations with `getTranslator(?string $pluginNamespace = null)` method
- **SdkFacade**: Added `getTranslationsFacade()` method
- **TranslationApiClient**: Added optional `$pluginNamespace` parameter to `getTranslations()` method — when provided, fetches SDK + plugin translations and merges them (plugin overrides SDK)

### Migration
```php
// Before
$sdk->getInfrastructureFacade()->getTranslator();

// After
$sdk->getTranslationsFacade()->getTranslator();

// With custom plugin namespace
$sdk->getTranslationsFacade()->getTranslator('custom_plugin');
```

## 0.5.1
### Breaking Changes
- **Authorization Facade**: Removed `getPaymentApiProjectId()` method - project ID is now determined from authentication context

### Added
- **Authorization Facade**: Added `getDecodedToken()` method to retrieve decoded JWT token with `project_id`, `client_id`, and expiration info

## 0.5.0
### Breaking Changes
- **PaymentOrderCreateRequest**: Removed `project_id` from the order creation request body - the API now determines project from authentication context

### Added
- `ResponseValidator` class to centralize HTTP response validation in API client

### Changed
- Extracted payment handlers from `PaymentApiClient` into dedicated handler classes (`PaymentLinkHandler`, `PaymentMethodHandler`, `PaymentOrderHandler`, `RefundOrderHandler`) for better maintainability

## 0.4.0
### Breaking Changes
- **Metadata Entity**: Moved from `Paysera\CheckoutSdk\Entity\PaymentOrder\Metadata` to `Paysera\CheckoutSdk\Entity\Metadata`
- **Metadata**: Added mandatory `referer` field as required constructor parameter
- **Metadata**: Now mandatory (non-nullable) in `PaymentOrderCreateRequest`, `PaymentOrderCreateResponse`, `PaymentLinkCreateRequest`, and `PaymentLinkCreateResponse`

## 0.3.2
### Fixed
- JWT expired token handling: `PaymentApiAuthTokenManager::getJwtDecoded()` now correctly throws `ExpiredException` instead of returning expired token payload
- Error message preservation: `PaymentApiClient::getApiClient()` now includes original exception message in error output
- JWT validation performance: Removed redundant token validation call in `PaymentApiAuthTokenManager::isTokenFresh()`
- JWT exception logging: `JwtDecoder` now only logs generic exceptions, not `JwtValidationException`

### Changed
- Simplified `PaymentApiAuthTokenManager` by removing unused `PaymentApiJwtValidatorInterface` dependency
- Added `ExpiredException` to thrown exceptions documentation in JWT-related interfaces

## 0.3.1
### Changed
- Switched to public translation proxy URL

## 0.3.0
### Added
- JWT token validation support
- PSR-compliant caching with configurable cache pool via `SdkFacadeBuilder::setCacheItemPool()`
- Clock interface support for time-based operations via `SdkFacadeBuilder::setClock()`
- `PaymentApiAuthToken::createFromString()` factory method for easier token creation
- `PaymentApiEnvironment::createFromString()` factory method
- Secure formatter for HTTP logger with automatic sanitization of sensitive data (passwords, tokens, API keys)
- Configurable API client formatter via `SdkFacadeBuilder::setApiClientFormatter()`
- Support for custom body formatters (JSON and form-urlencoded) to sanitize sensitive parameters in request/response logs

### Changed
- **Authorization Facade**: `getPaymentApiProjectId()` now extracts project ID automatically from JWT token without requiring `PaymentApiCredentials` parameter
- HTTP logging now automatically redacts sensitive parameters (client_secret, access_token, password, token) and headers (authorization, set-cookie)

### Breaking Changes
- **PaymentApiAuthToken**: Removed methods `getToken()`, `getTokenType()`, `getScope()`, `getIssuedAt()`, `getExpiresIn()`, `getExpiresAt()`. Use `getAccessToken()` to retrieve token value
- **Authorization::getPaymentApiProjectId()**: Method signature changed from `getPaymentApiProjectId(PaymentApiCredentials $paymentApiCredentials)` to `getPaymentApiProjectId()` - parameter removed

### Dependencies
- Added firebase/php-jwt ^6.10
- Added psr/cache ^1.0 || ^2.0 || ^3.0
- Added psr/clock ^1.0

## 0.2.0
### Added
- Container definition support for dependency injection
- URL override support for local development environments via environment variables
- Makefile for common development tasks
- Local development documentation

### Changed
- Enhanced Container class with fluent API for service definitions
- Updated PaymentApiUrlProvider with configurable base URLs
- Refactored to use parameter names instead of indices in container

## 0.1.0
### Added
- Project skeleton

