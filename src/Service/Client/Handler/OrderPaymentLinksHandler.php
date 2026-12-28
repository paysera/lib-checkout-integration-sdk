<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Client\Handler;

use Paysera\CheckoutSdk\Entity\Collection\OrderPaymentLinkCollection;
use Paysera\CheckoutSdk\Exception\NormalizationException;
use Paysera\CheckoutSdk\Exception\ValidationException;
use Paysera\CheckoutSdk\Service\Normalizer\OrderPaymentLinkCollectionNormalizer;
use Paysera\CheckoutSdk\Service\Validator\Common\ErrorBag;
use Paysera\CheckoutSdk\Service\Validator\Common\StringValidator;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorErrorBagAppendHandler;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorExceptionHandler;

class OrderPaymentLinksHandler
{
    private StringValidator $stringValidator;
    private OrderPaymentLinkCollectionNormalizer $normalizer;
    private ValidatorErrorBagAppendHandler $appendHandler;
    private ValidatorExceptionHandler $exceptionHandler;

    public function __construct(
        StringValidator $stringValidator,
        OrderPaymentLinkCollectionNormalizer $normalizer,
        ValidatorErrorBagAppendHandler $appendHandler,
        ValidatorExceptionHandler $exceptionHandler
    ) {
        $this->stringValidator = $stringValidator;
        $this->normalizer = $normalizer;
        $this->appendHandler = $appendHandler;
        $this->exceptionHandler = $exceptionHandler;
    }

    /**
     * @throws ValidationException
     */
    public function validateOrderId(string $orderId): void
    {
        $this->stringValidator->validateUuid($orderId, 'order_id');
    }

    /**
     * @param array<string, mixed> $responseData
     *
     * @throws NormalizationException
     * @throws ValidationException
     */
    public function handleResponse(array $responseData, string $orderId): OrderPaymentLinkCollection
    {
        $links = $this->normalizer->denormalize($responseData);

        $errorBag = new ErrorBag();
        $this->appendHandler->setMainErrorBag($errorBag);

        $this->validateLinks($links);
        $this->validateLinksBelongToOrder($links, $orderId, $errorBag);

        $this->exceptionHandler->handle($errorBag);

        return $links;
    }

    private function validateLinks(OrderPaymentLinkCollection $links): void
    {
        foreach ($links as $index => $link) {
            $this->stringValidator->validateUuid(
                $link->getLinkId(),
                sprintf('items.%d.id', $index),
                $this->appendHandler
            );
            $this->stringValidator->validateUrl(
                $link->getPaymentUrl(),
                sprintf('items.%d.link.url', $index),
                $this->appendHandler
            );
            $this->stringValidator->validateEmpty(
                $link->getStatus(),
                sprintf('items.%d.status', $index),
                $this->appendHandler
            );
            $this->stringValidator->validateEmpty(
                $link->getCurrency(),
                sprintf('items.%d.currency', $index),
                $this->appendHandler
            );
        }

        $links->rewind();
    }

    private function validateLinksBelongToOrder(
        OrderPaymentLinkCollection $links,
        string $orderId,
        ErrorBag $errorBag
    ): void {
        foreach ($links as $index => $link) {
            if (strcasecmp($link->getOrderId(), $orderId) !== 0) {
                $field = sprintf('items.%d.order_id', $index);
                $errorBag->addError($field, sprintf('%s must match the requested order.', $field));
            }
        }

        $links->rewind();
    }
}
