## Refunds

The SDK wraps Paysera's public Refund API. This guide covers all of it: asking whether a payment
can be refunded and on what terms, creating a refund under an idempotency key, reading one refund
back, and listing a payment's refunds. It starts with a payments search that the refund flow uses
to find the paid payment of an order. The refund method that predates this API is deprecated and
covered at the end.

The answer comes from Paysera. The SDK carries it through and never re-decides the rules itself, so
an integration renders what it is given instead of computing its own verdict. That matters because
the limits depend on the payment method, on refunds already made, and on fees that Paysera
calculates per project.

## Finding the paid payment of an order

Every refund call takes a payment id. A plugin that never stored it, or stored the id of an attempt
that failed, can look up the payment that paid the order instead:

```php
<?php

$payment = $refunds->getOrderPaidPayment($orderId);

if ($payment === null) {
    // The order has no paid payment, so there is nothing to refund.
    return;
}

$eligibility = $refunds->getRefundEligibility($payment->getId());
```

- `$orderId` is the Paysera order identifier, a UUID. It is validated before any request is made.
- A paid payment is one with status `settled`, or `refunded` once a refund of it, partial ones
  included, has completed. Payments in any other status are never returned.
- A `settled` payment wins over a `refunded` one. The SDK asks Paysera for payments newest first,
  so among payments of the same status the newest one wins.
- `null` means the order has no paid payment. It is an answer, not an error.
- The returned `Paysera\CheckoutSdk\Entity\Payment` has `getId()`, `getStatus()`, `getAmount()`
  (in minor units, so `1050` is 10.50) and `getCurrency()`.

## Basic usage

```php
<?php

use Paysera\CheckoutSdk\Exception\IntegrationException;
use Paysera\CheckoutSdk\SdkFacade;
use Paysera\CheckoutSdk\SdkFacadeBuilder;

$sdkFacade = (new SdkFacadeBuilder())
    ->setPaymentApiAuthTokenRepository($paymentApiAuthTokenRepository)
    ->setPaymentApiCredentialsRepository($paymentApiCredentialsRepository)
    ->build()
;

/**
 * @var SdkFacade $sdkFacade
 */
$refunds = $sdkFacade->getRefundsFacade();

try {
    $eligibility = $refunds->getRefundEligibility($paymentId);
} catch (IntegrationException $exception) {
    // The check could not be made: invalid payment id, transport failure, or an API error.
    // Show the merchant that refunding is unavailable right now rather than that it is forbidden.
    return;
}

if (!$eligibility->isEligible()) {
    // Paysera refuses the refund. Show the reason code; do not re-interpret it.
    $reasonCode = $eligibility->getReason();

    return;
}

$maximum = $eligibility->getMaxRefundAmount();
$minimum = $eligibility->getMinRefundAmount();
```

`$paymentId` is the Paysera payment identifier, a UUID. It is validated before any request is made,
so a malformed id fails immediately instead of after a round trip.

## What the answer contains

| Getter | Meaning |
|---|---|
| `isEligible()` | Whether Paysera will accept a refund for this payment at all. |
| `hasRefundableAmount()` | Whether the answer leaves an amount a form can actually submit: eligible, with a minimum no higher than the maximum. |
| `getReason()` | The reason code when it will not, `null` otherwise. A free-form code: display it, never match on a closed list. |
| `getCurrency()` | The currency of every amount below, in ISO 4217. |
| `getRefundedAmount()` | How much has already been refunded by completed refunds. |
| `getPendingRefunds()` | How much is tied up in refunds that are still running. |
| `getRemainingRefundable()` | How much of the payment is still refundable. |
| `getMinRefundAmount()` | The smallest refund Paysera accepts for this payment. |
| `getMaxRefundAmount()` | The largest refund Paysera accepts right now. |
| `getEstimatedFeeAmount()` | The estimated refund fee, or `null` when there is none or it is not known yet. |
| `getEstimatedFeeCurrency()` | The currency of that fee, which need not be the payment's currency. |
| `getFeeType()` | How the fee is calculated, for example `flat`. A free-form code, like the reason. |
| `requiresManualPayerData()` | Whether the refund will need the payer's IBAN and name supplied by the merchant. |

