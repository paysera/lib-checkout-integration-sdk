## Callback Processing

Paysera sends a signed server-to-server callback (notification) to your configured callback URL when
a relevant event occurs. This is a server-to-server notification — not the browser return/redirect URL.

The SDK exposes a single entry point, `Callbacks::processCallback()`, which:

1. verifies the callback signature;
2. decodes the request body;
3. reads the event the callback carries;
4. refuses a callback older than the accepted age, and a callback of a handled event without a `timestamp`;
5. returns a typed, validated callback object — or an `UnsupportedCallback` when no handler is
   registered for that event.

## Security

All callbacks are signed by Paysera using an HMAC signature. `processCallback()` verifies this signature
automatically and throws `CallbackVerificationIntegrationException` if it does not match. Never process
callback data without a successful verification.

The signature covers the body only, so a correctly signed body stays valid if someone captures it and
sends it again. To limit that, for every event it has a handler for, `processCallback()` also reads the
body's `timestamp` (the unix time Paysera built the callback, covered by the signature) and throws
`CallbackVerificationIntegrationException` when:

- the body has no `timestamp` given as whole seconds (an integer or a string of digits); every event
  the SDK handles carries one;
- the `timestamp` is older than the accepted age, 14 days by default
  (`CallbackFreshnessValidator::DEFAULT_MAX_AGE_SECONDS`).

An event without a handler is checked for age only when its body carries a `timestamp`. An
`UnsupportedCallback` without one is not, so treat its payload as possibly replayed.

The default covers Paysera's own delivery, which resends the same body with its original `timestamp`
for up to about 55 hours and, after an outage on Paysera's side, for up to about 9 days. If your
integration stores callbacks and processes them later, widen the age so it also covers that delay:

```php
$sdkFacade = (new SdkFacadeBuilder())
    ->setCallbackMaxAge(30 * 24 * 3600)
    ->build();
```

`setCallbackMaxAge()` throws `IntegrationException` for an age below one second. The age is measured with the builder's clock (`setClock()`), so keep
the server clock synchronised. Answer a refused callback with `401`, as for a wrong signature; Paysera
does not retry a `401`. The age check does not replace idempotency: within the accepted age a body can
still arrive more than once, so keep applying each change only once (see "Order cancellation").

## Supported events

`processCallback()` returns an object implementing `CallbackInterface`. The concrete type identifies the event:

| Event (`type:name`)        | Returned object             | Meaning                                                    |
|----------------------------|-----------------------------|------------------------------------------------------------|
| `order:amount_paid_updated`| `OrderAmountPaidCallback`   | The order's paid amount changed.                            |
| `order:status_updated`     | `OrderStatusUpdatedCallback`| The order's status changed. Today Paysera sends it only when the order is cancelled. |
| `payment:status_updated`   | `PaymentStatusUpdatedCallback` | The payment behind the order reached a new status. |
| `refund:status_updated`    | `RefundStatusUpdatedCallback`  | A refund of the payment reached a new status. |
| any other                  | `UnsupportedCallback`       | The SDK has no handler for this event. Acknowledge with `200`, do not process. |

An unsupported event is **not** an error and is **not** thrown: Paysera emits event types independently
of SDK releases, so receiving one the SDK does not handle is expected. Distinguish it with `instanceof`
and acknowledge it; consumers only need to handle the concrete types they care about.

Support for a new event type ships in a future SDK release — the handler list is fixed inside the SDK
and there is currently no public API for an integration to register its own. Until then,
`UnsupportedCallback::getPayload()` gives you the decoded body, so an integration that already knows
what to do with an event can act on it (or store it) instead of discarding it. That payload has passed
signature verification but has **not** been normalized or validated by the SDK — treat it as raw input.
An event handled this way stops arriving as `UnsupportedCallback` the moment an SDK release adds a
handler for it, and the branch reading it from `getPayload()` stops running: check the release notes
for the events a version adds, and move such code to the typed getters when it does.

