<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Client\Handler;

use Paysera\CheckoutSdk\Service\Normalizer\OrderPaymentLinkCollectionNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\PaymentListNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\PaymentNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\RefundCreateRequestNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\RefundCreateResponseNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\RefundEligibilityNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\RefundListRequestNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\RefundListResponseNormalizer;
use Paysera\CheckoutSdk\Service\Normalizer\RefundNormalizer;
use Paysera\CheckoutSdk\Service\Validator\Common\StringValidator;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorErrorBagAppendHandler;
use Paysera\CheckoutSdk\Service\Validator\Common\ValidatorExceptionHandler;
use Paysera\CheckoutSdk\Service\Validator\RefundCreateRequestValidator;
use Paysera\CheckoutSdk\Service\Validator\RefundCreateResponseValidator;
use Paysera\CheckoutSdk\Service\Validator\RefundEligibilityValidator;
use Paysera\CheckoutSdk\Service\Validator\RefundListRequestValidator;
use Paysera\CheckoutSdk\Service\Validator\RefundListResponseValidator;
use Paysera\CheckoutSdk\Service\Validator\RefundValidator;
use Paysera\CheckoutSdk\Util\TypeConverter;

class PaymentApiHandlerRegistry
{
    private PaymentMethodHandler $paymentMethodHandler;
    private RefundOrderHandler $refundOrderHandler;
    private PaymentOrderHandler $paymentOrderHandler;
    private PaymentLinkHandler $paymentLinkHandler;
    private ProjectInfoHandler $projectInfoHandler;
    private ProjectWebsitesHandler $projectWebsitesHandler;
    private RefundEligibilityHandler $refundEligibilityHandler;
    private RefundCreateHandler $refundCreateHandler;
    private RefundGetHandler $refundGetHandler;
    private RefundListHandler $refundListHandler;
    private OrderPaidPaymentHandler $orderPaidPaymentHandler;
    private OrderPaymentLinksHandler $orderPaymentLinksHandler;
    private PaymentGetHandler $paymentGetHandler;

    public function __construct(
        PaymentMethodHandler $paymentMethodHandler,
        RefundOrderHandler $refundOrderHandler,
        PaymentOrderHandler $paymentOrderHandler,
        PaymentLinkHandler $paymentLinkHandler,
        ProjectInfoHandler $projectInfoHandler,
        ProjectWebsitesHandler $projectWebsitesHandler,
        ?RefundEligibilityHandler $refundEligibilityHandler = null,
        ?RefundCreateHandler $refundCreateHandler = null,
        ?RefundGetHandler $refundGetHandler = null,
        ?RefundListHandler $refundListHandler = null,
        ?OrderPaidPaymentHandler $orderPaidPaymentHandler = null,
        ?OrderPaymentLinksHandler $orderPaymentLinksHandler = null,
        ?PaymentGetHandler $paymentGetHandler = null
    ) {
        $this->paymentMethodHandler = $paymentMethodHandler;
        $this->refundOrderHandler = $refundOrderHandler;
        $this->paymentOrderHandler = $paymentOrderHandler;
        $this->paymentLinkHandler = $paymentLinkHandler;
        $this->projectInfoHandler = $projectInfoHandler;
        $this->projectWebsitesHandler = $projectWebsitesHandler;
        $this->refundEligibilityHandler = $refundEligibilityHandler ?? new RefundEligibilityHandler(
            new RefundEligibilityNormalizer(new TypeConverter()),
            new RefundEligibilityValidator()
        );
        $this->refundCreateHandler = $refundCreateHandler ?? new RefundCreateHandler(
            new RefundCreateRequestValidator(
                new StringValidator(new ValidatorExceptionHandler()),
                new ValidatorErrorBagAppendHandler(),
                new ValidatorExceptionHandler()
            ),
            new RefundCreateRequestNormalizer(),
            new RefundCreateResponseNormalizer(new TypeConverter()),
            new RefundCreateResponseValidator(
                new StringValidator(new ValidatorExceptionHandler()),
                new ValidatorErrorBagAppendHandler(),
                new ValidatorExceptionHandler()
            )
        );
        $this->refundGetHandler = $refundGetHandler ?? new RefundGetHandler(
            new RefundNormalizer(new TypeConverter()),
            new RefundValidator(
                new StringValidator(new ValidatorExceptionHandler()),
                new ValidatorErrorBagAppendHandler(),
                new ValidatorExceptionHandler()
            )
        );
        $this->refundListHandler = $refundListHandler ?? new RefundListHandler(
            new RefundListRequestValidator(
                new StringValidator(new ValidatorExceptionHandler()),
                new ValidatorErrorBagAppendHandler(),
                new ValidatorExceptionHandler()
            ),
            new RefundListRequestNormalizer(),
            new RefundListResponseNormalizer(new RefundNormalizer(new TypeConverter()), new TypeConverter()),
            new RefundListResponseValidator(
                new RefundValidator(
                    new StringValidator(new ValidatorExceptionHandler()),
                    new ValidatorErrorBagAppendHandler(),
                    new ValidatorExceptionHandler()
                ),
                new ValidatorExceptionHandler()
            )
        );
        $this->orderPaidPaymentHandler = $orderPaidPaymentHandler ?? new OrderPaidPaymentHandler(new PaymentListNormalizer());
        $this->orderPaymentLinksHandler = $orderPaymentLinksHandler ?? new OrderPaymentLinksHandler(
            new StringValidator(new ValidatorExceptionHandler()),
            new OrderPaymentLinkCollectionNormalizer(),
            new ValidatorErrorBagAppendHandler(),
            new ValidatorExceptionHandler()
        );
        $this->paymentGetHandler = $paymentGetHandler ?? new PaymentGetHandler(
            new StringValidator(new ValidatorExceptionHandler()),
            new PaymentNormalizer(new TypeConverter())
        );
    }

    public function getPaymentMethodHandler(): PaymentMethodHandler
    {
        return $this->paymentMethodHandler;
    }

    public function getRefundOrderHandler(): RefundOrderHandler
    {
        return $this->refundOrderHandler;
    }

    public function getPaymentOrderHandler(): PaymentOrderHandler
    {
        return $this->paymentOrderHandler;
    }

    public function getPaymentLinkHandler(): PaymentLinkHandler
    {
        return $this->paymentLinkHandler;
    }

    public function getProjectInfoHandler(): ProjectInfoHandler
    {
        return $this->projectInfoHandler;
    }

    public function getProjectWebsitesHandler(): ProjectWebsitesHandler
    {
        return $this->projectWebsitesHandler;
    }

    public function getRefundEligibilityHandler(): RefundEligibilityHandler
    {
        return $this->refundEligibilityHandler;
    }

    public function getRefundCreateHandler(): RefundCreateHandler
    {
        return $this->refundCreateHandler;
    }

    public function getRefundGetHandler(): RefundGetHandler
    {
        return $this->refundGetHandler;
    }

    public function getRefundListHandler(): RefundListHandler
    {
        return $this->refundListHandler;
    }

    public function getOrderPaidPaymentHandler(): OrderPaidPaymentHandler
    {
        return $this->orderPaidPaymentHandler;
    }

    public function getOrderPaymentLinksHandler(): OrderPaymentLinksHandler
    {
        return $this->orderPaymentLinksHandler;
    }

    public function getPaymentGetHandler(): PaymentGetHandler
    {
        return $this->paymentGetHandler;
    }
}
