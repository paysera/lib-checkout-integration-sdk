<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use Paysera\CheckoutSdk\Exception\NormalizationException;

class PayloadAssertions
{
    private string $payloadName;

    public function __construct(string $payloadName)
    {
        $this->payloadName = $payloadName;
    }

    public function payloadName(): string
    {
        return $this->payloadName;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    public function assertPresent(array $data, string $key): void
    {
        if (isset($data[$key])) {
            return;
        }

        throw new NormalizationException(sprintf(
            '%s missing required field "%s"',
            $this->payloadName,
            $key
        ));
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    public function assertBoolean(array $data, string $key): void
    {
        if (!isset($data[$key]) || is_bool($data[$key]) || $data[$key] === 0 || $data[$key] === 1) {
            return;
        }

        throw $this->invalidType($key, 'a boolean');
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    public function assertInteger(array $data, string $key): void
    {
        if (!isset($data[$key])) {
            return;
        }

        $value = $data[$key];

        if (is_int($value) || (is_string($value) && preg_match('/^-?\d+$/D', $value) === 1)) {
            return;
        }

        throw $this->invalidType($key, 'an integer');
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    public function assertString(array $data, string $key): void
    {
        if (!isset($data[$key]) || is_string($data[$key])) {
            return;
        }

        throw $this->invalidType($key, 'a string');
    }

    public function invalidType(string $key, string $expected): NormalizationException
    {
        return new NormalizationException(sprintf(
            '%s field "%s" is not %s',
            $this->payloadName,
            $key,
            $expected
        ));
    }
}