A **malformed** payload is a different case. If the body carries no `event` object, or `event.type` /
`event.name` is missing or empty, the callback cannot be read at all and `processCallback()` throws
`CallbackBuildIntegrationException` (`400`). That is deliberate — a broken or truncated delivery must be
reported as such rather than silently acknowledged as "some future event".

## Usage

```php
<?php

use Paysera\CheckoutSdk\SdkFacade;
use Paysera\CheckoutSdk\Entity\OrderAmountPaidCallback;
use Paysera\CheckoutSdk\Exception\CallbackVerificationIntegrationException;
use Paysera\CheckoutSdk\Exception\CallbackBuildIntegrationException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * @var SdkFacade $sdkFacade
 * @var RequestInterface $request
 * @var ResponseInterface $response
 */
$callbacksFacade = $sdkFacade->getCallbacksFacade();

try {
    // Verifies the signature, decodes the body and returns a validated callback object.
    $callback = $callbacksFacade->processCallback($request);

    if ($callback instanceof OrderAmountPaidCallback) {
        $order = $callback->getOrder();
        $orderInfo = $order->getOrderInfo();

        // Business decision: is the order fully paid? (see "Determining payment completion")
        if ($order->isFullyPaid()) {
            $merchantOrderId = $orderInfo->getMerchantOrderId();
            $currency = $orderInfo->getCurrency();

            foreach ($order->getPaymentLinkCollection() as $paymentLink) {
                foreach ($paymentLink->getPayments() as $payment) {
                    $method = $payment->getPaymentInfo()->getMethod();
                }
            }

            // Mark the order as paid, send confirmation, etc.
        }
    }

    // Anything else is an event this SDK version does not handle: acknowledge it and do not process it.
    return $response->withStatus(200);
} catch (CallbackVerificationIntegrationException $exception) {
    // Signature verification failed.
    error_log('Callback verification failed: ' . $exception->getMessage());

    return $response->withStatus(401);
} catch (CallbackBuildIntegrationException $exception) {
    // The payload is signed but could not be decoded or failed validation.
    error_log('Callback build failed: ' . $exception->getMessage());

    return $response->withStatus(400);
}
```

To log which event was ignored, replace the comment above the `return` with an explicit branch.
`getEvent()` is typed as `CallbackEventInterface`, which exposes `getName()` and `getType()`:

```php
use Paysera\CheckoutSdk\Entity\UnsupportedCallback;

// ... inside the same try block, after the OrderAmountPaidCallback branch:
if ($callback instanceof UnsupportedCallback) {
    $event = $callback->getEvent();

    error_log(sprintf('Ignoring unsupported callback event: %s:%s', $event->getType(), $event->getName()));

    // $callback->getPayload() holds the decoded body if you want to store or forward it.
}

return $response->withStatus(200);
```

## Payment and refund status updates

Two events report what happened to the money rather than to the order: `payment:status_updated` when
the payment behind the order reaches a new status, and `refund:status_updated` when a refund of that
payment does. Both arrived as `UnsupportedCallback` before 3.17.0, so an integration that treated an
unsupported callback as "not mine" now receives a typed object for them instead - see the entry in
the CHANGELOG for what to recheck.

```php
use Paysera\CheckoutSdk\Entity\PaymentStatusUpdatedCallback;
use Paysera\CheckoutSdk\Entity\RefundStatusUpdatedCallback;

$callback = $sdkFacade->getCallbacksFacade()->processCallback($request);

if ($callback instanceof RefundStatusUpdatedCallback) {
    $refundId = $callback->getRefundId();
    $paymentId = $callback->getPaymentId();
    $status = $callback->getStatus();

    if ($callback->isCompleted()) {
        $shopOrder->markRefundCompleted($refundId);
    }
}

if ($callback instanceof PaymentStatusUpdatedCallback) {
    $paymentId = $callback->getPaymentId();
    $status = $callback->getStatus();
}
```