**Every amount is in minor units** of `getCurrency()`, the same convention the rest of the SDK
uses: `1250` with `EUR` is 12.50 EUR. Divide only for display. The one exception is
`getEstimatedFeeAmount()`, which is in `getEstimatedFeeCurrency()` and not necessarily in the
payment's currency - format it with its own currency or the merchant sees the wrong one.

## Amounts a form can trust

`getMinRefundAmount()` and `getMaxRefundAmount()` are the bounds to put on a refund input, and
`getRemainingRefundable()` is what to show as still available.

**An eligible answer can still accept no amount.** The minimum is the floor Paysera applies to the
payment, while the maximum is what is left of it. When the remainder is below that floor, the answer
is eligible and the minimum is above the maximum, so there is no amount the API would take.

`hasRefundableAmount()` is that question in one call: it is `true` only when the answer is eligible
and the minimum is no higher than the maximum. Gate the refund form on it rather than on
`isEligible()` alone, or the merchant gets an input that can never be submitted.

**Every refusal carries both bounds at zero**, whatever its reason, so a refusal tells you nothing
about amounts beyond the fact that none is accepted right now.

`getRefundedAmount()` is what explains a maximum lower than the payment: money already refunded is
gone from the remainder, and a merchant who only sees the original amount will think the numbers do
not add up.

`getPendingRefunds()` is zero on every eligible answer. Paysera allows one refund at a time, so a
refund already under way does not shrink the maximum - it makes the whole answer a refusal, with a
reason saying a refund is in progress. The field is there to explain that refusal, not to adjust a
form.

## Asking the merchant for payer data

When `requiresManualPayerData()` is `true`, Paysera cannot refund over the original payment route
and needs the payer's IBAN and name from the merchant. Collect them before submitting the refund.

When it is `false`, the refund goes back the way the payment came, or Paysera already holds
bank-verified payer data, and asking the merchant for an IBAN would invite a typo into a payout.

**The eligibility answer never carries payer data itself** - no IBAN, masked or otherwise, and no
payer name. `requiresManualPayerData()` is the only signal about it, by design: the merchant-facing
integration API does not expose one payer's details to the shop.

Pass both values to `createRefund()` once you have them. Whether what was sent is acceptable is the
API's decision: the SDK forwards whatever it was given, surrounding spaces included, because
trimming a value would be the SDK editing what the API owns. The one thing it does decide is that a
blank value is not a value: an empty or whitespace-only IBAN, name or reference is dropped by the
setter that receives it, so `setPayerIban('')` reads back as `null` and nothing downstream sees it -
the same rule a list request applies to a blank cursor. For the payer fields `hasPayerIban()` and
`hasPayerName()` answer the question before you submit, and the request's log data reports them as
not supplied. Neither value is written to the SDK's logs: the request's log data reports only
whether each one was supplied, and the HTTP log redacts both fields in the request body.

**You can have the SDK refuse such a refund before it is sent.** Hand the eligibility answer you
already have to `createRefund()` as a second argument, and a request that lacks a payer IBAN or a
payer name while that answer asks for them fails with an `IntegrationException` instead of making
the round trip:

```php
$eligibility = $refunds->getRefundEligibility($paymentId);

$refund = $refunds->createRefund($request, $eligibility);
```

The check is opt-in and the rule stays Paysera's: the SDK only applies `requiresManualPayerData()`
from the answer it was given, and it never fetches that answer itself or decides on its own when
payer data is needed.

**Pass the answer for the payment you are refunding.** An eligibility answer carries no payment id,
so the SDK cannot tell whose answer it was handed: a stale answer, or one fetched for another
payment, is applied as if it belonged to this request. Fetch it next to the refund rather than
keeping it around - the amount bounds a form needs come from the same call anyway.

