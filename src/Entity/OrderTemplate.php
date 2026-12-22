<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Entity;

class OrderTemplate
{
    public const TYPE_REUSABLE_LINK = 'reusable_link';
    public const TYPE_DONATION = 'donation';

    private string $id;
    private ?string $name;
    private ?string $type;

    public function __construct(string $id, ?string $name = null, ?string $type = null)
    {
        $this->id = $id;
        $this->name = $name;
        $this->type = $type;
    }

    public function getId(): string
    {
        return $this->id;
    }

    /**
     * Null when Paysera could not resolve the name of the reusable payment link.
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * The kind of template the order was opened from: TYPE_REUSABLE_LINK or TYPE_DONATION.
     * Null when the callback does not carry it; a value unknown to this release is passed through as is.
     */
    public function getType(): ?string
    {
        return $this->type;
    }

    public function isDonation(): bool
    {
        return $this->type === self::TYPE_DONATION;
    }
}
