<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity\PaymentOrder;

/**
 * The buyer who receives the parcel. Sent as the order's `delivery.recipient`, so Paysera Delivery
 * prepares the shipment before the order is saved.
 */
class DeliveryRecipient
{
    private string $name;
    private string $phone;
    private string $email;

    public function __construct(string $name, string $phone, string $email)
    {
        $this->name = $name;
        $this->phone = $phone;
        $this->email = $email;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getEmail(): string
    {
        return $this->email;
    }
}