**Without the values, the refund is not necessarily refused.** For some payment methods Paysera
falls back to the payer data captured when the payment was made, so a refund submitted with no
IBAN and no name can be accepted and paid out on that data even though the eligibility answer asked
for manual payer data. Treat `requiresManualPayerData()` as an instruction rather than a warning:
collect both values and send them, or pass the eligibility answer to `createRefund()` so the SDK
refuses the request for you.

## Creating a refund

```php
<?php

use Paysera\CheckoutSdk\Entity\RefundCreateRequest;
use Paysera\CheckoutSdk\Exception\IntegrationException;

$refunds = $sdkFacade->getRefundsFacade();

$request = (new RefundCreateRequest($paymentId, $idempotencyKey, $amount, $currency))
    ->setReference($reference)
    ->setPayerIban($payerIban)
    ->setPayerName($payerName)
;

try {
    $refund = $refunds->createRefund($request);
} catch (IntegrationException $exception) {
    // The refund may or may not have been created. Retry with the SAME key, amount and currency.
    return;
}

$refundId = $refund->getRefundId();
$status = $refund->getStatus();
```

`$amount` is in minor units and `$currency` is its ISO 4217 code. The payment id, the idempotency
key, the amount and the currency are the whole constructor; the reference and the payer data are
set by name and sent only when given. **They are setters rather than optional arguments on
purpose**: a payer IBAN and a payer name are two adjacent strings, so an argument list lets a
swapped pair compile, validate and reach the API, while `setPayerIban()` and `setPayerName()` say
which is which.

## The idempotency key is yours to choose

Every refund request carries an `Idempotency-Key` header, and **the SDK never invents it**. The key
has to be supplied, and it has to stay the same across every retry of the same intended refund.

That is deliberate: a key generated inside the SDK would be new on every call, so the retry after a
timeout or a crashed process would create a second refund - the exact outcome the key exists to
prevent. Only the integration knows that a retry is a retry, so only it can produce a stable key.
Derive it from something that identifies the refund in the shop, and keep it for as long as the
refund may be retried.

A replayed request returns the refund that already exists rather than creating another one, and the
SDK treats that as success exactly like the first call.

**A replay is a replay only while the amount and the currency stay the same.** The same key with a
different amount or currency is a conflict rather than a second refund: Paysera refuses it, and the
refusal reaches the caller as an `IntegrationException` carrying the API's conflict code. Retrying
that call cannot help - correct the payload, or use a new key for a genuinely different refund.

## What creating a refund answers

| Getter | Meaning |
|---|---|
| `getRefundId()` | The refund's identifier, to read it back later. |
| `getPaymentId()` | The payment it belongs to. |
| `getAmount()`, `getCurrency()` | The accepted amount, in minor units of that currency. |
| `getStatus()` | Where the refund stands in the answer: a pending status on a first creation, the refund's current status on a replay. A free-form code: display it, never match on a closed list. |
| `getIdempotencyKey()` | The key the API recorded for this refund, or `null`. |
| `getWorkflowId()` | Paysera's internal tracking id, or `null`. Useful when asking support about a refund. |
| `getCreatedAt()` | When the refund was created, or `null` when the API did not say. In UTC - call `setTimezone()` before formatting it for a merchant, or the wall clock reads as local time when it is not. |

**A first creation is never a finished refund.** The money has not moved when the answer arrives.
Paysera starts the refund before it replies, so the status of a freshly created refund is
`processing`. Do not show the merchant a completed refund on the strength of this response, and do
not treat a pending status as a failure.

**A replay answers with the refund as it stands now**, which may already be `completed` or
`failed`. The status of a retried call is therefore not necessarily a pending one - read it instead
of assuming it.

