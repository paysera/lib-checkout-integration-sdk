<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Validator;

use Paysera\CheckoutSdk\Exception\InvalidArgumentException;
use Paysera\CheckoutSdk\Exception\VerificationException;
use Psr\Clock\ClockInterface;

class CallbackFreshnessValidator
{
    public const DEFAULT_MAX_AGE_SECONDS = 1209600;

    private ClockInterface $clock;
    private int $maxAgeSeconds;

    public function __construct(ClockInterface $clock, int $maxAgeSeconds = self::DEFAULT_MAX_AGE_SECONDS)
    {
        if ($maxAgeSeconds < 1) {
            throw new InvalidArgumentException('Callback max age must be at least one second');
        }

        $this->clock = $clock;
        $this->maxAgeSeconds = $maxAgeSeconds;
    }

    /**
     * @param array<string, mixed> $payload
     * @throws VerificationException
     */
    public function validate(array $payload): void
    {
        $timestamp = $this->readTimestamp($payload);
        $oldestAccepted = $this->clock->now()->getTimestamp() - $this->maxAgeSeconds;

        if ($timestamp < $oldestAccepted) {
            throw (new VerificationException('Callback is older than the accepted age'))
                ->setContext([
                    'timestamp' => $timestamp,
                    'max_age_seconds' => $this->maxAgeSeconds,
                ])
            ;
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @throws VerificationException
     */
    private function readTimestamp(array $payload): int
    {
        $timestamp = $payload['timestamp'] ?? null;

        if (is_int($timestamp)) {
            return $timestamp;
        }

        if (is_string($timestamp) && ctype_digit($timestamp)) {
            return (int) $timestamp;
        }

        throw new VerificationException('Callback has no signed timestamp');
    }
}
