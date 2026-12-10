<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use Paysera\CheckoutSdk\Exception\NormalizationException;

/**
 * @deprecated since 3.18.0, to be removed in 4.0.0
 *
 * @see PayloadAssertions
 */
trait PayloadAssertionsTrait
{
    abstract protected function payloadName(): string;

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    private function assertPresent(array $data, string $key): void
    {
        if (isset($data[$key])) {
            return;
        }

        throw new NormalizationException(sprintf(
            '%s missing required field "%s"',
            $this->payloadName(),
            $key
        ));
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws NormalizationException
     */
    private function assertBoolean(array $data, string $key): void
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
    private function assertInteger(array $data, string $key): void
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
    private function assertString(array $data, string $key): void
    {
        if (!isset($data[$key]) || is_string($data[$key])) {
            return;
        }

        throw $this->invalidType($key, 'a string');
    }

    private function invalidType(string $key, string $expected): NormalizationException
    {
        return new NormalizationException(sprintf(
            '%s field "%s" is not %s',
            $this->payloadName(),
            $key,
            $expected
        ));
    }
}