`Paysera\CheckoutSdk\Entity\RefundStatus::INITIATED` names the status a refund is first stored
with, before Paysera starts it. It is normally short-lived and the answer to a creation does not
carry it, so an integration meets it by reading a refund back, not through a callback: the refund
status callback carries `completed` or `failed` and nothing else. `completed` is the last status a
refund reaches; a refund reported as `failed` can still be paid, which is why a failure alone is
never a reason to refund again - see
[Refunding again after a failure](#refunding-again-after-a-failure). The statuses
the SDK happens to name are not the full set, so keep a readable fallback for a code it has no
wording for yet.

**A refund that stays `initiated` with no workflow id was never started.** The refund exists and
blocks any new one on the payment, but nothing is moving it, so retrying the same idempotency key
returns that same stalled refund and a new key is refused while it is pending. The eligibility
answer says the same from the other side for as long as it sits there: not eligible, with the
in-progress reason, `getRemainingRefundable()` reading `0` and the stalled amount under
`getPendingRefunds()`. The payment is held rather than spent, but only support can release it, so
report it rather than retrying.

## When the SDK cannot read the answer

The answer to a creation is read strictly: a field the API does not send in the documented type -
an amount with a decimal part, a `created_at` that is not a unix timestamp, a status that is not a
string - is a failure rather than a value quietly cast to something else. A timestamp the SDK
cannot read never becomes a 1970 date.

**A refused answer still means the refund was created.** Paysera had already accepted it when the
answer arrived, so treat such a failure as "created but unreadable", not as "not created". The raw
answer travels on the exception: the `IntegrationException`'s previous exception carries it in its
context data under `created_refund`. Retrying with the same idempotency key returns that same
refund rather than creating a second one, and that is the only safe retry while the refund is
running. A new key is a different refund, and Paysera allows one refund at a time: while the first
is still pending, a creation under a new key is refused outright.

**That value has two shapes**, so check before indexing into it. When the answer decoded and then
failed the SDK's checks, it is the decoded answer and the refund id can be read out of it. When the
answer did not decode at all - a truncated body, or one that decodes to a scalar - it is the raw
string, and there may be no usable id in it; then the retry with the same key is the only way to
reach the refund.

## Refunding again after a failure

**Do not send a new idempotency key on the strength of a `failed` status.** A new key is a different
refund, and Paysera may still pay the first one: a failure is published before the refund is
retried, and nothing an integration can read tells a retried refund from a finished one - the status
is `failed` either way and the answer carries no error code. The failure does free the payment, so
neither the eligibility answer nor a creation blocks on it, which is what makes the mistake easy to
make. Refund again only once Paysera support confirms that no money moved: waiting longer is not a
substitute for that confirmation, because a `failed` refund can be one the payer was paid on after
all, and nothing in the API would say so.

`completed` is the last status the SDK will see for a refund: it does not become `failed` later,
while `failed` may still become `completed`. It is not a guarantee that the money stayed with the
payer - a reversal by the provider is not reported through this API.

## Reading a refund back

```php
<?php

use Paysera\CheckoutSdk\Exception\IntegrationException;

$refunds = $sdkFacade->getRefundsFacade();

try {
    $refund = $refunds->getRefund($paymentId, $refundId);
} catch (IntegrationException $exception) {
    return;
}

$status = $refund->getStatus();
```

**Both identifiers are needed.** A refund is addressed under its payment, so a refund id alone
cannot be read back - keep the payment id next to it in your own records.

**An answer the SDK cannot read carries that answer with it, once it has decoded.** A read that
refuses an answer it could parse attaches what it could not read, under `refund_answer` in the
context data of the `IntegrationException`'s previous exception: the refund for a single read, the
one item that could not be read for a page - named by its position in the message - and the whole
page whenever the page itself is the problem, be that its shape, its paging metadata, or a refund in
it that fails validation. A body that does not decode at all carries nothing on a read, only the
serializer's own failure; the create path is the one that keeps such a body, because there a refund
exists and has to be recoverable. Nothing was created on a read, so there is nothing to recover: the
value is for the log line and the support request.

A refund read back carries more than the answer to creating it:

| Getter | Meaning |
|---|---|
| `getId()`, `getPaymentId()` | The refund and the payment it belongs to. |
| `getAmount()`, `getCurrency()` | The refunded amount, in minor units of that currency. |
| `getStatus()` | Where the refund stands now. A free-form code. |
| `getType()` | Whether the refund covers the payment in full or in part. A free-form code. |
| `getMethod()` | How the money goes back. A free-form code. |
| `getReason()` | The reason recorded for the refund, or `null`. This is the reference you sent when creating it - Paysera stores a refund's reference as its reason, so a credit-note number given to `setReference()` comes back here, not from `getExternalReference()`. |
| `getExternalReference()` | The provider's own reference, or `null`. Worth storing for support requests. |
| `getFeeAmount()`, `getFeeCurrency()` | The fee actually charged, or `null`. The currency need not be the refund's. |
| `getCreatedAt()`, `getUpdatedAt()` | When the refund was created and last changed, in UTC. A refund that has not changed since it was created reports its creation time as its update time, so the two are equal rather than one being absent; either is `null` only if the API omits the field. Call `setTimezone()` before formatting them for a merchant. |
| `isTest()` | Whether the refunded payment was made in test mode. |

Status, type and method are free-form codes for the same reason the eligibility codes are: Paysera
adds them independently of SDK releases. Display them and keep a readable fallback.

**A refund that stays `initiated` is the one to report.** Creating a refund answers `processing`, so
reading one back as `initiated` long afterwards means Paysera never started it. The workflow id that
the create answer carries is not part of this endpoint's answer, so a read cannot tell you more than
the status and the creation time do: report such a refund to Paysera support. A new idempotency key
is not a fix either - a pending refund blocks every new one on that payment, so the creation is
refused for as long as this one sits there.

## Listing the refunds of a payment

```php
<?php

use Paysera\CheckoutSdk\Entity\RefundListRequest;

$request = (new RefundListRequest($paymentId))->setSize(50);

$page = $refunds->getRefunds($request);

foreach ($page->getRefunds() as $refund) {
    // ...
}

while ($page->hasNext()) {
    $page = $refunds->getRefunds($request->setAfter($page->getNextCursor()));

    foreach ($page->getRefunds() as $refund) {
        // ...
    }
}
```

**The list is cursor paginated, not page numbered.** `RefundListRequest` takes the payment id, and
the page size, the cursors, the ordering and the total count are set by name - `setSize()`,
`setAfter()`, `setBefore()`, `setOrderBy()`, `setOrderDirection()` and `setIncludeTotalCount()`,
each returning the request. Keeping one request and moving its cursor, as above, is why: a page
built from scratch loses the size and the ordering of the first one, and a cursor passed in the
wrong position of an argument list compiles and reaches the API. Anything left unset is not sent at
all, so the API applies its own default - the SDK does not invent one. A blank string counts as
unset the moment it is set, so `setAfter('')` reads back as `null` and nothing downstream sees it.

**What the SDK checks before sending**, because the published contract pins it: the page size is
between 1 and 1000 and the ordering direction is `asc` or `desc`. The contract's third rule, that
the two cursors are mutually exclusive, is kept by the request itself - see below. Everything else
goes to the API as given.

`RefundListResponse` carries the page and how to move through it: `getRefunds()`, `hasNext()`,
`hasPrevious()`, `getNextCursor()`, `getPreviousCursor()` and `getTotal()`. The total is `null`
unless it was asked for, because counting costs the API extra work.

Walk forward with `getNextCursor()` while `hasNext()` is true, as above. Do not build your own
cursor and do not assume one survives a change in ordering.

**A page with refunds that claims another page without giving its cursor is refused**, rather than
handed over: the walk above would otherwise re-read the first page for as long as the API kept
answering that way. The same holds for `hasPrevious()` and the backward cursor, and a blank cursor
counts as no cursor, since the SDK would not send it either.

**An empty page ends the walk.** Paysera sets `has_previous` on any page fetched with a forward
cursor and `has_next` on any page fetched with a backward one, while both cursors come from the
items on the page - so a page with nothing on it carries a flag that points nowhere. The SDK hands
such a page back with `hasNext()` and `hasPrevious()` both `false` and both cursors `null`, so the
loop above stops instead of asking for the same empty page again.

**Watching for new refunds is a different walk, and it goes the other way.** Under the default
ordering - newest first - the forward cursor moves towards older refunds, so re-asking with the
`getNextCursor()` of your last page never returns a refund created since. Either step backwards
with `setBefore()` and the `getPreviousCursor()` of your first page, or order ascending with
`setOrderDirection(RefundListRequest::ORDER_DIRECTION_ASC)` and keep using `setAfter()`. Either way,
hold on to the cursor you last used: an empty page carries none, so there is nothing to take from
it.

**One request holds one cursor.** The API refuses a request that carries both, so `setBefore()`
clears whatever `setAfter()` had put there and the other way round - switching direction on the
request you have been walking with is one call, with the size and the ordering intact.

The page metadata is read as strictly as the refunds in it: both flags have to be present and have
to be booleans - `0` and `1` are accepted - the total has to be a number, a cursor has to be a
string, and `_metadata` itself has to be there.

**The ordering field has a published set of values**, and Paysera's own API guide for refunds is
where it lives: `created_at` (the default), `updated_at` and `id`. The same guide warns that this
endpoint sorts on its stored column names, so ordering by the amount or the status under the names
this SDK gives them is refused with a bad request - the stored equivalents are named there too.

Leaving the field out is the simplest choice and orders by creation time, newest first; the refunds
of a single payment are few enough that ordering rarely matters. The SDK passes whatever it is
given through untouched and keeps no list of its own, which would go stale the next time the API
adds a value. A refused field therefore comes back from the API, as an `IntegrationException` whose
message is the SDK's own - the API's wording is on its previous exception.

## The legacy refund method

`initiateRefundOrder()` is deprecated. It calls the refund endpoint that predates the public Refund
API: it takes an order id rather than a payment id, sends no idempotency key, and cannot tell
whether a payment is refundable. It keeps working, and it is not going away in this major version,
but new integrations should use `createRefund()` and existing ones should move over. Its success,
failure and callback URLs must be `https`, as the payment order's redirect URLs already are: Paysera
sends the signed refund callback to that URL, and a plain `http` one would expose it in transit.

## Failures

Every call on this facade - `getOrderPaidPayment()`, `getRefundEligibility()`, `createRefund()`,
`getRefund()` and `getRefunds()` - throws `IntegrationException` for everything a caller can hit:
an identifier that is not a UUID, a request the SDK refuses to send, a transport failure, an API
error such as an unknown payment, and a response the SDK cannot read. The original failure is kept
as the exception's previous exception, and its code is carried over, so `404` stays `404`. The
message on the `IntegrationException` is the SDK's own, so read the API's wording from that
previous exception.

A thrown exception means **the question was not answered**, which is not the same as a refusal. A
refusal is a successful answer with `isEligible()` returning `false` and a reason code. Rendering
both as "refund not possible" hides a retryable failure from the merchant.

**Some refusals are temporary too.** A reason saying the fee service or the balance could not be
reached, or that the transfer-limit check could not be completed, is a refusal that the same payment
may well pass minutes later - the check failed, the payment was not judged unrefundable. Treat those
as "cannot check right now" and let the merchant try again, rather than telling them the payment can
never be refunded. The reason codes are free-form, so match on the ones you care about and keep a
neutral fallback for the rest.

## Codes the SDK does not know

Every code this API answers with is carried through as a plain string: the eligibility reason and
fee type, and a refund's status, type and method. Paysera adds codes independently of SDK releases,
and a check against a fixed list would turn a perfectly valid answer into a failure the next time
one is added. `RefundStatus` names the statuses the SDK happens to know, and no call of this API
matches an answer against that list. Two places do match against it, and neither should be used to
vet a status read back: the deprecated `initiateRefundOrder()`, whose validator refuses a status
outside the list, and `isRefundStatusValid()`, which answers `false` for a status the SDK does not
know. That helper tells you what this SDK release knows, not what the API may answer. Pass the codes
through to the merchant, and keep a readable fallback for one the integration has no wording for
yet.