Both carry the order the event belongs to through the same getters `OrderStatusUpdatedCallback`
exposes - `getPayseraOrderId()`, `getMerchantOrderId()` and `getOrderTemplate()` - and, as it does,
`isTest()` and `getTimestamp()`. What they add is the money the event is about: `getAmount()` in
minor units with `getCurrency()`, which no order callback carries.

| Getter | On | Meaning |
|---|---|---|
| `getRefundId()`, `getPaymentId()` | refund | The refund that changed and the payment it belongs to. |
| `getPaymentId()` | payment | The payment that changed. |
| `getStatus()` | both | The new status, as Paysera sent it. |
| `isCompleted()`, `isFailed()` | refund | The two statuses this event carries. `completed` is the last one a refund reaches; `failed` is not an end - such a refund can still be paid, and no read tells that apart, so a `failed` status is never on its own a reason to refund again (see [REFUNDS.md](REFUNDS.md#refunding-again-after-a-failure)). A payment has several such statuses, so its callback names none and leaves the decision to the integration. |
| `getMethod()` | payment | The payment method key. Paysera sends it for every payment, card or not; it is nullable only because the SDK reads an absent field as not given rather than failing. |
| `getCardSummary()`, `getCardBrand()` | payment | The masked card number and the brand, sent for a card payment and `null` for any other. |
| `getAmount()`, `getCurrency()` | both | For a refund, the refunded amount. For a payment, the amount actually charged, in the payment's own currency and including a tip the payer left - not the order total, which it does not match on a tipped or currency-converted payment. How much of the order is paid comes from `order:amount_paid_updated` and its `OrderAmountPaidCallback`. |

**A status is a string, never a checked value.** Paysera adds statuses independently of SDK releases,
so neither callback is refused for carrying one the SDK has not heard of. Match on the statuses you
act on and keep a readable fallback for the rest.

**What these two events carry today** is narrower than the SDK's status constants, which cover what
the API reports elsewhere:

| Event | Statuses sent today |
|---|---|
| `payment:status_updated` | `pending_settlement`, `settled`, `failed`, `rejected`, `cancelled`, `expired`, `refunded`, `chargeback` |
| `refund:status_updated` | `completed`, `failed` |

A payment that is still on its way - `initiated`, `authorized`, `processing` and the rest of
`PaymentStatus` - produces no callback, and a refund is reported only on `completed` or `failed`, so
an integration waiting for any other status through a callback waits forever. Neither status is a
one-way ladder either: a chargeback that Paysera wins returns the payment to `settled`, and a refund
that reported `failed` can still be paid - though not the other way round, since `completed` is the
last status a refund reaches. The callbacks carry no ordering signal for that - no
previous status, and a timestamp that is the build time - so treat them as prompts to look rather
than as an ordered stream. There is no payment read in the SDK or the integration API to settle such
an order, so a money move that depends on a payment status belongs behind a check in the merchant
portal (`getMerchantAreaFacade()->getRootUrl()`) or with Paysera support. Read an in-flight refund with
`getRefundsFacade()->getRefund()` instead. The table says what arrives today, not what may arrive
later: a status outside it is still delivered rather than refused.

**What is missing is not an error.** Paysera leaves a field out rather than sending it empty: a live
payment or refund carries no test flag, a payment that is not a card one carries no card fields. The
SDK reads an absent flag as `false` and an absent optional field as `null`, so an integration never
has to tell "absent" from "false" itself.

**What the SDK does refuse** is a callback it cannot act on at all: a refund update with no refund id,
no payment id or no status, and a payment update with no payment id or no status. That is a
`CallbackBuildIntegrationException`, which you answer with `400`. Everything else - the amount, the
currency, the order ids - is passed through as it arrived, because a refusal makes Paysera retry the
callback for hours.

## Order cancellation

When an order is cancelled — the payer abandoned it and its time to pay ran out, the merchant cancelled it,
a Paysera admin did, or the merchant deactivated the reusable payment link it was opened from — Paysera
sends `order:status_updated`, and `processCallback()` returns an `OrderStatusUpdatedCallback`. Act only on a
cancellation and acknowledge every other status with `200`: the event name is generic, and a status your
integration does not handle must not be retried.

```php
use Paysera\CheckoutSdk\Entity\OrderStatusUpdatedCallback;

// ... inside the same try block as above:
if ($callback instanceof OrderStatusUpdatedCallback) {
    if (!$callback->isCancelled()) {
        return $response->withStatus(200);
    }

    $merchantOrderId = $callback->getMerchantOrderId();
    $reason = $callback->getReason(); // e.g. OrderStatusUpdatedCallback::REASON_EXPIRED_TTL, or null

    // Cancel the shop order and release its stock — unless the shop already considers it paid:
    // the callback is retried for hours, so it can arrive after a successful payment.

    return $response->withStatus(200);
}
```

The SDK does not check the status or the reason against a list: Paysera can add values independently of
SDK releases, and rejecting one would answer `400` and keep the delivery retrying. The reasons sent today:

| `getReason()`                | Constant                                                        | Meaning                                                                                                                               |
|------------------------------|-----------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------|
| `expired_ttl`                | `OrderStatusUpdatedCallback::REASON_EXPIRED_TTL`                | The order was not paid in time.                                                                                                       |
| `canceled_by_merchant`       | `OrderStatusUpdatedCallback::REASON_CANCELED_BY_MERCHANT`       | The merchant cancelled it, in the portal or over the API.                                                                             |
| `canceled_by_admin`          | `OrderStatusUpdatedCallback::REASON_CANCELED_BY_ADMIN`          | A Paysera admin cancelled it.                                                                                                         |
| `order_template_deactivated` | `OrderStatusUpdatedCallback::REASON_ORDER_TEMPLATE_DEACTIVATED` | The merchant deactivated the [reusable payment link](#reusable-payment-links) the order was opened from, or switched the feature off. |
| `null`                       | —                                                               | Paysera sent no reason.                                                                                                               |

Deactivating a reusable payment link, or switching the feature off, cancels only the unpaid orders that have
no payment in progress. An order whose payment is still in progress is left open: it may still be paid, or
it is cancelled later with its regular reason, such as `expired_ttl`.

`REASON_PROJECT_DELETED` is reserved: Paysera defines it, but deleting a project does not cancel its orders
today.

The callback body spells the status `cancelled`, while the REST API spells the same state `canceled`.
Both are correct in their own context; compare with `isCancelled()` or `OrderStatusUpdatedCallback::STATUS_CANCELLED`.

## Reusable payment links

A reusable payment link is a link the merchant creates once in Paysera and shares with many payers; each
payer who opens it gets an order of their own. In the API and the callback body it is called an
*order template* (`order_template`). A donation form is an order template too: the merchant shares it
the same way, and each donor gets an order of their own. Both callbacks tell you whether the order came
from a template:

```php
use Paysera\CheckoutSdk\Entity\OrderAmountPaidCallback;
use Paysera\CheckoutSdk\Entity\OrderStatusUpdatedCallback;

$orderTemplate = null;
if ($callback instanceof OrderAmountPaidCallback) {
    $orderTemplate = $callback->getOrder()->getOrderTemplate();
} elseif ($callback instanceof OrderStatusUpdatedCallback) {
    $orderTemplate = $callback->getOrderTemplate();
}

if ($orderTemplate !== null) {
    $linkId = $orderTemplate->getId();     // stable: group the orders this link produced by it
    $linkName = $orderTemplate->getName(); // display only; may be null
    $isDonation = $orderTemplate->isDonation(); // a donation form rather than a plain reusable link
}
```

`getOrderTemplate()` returns `null` for an order that was not opened from a template, and for
a callback sent before Paysera added the field. `getId()` is stable and identifies the link; use it, not
the name, to group or look up orders. `getName()` is the name the merchant gave the link, for display
only, and it is `null` when Paysera could not resolve it. The field is optional and never rejected: an
`order_template` that is missing or has no non-empty string `id` reads as `null`, a name that is not a
non-empty string reads as `null`, and the callback still validates.

`getType()` tells what kind of template the order was opened from: `reusable_link` for a reusable payment
link, `donation` for a donation form. Compare it with `OrderTemplate::TYPE_REUSABLE_LINK` and
`OrderTemplate::TYPE_DONATION`, or call `isDonation()`. It is `null` when the callback does not carry it,
as in a callback sent before Paysera added the field, so treat `null` as "unknown", not as a reusable link.
The type is not checked against a list: a value this SDK release does not know is passed through as is, and
a type that is not a non-empty string reads as `null`.

A reusable payment link is not the same as the order's own payment links in
`getOrder()->getPaymentLinkCollection()`: those are the links of this one order.

## Exceptions and HTTP responses

Both exceptions extend `IntegrationException`. `UnsupportedCallbackIntegrationException` still exists but
is deprecated and never thrown; see "Migrating from 2.x".

| Exception                                  | When                                          | Suggested HTTP status |
|--------------------------------------------|-----------------------------------------------|-----------------------|
| `CallbackVerificationIntegrationException` | HMAC signature does not match, or the body has no `timestamp` or is older than the accepted age. | `401 Unauthorized`    |
| `CallbackBuildIntegrationException`        | Body cannot be decoded, carries no readable event, or fails validation. | `400 Bad Request` |

An unsupported event produces no exception: return `200` from the branch that handles "not a callback
type I care about". Returning `200` there prevents Paysera from retrying a callback the SDK cannot handle.

## Migrating from 2.x

`processCallback()` used to throw `UnsupportedCallbackIntegrationException` for an event with no
handler. It no longer does, and the exception class is deprecated. Move the branch out of the catch:

```php
// Before (2.x)
try {
    $callback = $callbacksFacade->processCallback($request);
    // ...
} catch (UnsupportedCallbackIntegrationException $exception) {
    return $response->withStatus(200);
}

// After (3.0)
$callback = $callbacksFacade->processCallback($request);

if (!$callback instanceof OrderAmountPaidCallback) {
    return $response->withStatus(200);
}
```

If you pass the result of `processCallback()` into anything typed as `OrderAmountPaidCallback` — a
typed parameter, property, or framework argument resolver — add that `instanceof` guard before handing
the value on, or you will get a `TypeError` where you previously got an exception.

## Determining payment completion

The SDK reports *what* the callback is (the typed object) and *the order data*; deciding whether the order
is fully paid is your responsibility. For `OrderAmountPaidCallback`, `isFullyPaid()` compares the
amount paid, tip excluded, with the order amount (SDK 3.9.0+):

```php
$order = $callback->getOrder();
$isFullyPaid = $order->isFullyPaid();            // getBasePaid() >= getOrderInfo()->getAmount()
$status = $order->getOrderInfo()->getStatus(); // raw status string from Paysera
```

Don't compare `getAmountPaid()` with `getAmount()` directly: `getAmountPaid()` includes the tip, so a
tipped order that is still partly unpaid can pass that check.

### Payer-set orders

When the payer entered the amount on the payment page, `getOrder()->isPayerSetsAmount()` is `true`
and `getOrderInfo()->getAmount()` is the amount the payer entered, so `isFullyPaid()` works
unchanged. The limits the payer could choose from are on the order:

```php
$order = $callback->getOrder();
if ($order->isPayerSetsAmount()) {
    $entered = $order->getOrderInfo()->getAmount(); // e.g. 2500 = 25.00, entered by the payer
    $minimum = $order->getMinimumAmount();         // e.g. 500
    $maximum = $order->getMaximumAmount();         // e.g. 50000
}
```

Callbacks sent before Paysera added these fields carry none of them; the SDK then reports a
fixed-amount order (`false`, `null`, `null`) and still validates the callback.

### Tipped orders

A tip is paid on top of the order amount, so `getAmountPaid()` includes it and `getBasePaid()`
leaves it out; `isFullyPaid()` uses `getBasePaid()`. The tip total is on the order, in
minor units of the order currency; each payment carries its own tip in the payment currency, which
is included in that payment's amount:

```php
$order = $callback->getOrder();
$orderInfo = $order->getOrderInfo();
$tip = $order->getTipAmount() ?? 0;          // e.g. 400 = 4.00
$amount = $orderInfo->getAmount();           // e.g. 4000, the order amount before the tip
$total = $orderInfo->getAmountPaid();        // e.g. 4400, tip included
$base = $order->getBasePaid();               // e.g. 4000, tip excluded

foreach ($order->getPaymentLinkCollection() as $paymentLink) {
    foreach ($paymentLink->getPayments() as $payment) {
        $paymentTip = $payment->getTipAmount(); // in $payment->getPurchaseInfo()->getPaymentCurrency()
    }
}
```

`isTipsEnabled()` tells whether the order offered a tip. `getTipAmount()` is `null` when the payer
left none, and it can be set while `isTipsEnabled()` is `false`, for tips through Split Payments.
It can also be `null` while a payment's `getTipAmount()` is set: on a payer-set order the tip is part
of the entered amount, and a tip in another currency or above the settled amount is not recorded on
the order.
Callbacks without these fields read as `false` and `null` and still validate.

## Available data

Every callback implements `CallbackInterface`, which exposes only:

- `getEvent(): CallbackEventInterface` — `getName()` and `getType()`.

Order-specific data lives on the concrete `OrderAmountPaidCallback` and is available after an `instanceof` check:

- `getTimestamp(): ?int` — the unix time Paysera set on the callback; it does not guarantee ordering between different callback types. `processCallback()` refuses a callback without it, so it is `null` only on an object built outside `processCallback()`.
- `getOrder(): Order`:
  - `getId(): string` — Paysera order id.
  - `isPayerSetsAmount(): bool`, `getMinimumAmount(): ?int`, `getMaximumAmount(): ?int` — whether the payer entered the amount, and the limits (minor units, `null` for a fixed-amount order).
  - `isTipsEnabled(): bool`, `getTipAmount(): ?int` — whether the order offered a tip, and the tip total (minor units of the order currency, included in the amount paid).
  - `getBasePaid(): int`, `isFullyPaid(): bool` — the amount paid without the tip, and whether it covers the order amount.
  - `getOrderInfo(): OrderInfo` — `getMerchantOrderId()`, `getSource()`, `getAmount()`, `getAmountPaid()`, `getCurrency()`, `getStatus()`.
  - `getMerchantData(): MerchantData` — `getData(): array` (your custom reference data).
  - `getPaymentLinkCollection(): PaymentLinkCollection` — iterable of `PaymentLink` (`getId()`, `getName()`, `isPayerSetsAmount()`, `getPayments()`); each `Payment` exposes `getPaymentInfo()`, `getPurchaseInfo()`, `getPayerInfo()`, `getTipAmount()` (minor units of the payment currency, included in the payment amount).
  - `getOrderTemplate(): ?OrderTemplate` — the template (reusable payment link or donation form) the order was opened from: `getId(): string` (stable), `getName(): ?string` (display only), `getType(): ?string` (`reusable_link` or `donation`, `null` when not sent) and `isDonation(): bool`. `null` when the order did not come from a template. See "Reusable payment links".

`OrderStatusUpdatedCallback` carries:

- `getPayseraOrderId(): string`, `getMerchantOrderId(): string`.
- `getStatus(): string` and `isCancelled(): bool`.
- `getReason(): ?string` — see "Order cancellation"; `null` when Paysera sent none.
- `isTest(): bool` — `true` for an order created in test mode.
- `getTimestamp(): ?int` — the unix time Paysera set on the callback; it does not guarantee ordering between different callback types, so resolve a paid/cancelled race by whether the shop already considers the order paid (see "Order cancellation").
- `getOrderTemplate(): ?OrderTemplate` — the template (reusable payment link or donation form) the order was opened from, with its id, name and type, as on the amount-paid callback; `null` when the order did not come from one.

`PaymentStatusUpdatedCallback` carries:

- `getPaymentId(): string` and `getStatus(): string` — see "Payment and refund status updates" for the statuses sent today.
- `getAmount(): int`, `getCurrency(): string` — the amount actually charged, in the payment's own currency and with a tip included; not the order total.
- `getMethod(): ?string` — the payment method key, sent for every payment.
- `getCardSummary(): ?string`, `getCardBrand(): ?string` — the masked card number and the brand; `null` for a payment that is not a card one.
- `getPayseraOrderId(): string`, `getMerchantOrderId(): string`, `getOrderTemplate(): ?OrderTemplate` — the order the payment belongs to and its template with its id, name and type, as on `OrderStatusUpdatedCallback`.
- `isTest(): bool`, `getTimestamp(): ?int` — as on the order callbacks.

`RefundStatusUpdatedCallback` carries:

- `getRefundId(): string`, `getPaymentId(): string` — the refund that changed and the payment it belongs to.
- `getStatus(): string`, `isCompleted(): bool`, `isFailed(): bool` — the status and the two ends a refund reaches; only those two arrive through this event.
- `getAmount(): int`, `getCurrency(): string` — the refunded amount.
- `getPayseraOrderId(): string`, `getMerchantOrderId(): string`, `getOrderTemplate(): ?OrderTemplate` (with its id, name and type), `isTest(): bool`, `getTimestamp(): ?int` — as above.

`UnsupportedCallback` exposes `getEvent()` and `getPayload(): array`. There is no *validated* object
behind an event the SDK does not model, so `getPayload()` hands back the decoded body as-is.

## Best practices

1. **Verify before processing** — always go through `processCallback()`; never trust unverified data.
2. **Acknowledge unknown events** — check `instanceof` for the callback types you handle and return `200` for anything else.
3. **Idempotency** — the same callback can be delivered more than once, so a cancellation must not
   release stock twice. Deduplicate per event rather than per order: one order receives the amount-paid
   callback, its payment status updates and one update per refund, all carrying the same
   `paysera_order_id`. What makes a key unique differs per event:

   | Event | Key that holds | Why |
   |---|---|---|
   | `order:status_updated` | order id with the event name | Only a cancellation is sent today, and an order is cancelled once. |
   | `order:amount_paid_updated` | the paid amount, applied only when it is larger than the one stored | It arrives on every change of the paid amount, and the retries of two deliveries are independent, so a repeat of "paid 50" can land after "paid 100". The paid amount never decreases, so apply a larger one and ignore a smaller. |
   | `payment:status_updated` | the status, recorded always and acted on by hand where money moves | A status change is not safe to apply as it arrives. `getTimestamp()` is the time the callback was built, not of the change, the body carries no previous status, and each delivery is retried on its own, so a retried `chargeback` can land after the `settled` that resolved it and read as a fresh change. Neither the SDK nor the integration API offers a payment read to settle the order of two deliveries, so record every status and keep the money moves that depend on one - a refund, a release, a shipment - behind a human check in the merchant portal (`getMerchantAreaFacade()->getRootUrl()`) or with Paysera support. |
   | `refund:status_updated` | the status, with `completed` winning over a later `failed` | A failure is published before the refund is retried, so `completed` can follow `failed`, and the deliveries are retried independently, so the old `failed` can arrive after the `completed` was stored. `completed` is the last status a refund reaches, so ignore a `failed` that arrives once `completed` is stored, and never pay out again on a `failed` status alone (see [REFUNDS.md](REFUNDS.md#refunding-again-after-a-failure)). |
4. **Correct status codes** — `200` success/unsupported, `401` verification failure, `400` invalid payload.
5. **Respond quickly** — defer heavy work (emails, DB writes) to background processing where possible.
